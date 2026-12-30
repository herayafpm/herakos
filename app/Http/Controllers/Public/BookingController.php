<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Unit;
use App\Services\BookingService;
use App\Services\QrCodeRenderer;
use App\Services\QrisPayloadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookings,
        private QrisPayloadService $qris,
        private QrCodeRenderer $qrRenderer,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'duration_count' => ['required', 'integer', 'min:1', 'max:24'],
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['required', 'email', 'max:255'],
            'guest_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $unit = Unit::query()->findOrFail($validated['unit_id']);

        $booking = $this->bookings->createHold($unit, $validated);

        return redirect()
            ->route('public.booking.show', $booking->guest_token)
            ->with('success', 'Slot berhasil ditahan sementara. Selesaikan pembayaran DP sebelum batas waktu.');
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'property.qris',
            'property.bankAccounts',
            'unit',
            'payments' => fn ($query) => $query->latest(),
        ]);

        if ($booking->isPendingExpired()) {
            $booking->update(['status' => Booking::STATUS_EXPIRED]);
            $booking->refresh()->load([
                'property.qris',
                'property.bankAccounts',
                'unit',
                'payments' => fn ($query) => $query->latest(),
            ]);
        }

        $qrisData = null;
        $qrisSetting = $booking->property?->qris;

        if (
            $qrisSetting
            && $qrisSetting->is_active
            && in_array($booking->status, [Booking::STATUS_PENDING_PAYMENT, Booking::STATUS_WAITING_VERIFICATION], true)
        ) {
            try {
                $payload = $this->qris->generateDynamic($qrisSetting->payload, (float) $booking->dp_amount);
                $qrisData = [
                    'merchant_name' => $qrisSetting->merchant_name,
                    'merchant_city' => $qrisSetting->merchant_city,
                    'amount' => (float) $booking->dp_amount,
                    'image' => $this->qrRenderer->dataUri($payload, 360),
                ];
            } catch (Throwable $exception) {
                report($exception);
                $qrisData = null;
            }
        }

        $bankAccounts = $booking->property?->bankAccounts
            ?->where('is_active', true)
            ->values()
            ->map(fn ($account): array => [
                'bank_name' => $account->bank_name,
                'account_number' => $account->account_number,
                'account_holder' => $account->account_holder,
            ])
            ->all() ?? [];

        $pendingPayment = $booking->payments->firstWhere('status', 'pending');

        return view('public.bookings.show', [
            'booking' => $booking,
            'property' => $booking->property,
            'unit' => $booking->unit,
            'qrisData' => $qrisData,
            'bankAccounts' => $bankAccounts,
            'pendingPayment' => $pendingPayment,
            'metaTitle' => 'Booking '.$booking->booking_code.' — '.$booking->property?->name,
            'metaDescription' => 'Halaman status dan pembayaran booking '.$booking->booking_code.'.',
            'robots' => 'noindex,nofollow',
        ]);
    }

    public function pay(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'method' => ['required', 'in:qris,transfer'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'proof.required' => 'Bukti pembayaran wajib diunggah.',
            'proof.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        if ($validated['method'] === 'qris') {
            $qris = $booking->property?->qris;

            if (! $qris || ! $qris->is_active) {
                throw ValidationException::withMessages([
                    'method' => 'QRIS belum tersedia untuk properti ini. Silakan pilih transfer bank.',
                ]);
            }
        }

        $this->bookings->guestSubmitPayment(
            $booking,
            $validated['method'],
            $request->file('proof'),
            $validated['notes'] ?? null,
        );

        return redirect()
            ->route('public.booking.show', $booking->guest_token)
            ->with('success', 'Bukti pembayaran diterima. Pengelola akan memverifikasi pembayaran Anda.');
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        $this->bookings->cancelByGuest($booking);

        return redirect()
            ->route('public.booking.show', $booking->guest_token)
            ->with('success', 'Booking telah dibatalkan dan slot dilepas.');
    }
}
