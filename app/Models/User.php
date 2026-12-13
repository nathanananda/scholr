<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'suspended_reason',
        'suspended_at',
        'suspended_by',
        'consented_at',
        'deleted_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'consented_at' => 'datetime',
            'deleted_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function penerimaProfile()
    {
        return $this->hasOne(PenerimaProfile::class, 'user_id');
    }

    public function penyalurProfile()
    {
        return $this->hasOne(PenyalurProfile::class, 'user_id');
    }

    public function scholarships()
    {
        return $this->hasMany(Scholarships::class, 'penyalur_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'user_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function suspendedBy()
    {
        return $this->belongsTo(User::class, 'suspended_by');
    }

    /**
     * Hapus akun penerima dengan anonimisasi (docs/penerima.md §4.1). Baris user tetap ada supaya
     * lamaran yang sudah diranking/dicairkan penyalur tidak ikut hilang, tapi identitasnya diganti,
     * password tidak bisa dipakai lagi, dan semua file pribadi dihapus dari disk.
     */
    public function anonymize(): void
    {
        $files = collect([$this->penerimaProfile?->student_id_path]);

        DB::transaction(function () use (&$files) {

            foreach ($this->applications()->with('documents')->get() as $application) {
                $files = $files->merge($application->documents->pluck('file_path'));

                if (in_array($application->status, ['draft', 'submitted'], true)) {
                    // Belum diproses penyalur: hapus seluruhnya
                    $application->delete();
                } else {
                    $application->documents()->update(['file_path' => '', 'original_filename' => null]);
                }
            }

            $this->penerimaProfile()->delete();
            \App\Models\Notification::where('user_id', $this->id)->delete();

            $this->forceFill([
                'name' => 'Akun dihapus',
                'email' => 'dihapus-'.$this->id.'-'.Str::random(8).'@scholr.invalid',
                'password' => Hash::make(Str::random(64)),
                'remember_token' => null,
                'email_verified_at' => null,
                'status' => 'suspended',
                'deleted_at' => now(),
            ])->save();
        });

        // File baru dihapus setelah transaksi berhasil, supaya tidak hilang kalau transaksinya gagal
        $files->filter()->each(fn ($path) => Storage::disk('local')->delete($path));
    }

    /** Email verifikasi & reset password berbahasa Indonesia, dikirim lewat queue. */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }
}
