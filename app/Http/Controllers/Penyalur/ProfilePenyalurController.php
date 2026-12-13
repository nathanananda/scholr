<?php

namespace App\Http\Controllers\Penyalur;

use App\Http\Controllers\Controller;
use App\Models\PenyalurProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfilePenyalurController extends Controller
{
    public function show()
    {
        return view('penyalur.profile.index');
    }

    public function idCard()
    {
        $profile = Auth::user()->penyalurProfile;
        abort_unless($profile, 404);

        return $profile->idCardResponse();
    }

    public function update(Request $request)
    {
        $request->validate([
            'organization_name' => 'required|string|max:255',
            'organization_type' => 'required|in:perusahaan,yayasan,pemerintah,perguruan_tinggi,lainnya',
            'phone'             => 'required|string|max:20',
            'address'           => 'required|string',
            'pic_name'          => 'required|string|max:255',
            'pic_phone'         => 'required|string|max:20',
            'npwp'              => 'nullable|string|max:30',
            'website'           => 'nullable|url|max:255',
            'logo'              => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'pic_id_card'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'name'              => 'required|string|max:255',
        ], [
            'organization_name.required' => 'Nama organisasi wajib diisi.',
            'organization_type.required' => 'Tipe organisasi wajib dipilih.',
            'phone.required'             => 'Nomor telepon wajib diisi.',
            'address.required'           => 'Alamat wajib diisi.',
            'pic_name.required'          => 'Nama PIC wajib diisi.',
            'pic_phone.required'         => 'Nomor HP PIC wajib diisi.',
            'website.url'                => 'Format website tidak valid.',
            'logo.image'                 => 'Logo harus berupa gambar.',
            'logo.max'                   => 'Ukuran logo maksimal 2MB.',
        ]);

        $user    = Auth::user();
        $profile = $user->penyalurProfile;

        // Update nama user
        $user->update(['name' => $request->name]);

        $data = $request->only([
            'organization_name',
            'organization_type',
            'phone',
            'address',
            'pic_name',
            'pic_phone',
            'npwp',
            'website',
        ]);

        // Upload logo
        if ($request->hasFile('logo')) {
            if ($profile?->logo_path) {
                Storage::disk('public')->delete($profile->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('penyalur/logo', 'public');
        }

        // Upload KTP PIC
        if ($request->hasFile('pic_id_card')) {
            $profile?->deleteIdCardFile();
            $data['pic_id_card_path'] = $request->file('pic_id_card')->store('penyalur/ktp', 'local');
        }

        // Jika sebelumnya rejected, reset ke pending agar admin review ulang
        if ($profile?->verification_status === 'rejected') {
            $data['verification_status'] = 'pending';
            $data['verification_note']   = null;
        }

        // Penyalur terverifikasi yang mengubah data penting wajib dicek ulang admin (docs/admin.md §2.1).
        // Selama pending, middleware penyalur.verified mengunci fitur beasiswa (keputusan pemilik project).
        $needsReverification = $profile?->verification_status === 'verified'
            && collect(PenyalurProfile::SENSITIVE_FIELDS)
                ->contains(fn ($field) => array_key_exists($field, $data) && (string) $data[$field] !== (string) $profile->{$field});

        if ($needsReverification) {
            $data['verification_status']    = 'pending';
            $data['verification_note']      = null;
            $data['verification_checklist'] = null;
            $data['verified_at']            = null;
        }

        $profile->update($data);

        if ($needsReverification) {
            return back()->with('info', 'Profil tersimpan. Karena data penting lembaga berubah, admin perlu memverifikasi ulang. Sampai selesai dicek, fitur beasiswa dikunci dulu.');
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
