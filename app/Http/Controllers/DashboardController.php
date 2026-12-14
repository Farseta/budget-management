<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\History;
use App\Models\MonthlyExpectation;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = User::with('family')->findOrFail(Auth::id());

        $now          = Carbon::now();
        $currentMonth = $now->format('Y-m');
        $startOfMonth = $now->copy()->startOfMonth()->toDateString();
        $endOfMonth   = $now->copy()->endOfMonth()->toDateString();

        $prevMonth      = $now->copy()->subMonth();
        $prevStartMonth = $prevMonth->copy()->startOfMonth()->toDateString();
        $prevEndMonth   = $prevMonth->copy()->endOfMonth()->toDateString();

        // 1. Daftar Dompet Aktif & Total Saldo Aktif
        $activeAccounts = Account::with('user')
            ->accessibleBy($user)
            ->where('is_active', true)
            ->orderByDesc('balance')
            ->get();

        $totalActiveBalance = (float) $activeAccounts->sum('balance');

        // 2. Pemasukan, Pengeluaran, & Dana Darurat Bulan Ini (kecualikan transfer)
        $monthlyBaseQuery = Transaction::accessibleBy($user)
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth]);

        $monthlyIncome = (float) (clone $monthlyBaseQuery)
            ->whereNull('destination_account_id')
            ->whereHas('category', fn ($q) => $q->where('type', 'income'))
            ->sum('amount');

        $monthlyExpense = (float) (clone $monthlyBaseQuery)
            ->whereNull('destination_account_id')
            ->whereHas('category', fn ($q) => $q->where('type', 'expense'))
            ->sum('amount');

        $monthlyEmergency = (float) (clone $monthlyBaseQuery)
            ->where('is_emergency', true)
            ->sum('amount');

        // Perbandingan Bulan Lalu untuk Trend Badge
        $prevMonthIncome = (float) Transaction::accessibleBy($user)
            ->whereNull('destination_account_id')
            ->whereBetween('transaction_date', [$prevStartMonth, $prevEndMonth])
            ->whereHas('category', fn ($q) => $q->where('type', 'income'))
            ->sum('amount');

        $prevMonthExpense = (float) Transaction::accessibleBy($user)
            ->whereNull('destination_account_id')
            ->whereBetween('transaction_date', [$prevStartMonth, $prevEndMonth])
            ->whereHas('category', fn ($q) => $q->where('type', 'expense'))
            ->sum('amount');

        $incomeTrendPercent = $prevMonthIncome > 0
            ? round((($monthlyIncome - $prevMonthIncome) / $prevMonthIncome) * 100, 1)
            : ($monthlyIncome > 0 ? 100 : 0);

        $expenseTrendPercent = $prevMonthExpense > 0
            ? round((($monthlyExpense - $prevMonthExpense) / $prevMonthExpense) * 100, 1)
            : ($monthlyExpense > 0 ? 100 : 0);

        // 3. Progres Target Bulanan (Monthly Expectations)
        $expectations = MonthlyExpectation::with(['category', 'account'])
            ->accessibleBy($user)
            ->where('period_month', $currentMonth)
            ->get()
            ->map(function ($exp) use ($user, $startOfMonth, $endOfMonth) {
                $actualQuery = Transaction::accessibleBy($user)
                    ->whereNull('destination_account_id')
                    ->where('category_id', $exp->category_id)
                    ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth]);

                if ($exp->account_id) {
                    $actualQuery->where('account_id', $exp->account_id);
                }

                $actualAmount = (float) $actualQuery->sum('amount');
                $targetAmount = (float) $exp->target_amount;
                $rawPercent   = $targetAmount > 0 ? round(($actualAmount / $targetAmount) * 100, 1) : 0;

                // Warna bar sesuai gaya Spark Admin (lime accent vs brand orange)
                if ($exp->rule_type === 'max_limit') {
                    $isWarning = $rawPercent >= 80;
                } else {
                    $isWarning = $rawPercent < 50;
                }

                $exp->actual_amount = $actualAmount;
                $exp->raw_percent   = $rawPercent;
                $exp->bar_percent   = min(100, $rawPercent);
                $exp->is_warning    = $isWarning;

                return $exp;
            });

        // 4. Komposisi Pengeluaran per Kategori Bulan Ini (Donut Chart)
        $expenseByCategory = Transaction::with('category')
            ->accessibleBy($user)
            ->whereNull('destination_account_id')
            ->whereHas('category', fn ($q) => $q->where('type', 'expense'))
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->groupBy('category_id')
            ->select('category_id', DB::raw('SUM(amount) as total'))
            ->orderByDesc('total')
            ->get();

        $categoryChartLabels = $expenseByCategory
            ->map(fn ($row) => $row->category?->name ?? 'Tanpa Kategori')
            ->values();

        $categoryChartData = $expenseByCategory
            ->pluck('total')
            ->map(fn ($v) => (float) $v)
            ->values();

        // 5. Tren Arus Kas 6 Bulan Terakhir (Bar Chart & Sparkline)
        $cashflowLabels  = [];
        $cashflowIncome  = [];
        $cashflowExpense = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = $now->copy()->subMonths($i);
            $mStart    = $monthDate->copy()->startOfMonth()->toDateString();
            $mEnd      = $monthDate->copy()->endOfMonth()->toDateString();

            $cashflowLabels[] = $monthDate->format('M');

            $cashflowIncome[] = (float) Transaction::accessibleBy($user)
                ->whereNull('destination_account_id')
                ->whereBetween('transaction_date', [$mStart, $mEnd])
                ->whereHas('category', fn ($q) => $q->where('type', 'income'))
                ->sum('amount');

            $cashflowExpense[] = (float) Transaction::accessibleBy($user)
                ->whereNull('destination_account_id')
                ->whereBetween('transaction_date', [$mStart, $mEnd])
                ->whereHas('category', fn ($q) => $q->where('type', 'expense'))
                ->sum('amount');
        }

        // 6. 5 Transaksi Terbaru & 5 Aktivitas Audit Terbaru
        $recentTransactions = Transaction::with(['user', 'account', 'destinationAccount', 'category'])
            ->accessibleBy($user)
            ->orderByDesc('transaction_date')
            ->latest('id')
            ->limit(5)
            ->get();

        $recentHistories = History::with('user')
            ->accessibleBy($user)
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard.index', compact(
            'user',
            'currentMonth',
            'activeAccounts',
            'totalActiveBalance',
            'monthlyIncome',
            'monthlyExpense',
            'monthlyEmergency',
            'incomeTrendPercent',
            'expenseTrendPercent',
            'expectations',
            'categoryChartLabels',
            'categoryChartData',
            'cashflowLabels',
            'cashflowIncome',
            'cashflowExpense',
            'recentTransactions',
            'recentHistories'
        ));
    }
}