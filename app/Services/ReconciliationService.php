<?php

namespace App\Services;

use App\Models\BankMutation;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\User;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReconciliationService
{
    public function __construct(
        private SpreadsheetReader $reader,
        private PaymentService $payments,
        private AccessService $access,
    ) {}

    /**
     * @return list<string>
     */
    public function templateHeaders(): array
    {
        return ['tanggal', 'nominal', 'keterangan', 'referensi', 'bank', 'metode', 'properti'];
    }

    /**
     * @return list<list<string>>
     */
    public function templateRows(): array
    {
        return [$this->templateHeaders()];
    }

    /**
     * @return list<int>
     */
    public function propertyIdsFor(User $actor): array
    {
        return array_values(array_filter(
            $actor->accessiblePropertyIds(),
            fn (int $id): bool => $actor->hasPermissionOn($id, Permissions::PAYMENTS_VERIFY)
                || $actor->hasPermissionOn($id, Permissions::PAYMENTS_RECORD)
                || $actor->hasPermissionOn($id, Permissions::INVOICES_MANAGE),
        ));
    }

    /**
     * @param  list<int>  $propertyIds
     * @return array{total: int, imported: int, skipped: int, matched: int, errors: list<array{row: int, message: string}>, error_count: int}
     */
    public function import(UploadedFile $file, User $actor, array $propertyIds): array
    {
        $rows = $this->reader->read($file);
        [$headerMap, $missing] = $this->mapHeaders($rows[0]);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'file' => 'Kolom wajib tidak ditemukan di baris header: '.implode(', ', $missing).'. Gunakan template mutasi yang tersedia.',
            ]);
        }

        $properties = [];

        foreach (Property::query()->whereIn('id', $propertyIds)->get() as $property) {
            $properties[mb_strtolower(trim($property->name))] = $property;
            $properties[mb_strtolower(trim($property->slug))] = $property;
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $errorCount = 0;
        $dataRows = array_slice($rows, 1);

        foreach ($dataRows as $index => $row) {
            $rowNumber = $index + 2;
            $data = [];

            foreach ($headerMap as $columnIndex => $key) {
                $data[$key] = trim((string) ($row[$columnIndex] ?? ''));
            }

            try {
                $date = $this->parseDate($data['tanggal'] ?? '');

                if (! $date) {
                    throw ValidationException::withMessages(['tanggal' => 'Tanggal tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY).']);
                }

                $amount = $this->parseMoney($data['nominal'] ?? null);

                if ($amount === null || $amount <= 0) {
                    throw ValidationException::withMessages(['nominal' => 'Nominal wajib berupa angka lebih dari 0 (hanya mutasi masuk).']);
                }

                $property = null;
                $propertyName = $data['property'] ?? '';

                if ($propertyName !== '') {
                    $property = $properties[mb_strtolower($propertyName)] ?? null;

                    if (! $property) {
                        throw ValidationException::withMessages(['properti' => "Properti \"{$propertyName}\" tidak ditemukan atau bukan wewenang Anda."]);
                    }
                }

                $description = $data['description'] ?? '';
                $reference = $data['reference'] ?? '';
                $bankName = $data['bank_name'] ?? '';
                $method = $this->parseMethod($data['method'] ?? '', $bankName.' '.$description);
                $rawHash = hash('sha256', implode('|', [
                    $date->toDateString(),
                    number_format($amount, 2, '.', ''),
                    mb_strtolower($description),
                    mb_strtolower($reference),
                    $property?->id ?? '',
                ]));

                if (BankMutation::query()->where('raw_hash', $rawHash)->exists()) {
                    throw ValidationException::withMessages(['nominal' => 'Duplikat: mutasi dengan tanggal, nominal, keterangan, referensi, dan properti yang sama sudah pernah diimpor.']);
                }

                BankMutation::create([
                    'organization_id' => $actor->organization_id,
                    'property_id' => $property?->id,
                    'mutation_date' => $date->toDateString(),
                    'amount' => $amount,
                    'bank_name' => $bankName !== '' ? mb_substr($bankName, 0, 100) : null,
                    'method' => $method,
                    'description' => $description !== '' ? mb_substr($description, 0, 2000) : null,
                    'reference' => $reference !== '' ? mb_substr($reference, 0, 120) : null,
                    'raw_hash' => $rawHash,
                    'status' => BankMutation::STATUS_UNMATCHED,
                ]);
                $imported++;
            } catch (ValidationException $exception) {
                $skipped++;
                $errorCount++;
                $message = implode(' ', array_map('strval', Arr::flatten($exception->errors())));

                if (count($errors) < 100) {
                    $errors[] = ['row' => $rowNumber, 'message' => $message];
                }
            } catch (Throwable $exception) {
                report($exception);
                $skipped++;
                $errorCount++;

                if (count($errors) < 100) {
                    $errors[] = ['row' => $rowNumber, 'message' => 'Baris gagal diproses karena kesalahan data.'];
                }
            }
        }

        $matched = $imported > 0 ? $this->matchAll($actor, $propertyIds) : 0;

        $this->access->logActivity(
            'bank_mutations.imported',
            "Impor mutasi bank: {$imported} berhasil, {$skipped} dilewati, {$matched} otomatis tercocokkan.",
            null,
            null,
            ['total' => count($dataRows), 'imported' => $imported, 'skipped' => $skipped, 'matched' => $matched],
            $actor,
        );

        return [
            'total' => count($dataRows),
            'imported' => $imported,
            'skipped' => $skipped,
            'matched' => $matched,
            'errors' => $errors,
            'error_count' => $errorCount,
        ];
    }

    /**
     * @param  list<int>  $propertyIds
     */
    public function matchAll(User $actor, array $propertyIds): int
    {
        $matched = 0;

        $mutations = BankMutation::query()
            ->where('organization_id', $actor->organization_id)
            ->where('status', BankMutation::STATUS_UNMATCHED)
            ->where(function ($query) use ($propertyIds): void {
                $query->whereNull('property_id')->orWhereIn('property_id', $propertyIds);
            })
            ->orderBy('mutation_date')
            ->orderBy('id')
            ->get();

        foreach ($mutations as $mutation) {
            if ($this->matchMutation($mutation, $actor, $propertyIds)) {
                $matched++;
            }
        }

        return $matched;
    }

    /**
     * @param  list<int>  $propertyIds
     */
    public function matchMutation(BankMutation $mutation, User $actor, array $propertyIds): bool
    {
        $mutation = $mutation->fresh();

        if (! $mutation || ! $mutation->isUnmatched()) {
            return false;
        }

        if ($mutation->property_id !== null) {
            if (! in_array($mutation->property_id, $propertyIds, true)) {
                return false;
            }

            $scope = [$mutation->property_id];
        } else {
            $scope = $propertyIds;
        }

        if ($scope === []) {
            return false;
        }

        $candidates = $this->findCandidates($mutation, $scope);

        if ($candidates === []) {
            return false;
        }

        $haystack = mb_strtolower(implode(' ', array_filter([$mutation->description, $mutation->reference, $mutation->bank_name])));

        foreach ($candidates as &$candidate) {
            $score = 0;
            $invoice = $candidate['invoice'];
            $tenantName = $invoice->tenancy?->tenant?->name;
            $unitName = $invoice->tenancy?->unit?->name;

            if (str_contains($haystack, mb_strtolower($invoice->invoice_number))) {
                $score += 100;
            }

            if ($tenantName && str_contains($haystack, mb_strtolower($tenantName))) {
                $score += 50;
            }

            if ($unitName && str_contains($haystack, mb_strtolower($unitName))) {
                $score += 10;
            }

            if ($candidate['installment'] && preg_match('/cicilan\s*(?:ke[-\s]*)?'.$candidate['installment']->installment_no.'\b/i', $haystack)) {
                $score += 30;
            }

            $candidate['score'] = $score;
        }
        unset($candidate);

        usort($candidates, fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $top = $candidates[0];
        $runnerUpScore = $candidates[1]['score'] ?? null;

        if ($runnerUpScore !== null && $top['score'] <= $runnerUpScore) {
            $mutation->update([
                'note' => count($candidates).' tagihan dengan sisa yang sama cocok; tambahkan nomor tagihan/nama penghuni pada keterangan atau catat pembayaran manual.',
            ]);

            return false;
        }

        /** @var Invoice $invoice */
        $invoice = $top['invoice'];
        /** @var Payment|null $pending */
        $pending = $top['pending'];
        $installment = $top['installment'];
        $matchedAt = now();

        if ($pending) {
            $this->payments->verify($pending, $actor);
            $payment = $pending->fresh();
        } else {
            $payment = DB::transaction(function () use ($mutation, $actor, $invoice, $installment): ?Payment {
                $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

                if (! in_array($locked->status, [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL], true)) {
                    return null;
                }

                if ($installment) {
                    $lockedInstallment = $locked->installments()->with('payments')->find($installment->id);

                    if (! $lockedInstallment
                        || abs($lockedInstallment->remainingAmount() - (float) $mutation->amount) > 0.005
                        || $lockedInstallment->hasPendingPayment()) {
                        return null;
                    }

                    $installmentId = $lockedInstallment->id;
                    $installmentLabel = " (cicilan ke-{$lockedInstallment->installment_no})";
                } else {
                    if (abs($locked->remainingAmount() - (float) $mutation->amount) > 0.005 || $locked->hasPendingPayment()) {
                        return null;
                    }

                    $installmentId = null;
                    $installmentLabel = '';
                }

                $created = Payment::create([
                    'property_id' => $locked->property_id,
                    'invoice_id' => $locked->id,
                    'installment_id' => $installmentId,
                    'amount' => $mutation->amount,
                    'method' => $mutation->method,
                    'status' => Payment::STATUS_VERIFIED,
                    'paid_at' => $mutation->mutation_date->copy()->setTime(9, 0),
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                    'notes' => 'Rekonsiliasi mutasi: '.($mutation->description ?: $mutation->reference ?: 'mutasi bank'),
                    'recorded_by' => $actor->id,
                ]);

                $locked->recalculateStatus();

                $this->access->logActivity(
                    'payment.reconciled',
                    'Pembayaran hasil rekonsiliasi mutasi sebesar '.rupiah((float) $mutation->amount)." dicatat untuk tagihan {$locked->invoice_number}{$installmentLabel}.",
                    $locked->property_id,
                    $created,
                    ['invoice_id' => $locked->id, 'installment_id' => $installmentId, 'amount' => (float) $mutation->amount, 'mutation_id' => $mutation->id],
                    $actor,
                );

                return $created;
            });

            if (! $payment) {
                return false;
            }

            $this->payments->notifyInvoiceVerified($invoice->fresh(['tenancy.tenant', 'property']), $payment);
        }

        $mutation->update([
            'property_id' => $mutation->property_id ?? $invoice->property_id,
            'status' => BankMutation::STATUS_MATCHED,
            'matched_invoice_id' => $invoice->id,
            'matched_payment_id' => $payment->id,
            'matched_by' => $actor->id,
            'matched_at' => $matchedAt,
            'note' => ($pending ? 'Dicocokkan dengan pembayaran pending #' : 'Otomatis: pembayaran dibuat dari mutasi #').$payment->id.'.',
        ]);

        $this->access->logActivity(
            'mutation.matched',
            "Mutasi #{$mutation->id} sebesar ".rupiah((float) $mutation->amount)." dicocokkan dengan tagihan {$invoice->invoice_number}.",
            $invoice->property_id,
            $mutation,
            ['mutation_id' => $mutation->id, 'invoice_id' => $invoice->id, 'payment_id' => $payment->id],
            $actor,
        );

        return true;
    }

    public function ignore(BankMutation $mutation, User $actor): void
    {
        if (! $mutation->isUnmatched()) {
            throw ValidationException::withMessages(['mutation' => 'Hanya mutasi yang belum cocok yang dapat diabaikan.']);
        }

        $mutation->update([
            'status' => BankMutation::STATUS_IGNORED,
            'matched_by' => $actor->id,
            'matched_at' => now(),
            'note' => 'Diabaikan oleh '.$actor->name.'.',
        ]);

        $this->access->logActivity(
            'mutation.ignored',
            "Mutasi #{$mutation->id} sebesar ".rupiah((float) $mutation->amount).' diabaikan.',
            $mutation->property_id,
            $mutation,
            ['mutation_id' => $mutation->id],
            $actor,
        );
    }

    /**
     * @param  list<int>  $propertyIds
     * @return list<array<string, mixed>>
     */
    public function suggestions(BankMutation $mutation, array $propertyIds, int $limit = 3): array
    {
        if (! $mutation->isUnmatched()) {
            return [];
        }

        $scope = $mutation->property_id !== null
            ? (in_array($mutation->property_id, $propertyIds, true) ? [$mutation->property_id] : [])
            : $propertyIds;

        if ($scope === []) {
            return [];
        }

        $suggestions = [];

        foreach ($this->findCandidates($mutation, $scope) as $candidate) {
            /** @var Invoice $invoice */
            $invoice = $candidate['invoice'];
            $installment = $candidate['installment'];

            $suggestions[] = [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'property' => $invoice->property?->name,
                'tenant' => $invoice->tenancy?->tenant?->name,
                'unit' => $invoice->tenancy?->unit?->name,
                'remaining' => (float) $invoice->remainingAmount(),
                'due_date' => $invoice->due_date->toDateString(),
                'installment_id' => $installment?->id,
                'installment_no' => $installment?->installment_no,
                'has_pending' => $candidate['pending'] !== null,
            ];

            if (count($suggestions) >= $limit) {
                break;
            }
        }

        return $suggestions;
    }

    /**
     * @param  list<int>  $propertyIds
     * @return list<array{invoice: Invoice, installment: mixed, pending: ?Payment}>
     */
    private function findCandidates(BankMutation $mutation, array $propertyIds): array
    {
        $amount = (float) $mutation->amount;

        $invoices = Invoice::query()
            ->with(['property', 'tenancy.tenant', 'tenancy.unit', 'installments.payments', 'payments'])
            ->whereIn('property_id', $propertyIds)
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $candidates = [];

        foreach ($invoices as $invoice) {
            $installments = $invoice->installments;

            if ($installments->isNotEmpty()) {
                foreach ($installments as $installment) {
                    if (abs($installment->remainingAmount() - $amount) > 0.005) {
                        continue;
                    }

                    $pending = $installment->payments->first(
                        fn (Payment $payment): bool => $payment->status === Payment::STATUS_PENDING && abs((float) $payment->amount - $amount) <= 0.005,
                    );

                    $candidates[] = ['invoice' => $invoice, 'installment' => $installment, 'pending' => $pending];
                }

                continue;
            }

            if (abs($invoice->remainingAmount() - $amount) > 0.005) {
                continue;
            }

            $pending = $invoice->payments->first(
                fn (Payment $payment): bool => $payment->installment_id === null
                    && $payment->status === Payment::STATUS_PENDING
                    && abs((float) $payment->amount - $amount) <= 0.005,
            );

            $candidates[] = ['invoice' => $invoice, 'installment' => null, 'pending' => $pending];
        }

        return $candidates;
    }

    /**
     * @param  list<string>  $headerRow
     * @return array{0: array<int, string>, 1: list<string>}
     */
    private function mapHeaders(array $headerRow): array
    {
        $aliases = [
            'tanggal' => 'tanggal', 'tgl' => 'tanggal', 'date' => 'tanggal', 'mutation_date' => 'tanggal', 'tanggal_mutasi' => 'tanggal',
            'nominal' => 'nominal', 'amount' => 'nominal', 'jumlah' => 'nominal', 'kredit' => 'nominal', 'mutasi' => 'nominal',
            'keterangan' => 'description', 'description' => 'description', 'deskripsi' => 'description', 'berita' => 'description', 'uraian' => 'description',
            'referensi' => 'reference', 'reference' => 'reference', 'ref' => 'reference', 'no_ref' => 'reference', 'nomor_referensi' => 'reference',
            'bank' => 'bank_name', 'bank_name' => 'bank_name', 'nama_bank' => 'bank_name',
            'metode' => 'method', 'method' => 'method', 'jenis' => 'method',
            'properti' => 'property', 'property' => 'property', 'nama_properti' => 'property',
        ];

        $map = [];
        $found = [];

        foreach ($headerRow as $index => $header) {
            $normalized = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($header))) ?? '', '_');
            $key = $aliases[$normalized] ?? null;

            if ($key !== null && ! in_array($key, $found, true)) {
                $map[(int) $index] = $key;
                $found[] = $key;
            }
        }

        $missing = [];

        foreach (['tanggal', 'nominal'] as $required) {
            if (! in_array($required, $found, true)) {
                $missing[] = $required;
            }
        }

        return [$map, $missing];
    }

    private function parseMethod(string $method, string $hint): string
    {
        $method = mb_strtolower(trim($method));

        if ($method === 'qris') {
            return Payment::METHOD_QRIS;
        }

        if (in_array($method, ['tunai', 'cash'], true)) {
            return Payment::METHOD_CASH;
        }

        if ($method !== '' && in_array($method, ['transfer', 'bank', 'trf', 'transfer bank'], true)) {
            return Payment::METHOD_TRANSFER;
        }

        return str_contains(mb_strtolower($hint), 'qris') ? Payment::METHOD_QRIS : Payment::METHOD_TRANSFER;
    }

    private function parseMoney(?string $value): ?float
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = preg_replace('/[^0-9,.\-]/', '', $value) ?? '';

        if ($value === '' || $value === '-') {
            return null;
        }

        if (str_contains($value, ',') && str_contains($value, '.')) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif (str_contains($value, ',')) {
            $value = preg_match('/^-?\d{1,3}(,\d{3})+$/', $value)
                ? str_replace(',', '', $value)
                : str_replace(',', '.', $value);
        } elseif (str_contains($value, '.')) {
            if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $value)) {
                $value = str_replace('.', '', $value);
            }
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function parseDate(string $value): ?Carbon
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            return Carbon::create(1899, 12, 30, 0, 0, 0)->addDays((int) $value)->startOfDay();
        }

        foreach (['Y-m-d', 'Y-n-j', 'd/m/Y', 'd-m-Y', 'd/m/y', 'Y/m/d', 'd.m.Y'] as $format) {
            $date = \DateTime::createFromFormat('!'.$format, $value);
            $errors = \DateTime::getLastErrors();

            if ($date instanceof \DateTime && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format($format) === $value) {
                return Carbon::instance($date)->startOfDay();
            }
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
