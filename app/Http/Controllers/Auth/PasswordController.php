<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Lupa password, atur ulang password lewat link email, dan ganti password dari akun (docs/penerima.md §4.1).
 * Memakai password broker bawaan Laravel (tabel password_reset_tokens).
 */
class PasswordController extends Controller
{
    public function request()
    {
        return view('auth.lupa-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => 'required|email'], [
            'email.required' => 'Email-nya diisi dulu ya.',
            'email.email' => 'Format email-nya belum pas. Contoh: nama@email.com',
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Link baru saja dikirim. Tunggu sebentar sebelum minta lagi.'])->onlyInput('email');
        }

        // Pesan sama untuk email terdaftar maupun tidak, supaya daftar email user tidak bisa ditebak.
        return back()->with('success', 'Kalau email itu terdaftar, link untuk mengatur ulang password sudah kami kirim. Cek kotak masuk dan folder spam.');
    }

    public function reset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required' => 'Password baru diisi dulu ya.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password belum sama.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Link atur ulang password sudah tidak berlaku. Minta link baru, ya.'])->onlyInput('email');
        }

        return redirect()->route('login')->with('success', 'Password sudah diganti. Masuk pakai password barumu.');
    }

    /** Ganti password dari halaman akun. Session lain di perangkat lain ikut keluar. */
    public function change(Request $request)
    {
        $request->validateWithBag('password', [
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ], [
            'current_password.required' => 'Password sekarang diisi dulu ya.',
            'current_password.current_password' => 'Password sekarang salah.',
            'password.required' => 'Password baru diisi dulu ya.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru belum sama.',
            'password.different' => 'Password baru harus beda dengan yang sekarang.',
        ]);

        $request->user()->update(['password' => $request->password]);
        auth()->logoutOtherDevices($request->password);

        return back()->with('success', 'Password sudah diganti.');
    }
}
