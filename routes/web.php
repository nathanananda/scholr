<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BeasiswaPublikController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\Admin\AktivitasAdminController;
use App\Http\Controllers\Admin\AkunAdminController;
use App\Http\Controllers\Admin\BeasiswaAdminController;
use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\LaporanAdminController;
use App\Http\Controllers\Admin\PengaturanAdminController;
use App\Http\Controllers\Admin\ReviewBeasiswaAdminController;
use App\Http\Controllers\Admin\VerifikasiAdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\BandingAkunController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Penerima\BeasiswaPenerimaController;
use App\Http\Controllers\Penerima\DashboardPenerimaController;
use App\Http\Controllers\Penerima\LamaranPenerimaController;
use App\Http\Controllers\Penerima\PersyaratanPenerimaController;
use App\Http\Controllers\Penerima\ProfilePenerimaController;
use App\Http\Controllers\Penyalur\BeasiswaPenyalurController;
use App\Http\Controllers\Penyalur\CriteriaPenyalurController;
use App\Http\Controllers\Penyalur\DashboardPenyalurController;
use App\Http\Controllers\Penyalur\PenerimaBeasiswaPenyalurController;
use App\Http\Controllers\Penyalur\TahapSeleksiPenyalurController;
use App\Http\Controllers\Penyalur\PelamarBeasiswaPenyalurController;
use App\Http\Controllers\Penyalur\ProfilePenyalurController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [AuthController::class, 'login'])->name('login');
// Rate limit login & register ada di AuthController supaya pesannya tampil di form
Route::post('/login', [AuthController::class, 'authenticate'])->name('login.authenticate');
Route::get('/register', [AuthController::class, 'register'])->name('register');
Route::post('/register', [AuthController::class, 'storeRegister'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Lupa & atur ulang password (docs/penerima.md §4.1). Nama route mengikuti bawaan Laravel.
Route::middleware('guest')->group(function () {
    Route::get('/lupa-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/lupa-password', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/atur-ulang-password/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/atur-ulang-password', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

// Verifikasi email (docs/penerima.md §4.1)
Route::middleware('auth')->group(function () {
    Route::get('/verifikasi-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verifikasi-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware('signed', 'throttle:6,1')->name('verification.verify');
    Route::post('/verifikasi-email/kirim-ulang', [EmailVerificationController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');
    Route::put('/akun/password', [PasswordController::class, 'change'])->name('akun.password');
});

// Halaman legal & beasiswa publik, bisa dibuka tanpa login (docs/penerima.md §4.3, §4.9)
Route::view('/kebijakan-privasi', 'legal.privasi')->name('legal.privasi');
Route::view('/syarat-ketentuan', 'legal.syarat')->name('legal.syarat');
Route::get('/beasiswa', [BeasiswaPublikController::class, 'index'])->name('beasiswa.publik');
Route::get('/beasiswa/{scholarship}', [BeasiswaPublikController::class, 'show'])->whereNumber('scholarship')->name('beasiswa.publik.show');

// Aturan konten beasiswa, publik: dasar alasan penangguhan dan review (docs/admin.md §2.2).
Route::view('/aturan-beasiswa', 'aturan-beasiswa')->name('aturan-beasiswa');

// Banding suspend akun: hanya untuk pemilik akun yang password-nya sudah terbukti benar di login (BandingAkunController).
Route::get('/banding-akun', [BandingAkunController::class, 'show'])->name('banding-akun.show');
Route::post('/banding-akun', [BandingAkunController::class, 'store'])->middleware('throttle:5,1')->name('banding-akun.store');

Route::middleware(['auth', 'active'])->group(function () {
    Route::prefix('penyalur')->group(function () {
        Route::middleware(['role:penyalur', 'penyalur.verified'])->group(function () {
            Route::get('/', [DashboardPenyalurController::class, 'dashboard'])->name('penyalur.dashboard');

            Route::prefix('beasiswa')->group(function () {
                Route::get('/', [BeasiswaPenyalurController::class, 'index'])->name('penyalur.beasiswa');
                Route::get('/create', [BeasiswaPenyalurController::class, 'create'])->name('penyalur.beasiswa.create');
                Route::post('/', [BeasiswaPenyalurController::class, 'store'])->name('penyalur.beasiswa.store');
                Route::get('/{scholarship}', [BeasiswaPenyalurController::class, 'show'])->name('penyalur.beasiswa.show');
                Route::get('/{scholarship}/edit', [BeasiswaPenyalurController::class, 'edit'])->name('penyalur.beasiswa.edit');
                Route::put('/{scholarship}', [BeasiswaPenyalurController::class, 'update'])->name('penyalur.beasiswa.update');
                Route::delete('/{scholarship}', [BeasiswaPenyalurController::class, 'destroy'])->name('penyalur.beasiswa.destroy');

                // Siklus hidup beasiswa (docs/penyalur.md §4.1)
                Route::post('/{scholarship}/terbitkan', [BeasiswaPenyalurController::class, 'publish'])->name('penyalur.beasiswa.publish');
                Route::post('/{scholarship}/tutup', [BeasiswaPenyalurController::class, 'close'])->name('penyalur.beasiswa.close');
                Route::post('/{scholarship}/arsipkan', [BeasiswaPenyalurController::class, 'archive'])->name('penyalur.beasiswa.archive');
                Route::post('/{scholarship}/kembalikan', [BeasiswaPenyalurController::class, 'unarchive'])->name('penyalur.beasiswa.unarchive');
                Route::get('/{scholarship}/pratinjau', [BeasiswaPenyalurController::class, 'preview'])->name('penyalur.beasiswa.preview');
                Route::post('/{scholarship}/duplikat', [BeasiswaPenyalurController::class, 'duplicate'])->name('penyalur.beasiswa.duplicate');
                Route::post('/{scholarship}/faq', [BeasiswaPenyalurController::class, 'storeFaqs'])->name('penyalur.beasiswa.faqs.store');


                Route::get('{scholarship}/criteria', [CriteriaPenyalurController::class, 'index'])
                    ->name('penyalur.beasiswa.criteria');
                Route::post('{scholarship}/criteria', [CriteriaPenyalurController::class, 'store'])
                    ->name('penyalur.beasiswa.criteria.store');
                Route::post('{scholarship}/documents', [CriteriaPenyalurController::class, 'storeDocuments'])
                    ->name('penyalur.beasiswa.documents.store');
            });
            Route::prefix('pelamar')->group(function () {

                // Daftar beasiswa + jumlah pelamar
                Route::get('/', [PelamarBeasiswaPenyalurController::class, 'index'])->name('penyalur.pelamar.index');

                // Daftar pelamar per beasiswa
                Route::get('/{scholarshipId}', [PelamarBeasiswaPenyalurController::class, 'show'])->name('penyalur.pelamar.show');
                // ✅ Ranking & run-saw HARUS di atas /{scholarshipId}/{applicationId}

                Route::post('{scholarshipId}/run-spk', [PelamarBeasiswaPenyalurController::class, 'runSpk'])->name('penyalur.pelamar.runSpk');
                Route::get('/{scholarshipId}/ranking', [PelamarBeasiswaPenyalurController::class, 'ranking'])->name('penyalur.pelamar.ranking');
                Route::post('/{scholarshipId}/run-saw', [PelamarBeasiswaPenyalurController::class, 'runSaw'])->name('penyalur.pelamar.run-saw');
                Route::post('/{scholarshipId}/tetapkan', [PelamarBeasiswaPenyalurController::class, 'tetapkanPenerima'])->name('penyalur.pelamar.tetapkan');
                Route::post('/{scholarshipId}/shortlist', [PelamarBeasiswaPenyalurController::class, 'shortlist'])->name('penyalur.pelamar.shortlist');
                Route::get('/{scholarshipId}/ekspor', [PelamarBeasiswaPenyalurController::class, 'export'])->name('penyalur.pelamar.export');
                Route::post('/{scholarshipId}/pengumuman', [PelamarBeasiswaPenyalurController::class, 'broadcast'])
                    ->middleware('throttle:5,1')->name('penyalur.pelamar.broadcast');

                // Tahap seleksi lanjutan (docs/penyalur.md §4.3)
                Route::get('/{scholarshipId}/tahap', [TahapSeleksiPenyalurController::class, 'index'])->name('penyalur.pelamar.tahap');
                Route::post('/{scholarshipId}/tahap', [TahapSeleksiPenyalurController::class, 'store'])->name('penyalur.pelamar.tahap.store');
                Route::put('/{scholarshipId}/tahap/{stage}', [TahapSeleksiPenyalurController::class, 'update'])->name('penyalur.pelamar.tahap.update');
                Route::delete('/{scholarshipId}/tahap/{stage}', [TahapSeleksiPenyalurController::class, 'destroy'])->name('penyalur.pelamar.tahap.destroy');
                Route::post('/{scholarshipId}/tahap/{stage}/hasil', [TahapSeleksiPenyalurController::class, 'storeResults'])->name('penyalur.pelamar.tahap.results');

                // ⬇️ Wildcard ganda taruh paling bawah
                Route::get('/{scholarshipId}/{applicationId}', [PelamarBeasiswaPenyalurController::class, 'detail'])->name('penyalur.pelamar.detail');

                // Buka file dokumen pelamar lewat URL bertanda tangan (docs/penyalur.md §3.3)
                Route::get('/document/{documentId}/file', [PelamarBeasiswaPenyalurController::class, 'viewDocument'])
                    ->middleware('signed')->name('penyalur.pelamar.document.file');

                // Approve / Reject dokumen (pakai /document/ prefix jadi aman)
                Route::post('/document/{documentId}/approve', [PelamarBeasiswaPenyalurController::class, 'approveDocument'])->name('penyalur.pelamar.document.approve');
                Route::post('/document/{documentId}/reject', [PelamarBeasiswaPenyalurController::class, 'rejectDocument'])->name('penyalur.pelamar.document.reject');

                // Gugur administrasi manual (docs/penyalur.md §4.2)
                Route::post('/lamaran/{applicationId}/gugurkan', [PelamarBeasiswaPenyalurController::class, 'disqualify'])->name('penyalur.pelamar.disqualify');
            });

            // Setelah penetapan: penyaluran dana, monitoring, hentikan beasiswa (docs/penyalur.md §4.4)
            Route::prefix('penerima-beasiswa')->group(function () {
                Route::get('/', [PenerimaBeasiswaPenyalurController::class, 'overview'])->name('penyalur.penerima.overview');
                Route::get('/{scholarshipId}', [PenerimaBeasiswaPenyalurController::class, 'index'])->name('penyalur.penerima.index');
                Route::post('/{scholarshipId}/laporan-berkala', [PenerimaBeasiswaPenyalurController::class, 'storeRequirement'])->name('penyalur.penerima.requirement.store');
                Route::delete('/{scholarshipId}/laporan-berkala/{requirement}', [PenerimaBeasiswaPenyalurController::class, 'destroyRequirement'])->name('penyalur.penerima.requirement.destroy');
                Route::post('/pencairan/{disbursement}/cairkan', [PenerimaBeasiswaPenyalurController::class, 'markDisbursed'])->name('penyalur.penerima.disburse');
                Route::get('/pencairan/{disbursement}/bukti', [PenerimaBeasiswaPenyalurController::class, 'proof'])->name('penyalur.penerima.proof');
                Route::get('/laporan/{report}/file', [PenerimaBeasiswaPenyalurController::class, 'reportFile'])->name('penyalur.penerima.report.file');
                Route::post('/laporan/{report}/nilai', [PenerimaBeasiswaPenyalurController::class, 'reviewReport'])->name('penyalur.penerima.report.review');
                Route::post('/lamaran/{application}/hentikan', [PenerimaBeasiswaPenyalurController::class, 'terminate'])->name('penyalur.penerima.terminate');
            });
        });

        Route::prefix('profile')->middleware('role:penyalur')->group(function () {
            Route::get('/', [ProfilePenyalurController::class, 'show'])->name('penyalur.profile');
            Route::put('/', [ProfilePenyalurController::class, 'update'])->name('penyalur.profile.update');
            Route::get('/ktp', [ProfilePenyalurController::class, 'idCard'])->name('penyalur.profile.ktp');
        });

        Route::prefix('notifikasi')->middleware('role:penyalur')->group(function () {
            Route::get('/', [NotifikasiController::class, 'index'])->name('penyalur.notifikasi');
            Route::post('/mark-all-read', [NotifikasiController::class, 'markAllRead'])->name('penyalur.notifikasi.markAllRead');
            Route::delete('/{id}/dismiss', [NotifikasiController::class, 'dismiss'])->name('penyalur.notifikasi.dismiss');
        });
    });

    Route::prefix('penerima')->middleware('role:penerima')->group(function () {
        Route::get('/', [DashboardPenerimaController::class, 'dashboard'])->name('penerima.dashboard');
        Route::prefix('beasiswa')->group(function () {
            Route::get('/', [BeasiswaPenerimaController::class, 'index'])->name('penerima.beasiswa');
            Route::get('/{slug}', [BeasiswaPenerimaController::class, 'show'])->name('penerima.beasiswa.show');
            // Melamar wajib email terverifikasi (docs/penerima.md §4.1)
            Route::get('/{slug}/apply', [BeasiswaPenerimaController::class, 'apply'])->middleware('verified')->name('penerima.beasiswa.apply');
            Route::post('/{slug}/apply', [BeasiswaPenerimaController::class, 'store'])->middleware('verified')->name('penerima.beasiswa.store');
        });

        Route::prefix('status-lamaran')->group(function () {
            Route::get('/',        [LamaranPenerimaController::class, 'index'])->name('penerima.lamaran.index');
            Route::get('/{id}',   [LamaranPenerimaController::class, 'show'])->name('penerima.lamaran.show');
            // Setelah seleksi (docs/penyalur.md §4.3, §4.4)
            Route::post('/{application}/tawaran', [LamaranPenerimaController::class, 'respondOffer'])->name('penerima.lamaran.tawaran');
            Route::post('/{application}/dana/{disbursement}', [LamaranPenerimaController::class, 'confirmDisbursement'])->name('penerima.lamaran.dana');
            Route::post('/{application}/laporan/{requirement}', [LamaranPenerimaController::class, 'uploadReport'])->name('penerima.lamaran.laporan');
            Route::get('/{application}/pencairan/{disbursement}/bukti', [LamaranPenerimaController::class, 'proof'])->name('penerima.lamaran.dana.bukti');
            Route::get('/{application}/dokumen/{document}', [LamaranPenerimaController::class, 'document'])->name('penerima.lamaran.dokumen');
            Route::post('/{application}/tarik', [LamaranPenerimaController::class, 'withdraw'])->name('penerima.lamaran.tarik');
        });

        Route::get('/persyaratan', [PersyaratanPenerimaController::class, 'index'])->name('penerima.persyaratan.index');

        // Upload ulang satu dokumen. Satu-satunya jalur upload ulang (docs/penerima.md §3.7);
        // route lama penerima.lamaran.reupload menunjuk ke method yang tidak ada dan sudah dihapus.
        Route::patch('/lamaran/{application}/dokumen/{doc}/reupload', [PersyaratanPenerimaController::class, 'reupload'])
            ->name('lamaran.reupload');

        // Submit lamaran dari draft
        Route::post('/lamaran/{application}/submit', [PersyaratanPenerimaController::class, 'submit'])
            ->middleware('verified')->name('lamaran.submit');


        Route::prefix('notifikasi')->group(function () {
            Route::get('/', [NotifikasiController::class, 'index'])->name('penerima.notifikasi');
            Route::post('/mark-all-read', [NotifikasiController::class, 'markAllRead'])->name('penerima.notifikasi.markAllRead');
            Route::delete('/{id}/dismiss', [NotifikasiController::class, 'dismiss'])->name('penerima.notifikasi.dismiss');
        });

        Route::get('/profile', [ProfilePenerimaController::class, 'index'])->name('penerima.profile');
        Route::put('/profile', [ProfilePenerimaController::class, 'update'])->name('penerima.profile.update');
        Route::get('/profile/ktm', [ProfilePenerimaController::class, 'ktm'])->name('penerima.profile.ktm');
        Route::put('/profile/rekening', [ProfilePenerimaController::class, 'updateBank'])->name('penerima.profile.rekening');
        Route::get('/profile/unduh-data', [ProfilePenerimaController::class, 'export'])->name('penerima.profile.export');
        Route::delete('/profile', [ProfilePenerimaController::class, 'destroy'])->name('penerima.profile.destroy');
    });


    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardAdminController::class, 'index'])->name('admin.dashboard');

        Route::prefix('verifikasi-penyalur')->group(function () {
            Route::get('/', [VerifikasiAdminController::class, 'index'])->name('admin.verifikasi-penyalur.index');
            Route::get('/{id}', [VerifikasiAdminController::class, 'show'])->name('admin.verifikasi-penyalur.show');
            Route::get('/{id}/ktp', [VerifikasiAdminController::class, 'idCard'])->name('admin.verifikasi-penyalur.ktp');
            Route::post('/{id}/approve', [VerifikasiAdminController::class, 'approve'])->name('admin.verifikasi-penyalur.approve');
            Route::post('/{id}/reject', [VerifikasiAdminController::class, 'reject'])->name('admin.verifikasi-penyalur.reject');
        });

        // Read-only: admin melihat beasiswa dan hasil seleksi, tidak mengubahnya (docs/admin.md §2.5).
        Route::prefix('beasiswa')->group(function () {
            Route::get('/', [BeasiswaAdminController::class, 'index'])->name('admin.beasiswa.index');
            Route::get('/{scholarship}', [BeasiswaAdminController::class, 'show'])->name('admin.beasiswa.show');
            Route::get('/{scholarship}/hasil-seleksi', [BeasiswaAdminController::class, 'hasilSeleksi'])->name('admin.beasiswa.hasil-seleksi');
            Route::post('/{scholarship}/tangguhkan', [BeasiswaAdminController::class, 'tangguhkan'])->name('admin.beasiswa.tangguhkan');
            Route::post('/{scholarship}/pulihkan', [BeasiswaAdminController::class, 'pulihkan'])->name('admin.beasiswa.pulihkan');
        });

        Route::prefix('akun')->group(function () {
            Route::get('/', [AkunAdminController::class, 'index'])->name('admin.akun.index');
            Route::get('/{user}', [AkunAdminController::class, 'show'])->name('admin.akun.show');
            Route::post('/{user}/suspend', [AkunAdminController::class, 'suspend'])->name('admin.akun.suspend');
            Route::post('/{user}/aktifkan', [AkunAdminController::class, 'aktifkan'])->name('admin.akun.aktifkan');
        });

        Route::get('/aktivitas', [AktivitasAdminController::class, 'index'])->name('admin.aktivitas.index');

        Route::post('/akun/{user}/wajib-review', [AkunAdminController::class, 'wajibReview'])->name('admin.akun.wajib-review');

        Route::prefix('review-beasiswa')->group(function () {
            Route::get('/', [ReviewBeasiswaAdminController::class, 'index'])->name('admin.review.index');
            Route::post('/{scholarship}/setujui', [ReviewBeasiswaAdminController::class, 'setujui'])->name('admin.review.setujui');
            Route::post('/{scholarship}/tolak', [ReviewBeasiswaAdminController::class, 'tolak'])->name('admin.review.tolak');
        });

        Route::prefix('laporan')->group(function () {
            Route::get('/', [LaporanAdminController::class, 'index'])->name('admin.laporan.index');
            Route::get('/{report}', [LaporanAdminController::class, 'show'])->name('admin.laporan.show');
            Route::post('/{report}/balas', [LaporanAdminController::class, 'reply'])->name('admin.laporan.reply');
            Route::post('/{report}/status', [LaporanAdminController::class, 'status'])->name('admin.laporan.status');
            Route::post('/{report}/buka-verifikasi', [LaporanAdminController::class, 'bukaVerifikasi'])->name('admin.laporan.buka-verifikasi');
            Route::post('/{report}/konfirmasi-dana', [LaporanAdminController::class, 'konfirmasiDana'])->name('admin.laporan.konfirmasi-dana');
        });

        Route::get('/pengaturan', [PengaturanAdminController::class, 'index'])->name('admin.pengaturan.index');
        Route::put('/pengaturan', [PengaturanAdminController::class, 'update'])->name('admin.pengaturan.update');
    });

    // Laporan, kritik & saran, banding (docs/admin.md §2.4). Wajib login (keputusan §3.5).
    // Tidak di belakang penyalur.verified: penyalur yang ditolak tetap bisa mengajukan banding verifikasi.
    Route::prefix('laporan')->middleware('role:penyalur,penerima')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/buat', [LaporanController::class, 'create'])->name('laporan.create');
        Route::post('/', [LaporanController::class, 'store'])->middleware('throttle:10,1')->name('laporan.store');
        Route::get('/{report}', [LaporanController::class, 'show'])->name('laporan.show');
        Route::post('/{report}/balas', [LaporanController::class, 'reply'])->middleware('throttle:20,1')->name('laporan.reply');
    });

    // Lampiran laporan: pelapornya atau admin (dicek di controller).
    Route::get('/laporan-lampiran/{message}', [LaporanController::class, 'attachment'])
        ->middleware('role:admin,penyalur,penerima')->name('laporan.lampiran');
});
