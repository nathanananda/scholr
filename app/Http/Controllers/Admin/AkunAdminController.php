<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Report;
use App\Models\User;
use App\Support\AdminNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Moderasi akun penyalur & penerima (docs/admin.md §2.3, keputusan §3.3: keduanya bisa di-suspend).
 * Akun admin tidak tampil dan tidak bisa di-suspend dari sini.
 */
class AkunAdminController extends Controller
{
    private const ROLES = ['penyalur', 'penerima'];

    private const STATUSES = ['active', 'suspended'];

    public function index(Request $request)
    {
        $role = in_array($request->query('role'), self::ROLES, true) ? $request->query('role') : null;
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        $search = trim((string) $request->query('q'));

        $users = User::with('penyalurProfile')
            ->whereIn('role', self::ROLES)
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('penyalurProfile', fn ($p) => $p->where('organization_name', 'like', "%{$search}%"));
            }))
            // Yang di-suspend tampil paling atas supaya mudah ditinjau ulang.
            ->orderByRaw("status = 'suspended' DESC")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $suspendedCount = User::whereIn('role', self::ROLES)->where('status', 'suspended')->count();

        return view('admin.akun.index', compact('users', 'role', 'status', 'search', 'suspendedCount'));
    }

    public function show(User $user)
    {
        $this->ensureManageable($user);

        $user->load(['penyalurProfile', 'suspendedBy']);

        $scholarships = $user->role === 'penyalur'
            ? $user->scholarships()->withCount('applications')->latest()->get()
            : collect();

        $applications = $user->role === 'penerima'
            ? $user->applications()->with('scholarship')->latest()->get()
            : collect();

        $logs = AdminActivityLog::with('admin')
            ->where('subject_type', 'akun')
            ->where('subject_id', $user->id)
            ->latest('created_at')
            ->take(10)
            ->get();

        return view('admin.akun.show', compact('user', 'scholarships', 'applications', 'logs'));
    }

    public function suspend(Request $request, User $user)
    {
        $this->ensureManageable($user);

        $request->validate([
            'suspended_reason' => 'required|string|max:1000',
        ], [
            'suspended_reason.required' => 'Tulis alasannya. Pemilik akun bakal membaca alasan ini.',
            'suspended_reason.max' => 'Alasan maksimal 1.000 karakter.',
        ]);

        if ($user->isSuspended()) {
            return redirect()->route('admin.akun.show', $user)
                ->with('info', 'Akun ini sudah di-suspend sebelumnya, jadi tidak ada yang diubah.');
        }

        $reason = $request->suspended_reason;

        $takenDown = DB::transaction(function () use ($request, $user, $reason) {
            $user->update([
                'status' => 'suspended',
                'suspended_reason' => $reason,
                'suspended_at' => now(),
                'suspended_by' => Auth::id(),
            ]);

            // Penyalur: beasiswa yang sedang buka atau diseleksi ikut ditangguhkan, pelamarnya diberi tahu.
            $scholarships = $user->role === 'penyalur'
                ? $user->scholarships()->whereIn('status', ['Aktif', 'Seleksi'])->get()
                : collect();

            foreach ($scholarships as $scholarship) {
                $scholarship->setRelation('penyalur', $user)
                    ->takeDown("Akun penyalurnya ditangguhkan admin Scholr. {$reason}", withAccount: true);
            }

            AdminActivityLog::record('akun.suspend', 'akun', $user->id, $this->label($user), $reason, [
                'role' => $user->role,
                'beasiswa_ditangguhkan' => $scholarships->pluck('id')->all(),
            ]);

            AdminNotice::send(
                $user,
                'account_suspended',
                'Akunmu ditangguhkan',
                'Admin Scholr menangguhkan akunmu, jadi untuk sementara kamu belum bisa masuk.'
                    .($scholarships->isNotEmpty() ? ' Beasiswa yang sedang buka atau diseleksi ikut ditangguhkan.' : ''),
                reason: $reason,
            );

            Report::noteAction($request, 'Admin men-suspend akun yang dilaporkan.');

            return $scholarships->count();
        });

        return redirect()->to(Report::returnUrl($request, route('admin.akun.show', $user)))->with('success',
            'Akun di-suspend. Pemiliknya sudah diberi tahu'
            .($takenDown ? " dan {$takenDown} beasiswanya ikut ditangguhkan." : '.'));
    }

    public function aktifkan(Request $request, User $user)
    {
        $this->ensureManageable($user);

        $request->validate(['activation_note' => 'nullable|string|max:1000']);

        if (! $user->isSuspended()) {
            return redirect()->route('admin.akun.show', $user)
                ->with('info', 'Akun ini sudah aktif, jadi tidak ada yang diubah.');
        }

        $note = $request->activation_note;

        $restored = DB::transaction(function () use ($request, $user, $note) {
            $user->update([
                'status' => 'active',
                'suspended_reason' => null,
                'suspended_at' => null,
                'suspended_by' => null,
            ]);

            // Hanya beasiswa yang ditangguhkan karena suspend akun. Yang ditangguhkan terpisah tetap ditangguhkan.
            $scholarships = $user->role === 'penyalur'
                ? $user->scholarships()->where('status', 'Ditangguhkan')->where('taken_down_with_account', true)->get()
                : collect();

            foreach ($scholarships as $scholarship) {
                $scholarship->setRelation('penyalur', $user)->restoreFromTakedown($note, withAccount: true);
            }

            AdminActivityLog::record('akun.aktifkan', 'akun', $user->id, $this->label($user), $note, [
                'role' => $user->role,
                'beasiswa_dipulihkan' => $scholarships->pluck('id')->all(),
            ]);

            AdminNotice::send(
                $user,
                'account_activated',
                'Akunmu sudah aktif lagi',
                'Admin Scholr sudah mengaktifkan akunmu lagi, jadi kamu bisa masuk seperti biasa.'
                    .($scholarships->isNotEmpty() ? ' Beasiswamu yang ikut ditangguhkan juga sudah dipulihkan.' : ''),
                reason: $note,
                actionUrl: route('login'),
                actionLabel: 'Masuk ke Scholr',
            );

            Report::noteAction($request, 'Admin mengaktifkan akun ini lagi.');

            return $scholarships->count();
        });

        return redirect()->to(Report::returnUrl($request, route('admin.akun.show', $user)))->with('success',
            'Akun aktif lagi. Pemiliknya sudah diberi tahu'
            .($restored ? " dan {$restored} beasiswanya dipulihkan." : '.'));
    }

    /**
     * Tandai penyalur "wajib review": setiap beasiswa barunya harus disetujui admin sebelum tayang,
     * walau mode moderasi platform "setelah tayang" (docs/admin.md §2.2).
     */
    public function wajibReview(Request $request, User $user)
    {
        $this->ensureManageable($user);
        abort_unless($user->role === 'penyalur' && $user->penyalurProfile, 404);

        $request->validate(['requires_review' => 'required|boolean']);
        $on = $request->boolean('requires_review');

        DB::transaction(function () use ($user, $on) {
            $user->penyalurProfile->update(['requires_review' => $on]);
            AdminActivityLog::record('akun.wajib_review', 'akun', $user->id, $this->label($user), null, ['wajib_review' => $on]);
        });

        return redirect()->route('admin.akun.show', $user)->with('success', $on
            ? 'Beasiswa baru dari penyalur ini sekarang harus kamu setujui dulu sebelum tayang.'
            : 'Penyalur ini tidak lagi wajib review, kecuali mode moderasi platform "sebelum tayang".');
    }

    /** Admin hanya mengelola akun penyalur & penerima, dan tidak bisa mengelola dirinya sendiri. */
    private function ensureManageable(User $user): void
    {
        abort_unless(in_array($user->role, self::ROLES, true) && $user->id !== Auth::id(), 404);
    }

    private function label(User $user): string
    {
        $org = $user->role === 'penyalur' ? $user->penyalurProfile?->organization_name : null;

        return $org ? "{$org} ({$user->name})" : $user->name;
    }
}
