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

        $dataUsers = User::where('email', $validate['email'])->first();
        if ($dataUsers && Hash::check($validate['password'], $dataUsers->password)) {
            if ($dataUsers->isSuspended()) {
                // Password sudah terbukti benar: buka akses ke form banding suspend (BandingAkunController).
                $request->session()->put(BandingAkunController::SESSION_KEY, $dataUsers->id);

                return back()->withErrors(['email' => EnsureUserActive::messageFor($dataUsers)])->onlyInput('email');
            }

            $request->session()->forget(BandingAkunController::SESSION_KEY);
            Auth::login($dataUsers);
            if (Auth::user()->role === 'penyalur') {
                return redirect()->route('penyalur.dashboard');
            }

            if (Auth::user()->role === 'penerima') {
                return redirect()->route('penerima.dashboard');
            }

            if (Auth::user()->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }
        }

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
        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'password'     => 'required|min:8',
            'role'         => 'required|in:penerima,penyalur',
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
        ]);

        // Buat user baru
        $user = User::create([
            'name'     => $request->nama_lengkap,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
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
        Auth::login($user);

        // Redirect ke halaman biodata sesuai role
        if ($request->role === 'penerima') {
            return redirect()->route('penerima.profile')->with('info', 'Akunmu udah jadi! Lengkapi biodata dulu biar bisa mulai melamar.');
        }

        return redirect()->route('penyalur.profile')->with('info', 'Akunmu udah jadi! Lengkapi profil lembagamu biar bisa diverifikasi admin.');
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->route('login');
    }
}
