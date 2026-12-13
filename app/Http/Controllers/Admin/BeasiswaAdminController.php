<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Scholarships;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin melihat semua beasiswa dan hasil seleksinya. Read-only (docs/admin.md §2.2, §2.5).
 */
class BeasiswaAdminController extends Controller
{
    public const STATUSES = ['Aktif', 'Seleksi', 'Selesai', 'Draft', 'Ditangguhkan', 'Diarsipkan'];

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        $search = trim((string) $request->query('q'));

        $scholarships = Scholarships::with('penyalur.penyalurProfile')
            ->withCount('applications')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhereHas('penyalur.penyalurProfile', fn ($p) => $p->where('organization_name', 'like', "%{$search}%"));
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = Scholarships::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.beasiswa.index', compact('scholarships', 'counts', 'status', 'search'));
    }

    public function show(Scholarships $scholarship)
    {
        $scholarship->load([
            'penyalur.penyalurProfile',
            'takenDownBy',
            'criteria' => fn ($q) => $q->with('ranges')->orderByDesc('weight'),
            'documents' => fn ($q) => $q->orderBy('order'),
        ]);

        $applicationCounts = $scholarship->applications()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hasResults = $scholarship->applications()->whereNotNull('saw_rank')->exists();

        return view('admin.beasiswa.show', compact('scholarship', 'applicationCounts', 'hasResults'));
    }

    public function hasilSeleksi(Scholarships $scholarship)
    {
        $scholarship->load([
            'penyalur.penyalurProfile',
            'criteria' => fn ($q) => $q->orderByDesc('weight'),
        ]);

        $applications = $scholarship->applications()
            ->whereNotNull('saw_rank')
            ->with(['user', 'sawResults', 'smartResults'])
            ->orderBy('saw_rank')
            ->get();

        return view('admin.beasiswa.hasil-seleksi', compact('scholarship', 'applications'));
    }

    /**
     * Tangguhkan beasiswa dengan alasan (docs/admin.md §2.2). Penyalur dan semua pelamarnya diberi tahu.
     */
    public function tangguhkan(Request $request, Scholarships $scholarship)
    {
        $request->validate([
            'takedown_reason' => 'required|string|max:1000',
        ], [
            'takedown_reason.required' => 'Tulis alasannya. Penyalur dan pelamar bakal membaca alasan ini.',
            'takedown_reason.max' => 'Alasan maksimal 1.000 karakter.',
        ]);

        if ($scholarship->isSuspended()) {
            return redirect()->route('admin.beasiswa.show', $scholarship)
                ->with('info', 'Beasiswa ini sudah ditangguhkan sebelumnya, jadi tidak ada yang diubah.');
        }

        DB::transaction(function () use ($request, $scholarship) {
            $scholarship->load('penyalur')->takeDown($request->takedown_reason);
            Report::noteAction($request, "Admin menangguhkan beasiswa {$scholarship->name}.");
        });

        return redirect()->to(Report::returnUrl($request, route('admin.beasiswa.show', $scholarship)))
            ->with('success', 'Beasiswa ditangguhkan. Penyalur dan pelamarnya sudah diberi tahu.');
    }

    /**
     * Pulihkan beasiswa ke status sebelum ditangguhkan.
     */
    public function pulihkan(Request $request, Scholarships $scholarship)
    {
        $request->validate(['restore_note' => 'nullable|string|max:1000']);

        if (! $scholarship->isSuspended()) {
            return redirect()->route('admin.beasiswa.show', $scholarship)
                ->with('info', 'Beasiswa ini tidak sedang ditangguhkan, jadi tidak ada yang diubah.');
        }

        // Beasiswa yang ikut ditangguhkan karena akun penyalurnya di-suspend dipulihkan lewat aktivasi akun.
        if ($scholarship->taken_down_with_account && $scholarship->penyalur?->isSuspended()) {
            return redirect()->route('admin.beasiswa.show', $scholarship)
                ->with('error', 'Akun penyalurnya masih di-suspend. Aktifkan akunnya dulu, beasiswanya ikut dipulihkan.');
        }

        DB::transaction(function () use ($request, $scholarship) {
            $scholarship->load('penyalur')->restoreFromTakedown($request->restore_note);
            Report::noteAction($request, "Admin memulihkan beasiswa {$scholarship->name}.");
        });

        return redirect()->to(Report::returnUrl($request, route('admin.beasiswa.show', $scholarship)))
            ->with('success', 'Beasiswa dipulihkan. Penyalur dan pelamarnya sudah diberi tahu.');
    }
}
