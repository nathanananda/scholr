<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

/** Verifikasi email (docs/penerima.md §4.1). Penerima wajib terverifikasi sebelum melamar. */
class EmailVerificationController extends Controller
{
    public function notice(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('penerima.dashboard'));
        }

        return view('auth.verifikasi-email');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->intended(route('penerima.dashboard'))->with('success', 'Email kamu sudah terverifikasi. Sekarang kamu bisa melamar beasiswa.');
    }

    public function send(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return back()->with('info', 'Email kamu sudah terverifikasi.');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Link verifikasi baru sudah dikirim ke '.$request->user()->email.'.');
    }
}
