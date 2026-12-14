<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Family;
use App\Models\History;
use App\Models\MonthlyExpectation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FamilyController extends Controller
{
    public function store(Request $request)
    {
        $user = User::findOrFail(Auth::id());

        if ($user->family_id) {
            return back()->with('error', 'Anda sudah tergabung dalam sebuah keluarga.');
        }

        $validated = $request->validate([
            'family_name' => ['required', 'string', 'max:255'],
        ]);

        $family = DB::transaction(function () use ($user, $validated) {
            $family = Family::create([
                'family_name'        => $validated['family_name'],
                'parent_invite_code' => 'PRT-' . Str::upper(Str::random(6)),
                'child_invite_code'  => 'CHD-' . Str::upper(Str::random(6)),
            ]);

            $user->update([
                'family_id' => $family->id,
                'role'      => 'parent',
            ]);

            History::record(
                'created',
                'Family',
                "{$user->name} membuat keluarga \"{$family->family_name}\"",
                $family->id,
                $user
            );

            return $family;
        });

        return back()->with('status', "Keluarga {$family->family_name} berhasil dibuat! Bagikan kode undangan kepada anggota keluarga.");
    }

    public function join(Request $request)
    {
        $user = User::findOrFail(Auth::id());

        if ($user->family_id) {
            return back()->with('error', 'Keluar dari keluarga saat ini terlebih dahulu sebelum bergabung ke keluarga lain.');
        }

        $request->validate([
            'invite_code' => ['required', 'string'],
        ]);

        $code = strtoupper(trim($request->invite_code));
        $familyAsParent = Family::where('parent_invite_code', $code)->first();
        $familyAsChild  = Family::where('child_invite_code', $code)->first();

        $targetFamily = $familyAsParent ?? $familyAsChild;
        $assignedRole = $familyAsParent ? 'parent' : 'child';

        if (!$targetFamily) {
            return back()
                ->withErrors(['invite_code' => 'Kode undangan tidak valid atau tidak ditemukan.'])
                ->withInput();
        }

        if ($assignedRole === 'child') {
            $request->validate([
                'confirm_child_reset' => ['accepted'],
            ], [
                'confirm_child_reset.accepted' => 'Anda wajib mencentang persetujuan reset data untuk bergabung sebagai Child.',
            ]);
        }

        $mergedCategoriesCount = 0;
        $familyTitle = $targetFamily->family_name ?? $targetFamily->name ?? 'Keluarga';

        DB::transaction(function () use ($user, $targetFamily, $assignedRole, $request, &$mergedCategoriesCount, $familyTitle) {
            if ($assignedRole === 'child') {
                // Hapus seluruh data mandiri berurutan dari tabel anak ke tabel induk
                History::whereNull('family_id')->where('user_id', $user->id)->delete();
                Transaction::where('user_id', $user->id)->delete();
                MonthlyExpectation::where('user_id', $user->id)->delete();
                Category::where('user_id', $user->id)->delete();
                Account::where('user_id', $user->id)->delete();
            } else {
                // Rekonsiliasi data untuk Parent
                $existingMemberIds = User::where('family_id', $targetFamily->id)->pluck('id');

                if ($existingMemberIds->isNotEmpty()) {
                    $familyCategories = Category::whereIn('user_id', $existingMemberIds)->get();
                    $userCategories   = Category::where('user_id', $user->id)->get();

                    foreach ($userCategories as $userCat) {
                        $duplicate = $familyCategories->first(function ($famCat) use ($userCat) {
                            return strtolower(trim($famCat->name)) === strtolower(trim($userCat->name))
                                && $famCat->type === $userCat->type;
                        });

                        if ($duplicate) {
                            Transaction::where('category_id', $userCat->id)
                                ->update(['category_id' => $duplicate->id]);

                            MonthlyExpectation::where('category_id', $userCat->id)
                                ->update(['category_id' => $duplicate->id]);

                            $userCat->delete();
                            $mergedCategoriesCount++;
                        }
                    }

                    if ($request->boolean('reset_expectations')) {
                        MonthlyExpectation::where('user_id', $user->id)->delete();
                    } else {
                        $userExpectations = MonthlyExpectation::where('user_id', $user->id)->get();

                        foreach ($userExpectations as $userExp) {
                            $duplicateExp = MonthlyExpectation::whereIn('user_id', $existingMemberIds)
                                ->where('category_id', $userExp->category_id)
                                ->where('account_id', $userExp->account_id)
                                ->where('rule_type', $userExp->rule_type)
                                ->where('period_month', $userExp->period_month)
                                ->first();

                            if ($duplicateExp) {
                                $duplicateExp->increment('target_amount', (float) $userExp->target_amount);
                                $userExp->delete();
                            }
                        }
                    }
                }
            }

            $user->update([
                'family_id' => $targetFamily->id,
                'role'      => $assignedRole,
            ]);

            $roleLabel = $assignedRole === 'parent' ? 'Parent' : 'Child';

            History::record(
                'created',
                'Family',
                "{$user->name} bergabung ke dalam keluarga \"{$familyTitle}\" sebagai {$roleLabel}",
                $targetFamily->id,
                $user
            );
        });

        if ($assignedRole === 'child') {
            return back()->with('status', "Berhasil bergabung ke keluarga {$familyTitle} sebagai Child. Akun dimulai dari nol.");
        }

        $message = "Berhasil bergabung ke keluarga {$familyTitle} sebagai Parent!";
        if ($mergedCategoriesCount > 0) {
            $message .= " ({$mergedCategoriesCount} kategori yang sama otomatis disatukan).";
        }

        return back()->with('status', $message);
    }

    public function leave()
    {
        $user = User::with('family')->findOrFail(Auth::id());

        if (!$user->family_id) {
            return back()->with('error', 'Anda sedang tidak tergabung dalam keluarga mana pun.');
        }

        if ($user->role === 'parent') {
            $otherParentsCount = User::where('family_id', $user->family_id)
                ->where('role', 'parent')
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherParentsCount === 0) {
                return back()->with('error', 'Anda adalah satu-satunya Parent di keluarga ini. Gunakan opsi "Bubarkan Keluarga" jika ingin mengakhiri keluarga.');
            }
        }

        $familyId    = $user->family_id;
        $familyTitle = $user->family?->family_name ?? $user->family?->name ?? 'Keluarga';
        $roleLabel   = $user->role === 'parent' ? 'Parent' : 'Child';

        DB::transaction(function () use ($user, $familyId, $familyTitle, $roleLabel) {
            // Catat log SEBELUM family_id diubah menjadi null agar riwayat tetap tersimpan di keluarga lama
            History::record(
                'deleted',
                'Family',
                "{$user->name} ({$roleLabel}) keluar dari keluarga \"{$familyTitle}\"",
                $familyId,
                $user
            );

            // Jika child yang keluar, reset data masa kecilnya agar mulai bersih sebagai akun mandiri
            if ($user->role === 'child') {
                Transaction::where('user_id', $user->id)->delete();
                MonthlyExpectation::where('user_id', $user->id)->delete();
                Category::where('user_id', $user->id)->delete();
                Account::where('user_id', $user->id)->delete();
            }

            $user->update([
                'family_id' => null,
                'role'      => 'parent',
            ]);
        });

        return back()->with('status', 'Anda telah keluar dari keluarga dan kembali menjadi akun mandiri.');
    }

    public function disband(Request $request)
    {
        $user = User::with('family')->findOrFail(Auth::id());

        if (!$user->family_id || $user->role !== 'parent') {
            return back()->with('error', 'Hanya Parent yang dapat membubarkan keluarga.');
        }

        $request->validate([
            'confirm_disband' => ['required', 'in:BUBARKAN'],
        ], [
            'confirm_disband.required' => 'Ketik BUBARKAN untuk mengonfirmasi pembubaran keluarga.',
            'confirm_disband.in'       => 'Kata konfirmasi harus diketik persis: BUBARKAN (huruf kapital).',
        ]);

        $familyId   = $user->family_id;
        $familyName = $user->family?->family_name ?? $user->family?->name ?? 'Keluarga';

        DB::transaction(function () use ($familyId) {
            $memberIds = User::where('family_id', $familyId)->pluck('id');

            // 1. Hapus seluruh data keuangan anggota berurutan dari tabel anak ke induk
            Transaction::whereIn('user_id', $memberIds)->delete();
            MonthlyExpectation::whereIn('user_id', $memberIds)->delete();
            Category::whereIn('user_id', $memberIds)->delete();
            Account::whereIn('user_id', $memberIds)->delete();

            // 2. Kembalikan semua anggota menjadi akun mandiri (Parent)
            User::whereIn('id', $memberIds)->update([
                'family_id' => null,
                'role'      => 'parent',
            ]);

            // 3. Hapus data keluarga (otomatis menghapus seluruh histories milik family_id ini lewat cascadeOnDelete)
            Family::where('id', $familyId)->delete();
        });

        return back()->with('status', "Keluarga {$familyName} telah dibubarkan. Seluruh data telah di-reset dan semua anggota kembali menjadi akun mandiri.");
    }
}
