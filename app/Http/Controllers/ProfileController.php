<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use App\Models\History;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    /**
     * Menampilkan halaman profil sekaligus status & anggota keluarga
     */
    public function edit()
    {
        $user = User::with('family')->findOrFail(Auth::id());

        $familyMembers = $user->family_id
            ? User::where('family_id', $user->family_id)->get()
            : collect();

        return view('profile.edit', compact('user', 'familyMembers'));
    }

    /**
     * Memperbarui nama, email, dan foto profil
     */
    public function update(Request $request)
    {
        $user = User::findOrFail(Auth::id());

        $validated = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'email'  => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            // Hapus foto lama di public/assets/images/avatars jika ada
            if ($user->avatar && File::exists(public_path($user->avatar))) {
                File::delete(public_path($user->avatar));
            }

            $file = $request->file('avatar');
            $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();

            // Otomatis membuat folder public/assets/images/avatars jika belum ada
            $file->move(public_path('assets/images/avatars'), $filename);

            $validated['avatar'] = 'assets/images/avatars/' . $filename;
        }

        $user->update($validated);

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    /**
     * Mengganti kata sandi akun
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        User::findOrFail(Auth::id())->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi berhasil diubah.');
    }
}
