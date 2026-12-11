<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\PenyalurProfile;
use App\Models\Scholarships;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Pengaturan platform: mode moderasi beasiswa (docs/admin.md §2.2, keputusan §3.1).
 */
class PengaturanAdminController extends Controller
{
    public function index()
    {
        return view('admin.pengaturan.index', [
            'mode' => Setting::moderationMode(),
            'requiresReviewCount' => PenyalurProfile::where('requires_review', true)->count(),
            'waitingCount' => Scholarships::where('review_status', 'menunggu')->count(),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate(['moderation_mode' => ['required', Rule::in(array_keys(Setting::MODERATION_MODES))]]);

        $mode = $request->moderation_mode;

        if ($mode === Setting::moderationMode()) {
            return redirect()->route('admin.pengaturan.index')->with('info', 'Mode moderasi tidak berubah.');
        }

        DB::transaction(function () use ($mode) {
            Setting::put(Setting::MODERATION_MODE, $mode);
            AdminActivityLog::record('pengaturan.moderasi', 'pengaturan', 0, 'Mode moderasi beasiswa', null, ['mode' => $mode]);
        });

        return redirect()->route('admin.pengaturan.index')->with('success', $mode === 'sebelum_tayang'
            ? 'Mode moderasi diubah ke "Sebelum tayang". Beasiswa baru dari semua penyalur masuk antrian review dulu.'
            : 'Mode moderasi diubah ke "Setelah tayang". Beasiswa langsung tayang, kecuali dari penyalur yang ditandai wajib review.');
    }
}
