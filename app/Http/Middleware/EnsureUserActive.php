<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\BandingAkunController;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengeluarkan user yang di-suspend dari sesi yang masih berjalan (docs/admin.md §4).
 * Pengecekan saat login ada di AuthController@authenticate.
 */
class EnsureUserActive
{
    /** Pesan untuk user yang di-suspend, dipakai juga di AuthController@authenticate. */
    public static function messageFor(User $user): string
    {
        $message = 'Akun ini lagi ditangguhkan admin Scholr, jadi belum bisa dipakai masuk.';

        return $user->suspended_reason ? "{$message} Alasannya: {$user->suspended_reason}" : $message;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            // User ini sudah terautentikasi sebelumnya, jadi boleh langsung mengajukan banding.
            $request->session()->put(BandingAkunController::SESSION_KEY, $user->id);

            return redirect()->route('login')->withErrors(['email' => self::messageFor($user)]);
        }

        return $next($request);
    }
}
