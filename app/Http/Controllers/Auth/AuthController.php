<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureUserActive;
use App\Models\PenerimaProfile;
use App\Models\PenyalurProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function login()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $validate = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email-nya diisi dulu ya.',
            'email.email'       => 'Format email-nya belum pas. Contoh: nama@email.com',
            'password.required' => 'Password-nya diisi dulu ya.',
        ]);

        // Maksimal 5 percobaan gagal per email + IP dalam 1 menit (cegah brute force)
        $throttleKey = 'login:'.strtolower($validate['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
            ])->onlyInput('email');
        }

        $dataUsers = User::where('email', $validate['email'])->first();
        if ($dataUsers && Hash::check($validate['password'], $dataUsers->password)) {
            RateLimiter::clear($throttleKey);

            if ($dataUsers->isSuspended()) {
                // Password sudah terbukti benar: buka akses ke form banding suspend (BandingAkunController).
                $request->session()->put(BandingAkunController::SESSION_KEY, $dataUsers->id);

                return back()->withErrors(['email' => EnsureUserActive::messageFor($dataUsers)])->onlyInput('email');
            }

            $request->session()->forget(BandingAkunController::SESSION_KEY);
            Auth::login($dataUsers);
            $request->session()->regenerate();
            if (Auth::user()->role === 'penyalur') {
                return redirect()->route('penyalur.dashboard');
            }

            if (Auth::user()->role === 'penerima') {
                // Kembali ke halaman yang tadi dibuka, mis. detail beasiswa publik
                return redirect()->intended(route('penerima.dashboard'));
            }

            if (Auth::user()->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Email atau password-nya belum cocok. Coba cek lagi.',
        ])->onlyInput('email');
    }

    public function register()
    {
        return view('auth.register');
    }

    public function storeRegister(Request $request)
    {
        // Maksimal 5 pendaftaran per IP dalam 10 menit (cegah spam akun)
        $throttleKey = 'register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'email' => 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam '.ceil(RateLimiter::availableIn($throttleKey) / 60).' menit.',
            ])->withInput($request->except('password', 'password_confirmation'));
        }

        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'password'     => 'required|min:8',
            'role'         => 'required|in:penerima,penyalur',
            'consent'      => 'accepted',
        ], [
            'nama_lengkap.required' => 'Nama lengkapnya diisi dulu ya.',
            'nama_lengkap.max'      => 'Namanya kepanjangan, maksimal 255 karakter.',
            'email.required'        => 'Email-nya diisi dulu ya.',
            'email.email'           => 'Format email-nya belum pas. Contoh: nama@email.com',
            'email.unique'          => 'Email ini udah terdaftar. Coba masuk aja.',
            'password.required'     => 'Password-nya diisi dulu ya.',
            'password.min'          => 'Password minimal 8 karakter.',
            'role.required'         => 'Pilih dulu kamu daftar sebagai apa.',
            'role.in'               => 'Pilih salah satu: cari beasiswa atau menyalurkan beasiswa.',
            'consent.accepted'      => 'Centang dulu persetujuan Syarat & Ketentuan dan Kebijakan Privasi.',
        ]);

        // Buat user baru
        $user = User::create([
            'name'     => $request->nama_lengkap,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
            'consented_at' => now(),
        ]);

        // Buat profil kosong sesuai role agar record sudah ada di DB
        if ($request->role === 'penerima') {
            PenerimaProfile::create(['user_id' => $user->id]);
        } else {
            PenyalurProfile::create([
                'user_id'             => $user->id,
                'verification_status' => 'pending',
            ]);
        }

        // Login otomatis setelah register
        RateLimiter::hit($throttleKey, 600);
        Auth::login($user);
        $request->session()->regenerate();

        // Penerima wajib verifikasi email sebelum melamar (docs/penerima.md §4.1)
        if ($user->role === 'penerima') {
            $user->sendEmailVerificationNotification();
        }

        // Redirect ke halaman biodata sesuai role
        if ($request->role === 'penerima') {
            return redirect()->route('penerima.profile')->with('info', 'Akunmu udah jadi! Cek email untuk verifikasi, lalu lengkapi biodata biar bisa mulai melamar.');
        }

        return redirect()->route('penyalur.profile')->with('info', 'Akunmu udah jadi! Lengkapi profil lembagamu biar bisa diverifikasi admin.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
