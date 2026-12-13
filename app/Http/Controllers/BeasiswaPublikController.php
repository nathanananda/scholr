<?php

namespace App\Http\Controllers;

use App\Models\Scholarships;
use Illuminate\Http\Request;

/**
 * Daftar & detail beasiswa tanpa login (docs/penerima.md §4.3), supaya bisa dibagikan
 * dan ditemukan lewat mesin pencari. Tombol "Lamar" mengarah ke login/daftar.
 */
class BeasiswaPublikController extends Controller
{
    public function index(Request $request)
    {
        $scholarships = Scholarships::browse($request->only('q', 'jenjang', 'kategori', 'open', 'sort'))
            ->paginate(12)->withQueryString();

        return view('beasiswa.index', compact('scholarships'));
    }

    public function show(Scholarships $scholarship)
    {
        abort_unless($scholarship->status === 'Aktif', 404);

        // Penerima yang sudah login langsung diarahkan ke halaman yang bisa dipakai melamar
        if (auth()->user()?->role === 'penerima') {
            return redirect()->route('penerima.beasiswa.show', $scholarship->id);
        }

        // Setelah masuk/daftar, pelamar kembali ke beasiswa ini
        if (! auth()->check()) {
            session()->put('url.intended', route('penerima.beasiswa.show', $scholarship->id));
        }

        $scholarship->load(['penyalur.penyalurProfile', 'criteria.ranges', 'criteria.proofDocument', 'documents', 'faqs' => fn ($q) => $q->orderBy('order')]);

        return view('beasiswa.show', compact('scholarship'));
    }
}
