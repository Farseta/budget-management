<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\History;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    /**
     * Menampilkan daftar dompet/rekening yang dapat diakses pengguna
     */
    public function index()
    {
        $user = User::findOrFail(Auth::id());

        $accounts = Account::with('user')
            ->accessibleBy($user)
            ->orderByDesc('is_active')
            ->latest()
            ->get();

        // Hitung total saldo hanya dari dompet yang berstatus aktif
        $totalActiveBalance = $accounts->where('is_active', true)->sum('balance');

        return view('account.index', compact('accounts', 'totalActiveBalance', 'user'));
    }

    /**
     * Menampilkan form tambah dompet/rekening baru
     */
    public function create()
    {
        return view('account.add');
    }

    /**
     * Menyimpan dompet/rekening baru ke database
     */
    public function store(Request $request)
    {
        $user = User::findOrFail(Auth::id());

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'balance' => ['required', 'numeric', 'min:0'],
        ]);

        $cleanName = trim($validated['name']);

        // Cegah nama dompet ganda milik pengguna yang sama (case-insensitive)
        $exists = Account::where('user_id', $user->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($cleanName)])
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['name' => 'Anda sudah memiliki dompet/rekening dengan nama ini.'])
                ->withInput();
        }

        DB::transaction(function () use ($user, $cleanName, $validated) {
            $account = Account::create([
                'user_id'   => $user->id,
                'name'      => $cleanName,
                'balance'   => $validated['balance'],
                'is_active' => true,
            ]);

            $accCode          = '#ACC-' . str_pad($account->id, 4, '0', STR_PAD_LEFT);
            $balanceFormatted = 'Rp ' . number_format((float) $account->balance, 0, ',', '.');

            History::record(
                'created',
                'Account',
                "Menambahkan dompet/rekening baru {$accCode} \"{$account->name}\" dengan saldo awal {$balanceFormatted}",
                $account->id,
                $user
            );
        });

        return redirect()->route('bank-accounts.index')
            ->with('status', 'Dompet/rekening baru berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit dompet/rekening
     */
    public function edit(string $id)
    {
        $user = User::findOrFail(Auth::id());

        $account = Account::accessibleBy($user)
            ->findOrFail($id);

        return view('account.edit', compact('account'));
    }

    /**
     * Memperbarui data dan status aktif dompet/rekening
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail(Auth::id());

        $account = Account::accessibleBy($user)
            ->findOrFail($id);

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'balance' => ['required', 'numeric', 'min:0'],
        ]);

        $cleanName = trim($validated['name']);

        // Cegah duplikasi nama dompet pada pemilik dompet yang sama
        $exists = Account::where('user_id', $account->user_id)
            ->whereRaw('LOWER(name) = ?', [strtolower($cleanName)])
            ->where('id', '!=', $account->id)
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['name' => 'Nama dompet ini sudah digunakan pada akun pemilik yang sama.'])
                ->withInput();
        }

        DB::transaction(function () use ($user, $account, $cleanName, $validated, $request) {
            $oldName     = $account->name;
            $oldBalance  = (float) $account->balance;
            $oldIsActive = (bool) $account->is_active;

            $newBalance  = (float) $validated['balance'];
            $newIsActive = $request->boolean('is_active');

            $account->update([
                'name'      => $cleanName,
                'balance'   => $newBalance,
                'is_active' => $newIsActive,
            ]);

            $accCode     = '#ACC-' . str_pad($account->id, 4, '0', STR_PAD_LEFT);
            $statusLabel = $newIsActive ? 'Aktif' : 'Nonaktif';

            $changes = [];
            if ($oldName !== $cleanName) {
                $changes[] = "nama dari \"{$oldName}\" menjadi \"{$cleanName}\"";
            }
            if ($oldBalance !== $newBalance) {
                $oldBalFmt = 'Rp ' . number_format($oldBalance, 0, ',', '.');
                $newBalFmt = 'Rp ' . number_format($newBalance, 0, ',', '.');
                $changes[] = "saldo dari {$oldBalFmt} menjadi {$newBalFmt}";
            }
            if ($oldIsActive !== $newIsActive) {
                $changes[] = "status menjadi {$statusLabel}";
            }

            $detail = !empty($changes)
                ? ' (' . implode(', ', $changes) . ')'
                : " (Status: {$statusLabel}, Saldo: Rp " . number_format($newBalance, 0, ',', '.') . ')';

            History::record(
                'updated',
                'Account',
                "Memperbarui dompet/rekening {$accCode} \"{$account->name}\"{$detail}",
                $account->id,
                $user
            );
        });

        return redirect()->route('bank-accounts.index')
            ->with('status', 'Data dompet/rekening berhasil diperbarui.');
    }

    /**
     * Menghapus dompet/rekening jika belum memiliki riwayat transaksi
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail(Auth::id());

        $account = Account::accessibleBy($user)
            ->findOrFail($id);

        try {
            DB::transaction(function () use ($user, $account) {
                $accountId        = $account->id;
                $accountName      = $account->name;
                $accCode          = '#ACC-' . str_pad($accountId, 4, '0', STR_PAD_LEFT);
                $balanceFormatted = 'Rp ' . number_format((float) $account->balance, 0, ',', '.');

                $account->delete();

                History::record(
                    'deleted',
                    'Account',
                    "Menghapus dompet/rekening {$accCode} \"{$accountName}\" (saldo terakhir {$balanceFormatted})",
                    $accountId,
                    $user
                );
            });

            return redirect()->route('bank-accounts.index')
                ->with('status', 'Dompet/rekening berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()->route('bank-accounts.index')
                ->with('error', 'Dompet tidak dapat dihapus karena sudah memiliki riwayat transaksi. Nonaktifkan statusnya melalui menu Edit.');
        }
    }
}
