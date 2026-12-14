<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\History;

class TransactionController extends Controller
{
    /**
     * Menampilkan daftar transaksi beserta filter tipe, akun, kategori, periode, & dana darurat
     */
    public function index(Request $request)
    {
        $user = User::findOrFail(Auth::id());

        $query = Transaction::with(['user', 'account', 'destinationAccount', 'category'])
            ->accessibleBy($user);

        // Pencarian global lintas halaman pagination
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('account', fn($a) => $a->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('destinationAccount', fn($da) => $da->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('type')) {
            if ($request->type === 'transfer') {
                $query->whereNotNull('destination_account_id');
            } elseif (in_array($request->type, ['income', 'expense'])) {
                $query->whereNull('destination_account_id')
                    ->whereHas('category', fn($q) => $q->where('type', $request->type));
            }
        }

        if ($request->filled('account_id')) {
            $accountId = $request->account_id;
            $query->where(function ($q) use ($accountId) {
                $q->where('account_id', $accountId)
                    ->orWhere('destination_account_id', $accountId);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('transaction_date')) {
            $query->whereDate('transaction_date', $request->transaction_date);
        }

        $transactions = $query->orderByDesc('transaction_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $accounts   = Account::accessibleBy($user)->orderBy('name')->get();
        $categories = Category::accessibleBy($user)->orderBy('name')->get();

        return view('transactions.index', compact('transactions', 'accounts', 'categories', 'user'));
    }

    /**
     * Menampilkan form tambah transaksi baru
     */
    public function create()
    {
        $user = User::findOrFail(Auth::id());

        $accounts = Account::with('user')
            ->accessibleBy($user)
            ->active()
            ->orderBy('name')
            ->get();

        $categories = Category::accessibleBy($user)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('transactions.add', compact('accounts', 'categories', 'user'));
    }

    /**
     * Menyimpan transaksi baru (Income, Expense, atau Transfer) & memperbarui saldo akun
     */
    public function store(Request $request)
    {
        $user = User::findOrFail(Auth::id());

        $validated = $request->validate([
            'account_id'             => ['required', 'integer'],
            'destination_account_id' => ['nullable', 'integer', 'different:account_id'],
            'category_id'            => ['required_without:destination_account_id', 'nullable', 'integer'],
            'amount'                 => ['required', 'numeric', 'min:0.01'],
            'transaction_date'       => ['required', 'date'],
            'description'            => ['nullable', 'string', 'max:255'],
        ], [
            'destination_account_id.different'  => 'Akun tujuan transfer tidak boleh sama dengan akun asal.',
            'category_id.required_without'      => 'Pilih kategori transaksi jika bukan transfer antar akun.',
        ]);

        $isTransfer  = !empty($validated['destination_account_id']);
        $isEmergency = $request->boolean('is_emergency');
        $category    = null;

        if (!$isTransfer) {
            $category = Category::accessibleBy($user)->findOrFail($validated['category_id']);
        }

        DB::transaction(function () use ($user, $validated, $isTransfer, $isEmergency, $category) {
            $accountIds = array_filter([
                (int) $validated['account_id'],
                $isTransfer ? (int) $validated['destination_account_id'] : null,
            ]);
            sort($accountIds);

            $lockedAccounts = Account::accessibleBy($user)
                ->active()
                ->whereIn('id', $accountIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $sourceAccount = $lockedAccounts->get((int) $validated['account_id']);
            if (!$sourceAccount) {
                abort(404);
            }

            if ($isTransfer) {
                $destAccount = $lockedAccounts->get((int) $validated['destination_account_id']);
                if (!$destAccount) {
                    abort(404);
                }

                if ($sourceAccount->balance < $validated['amount']) {
                    throw ValidationException::withMessages([
                        'amount' => 'Saldo pada akun ' . $sourceAccount->name . ' tidak mencukupi untuk transfer (tersedia: Rp ' . number_format((float) $sourceAccount->balance, 0, ',', '.') . ').',
                    ]);
                }

                $sourceAccount->decrement('balance', $validated['amount']);
                $destAccount->increment('balance', $validated['amount']);
            } else {
                if ($category->type === 'expense') {
                    if ($sourceAccount->balance < $validated['amount']) {
                        throw ValidationException::withMessages([
                            'amount' => 'Saldo pada akun ' . $sourceAccount->name . ' tidak mencukupi (tersedia: Rp ' . number_format((float) $sourceAccount->balance, 0, ',', '.') . ').',
                        ]);
                    }
                    $sourceAccount->decrement('balance', $validated['amount']);
                } else {
                    $sourceAccount->increment('balance', $validated['amount']);
                }
            }

            $transaction = Transaction::create([
                'user_id'                => $user->id,
                'account_id'             => $sourceAccount->id,
                'destination_account_id' => $isTransfer ? $destAccount->id : null,
                'category_id'            => $isTransfer ? null : $category->id,
                'amount'                 => $validated['amount'],
                'description'            => $validated['description'] ?? null,
                'is_emergency'           => $isEmergency,
                'transaction_date'       => $validated['transaction_date'],
            ]);

            $trxCode = '#TRX-' . str_pad($transaction->id, 4, '0', STR_PAD_LEFT);
            $amountFormatted = 'Rp ' . number_format((float) $transaction->amount, 0, ',', '.');
            $emergencyTag = $isEmergency ? ' [Darurat]' : '';

            if ($isTransfer) {
                $desc = "Menambahkan transfer{$emergencyTag} {$trxCode} sebesar {$amountFormatted} dari {$sourceAccount->name} ke {$destAccount->name}";
            } else {
                $typeLabel = $category->type === 'income' ? 'pemasukan' : 'pengeluaran';
                $desc = "Menambahkan transaksi {$typeLabel}{$emergencyTag} ({$category->name}) {$trxCode} sebesar {$amountFormatted} pada akun {$sourceAccount->name}";
            }

            History::record('created', 'Transaction', $desc, $transaction->id, $user);
        });

        return redirect()->route('transactions.index')
            ->with('status', 'Transaksi berhasil dicatat dan saldo akun diperbarui.');
    }

    /**
     * Menampilkan form edit transaksi
     */
    public function edit(string $id)
    {
        $user = User::findOrFail(Auth::id());

        $transaction = Transaction::accessibleBy($user)->findOrFail($id);

        $existingAccountIds = array_filter([
            $transaction->account_id,
            $transaction->destination_account_id,
        ]);

        // Tampilkan akun aktif + akun lama milik transaksi ini jika sudah dinonaktifkan
        $accounts = Account::with('user')
            ->accessibleBy($user)
            ->where(function ($q) use ($existingAccountIds) {
                $q->where('is_active', true)
                    ->orWhereIn('id', $existingAccountIds);
            })
            ->orderBy('name')
            ->get();

        $categories = Category::accessibleBy($user)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('transactions.edit', compact('transaction', 'accounts', 'categories', 'user'));
    }

    /**
     * Memperbarui transaksi dan menyesuaikan ulang saldo seluruh akun terkait
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail(Auth::id());

        $transaction = Transaction::with('category')
            ->accessibleBy($user)
            ->findOrFail($id);

        $validated = $request->validate([
            'account_id'             => ['required', 'integer'],
            'destination_account_id' => ['nullable', 'integer', 'different:account_id'],
            'category_id'            => ['required_without:destination_account_id', 'nullable', 'integer'],
            'amount'                 => ['required', 'numeric', 'min:0.01'],
            'transaction_date'       => ['required', 'date'],
            'description'            => ['nullable', 'string', 'max:255'],
        ], [
            'destination_account_id.different'  => 'Akun tujuan transfer tidak boleh sama dengan akun asal.',
            'category_id.required_without'      => 'Pilih kategori transaksi jika bukan transfer antar akun.',
        ]);

        $newIsTransfer  = !empty($validated['destination_account_id']);
        $newIsEmergency = $request->boolean('is_emergency');
        $newCategory    = null;

        if (!$newIsTransfer) {
            $newCategory = Category::accessibleBy($user)->findOrFail($validated['category_id']);
        }

        DB::transaction(function () use ($user, $transaction, $validated, $newIsTransfer, $newIsEmergency, $newCategory) {
            $oldAmount = (float) $transaction->amount;

            // Kumpulkan & kunci seluruh akun lama maupun baru secara berurutan agar bebas deadlock
            $allAccountIds = array_unique(array_filter([
                (int) $transaction->account_id,
                $transaction->destination_account_id ? (int) $transaction->destination_account_id : null,
                (int) $validated['account_id'],
                $newIsTransfer ? (int) $validated['destination_account_id'] : null,
            ]));
            sort($allAccountIds);

            $lockedAccounts = Account::accessibleBy($user)
                ->whereIn('id', $allAccountIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 1. Batalkan efek saldo dari transaksi lama
            $oldSource = $lockedAccounts->get((int) $transaction->account_id);
            if (!$oldSource) {
                abort(404);
            }

            if ($transaction->destination_account_id) {
                $oldDest = $lockedAccounts->get((int) $transaction->destination_account_id);
                if (!$oldDest) {
                    abort(404);
                }

                if ($oldDest->balance < $oldAmount) {
                    throw ValidationException::withMessages([
                        'amount' => 'Saldo pada akun tujuan lama (' . $oldDest->name . ') tidak mencukupi untuk membatalkan transfer sebelumnya.',
                    ]);
                }

                $oldSource->increment('balance', $oldAmount);
                $oldDest->decrement('balance', $oldAmount);
            } else {
                $oldType = $transaction->category?->type;
                if ($oldType === 'income') {
                    if ($oldSource->balance < $oldAmount) {
                        throw ValidationException::withMessages([
                            'amount' => 'Saldo pada akun ' . $oldSource->name . ' tidak mencukupi untuk mengubah nominal pemasukan lama.',
                        ]);
                    }
                    $oldSource->decrement('balance', $oldAmount);
                } elseif ($oldType === 'expense') {
                    $oldSource->increment('balance', $oldAmount);
                }
            }

            // 2. Pastikan akun baru aktif (kecuali masih memakai akun lama dari transaksi ini)
            $allowedExistingIds = array_filter([
                (int) $transaction->account_id,
                $transaction->destination_account_id ? (int) $transaction->destination_account_id : null,
            ]);

            $newSource = $lockedAccounts->get((int) $validated['account_id']);
            if (!$newSource || (!$newSource->is_active && !in_array($newSource->id, $allowedExistingIds))) {
                throw ValidationException::withMessages([
                    'account_id' => 'Akun sumber yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
                ]);
            }

            $newDest = null;

            // 3. Terapkan efek saldo untuk transaksi baru
            if ($newIsTransfer) {
                $newDest = $lockedAccounts->get((int) $validated['destination_account_id']);
                if (!$newDest || (!$newDest->is_active && !in_array($newDest->id, $allowedExistingIds))) {
                    throw ValidationException::withMessages([
                        'destination_account_id' => 'Akun tujuan yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
                    ]);
                }

                if ($newSource->balance < $validated['amount']) {
                    throw ValidationException::withMessages([
                        'amount' => 'Saldo pada akun ' . $newSource->name . ' tidak mencukupi untuk transfer (tersedia: Rp ' . number_format((float) $newSource->balance, 0, ',', '.') . ').',
                    ]);
                }

                $newSource->decrement('balance', (float) $validated['amount']);
                $newDest->increment('balance', (float) $validated['amount']);
            } else {
                if ($newCategory->type === 'expense') {
                    if ($newSource->balance < $validated['amount']) {
                        throw ValidationException::withMessages([
                            'amount' => 'Saldo pada akun ' . $newSource->name . ' tidak mencukupi (tersedia: Rp ' . number_format((float) $newSource->balance, 0, ',', '.') . ').',
                        ]);
                    }
                    $newSource->decrement('balance', (float) $validated['amount']);
                } else {
                    $newSource->increment('balance', (float) $validated['amount']);
                }
            }

            // 4. Simpan pembaruan transaksi
            $newAmount = (float) $validated['amount'];

            $transaction->update([
                'account_id'             => $newSource->id,
                'destination_account_id' => $newIsTransfer ? $newDest->id : null,
                'category_id'            => $newIsTransfer ? null : $newCategory->id,
                'amount'                 => $newAmount,
                'description'            => $validated['description'] ?? null,
                'is_emergency'           => $newIsEmergency,
                'transaction_date'       => $validated['transaction_date'],
            ]);

            // 5. Catat riwayat perubahan
            $trxCode = '#TRX-' . str_pad($transaction->id, 4, '0', STR_PAD_LEFT);
            $oldFormatted = 'Rp ' . number_format($oldAmount, 0, ',', '.');
            $newFormatted = 'Rp ' . number_format($newAmount, 0, ',', '.');
            $emergencyTag = $newIsEmergency ? ' [Darurat]' : '';
            $amountInfo = $oldAmount !== $newAmount
                ? " (dari {$oldFormatted} menjadi {$newFormatted})"
                : " sebesar {$newFormatted}";

            if ($newIsTransfer) {
                $desc = "Memperbarui transfer{$emergencyTag} {$trxCode}{$amountInfo} dari {$newSource->name} ke {$newDest->name}";
            } else {
                $typeLabel = $newCategory->type === 'income' ? 'pemasukan' : 'pengeluaran';
                $desc = "Memperbarui transaksi {$typeLabel}{$emergencyTag} ({$newCategory->name}) {$trxCode}{$amountInfo} pada akun {$newSource->name}";
            }

            History::record('updated', 'Transaction', $desc, $transaction->id, $user);
        });

        return redirect()->route('transactions.index')
            ->with('status', 'Transaksi berhasil diperbarui dan saldo akun disesuaikan.');
    }

    /**
     * Menghapus transaksi dan mengembalikan saldo akun terkait
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail(Auth::id());

        $transaction = Transaction::with('category')
            ->accessibleBy($user)
            ->findOrFail($id);

        try {
            DB::transaction(function () use ($user, $transaction) {
                $transactionId = $transaction->id;
                $amount = (float) $transaction->amount;
                $isEmergency = (bool) $transaction->is_emergency;

                $accountIds = array_filter([
                    (int) $transaction->account_id,
                    $transaction->destination_account_id ? (int) $transaction->destination_account_id : null,
                ]);
                sort($accountIds);

                $lockedAccounts = Account::accessibleBy($user)
                    ->whereIn('id', $accountIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $sourceAccount = $lockedAccounts->get((int) $transaction->account_id);
                if (!$sourceAccount) {
                    abort(404);
                }

                $destAccount = null;

                if ($transaction->destination_account_id) {
                    $destAccount = $lockedAccounts->get((int) $transaction->destination_account_id);
                    if (!$destAccount) {
                        abort(404);
                    }

                    if ($destAccount->balance < $amount) {
                        throw new \RuntimeException('Transfer tidak dapat dihapus karena saldo di akun tujuan (' . $destAccount->name . ') sudah terpakai.');
                    }

                    $sourceAccount->increment('balance', $amount);
                    $destAccount->decrement('balance', $amount);
                } else {
                    $type = $transaction->category?->type;
                    if ($type === 'income') {
                        if ($sourceAccount->balance < $amount) {
                            throw new \RuntimeException('Transaksi pemasukan tidak dapat dihapus karena saldonya sudah terpakai untuk pengeluaran lain.');
                        }
                        $sourceAccount->decrement('balance', $amount);
                    } elseif ($type === 'expense') {
                        $sourceAccount->increment('balance', $amount);
                    }
                }

                $trxCode = '#TRX-' . str_pad($transactionId, 4, '0', STR_PAD_LEFT);
                $amountFormatted = 'Rp ' . number_format($amount, 0, ',', '.');
                $emergencyTag = $isEmergency ? ' [Darurat]' : '';

                if ($destAccount) {
                    $desc = "Menghapus transfer{$emergencyTag} {$trxCode} sebesar {$amountFormatted} dari {$sourceAccount->name} ke {$destAccount->name}";
                } else {
                    $typeLabel = $transaction->category?->type === 'income' ? 'pemasukan' : 'pengeluaran';
                    $catName = $transaction->category?->name ?? 'Tanpa Kategori';
                    $desc = "Menghapus transaksi {$typeLabel}{$emergencyTag} ({$catName}) {$trxCode} sebesar {$amountFormatted} dari akun {$sourceAccount->name}";
                }

                $transaction->delete();

                History::record('deleted', 'Transaction', $desc, $transactionId, $user);
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('transactions.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('transactions.index')
            ->with('status', 'Transaksi berhasil dihapus dan saldo akun dikembalikan.');
    }
}
