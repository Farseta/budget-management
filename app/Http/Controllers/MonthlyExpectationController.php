<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\History;
use App\Models\MonthlyExpectation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MonthlyExpectationController extends Controller
{
    /**
     * Memastikan hanya akun dengan peran parent yang dapat mengatur target anggaran
     */
    private function authorizeParent(User $user): void
    {
        if ($user->role !== 'parent') {
            abort(403, 'Hanya akun Parent yang dapat menambah, mengubah, atau menghapus target anggaran.');
        }
    }

    /**
     * Menampilkan daftar target anggaran bulanan beserta realisasi rutin & dana darurat
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $relations = ['category'];
        if (method_exists(MonthlyExpectation::class, 'account')) {
            $relations[] = 'account';
        }

        $query = MonthlyExpectation::with($relations)
            ->accessibleBy($user);

        // 1. Filter Periode Bulan (format YYYY-MM)
        if ($request->filled('period_month')) {
            $query->where('period_month', $request->period_month);
        }

        // 2. Filter Batas Maksimal / Target Minimal
        if ($request->filled('rule_type') && in_array($request->rule_type, ['max_limit', 'min_limit'], true)) {
            $query->where('rule_type', $request->rule_type);
        }

        $expectations = $query->orderByDesc('period_month')
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function ($expectation) use ($user) {
                $period = substr((string) $expectation->period_month, 0, 7);
                [$year, $month] = array_pad(explode('-', $period), 2, null);

                $txQuery = Transaction::accessibleBy($user)
                    ->whereNull('destination_account_id');

                if ($year && $month) {
                    $txQuery->whereYear('transaction_date', (int) $year)
                        ->whereMonth('transaction_date', (int) $month);
                }

                $expectedCategoryType = $expectation->rule_type === 'max_limit' ? 'expense' : 'income';
                $txQuery->whereHas('category', fn($q) => $q->where('type', $expectedCategoryType));

                if (!is_null($expectation->category_id)) {
                    $txQuery->where('category_id', $expectation->category_id);
                }

                if (!is_null($expectation->account_id)) {
                    $txQuery->where('account_id', $expectation->account_id);
                }

                $expectation->actual_amount = (float) $txQuery->sum('amount');

                return $expectation;
            });

        return view('monthly_expectation.index', compact('expectations', 'user'));
    }

    /**
     * Menampilkan form tambah target anggaran bulanan
     */
    public function create()
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $categories = Category::accessibleBy($user)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $accounts = Account::with('user')
            ->accessibleBy($user)
            ->active()
            ->orderBy('name')
            ->get();

        return view('monthly_expectation.add', compact('categories', 'accounts'));
    }

    /**
     * Menyimpan target anggaran bulanan baru
     */
    public function store(Request $request)
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $validated = $request->validate([
            'category_id'   => ['required', 'integer'],
            'account_id'    => ['nullable', 'integer'],
            'target_amount' => ['required', 'numeric', 'min:0.01'],
            'rule_type'     => ['required', 'in:max_limit,min_limit'],
            'period_month'  => ['required', 'date_format:Y-m'],
        ]);

        $category = Category::accessibleBy($user)->findOrFail($validated['category_id']);

        $account = null;
        $accountId = null;
        if (!empty($validated['account_id'])) {
            $account = Account::accessibleBy($user)->findOrFail($validated['account_id']);
            $accountId = $account->id;
        }

        // Cegah duplikasi target pada kategori, akun, dan bulan yang sama dalam keluarga
        $exists = MonthlyExpectation::accessibleBy($user)
            ->where('category_id', $category->id)
            ->where('account_id', $accountId)
            ->where('period_month', $validated['period_month'])
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['category_id' => 'Target untuk kategori, akun, dan periode bulan tersebut sudah ada.'])
                ->withInput();
        }

        DB::transaction(function () use ($user, $validated, $category, $account, $accountId) {
            $expectation = MonthlyExpectation::create([
                'user_id'       => $user->id,
                'category_id'   => $category->id,
                'account_id'    => $accountId,
                'target_amount' => (float) $validated['target_amount'],
                'rule_type'     => $validated['rule_type'],
                'period_month'  => $validated['period_month'],
            ]);

            $expCode         = '#EXP-' . str_pad($expectation->id, 4, '0', STR_PAD_LEFT);
            $ruleLabel       = $expectation->rule_type === 'max_limit' ? 'Max Limit' : 'Min Limit';
            $targetFormatted = 'Rp ' . number_format((float) $expectation->target_amount, 0, ',', '.');
            $accountInfo     = $account ? " - Rekening: {$account->name}" : ' - Semua Rekening';

            History::record(
                'created',
                'MonthlyExpectation',
                "Menetapkan target {$ruleLabel} (Kategori: {$category->name}{$accountInfo}) periode {$expectation->period_month} sebesar {$targetFormatted} ({$expCode})",
                $expectation->id,
                $user
            );
        });

        return redirect()->route('monthly-expectations.index', [
            'period_month' => $validated['period_month'],
        ])->with('status', 'Target anggaran bulanan berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit target anggaran bulanan
     */
    public function edit(string $id)
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $expectation = MonthlyExpectation::accessibleBy($user)->findOrFail($id);

        $categories = Category::accessibleBy($user)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $accounts = Account::with('user')
            ->accessibleBy($user)
            ->where(function ($q) use ($expectation) {
                $q->where('is_active', true);
                if ($expectation->account_id) {
                    $q->orWhere('id', $expectation->account_id);
                }
            })
            ->orderBy('name')
            ->get();

        return view('monthly_expectation.edit', compact('expectation', 'categories', 'accounts'));
    }

    /**
     * Memperbarui target anggaran bulanan
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $expectation = MonthlyExpectation::accessibleBy($user)->findOrFail($id);

        $validated = $request->validate([
            'category_id'   => ['required', 'integer'],
            'account_id'    => ['nullable', 'integer'],
            'target_amount' => ['required', 'numeric', 'min:0.01'],
            'rule_type'     => ['required', 'in:max_limit,min_limit'],
            'period_month'  => ['required', 'date_format:Y-m'],
        ]);

        $category = Category::accessibleBy($user)->findOrFail($validated['category_id']);

        $account = null;
        $accountId = null;
        if (!empty($validated['account_id'])) {
            $account = Account::accessibleBy($user)->findOrFail($validated['account_id']);
            $accountId = $account->id;
        }

        // Cegah duplikasi target pada ID berbeda
        $exists = MonthlyExpectation::accessibleBy($user)
            ->where('category_id', $category->id)
            ->where('account_id', $accountId)
            ->where('period_month', $validated['period_month'])
            ->where('id', '!=', $expectation->id)
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['category_id' => 'Target untuk kategori, akun, dan periode bulan tersebut sudah ada.'])
                ->withInput();
        }

        DB::transaction(function () use ($user, $expectation, $validated, $category, $account, $accountId) {
            $oldAmount = (float) $expectation->target_amount;
            $newAmount = (float) $validated['target_amount'];

            $expectation->update([
                'category_id'   => $category->id,
                'account_id'    => $accountId,
                'target_amount' => $newAmount,
                'rule_type'     => $validated['rule_type'],
                'period_month'  => $validated['period_month'],
            ]);

            $expCode      = '#EXP-' . str_pad($expectation->id, 4, '0', STR_PAD_LEFT);
            $ruleLabel    = $expectation->rule_type === 'max_limit' ? 'Max Limit' : 'Min Limit';
            $oldFormatted = 'Rp ' . number_format($oldAmount, 0, ',', '.');
            $newFormatted = 'Rp ' . number_format($newAmount, 0, ',', '.');
            $accountInfo  = $account ? " - Rekening: {$account->name}" : ' - Semua Rekening';

            $amountInfo = $oldAmount !== $newAmount
                ? " (dari {$oldFormatted} menjadi {$newFormatted})"
                : " sebesar {$newFormatted}";

            History::record(
                'updated',
                'MonthlyExpectation',
                "Memperbarui target {$expCode} ({$ruleLabel} - Kategori: {$category->name}{$accountInfo}) periode {$expectation->period_month}{$amountInfo}",
                $expectation->id,
                $user
            );
        });

        return redirect()->route('monthly-expectations.index', [
            'period_month' => $validated['period_month'],
        ])->with('status', 'Target anggaran bulanan berhasil diperbarui.');
    }

    /**
     * Menghapus target anggaran bulanan
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $expectation = MonthlyExpectation::with(['category', 'account'])
            ->accessibleBy($user)
            ->findOrFail($id);

        $periodMonth = $expectation->period_month;

        DB::transaction(function () use ($user, $expectation, $periodMonth) {

            $expectationId   = $expectation->id;
            $expCode         = '#EXP-' . str_pad($expectationId, 4, '0', STR_PAD_LEFT);
            $ruleLabel       = $expectation->rule_type === 'max_limit' ? 'Max Limit' : 'Min Limit';
            $targetFormatted = 'Rp ' . number_format((float) $expectation->target_amount, 0, ',', '.');
            $categoryName    = $expectation->category->name ?? 'Kategori Dihapus';
            $accountInfo     = $expectation->account ? " - Rekening: {$expectation->account->name}" : ' - Semua Rekening';

            $expectation->delete();

            History::record(
                'deleted',
                'MonthlyExpectation',
                "Menghapus target bulanan {$expCode} ({$ruleLabel} - Kategori: {$categoryName}{$accountInfo}) periode {$periodMonth} sebesar {$targetFormatted}",
                $expectationId,
                $user
            );
        });

        return redirect()->route('monthly-expectations.index', [
            'period_month' => $periodMonth,
        ])->with('status', 'Target anggaran bulanan berhasil dihapus.');
    }
}
