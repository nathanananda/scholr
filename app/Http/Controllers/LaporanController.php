<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Laporan, kritik & saran, dan banding dari penerima & penyalur (docs/admin.md §2.4).
 * Wajib login (keputusan §3.5). Penyalur yang belum terverifikasi tetap bisa masuk ke sini untuk banding.
 */
class LaporanController extends Controller
{
    /** Batas lampiran: gambar atau PDF, 5 MB. */
    public const ATTACHMENT_RULE = 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120';

    public function index()
    {
        $reports = Auth::user()->reports()->latest()->paginate(15);

        return view('laporan.index', compact('reports'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $categories = Report::categoriesFor($user->role);
        $category = array_key_exists((string) $request->query('kategori'), $categories) ? $request->query('kategori') : null;
        $subjects = $category ? Report::subjectOptions($user, $category) : collect();

        return view('laporan.create', [
            'categories' => $categories,
            'category' => $category,
            'subjects' => $subjects,
            'selectedSubject' => $request->query('objek'),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $categories = Report::categoriesFor($user->role);

        $request->validate(['category' => ['required', Rule::in(array_keys($categories))]]);
        $category = $request->category;
        $needsSubject = $categories[$category]['subject'] !== null;
        $subjects = Report::subjectOptions($user, $category);

        $request->validate([
            'subject_id' => $needsSubject ? ['required', Rule::in($subjects->keys()->all())] : 'prohibited',
            'description' => 'required|string|min:20|max:3000',
            'attachment' => self::ATTACHMENT_RULE,
        ], [
            'subject_id.required' => 'Pilih dulu yang mau kamu laporkan.',
            'subject_id.in' => 'Pilihan ini tidak bisa kamu laporkan.',
            'description.required' => 'Ceritakan apa yang terjadi.',
            'description.min' => 'Ceritakan sedikit lebih lengkap, minimal 20 karakter, supaya admin bisa menindaklanjuti.',
            'description.max' => 'Cerita maksimal 3.000 karakter. Detail lain bisa kamu kirim sebagai balasan.',
            'attachment.mimes' => 'Lampiran harus JPG, PNG, atau PDF.',
            'attachment.max' => 'Lampiran maksimal 5 MB.',
        ]);

        $subjectType = Report::subjectType($category);
        $subjectId = $needsSubject ? (int) $request->subject_id : null;

        // Satu laporan terbuka per kategori & objek, supaya admin tidak menerima duplikat.
        // Kritik & saran (tanpa objek) boleh dikirim berkali-kali.
        $existing = $needsSubject
            ? $user->reports()
                ->where('category', $category)
                ->where('subject_type', $subjectType)->where('subject_id', $subjectId)
                ->whereIn('status', ['baru', 'diproses'])
                ->first()
            : null;

        if ($existing) {
            return redirect()->route('laporan.show', $existing)
                ->with('info', 'Kamu sudah punya laporan yang masih diproses untuk ini. Tambahkan detailnya sebagai balasan di sini.');
        }

        $report = DB::transaction(function () use ($request, $user, $category, $categories, $subjectType, $subjectId, $subjects) {
            $report = Report::create([
                'reporter_id' => $user->id,
                'category' => $category,
                'is_appeal' => $categories[$category]['appeal'],
                'is_urgent' => $categories[$category]['urgent'],
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'subject_label' => $subjectId ? $subjects[$subjectId] : null,
                'description' => $request->description,
            ]);

            $this->addMessage($report, $request, $request->description);

            return $report;
        });

        return redirect()->route('laporan.show', $report)->with('success', $report->is_appeal
            ? "Banding {$report->code()} terkirim. Admin bakal meninjaunya dan membalas di sini."
            : "Laporan {$report->code()} terkirim. Admin bakal membalas di sini, dan kamu dapat notifikasi setiap ada balasan.");
    }

    public function show(Report $report)
    {
        $this->ensureOwner($report);
        $report->load('messages.user');

        return view('laporan.show', compact('report'));
    }

    public function reply(Request $request, Report $report)
    {
        $this->ensureOwner($report);

        if (! $report->isOpen()) {
            return redirect()->route('laporan.show', $report)
                ->with('error', 'Laporan ini sudah ditutup. Kalau masalahnya muncul lagi, kirim laporan baru.');
        }

        $request->validate([
            'body' => 'required|string|max:3000',
            'attachment' => self::ATTACHMENT_RULE,
        ], [
            'body.required' => 'Tulis balasanmu dulu.',
            'body.max' => 'Balasan maksimal 3.000 karakter.',
            'attachment.mimes' => 'Lampiran harus JPG, PNG, atau PDF.',
            'attachment.max' => 'Lampiran maksimal 5 MB.',
        ]);

        $this->addMessage($report, $request, $request->body);
        $report->touch();

        return redirect()->route('laporan.show', $report)->with('success', 'Balasan terkirim.');
    }

    /** Unduh lampiran: hanya pelapor laporan tersebut atau admin. */
    public function attachment(ReportMessage $message)
    {
        $user = Auth::user();
        abort_unless($message->attachment_path, 404);
        abort_unless($user->role === 'admin' || $message->report?->reporter_id === $user->id, 404);
        abort_unless(Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name);
    }

    /** Simpan pesan pelapor beserta lampirannya (disk local, privat). Dipakai juga oleh banding akun. */
    public static function addMessage(Report $report, Request $request, string $body, bool $isAdmin = false): ReportMessage
    {
        $file = $request->file('attachment');

        return $report->messages()->create([
            'user_id' => $report->reporter_id && ! $isAdmin ? $report->reporter_id : Auth::id(),
            'is_admin' => $isAdmin,
            'body' => $body,
            'attachment_path' => $file?->store("reports/{$report->id}", 'local'),
            'attachment_name' => $file?->getClientOriginalName(),
        ]);
    }

    /** Pihak lain (termasuk yang dilaporkan) tidak pernah bisa membuka laporan, jadi identitas pelapor aman. */
    private function ensureOwner(Report $report): void
    {
        abort_unless($report->reporter_id === Auth::id(), 404);
    }
}
