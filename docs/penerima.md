# Role Penerima · Analisis & Kesiapan Produksi

Dokumen ini memetakan apa yang sudah bisa dilakukan penerima (pelamar), bug yang ditemukan di kode, dan fitur yang masih kurang agar Scholr layak naik ke produksi. Dipakai sebagai acuan sebelum membangun fitur penerima apa pun.

Terakhir diperbarui: 12 Desember 2026. Hasil analisis kode (controller, model, migration, view), **belum diuji di browser**. Poin yang perlu dipastikan di browser ditandai "(cek di browser)".

### Arti tanda

| Tanda | Arti |
|---|---|
| ✅ | Sudah ada dan berjalan sesuai kode |
| ⚠️ | Sudah ada, tapi rusak, salah, atau belum lengkap |
| ❌ | Belum ada sama sekali |

---

## 1. Peran penerima

Penerima adalah siswa/mahasiswa yang mencari dan melamar beasiswa. Tugasnya: **menemukan beasiswa yang cocok, melamar dengan data dan dokumen yang benar, lalu mengikuti proses sampai hasil keluar** (dan, kalau diterima, sampai dana disalurkan).

### Prinsip

1. **Melamar harus mudah dan tidak bikin ragu.** Pelamar tahu apakah dirinya memenuhi syarat sebelum mengisi form, dan tahu persis apa yang kurang kalau ditolak.
2. **Status selalu jelas.** Setiap lamaran punya status dan riwayat yang bisa dibaca, plus kabar lewat notifikasi dan email.
3. **Data pribadi dijaga.** KTM, KK, slip gaji hanya bisa dibuka pemiliknya dan penyalur beasiswa terkait.
4. **Hasil keluar serentak.** Skor dan ranking tidak bocor sebelum tanggal pengumuman.

---

## 2. Ringkasan kondisi saat ini

| Area | Status | Ringkasan |
|---|---|---|
| Registrasi & login | ✅ | Register dengan persetujuan S&K/privasi, verifikasi email, lupa & ganti password, rate limit |
| Profil | ✅ | Tersimpan benar, checklist kelengkapan dipakai bersama dashboard & syarat melamar, rekening, unduh data, hapus akun |
| Cari & lihat beasiswa | ✅ | Filter jenjang/kategori/sedang dibuka, urut deadline, label memenuhi syarat, badge terverifikasi, halaman publik tanpa login |
| Melamar | ✅ | Wajib email terverifikasi + profil lengkap + syarat kelayakan, ringkasan sebelum kirim, draft, bukti lamaran, tarik lamaran |
| Upload ulang dokumen ditolak | ✅ | Satu jalur: `lamaran.reupload` (§3.7) |
| Status lamaran | ✅ | Riwayat status, skor & ranking hanya setelah pengumuman, alasan tidak lolos |
| Dashboard | ✅ | Angka benar, tawaran yang menunggu jawaban, dokumen yang perlu diperbaiki |
| Notifikasi | ✅ | Route `penerima.notifikasi.*`, email lewat `UserNotice` (butuh queue worker), pengingat harian |
| Hasil, konfirmasi, cadangan, tahap lanjutan | ✅ | Lewat `penerima/lamaran/partials/tindak-lanjut` |
| Pencairan dana & monitoring | ✅ | Konfirmasi pencairan, lapor belum masuk, upload laporan monitoring |
| Keamanan role | ✅ | Middleware `role:penerima` terpasang 11 Desember 2026 |
| Privasi & legal | ⚠️ | Halaman Kebijakan Privasi & S&K + persetujuan sudah ada, **isinya draf**: bagian `[ISI: ...]` wajib dilengkapi dan dicek ahli hukum |

---

## 3. Bug di kode saat ini (P0, bereskan dulu)

Semua poin di bagian ini memblokir rilis.

| # | Status | Masalah | Dampak | Lokasi |
|---|---|---|---|---|
| 3.1 | ✅ | ~~**Model `PenerimaProfile` menunjuk ke tabel `penyalur_profile`**, dan `$fillable`-nya berisi kolom penyalur (`organization_name`, `contact_person`, ...)~~ Selesai: `$table` dan `$fillable` sudah menunjuk ke `penerima_profile` | Saat register, penerima dibuatkan baris di `penyalur_profile` (kemungkinan muncul di antrian verifikasi admin sebagai penyalur `pending`). Data profil penerima tidak pernah masuk ke `penerima_profile`. Semua fitur yang membaca profil (dashboard, kelengkapan, rekomendasi) selalu kosong | `app/Models/PenerimaProfile.php`, `AuthController@storeRegister` |
| 3.2 | ✅ | ~~**Log status memakai kolom `from_status`/`to_status`**, padahal tabel hanya punya `status` (NOT NULL, tanpa default)~~ Selesai: semua log memakai kolom `status` | Kolom lama dibuang oleh `$fillable`, `status` kosong, insert gagal di MySQL strict mode. Karena ada di dalam transaksi, **seluruh lamaran ikut batal: penerima tidak bisa melamar** (cek di browser) | `BeasiswaPenerimaController@store`, `PersyaratanPenerimaController@submit` (`@reupload` sudah diperbaiki) |
| 3.3 | ✅ | ~~`Application::$fillable` tidak memuat `submitted_at`. `ApplicationDocument` diisi `file_size_kb` padahal kolomnya `size_kb`, dan `mime_type` tidak diisi~~ Selesai: `submitted_at` masuk `$fillable` + cast, dokumen diisi `size_kb` dan `mime_type` | `submitted_at` selalu `null` (urutan & audit lamaran hilang), ukuran dan tipe file dokumen tidak tercatat | `Application.php`, `BeasiswaPenerimaController@store` (`@reupload` sudah diperbaiki) |
| 3.4 | ✅ | ~~Validasi profil memakai `education_level` huruf besar (`SD,SMP,...,S3`), enum di DB huruf kecil (`sd,...,s3`)~~ Selesai: validasi dan pilihan jenjang memakai nilai huruf kecil | Simpan profil gagal / jenjang tidak cocok saat dibandingkan dengan beasiswa | `ProfilePenerimaController@update` |
| 3.5 | ✅ | ~~Setelah simpan profil, redirect ke route `penerima.profil.show` yang **tidak ada**~~ Selesai: redirect ke `penerima.profile` | Error 500 setiap kali penerima menyimpan profil | `ProfilePenerimaController@update` |
| 3.6 | ✅ | ~~Filter jenjang memakai `whereJsonContains('education_levels', ...)`, padahal kolomnya `education_level` (enum, bukan JSON)~~ Selesai: `whereIn('education_level', [jenjang, 'all'])`, nilai filter huruf kecil | Error SQL saat penerima memfilter beasiswa per jenjang | `BeasiswaPenerimaController@index` |
| 3.7 | ✅ | ~~**Upload ulang dokumen rusak di dua tempat.** Halaman Persyaratan memanggil `penerima.lamaran.reupload` (route `POST` dengan 1 parameter) memakai `PATCH` dan 2 parameter, padahal route yang benar bernama `lamaran.reupload`. Halaman detail lamaran memakai link `GET` ke route `POST`, dan method `LamaranPenerimaController@reupload` **tidak ada**~~ Selesai: route lama dihapus, kedua halaman memakai form `PATCH` ke `lamaran.reupload`, dijaga tenggat perbaikan, dan penyalur dinotifikasi | Penerima yang dokumennya ditolak **tidak bisa memperbaiki**. Akibatnya lamaran tertahan dan SPK penyalur ikut tertahan | `beasiswa-persyaratan.blade.php:203`, `lamaran/show.blade.php:280`, `routes/web.php` |
| 3.8 | ✅ | ~~Dashboard membaca kolom yang tidak ada: `close_date` (seharusnya `end_date`), `identity_document_path` (seharusnya `student_id_path`), `dependents_count` (seharusnya `dependents`)~~ Selesai: memakai `end_date`, `dependents`, `student_id_path`; sisa hari dibulatkan | "Deadline mendekat" menampilkan semua lamaran aktif dengan sisa 0 hari. Persentase kelengkapan profil tidak pernah 100% | `DashboardPenerimaController` |
| 3.9 | ✅ | ~~Detail lamaran menampilkan **skor SAW, ranking, dan label "masuk kuota"** segera setelah SPK dijalankan, sebelum penyalur menetapkan penerima dan sebelum `announcement_date`. `application_status_log` juga hampir selalu kosong karena bug 3.2~~ Selesai: skor & ranking disamarkan sampai `announced_at` terisi apa pun statusnya, label "masuk kuota" dihapus | Hasil bocor dan bisa berbeda dengan keputusan akhir (memicu komplain). Bertentangan dengan keputusan `docs/penyalur.md` §5.3 | `LamaranPenerimaController@show`, `lamaran/show.blade.php:115-160` |
| 3.10 | ✅ | ~~Lonceng notifikasi di layout penerima memanggil route **penyalur** (`penyalur.notifikasi`, `markAllRead`, `dismiss`)~~ Selesai: route `penerima.notifikasi.*`, controller & view notifikasi dipakai bersama (`NotifikasiController`, `notifikasi/index`) | Klik "lihat semua" membuka halaman dengan layout penyalur. Begitu middleware role dipasang, notifikasi penerima jadi 403 | `penerima/layout/layout.blade.php:415-468` |
| 3.11 | ✅ | ~~Notifikasi ke penyalur saat submit memakai kolom `message` (tabel memakai `body`) dan `json_encode` untuk `data` (dobel encode)~~ Selesai: kolom `body`, `data` dikirim sebagai array | Error SQL saat submit lamaran draft | `PersyaratanPenerimaController@submit` |
| 3.12 | ✅ | ~~Empty state halaman Persyaratan memanggil route `penerima.beasiswa.index` yang tidak ada~~ Selesai: tautan ke `penerima.beasiswa` | Penerima baru yang belum punya lamaran mendapat error 500 saat membuka menu Persyaratan | `beasiswa-persyaratan.blade.php:35` |
| 3.13 | ✅ | ~~Link KTM di halaman profil memakai `Storage::url()` untuk file di disk `local` (privat)~~ Selesai: KTM dibuka lewat route `penerima.profile.ktm` yang mengecek pemilik | Link KTM tidak bisa dibuka | `profile.blade.php:252` |
| 3.15 | ✅ | ~~Format dokumen dibaca dari `allowed_formats`, padahal kolom dan cast di model bernama `allowed_types`~~ Selesai: `@store` dan view apply/detail membaca `allowed_types` | Pengaturan format dari penyalur diabaikan: validasi upload selalu jatuh ke default PDF saja, jadi pelamar ditolak saat upload JPG/PNG walaupun penyalur mengizinkannya | `BeasiswaPenerimaController@store` (`@reupload` sudah diperbaiki) |
| 3.14 | ✅ | ~~**Tidak ada pengecekan role.**~~ Selesai: middleware `role` (`EnsureUserRole`). Penyalur/admin bisa membuka `/penerima/*` dan melamar, penerima bisa membuka `/admin/*` | Celah keamanan utama (lihat `docs/admin.md` §4) | `routes/web.php` |

---

## 4. Fitur per area

Prioritas: **Wajib** = harus ada sebelum produksi · **Penting** = rilis berikutnya · **Nanti** = setelah produk berjalan

### 4.1 Akun & keamanan

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Daftar & login email + password | ✅ | | Validasi dan pesan sudah Bahasa Indonesia |
| Middleware role `penerima` | ✅ | | §3.14 |
| Lupa password / reset password | ✅ | Wajib | `PasswordController`, link lewat email (queue) |
| Verifikasi email | ✅ | Wajib | Wajib sebelum melamar (middleware `verified` di route lamar & kirim draft). Akun lama dianggap terverifikasi oleh migration |
| Ganti password dari profil | ✅ | Wajib | Session di perangkat lain ikut keluar |
| Rate limit login & register | ✅ | Wajib | `RateLimiter` di `AuthController`: login 5x gagal per email + IP per menit, register 5x per IP per 10 menit. Pesan tampil di form |
| Login Google | ⚠️ | Penting | Tombol sudah ada di UI (commit terakhir), route/callback belum ada di `routes/web.php` (cek di browser) |
| Hapus akun | ✅ | Penting | Anonimisasi: identitas & file dihapus, lamaran yang sudah diproses penyalur tetap ada sebagai "Akun dihapus". Ditolak kalau masih ada tawaran/beasiswa aktif |
| Logout lewat `POST` | ✅ | Wajib | `GET /logout` dihapus, semua layout memakai form `POST`. Session di-invalidate saat logout dan di-regenerate saat login |

### 4.2 Profil

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Form biodata, akademik, ekonomi, upload KTM | ✅ | Wajib | Jurusan & semester hanya diminta untuk D3 ke atas |
| Indikator kelengkapan profil | ✅ | Wajib | `PenerimaProfile::checklist()` |
| Wajib profil lengkap sebelum melamar | ✅ | Wajib | `BeasiswaPenerimaController::applyGuard()` |
| Lihat/unduh KTM sendiri lewat route terlindungi | ✅ | Wajib | `penerima.profile.ktm` |
| Dokumen tersimpan yang bisa dipakai ulang | ❌ | Penting | KTM, KK, slip gaji diunggah sekali di profil lalu bisa dipilih saat melamar, tidak perlu upload ulang tiap beasiswa |
| Foto profil | ❌ | Nanti | |

### 4.3 Menemukan beasiswa

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Daftar beasiswa `Aktif` + pencarian nama/lembaga | ✅ | | Paginasi 10 |
| Filter "sedang dibuka" | ✅ | | |
| Filter jenjang | ✅ | Wajib | Beasiswa `all` ikut tampil |
| Detail beasiswa (kriteria, dokumen, FAQ, jadwal) | ✅ | | FAQ belum bisa diisi penyalur (`docs/penyalur.md` §4.1) |
| Label "kamu memenuhi syarat / tidak" per beasiswa | ✅ | Wajib | Jenjang + syarat kelayakan penyalur |
| Rekomendasi sesuai jenjang | ✅ | Penting | Di dashboard, urut deadline terdekat |
| Filter kategori, urutkan berdasarkan deadline | ✅ | Penting | `Scholarships::scopeBrowse()`, dipakai halaman publik & penerima |
| Badge penyalur terverifikasi | ✅ | Penting | Di kartu dan detail beasiswa |
| Simpan/bookmark beasiswa + pengingat deadline | ❌ | Nanti | |
| Halaman beasiswa publik tanpa login | ✅ | Penting | `/beasiswa` dan `/beasiswa/{id}`. Setelah masuk/daftar, pelamar kembali ke beasiswa yang tadi dibuka |

### 4.4 Melamar

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Form isi nilai kriteria + upload dokumen syarat | ✅ | Wajib | Komponen `x-*`, format & ukuran sesuai pengaturan penyalur |
| Validasi format & ukuran file di server | ✅ | | Berdasarkan `allowed_formats` & `max_size_kb` |
| Cegah melamar dua kali & di luar periode | ✅ | | Dicek di controller + unique index |
| Cek kelayakan sebelum melamar | ✅ | Wajib | Jenjang ditambahkan ke `eligibilityFailures()`. Dicek di form dan saat kirim |
| Simpan sebagai draft | ✅ | Penting | Tombol "Simpan draft" di form, dokumen boleh menyusul di menu Dokumen, pengingat H-3 |
| Ringkasan sebelum kirim | ✅ | Penting | Langkah "Cek lagi" sebelum lamaran terkunci |
| Nilai kriteria yang bisa dipertanggungjawabkan | ✅ | Wajib | Penyalur menautkan kriteria ke dokumen bukti (`proof_document_id`); pelamar melihat petunjuknya, penyalur melihat "Cocokkan dengan ..." di detail pelamar |
| Tarik lamaran (withdraw) sebelum deadline | ✅ | Penting | Status `withdrawn`, hanya selama pendaftaran dibuka dan belum ada keputusan |
| Ubah lamaran sebelum diperiksa | ❌ | Nanti | |
| Bukti lamaran (nomor lamaran, waktu kirim) | ✅ | Penting | Nomor `SCH-tahun-id` (`Application::number()`, tanpa kolom baru), in-app + email |

### 4.5 Dokumen & perbaikan

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Lihat status tiap dokumen + catatan penolakan | ✅ | | Di halaman Persyaratan dan detail lamaran |
| Upload ulang dokumen yang ditolak | ✅ | Wajib | Satu route (§3.7) |
| Tenggat perbaikan dokumen | ✅ | Wajib | Pasangan dari `docs/penyalur.md` §4.2. Tampilkan sisa waktu dengan jelas |
| Status "gugur administrasi" beserta alasannya | ✅ | Wajib | Pasangan dari `docs/penyalur.md` §4.2 |
| Buka dokumen sendiri lewat route terlindungi | ✅ | Wajib | `penerima.lamaran.dokumen`, dari halaman detail lamaran dan Persyaratan |

### 4.6 Status & hasil seleksi

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Daftar lamaran + detail per lamaran | ✅ | | |
| Riwayat status (timeline) | ✅ | Wajib | Log hasil disembunyikan sampai pengumuman |
| Sembunyikan skor & ranking sampai pengumuman | ✅ | Wajib | Setelah diumumkan hanya skor & rincian milik sendiri |
| Hasil mengikuti `announcement_date` | ✅ | Wajib | `Application::publicStatus()` |
| Konfirmasi terima / tolak tawaran dengan batas waktu | ✅ | Wajib | Pengingat H-1 batas jawab |
| Status cadangan (waitlist) + kabar saat naik | ✅ | Wajib | `Scholarships::fillOpenSlots()` |
| Jadwal tahap lanjutan (wawancara/tes) + hasilnya | ✅ | Wajib | Keputusan `docs/penyalur.md` §5.1 |
| Alasan / pesan untuk yang tidak lolos | ✅ | Penting | Pesan penyalur (`rejection_message`), alasan gugur administrasi, alasan penghentian |
| Surat keputusan / sertifikat penerima (PDF) | ❌ | Nanti | |

### 4.7 Notifikasi

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Notifikasi in-app (lonceng) | ✅ | Wajib | Panel `layouts/app` + link ke halaman semua notifikasi |
| Halaman & route notifikasi khusus penerima | ✅ | Wajib | `penerima.notifikasi.*` |
| Notifikasi email | ✅ | Wajib | `UserNotice` (dokumen ditolak, hasil, tawaran, cadangan naik, bukti lamaran). Butuh `queue:work` di server |
| Pengingat otomatis (H-3 deadline, H-1 batas konfirmasi) | ✅ | Penting | Command `lamaran:kirim-pengingat`, tiap hari 08:00 |
| Pengaturan notifikasi | ❌ | Nanti | |

### 4.8 Setelah diterima

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Data rekening penerima | ✅ | Wajib | Di Profil, nomor rekening cast `encrypted` (APP_KEY). Ditampilkan ke penyalur di halaman penerima beasiswa |
| Jadwal pencairan + konfirmasi "sudah diterima" / lapor "belum masuk" | ✅ | Wajib | Keputusan `docs/penyalur.md` §5.4 |
| Upload laporan monitoring (mis. KHS per semester) | ✅ | Wajib | Keputusan `docs/penyalur.md` §5.4 |
| Banding atas penghentian beasiswa | ✅ | Penting | Link dari detail lamaran yang dihentikan |
| Lapor penyalur / beasiswa mencurigakan | ✅ | Penting | Link "Laporkan beasiswa ini" di detail beasiswa |

### 4.9 Privasi & legal

Scholr memproses data pribadi (NIK di KTM/KK, penghasilan orang tua, rekening). Di Indonesia ini tunduk pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Kebijakan privasi & syarat ketentuan | ⚠️ | Wajib | Halaman `/kebijakan-privasi` & `/syarat-ketentuan` sudah ada dan ditautkan di register & footer, tapi **isinya draf**: lengkapi `[ISI: ...]` dan cek ke ahli hukum sebelum rilis |
| Persetujuan eksplisit saat register & saat melamar | ✅ | Wajib | `users.consented_at` & `applications.consented_at` |
| Unduh data sendiri & hapus akun | ✅ | Penting | JSON dari halaman Profil |
| Batas penyimpanan dokumen | ❌ | Nanti | Pasangan dari `docs/penyalur.md` §4.7 |

### 4.10 Kualitas & kesiapan teknis

| Hal | Status | Prioritas | Keterangan |
|---|---|---|---|
| Test fitur alur penerima (register → profil → lamar → upload ulang → hasil) | ❌ | Wajib | Test yang ada masih contoh bawaan Laravel. Bug §3.1 sampai §3.12 akan langsung tertangkap oleh test sederhana |
| Halaman error 403/404/419/500 berbahasa Indonesia | ✅ | Wajib | Juga 429 & 503 |
| Migrasi tampilan ke `layouts/app` + komponen `x-*` | ✅ | Penting | Semua view penerima, layout lama `penerima/layout` dihapus |
| Tampilan mobile | ⚠️ | Wajib | Semua halaman ditulis ulang mobile-first (grid 1 kolom, tap target 44px), **belum dicek di HP** (cek di browser) |
| Hapus view & kode sisa | ✅ | Penting | `a`, `status-lamaran`, `penerima/layout`, `template/layout`, `beasiswaPersyaratan` dihapus |
| Bersihkan `formatsToMimes` ganda | ✅ | Nanti | `ScholarshipDocument::fileRule()` |
| Query dashboard | ✅ | Nanti | Lamaran diambil sekali |

---

## 5. Perubahan database yang dibutuhkan

Sesuai `.claude/rules/database.md`: Claude hanya membuat file migration, pemilik project yang menjalankan.

| Perubahan | Untuk |
|---|---|
| Tidak ada migration untuk §3.1: cukup perbaiki `$table` dan `$fillable` di model. **Tapi** baris `penyalur_profile` milik akun penerima yang sudah terlanjur dibuat perlu dibersihkan (pemilik project, manual) | 3.1 |
| Status lamaran baru `withdrawn` (enum `applications.status` dan `application_status_log.status`) | 4.4 |
| Status lamaran dari `docs/penyalur.md` §6 (`disqualified`, `shortlisted`, `offered`, `confirmed`, `declined`, `waitlisted`, `terminated`) juga harus ditambahkan ke enum `application_status_log.status` | 4.5, 4.6 |
| Kolom `email_verified_at` di `users` sudah ada dari migration bawaan, tinggal dipakai | 4.1 |
| Kolom `bank_name`, `bank_account_number` (terenkripsi), `bank_account_holder` di `penerima_profile` | 4.8 |
| Tabel `penerima_documents` (user, jenis, file, terverifikasi) | 4.2 dokumen pakai ulang |
| Kolom `consented_at` di `users` dan `applications` | 4.9 |
| ~~Kolom `application_number`~~ Tidak perlu: nomor diturunkan dari id (`Application::number()`) | 4.4 bukti lamaran |

---

Semua perubahan di atas (kecuali `penerima_documents`, yang belum dibangun) ada di satu migration: `2026_12_12_151753_add_penerima_account_and_application_columns.php`. Migration ini juga menyamakan enum `application_status_log.status` dengan `applications.status`, dan menandai akun lama sebagai terverifikasi email.

## 6. Urutan pengembangan

| Fase | Isi | Status |
|---|---|---|
| 1 | Bereskan P0 (§3): model profil, log status, `$fillable`, redirect profil, filter jenjang, upload ulang, dashboard, route notifikasi penerima, sembunyikan skor | ✅ (12 Desember 2026, belum diuji di browser) |
| 2 | Keamanan: middleware role, route terlindungi untuk dokumen & KTM, logout `POST`, rate limit (bersama `docs/admin.md` §4) | ✅ (12 Desember 2026, belum diuji di browser) |
| 3 | Test fitur alur penerima, supaya fase berikutnya tidak merusak alur yang sudah jalan | ❌ Ditunda atas permintaan pemilik project |
| 4 | Akun: lupa password, verifikasi email, ganti password, kebijakan privasi + persetujuan | ✅ (12 Desember 2026, belum diuji di browser) |
| 5 | Melamar yang benar: wajib profil lengkap, cek kelayakan, nilai kriteria terhubung ke bukti, ringkasan sebelum kirim, bukti lamaran | ✅ (12 Desember 2026, belum diuji di browser) |
| 6 | Notifikasi email + pengumuman terjadwal + tenggat perbaikan dokumen (bersama fase 3-4 `docs/penyalur.md`) | ✅ (12 Desember 2026, belum diuji di browser) |
| 7 | Hasil: konfirmasi tawaran, cadangan, tahap lanjutan (bersama fase 5 `docs/penyalur.md`) | ✅ (12 Desember 2026, belum diuji di browser) |
| 8 | Setelah diterima: rekening, konfirmasi pencairan, laporan monitoring, banding | ✅ (12 Desember 2026, belum diuji di browser) |
| 9 | Halaman beasiswa publik, migrasi UI ke `layouts/app`, cek mobile, bersihkan view sisa | ⚠️ Tinggal cek mobile di HP (12 Desember 2026, belum diuji di browser) |

Fase 1 sampai 5 adalah batas minimum untuk naik ke produksi. Fase 6 sampai 8 wajib menurut keputusan rilis utama (`docs/penyalur.md` §5), jadi rilis publik sebaiknya menunggu fase 8.
