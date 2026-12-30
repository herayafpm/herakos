<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Property;
use App\Services\AccessService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        $propertyIds = $this->managedPropertyIds($request);
        abort_if($propertyIds === [], 403);

        $query = Expense::query()
            ->with(['property', 'category', 'recorder'])
            ->whereIn('property_id', $propertyIds);

        if ($request->filled('property_id')) {
            $query->where('property_id', (int) $request->integer('property_id'));
        }

        if ($request->filled('category_id')) {
            $query->where('expense_category_id', (int) $request->integer('category_id'));
        }

        if ($request->filled('from')) {
            $query->whereDate('date', '>=', $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('date', '<=', $request->query('to'));
        }

        $expenses = $query->orderByDesc('date')->orderByDesc('id')->paginate(20)->withQueryString();

        $filtered = Expense::query()->whereIn('property_id', $propertyIds);

        if ($request->filled('property_id')) {
            $filtered->where('property_id', (int) $request->integer('property_id'));
        }

        if ($request->filled('from')) {
            $filtered->whereDate('date', '>=', $request->query('from'));
        }

        if ($request->filled('to')) {
            $filtered->whereDate('date', '<=', $request->query('to'));
        }

        $total = (float) (clone $filtered)->sum('amount');
        $monthTotal = (float) Expense::query()
            ->whereIn('property_id', $propertyIds)
            ->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('amount');

        return Inertia::render('Manage/Expenses/Index', [
            'expenses' => $expenses->through(fn (Expense $expense) => [
                'id' => $expense->id,
                'property_id' => $expense->property_id,
                'property' => $expense->property?->name,
                'category_id' => $expense->expense_category_id,
                'category' => $expense->category?->name ?? 'Tanpa kategori',
                'date' => $expense->date->toDateString(),
                'amount' => (float) $expense->amount,
                'description' => $expense->description,
                'has_receipt' => $expense->receipt_path !== null,
                'receipt_url' => $expense->receipt_path ? route('manage.expenses.receipt', $expense) : null,
                'recorder' => $expense->recorder?->name,
                'can_edit' => $request->user()->hasPermissionOn($expense->property_id, Permissions::EXPENSES_MANAGE),
            ])->toArray(),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(['id', 'name']),
            'properties' => Property::query()->whereIn('id', $propertyIds)->orderBy('name')->get(['id', 'name'])->map(fn (Property $p): array => ['id' => $p->id, 'name' => $p->name])->all(),
            'summary' => [
                'filtered_total' => $total,
                'month_total' => $monthTotal,
            ],
            'filters' => [
                'property_id' => $request->integer('property_id') ?: null,
                'category_id' => $request->integer('category_id') ?: null,
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->access->authorize($request->user(), (int) $request->input('property_id'), Permissions::EXPENSES_MANAGE);

        $validated = $this->validateExpense($request);
        $data = $this->extractData($request, $validated);

        $expense = Expense::create($data);

        $this->access->logActivity(
            'expense.created',
            'Pengeluaran Rp '.number_format((float) $expense->amount, 0, ',', '.').' dicatat.',
            $expense->property_id,
            $expense,
            ['amount' => (float) $expense->amount, 'category_id' => $expense->expense_category_id],
        );

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $this->access->authorize($request->user(), $expense->property_id, Permissions::EXPENSES_MANAGE);

        $validated = $this->validateExpense($request, $expense);
        $data = $this->extractData($request, $validated, $expense);

        $expense->update($data);

        $this->access->logActivity(
            'expense.updated',
            'Pengeluaran #'.$expense->id.' diperbarui.',
            $expense->property_id,
            $expense,
            ['amount' => (float) $expense->amount],
        );

        return back()->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $this->access->authorize($request->user(), $expense->property_id, Permissions::EXPENSES_MANAGE);

        if ($expense->receipt_path) {
            Storage::disk('local')->delete($expense->receipt_path);
        }

        $this->access->logActivity(
            'expense.deleted',
            'Pengeluaran Rp '.number_format((float) $expense->amount, 0, ',', '.').' dihapus.',
            $expense->property_id,
            $expense,
            ['amount' => (float) $expense->amount],
        );

        $expense->delete();

        return back()->with('success', 'Pengeluaran berhasil dihapus.');
    }

    public function receipt(Request $request, Expense $expense)
    {
        $this->access->authorize($request->user(), $expense->property_id);

        abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path), 404);

        return Storage::disk('local')->response($expense->receipt_path);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->managedPropertyIds($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('expense_categories', 'name')],
        ], [
            'name.unique' => 'Kategori pengeluaran sudah ada.',
        ]);

        $category = ExpenseCategory::create($validated);

        $this->access->logActivity('expense_category.created', "Kategori pengeluaran {$category->name} ditambahkan.", null, $category);

        return back()->with('success', 'Kategori pengeluaran berhasil ditambahkan.');
    }

    /**
     * @return list<int>
     */
    private function managedPropertyIds(Request $request): array
    {
        $user = $request->user();

        $ids = array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::EXPENSES_MANAGE),
        ));

        abort_if($ids === [] && ! $user->isManager(), 403);

        return $ids;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateExpense(Request $request, ?Expense $existing = null): array
    {
        return $request->validate([
            'property_id' => [$existing ? 'nullable' : 'required', 'integer', 'exists:properties,id'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractData(Request $request, array $validated, ?Expense $existing = null): array
    {
        $data = [
            'expense_category_id' => $validated['expense_category_id'] ?? null,
            'date' => $validated['date'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
        ];

        if (! $existing) {
            $data['property_id'] = (int) $validated['property_id'];
            $data['recorded_by'] = $request->user()->id;
        }

        if ($request->hasFile('receipt')) {
            if ($existing?->receipt_path) {
                Storage::disk('local')->delete($existing->receipt_path);
            }

            $data['receipt_path'] = $request->file('receipt')->store('expense-receipts', 'local');
        }

        return $data;
    }
}
