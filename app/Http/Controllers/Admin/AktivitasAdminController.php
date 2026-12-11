<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Riwayat tindakan admin (docs/admin.md §2.6). Read-only.
 */
class AktivitasAdminController extends Controller
{
    public function index(Request $request)
    {
        $action = array_key_exists((string) $request->query('aksi'), AdminActivityLog::ACTIONS) ? $request->query('aksi') : null;
        $adminId = $request->integer('admin') ?: null;
        $search = trim((string) $request->query('q'));

        $logs = AdminActivityLog::with('admin')
            ->when($action, fn ($q) => $q->where('action', $action))
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->when($search !== '', fn ($q) => $q->where('subject_label', 'like', "%{$search}%"))
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $admins = User::where('role', 'admin')->orderBy('name')->pluck('name', 'id');

        return view('admin.aktivitas.index', compact('logs', 'action', 'adminId', 'search', 'admins'));
    }
}
