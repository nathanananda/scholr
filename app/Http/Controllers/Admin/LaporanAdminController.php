<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LaporanController;
use App\Models\AdminActivityLog;
use App\Models\Application;
use App\Models\PenyalurProfile;
use App\Models\Report;
use App\Support\AdminNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Pusat laporan, kritik & saran, dan banding (docs/admin.md §2.4).
 */
class LaporanAdminController extends Controller
{
    /** Filter jenis di halaman daftar. */
    public const TYPES = [
        'laporan' => 'Laporan',
        'banding' => 'Banding',
        'masukan' => 'Kritik & saran',
    ];

    public function index(Request $request)
    {
        $status = $request->query('status', 'terbuka');
        $status = $status === 'semua' || $status === 'terbuka' || array_key_exists($status, Report::STATUSES) ? $status : 'terbuka';
        $type = array_key_exists((string) $request->query('jenis'), self::TYPES) ? $request->query('jenis') : null;
        $search = trim((string) $request->query('q'));

        $reports = Report::with(['reporter', 'latestMessage'])
            ->when($status === 'terbuka', fn ($q) => $q->whereIn('status', ['baru', 'diproses']))
            ->when(array_key_exists($status, Report::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($type === 'laporan', fn ($q) => $q->where('is_appeal', false)->where('category', '!=', 'kritik_saran'))
            ->when($type === 'banding', fn ($q) => $q->where('is_appeal', true))
            ->when($type === 'masukan', fn ($q) => $q->where('category', 'kritik_saran'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('subject_label', 'like', "%{$search}%")
                ->orWhere('id', (int) preg_replace('/\D/', '', $search))
                ->orWhereHas('reporter', fn ($q) => $q->where('name', 'like', "%{$search}%"))))
            // Yang mendesak dan yang paling lama menunggu di atas.
            ->orderByRaw("CASE status WHEN 'baru' THEN 0 WHEN 'diproses' THEN 1 ELSE 2 END")
            ->orderByDesc('is_urgent')
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        $openCount = Report::whereIn('status', ['baru', 'diproses'])->count();

        return view('admin.laporan.index', compact('reports', 'status', 'type', 'search', 'openCount'));
    }

    public function show(Report $report)
    {
        $report->load(['reporter', 'handler', 'messages.user', 'parent', 'children']);

        $scholarship = $report->relatedScholarship();
        $suspendable = $report->suspendableUser();
        $application = $report->subject_type === 'lamaran' ? Application::with('user', 'scholarship')->find($report->subject_id) : null;
        $profile = $report->subject_type === 'penyalur' ? PenyalurProfile::find($report->subject_id) : null;
        $appealUser = $report->category === 'banding_suspend' ? $report->reporter : null;

        return view('admin.laporan.show', compact('report', 'scholarship', 'suspendable', 'application', 'profile', 'appealUser'));
    }

    /** Balasan admin. Pelapor dapat notifikasi in-app + email (lewat queue). */
    public function reply(Request $request, Report $report)
    {
        $request->validate([
            'body' => 'required|string|max:3000',
            'attachment' => LaporanController::ATTACHMENT_RULE,
        ], [
            'body.required' => 'Tulis balasanmu dulu.',
            'body.max' => 'Balasan maksimal 3.000 karakter.',
            'attachment.mimes' => 'Lampiran harus JPG, PNG, atau PDF.',
            'attachment.max' => 'Lampiran maksimal 5 MB.',
        ]);

        if (! $report->isOpen()) {
            return redirect()->route('admin.laporan.show', $report)
                ->with('error', 'Laporan ini sudah ditutup. Buka lagi statusnya kalau masih perlu dibalas.');
        }

        DB::transaction(function () use ($request, $report) {
            LaporanController::addMessage($report, $request, $request->body, isAdmin: true);
            $report->update([
                'status' => $report->status === 'baru' ? 'diproses' : $report->status,
                'handled_by' => $report->handled_by ?? Auth::id(),
            ]);
            $this->notifyReporter($report, 'Admin membalas laporanmu', "Ada balasan baru untuk {$report->code()} ({$report->categoryLabel()}).", $request->body);
        });

        return redirect()->route('admin.laporan.show', $report)->with('success', 'Balasan terkirim. Pelapor sudah diberi tahu.');
    }

    /** Ubah status: diproses, selesai, ditolak (catatan wajib untuk menutup), atau buka lagi. */
    public function status(Request $request, Report $report)
    {
        $request->validate([
            'status' => ['required', Rule::in(array_keys(Report::STATUSES))],
            'resolution_note' => [Rule::requiredIf(in_array($request->status, ['selesai', 'ditolak'], true)), 'nullable', 'string', 'max:1000'],
        ], [
            'resolution_note.required' => 'Tulis catatannya. Pelapor bakal membaca catatan ini.',
            'resolution_note.max' => 'Catatan maksimal 1.000 karakter.',
        ]);

        $new = $request->status;
        $closing = in_array($new, ['selesai', 'ditolak'], true);

        DB::transaction(function () use ($report, $new, $closing, $request) {
            $report->update([
                'status' => $new,
                'handled_by' => $report->handled_by ?? Auth::id(),
                'resolution_note' => $closing ? $request->resolution_note : null,
                'resolved_at' => $closing ? now() : null,
            ]);

            $report->messages()->create([
                'user_id' => Auth::id(),
                'is_admin' => true,
                'is_system' => true,
                'body' => 'Status diubah ke '.Report::STATUSES[$new][0].'.',
            ]);

            AdminActivityLog::record('laporan.status', 'laporan', $report->id, "{$report->code()} {$report->categoryLabel()}", $request->resolution_note, ['status' => $new]);

            if ($closing) {
                $this->notifyReporter($report,
                    $new === 'selesai' ? 'Laporanmu sudah selesai' : 'Laporanmu ditutup',
                    "Admin menutup {$report->code()} ({$report->categoryLabel()}).",
                    $request->resolution_note);
            }
        });

        return redirect()->route('admin.laporan.show', $report)->with('success', match ($new) {
            'selesai' => 'Laporan ditandai selesai. Pelapor sudah diberi tahu.',
            'ditolak' => 'Laporan ditolak. Pelapor sudah diberi tahu alasannya.',
            'diproses' => 'Laporan ditandai sedang diproses.',
            default => 'Status laporan diperbarui.',
        });
    }

    /** Banding verifikasi diterima: profil kembali ke pending supaya bisa dicek ulang dengan checklist. */
    public function bukaVerifikasi(Request $request, Report $report)
    {
        abort_unless($report->category === 'banding_verifikasi', 404);
        $profile = PenyalurProfile::with('user')->findOrFail($report->subject_id);

        if ($profile->verification_status !== 'rejected') {
            return redirect()->route('admin.laporan.show', $report)
                ->with('info', 'Verifikasi lembaga ini sudah tidak berstatus ditolak, jadi tidak ada yang diubah.');
        }

        DB::transaction(function () use ($request, $report, $profile) {
            $profile->update(['verification_status' => 'pending', 'verification_checklist' => null]);
            AdminActivityLog::record('verifikasi.buka_ulang', 'penyalur', $profile->id, $profile->organization_name ?? $profile->user?->name ?? 'Penyalur', null, ['laporan' => $report->id]);
            Report::noteAction($request->merge(['report_id' => $report->id]), 'Admin membuka ulang verifikasi lembaga ini.');
        });

        return redirect()->route('admin.verifikasi-penyalur.show', $profile->id)
            ->with('success', 'Verifikasi dibuka ulang. Cek lagi datanya lalu putuskan dengan checklist.');
    }

    /**
     * Laporan "dana belum masuk" (#16): buka thread terpisah ke penyalur.
     * Penyalur tidak bisa membaca thread pelapor, dan pelapor tidak membaca balasan penyalur.
     */
    public function konfirmasiDana(Request $request, Report $report)
    {
        abort_unless($report->category === 'dana_belum_masuk', 404);

        // Nama field beda dengan form balasan, supaya error-nya tidak tercampur di halaman yang sama.
        $request->validate(['request_message' => 'required|string|max:3000'], [
            'request_message.required' => 'Tulis pesan untuk penyalur.',
            'request_message.max' => 'Pesan maksimal 3.000 karakter.',
        ]);
        $message = $request->input('request_message');

        $application = Application::with('user', 'scholarship.penyalur')->findOrFail($report->subject_id);
        $penyalur = $application->scholarship?->penyalur;
        abort_unless($penyalur, 404);

        $child = DB::transaction(function () use ($request, $report, $application, $penyalur, $message) {
            $child = Report::create([
                'reporter_id' => $penyalur->id,
                'parent_id' => $report->id,
                'category' => 'konfirmasi_dana',
                'subject_type' => 'lamaran',
                'subject_id' => $application->id,
                'subject_label' => ($application->user?->name ?? 'Penerima').' · '.$application->scholarship->name,
                'description' => $message,
                'status' => 'diproses',
                'handled_by' => Auth::id(),
            ]);
            LaporanController::addMessage($child, $request, $message, isAdmin: true);

            Report::noteAction($request->merge(['report_id' => $report->id]), 'Admin meminta konfirmasi pencairan ke penyalur.');
            AdminActivityLog::record('laporan.konfirmasi_dana', 'laporan', $report->id, "{$report->code()} {$report->subject_label}", null, ['thread_penyalur' => $child->id]);

            AdminNotice::send($penyalur, 'report_request', 'Admin Scholr meminta konfirmasi pencairan dana',
                "Penerima {$application->user?->name} di {$application->scholarship->name} melaporkan dananya belum masuk. Balas dengan status pencairannya.",
                actionUrl: route('laporan.show', $child), actionLabel: 'Balas permintaan admin');

            return $child;
        });

        return redirect()->route('admin.laporan.show', $child)->with('success', 'Permintaan konfirmasi terkirim ke penyalur. Balasannya muncul di thread ini.');
    }

    private function notifyReporter(Report $report, string $title, string $body, ?string $reason): void
    {
        if (! $report->reporter) {
            return;
        }

        // Pemilik akun yang di-suspend tidak bisa masuk: arahkan ke halaman banding lewat login.
        $url = $report->category === 'banding_suspend' ? route('login') : route('laporan.show', $report);

        AdminNotice::send($report->reporter, 'report_update', $title, $body,
            reason: $reason, actionUrl: $url,
            actionLabel: $report->category === 'banding_suspend' ? 'Masuk untuk melihat banding' : 'Buka laporan');
    }
}
