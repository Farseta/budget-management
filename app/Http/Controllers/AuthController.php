<?php

namespace App\Http\Controllers;

use App\Models\Family;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // login
    public function showLogin()
    {
        return view('auth.login');
    }
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard.index'));
        }

        return back()->withErrors([
            'email' => 'Kredensial yang diberikan tidak cocok dengan catatan kami.',
        ])->onlyInput('email');
    }


    // register 
    public function showRegister()
    {
        return view('auth.register');
    }
    public function register(Request $request)
    {

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'invite_code' => 'nullable|string',
        ]);
        $familyId = null;
        $role = 'parent';

        if (!empty($validated['invite_code'])) {
            $family = Family::where('parent_invite_code', $validated['invite_code'])
                ->orWhere('child_invite_code', $validated['invite_code'])
                ->first();

            if (!$family) {
                return back()->withErrors(['invite_code' => 'Kode undangan keluarga tidak ditemukan.'])->withInput();
            }

            $familyId = $family->id;
            $role = ($family->parent_invite_code === $validated['invite_code']) ? 'parent' : 'child';
        }

        $user = User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'password'  => $validated['password'],
            'family_id' => $familyId,
            'role'      => $role,
        ]);



        Auth::login($user);

        return redirect()->route('dashboard.index')->with('status', 'Registrasi berhasil! Selamat datang.');
    }


    // forgot password
    public function showForgotPassword()
    {
        return view('auth.forgotPassword');
    }
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink(
            $request->only('email')
        );
        return $status === Password::RESET_LINK_SENT
            ? back()->with(['status' => __($status)])
            : back()->withErrors(['email' => __($status)]);
    }
    public function showResetPassword(string $token)
    {
        return view('auth.resetPassword', ['token' => $token]);
    }
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password berhasil direset. Silakan login dengan password baru Anda.')
            : back()->withErrors(['email' => [__($status)]]);
    }

    // logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', 'Anda telah berhasil logout.');
    }
}
