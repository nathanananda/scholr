# Role Penerima · Analisis & Kesiapan Produksi

Dokumen ini memetakan apa yang sudah bisa dilakukan penerima (pelamar), bug yang ditemukan di kode, dan fitur yang masih kurang agar Scholr layak naik ke produksi. Dipakai sebagai acuan sebelum membangun fitur penerima apa pun.

Terakhir diperbarui: 11 Desember 2026. Hasil analisis kode (controller, model, migration, view), **belum diuji di browser**. Poin yang perlu dipastikan di browser ditandai "(cek di browser)".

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
| Registrasi & login | ⚠️ | Jalan, tapi profil penerima dibuat di tabel yang salah (§3.1). Belum ada lupa password / verifikasi email |
| Profil | ⚠️ | Halaman ada, tapi **simpan profil tidak pernah tersimpan dengan benar** (§3.1, §3.4, §3.5) |
| Cari & lihat beasiswa | ⚠️ | List, detail, pencarian jalan. Filter jenjang error (§3.6) |
| Melamar | ⚠️ | Form lengkap (kriteria + dokumen), tapi **kemungkinan besar gagal disimpan** (§3.2) |
| Upload ulang dokumen ditolak | ⚠️ | Ada dua jalur, **keduanya rusak** (§3.7) |
| Status lamaran | ⚠️ | List & detail ada, tapi riwayat status kosong dan skor SAW bocor sebelum pengumuman (§3.9) |
| Dashboard | ⚠️ | Tampil, tapi beberapa angka salah (§3.8) |
| Notifikasi | ⚠️ | Lonceng ada, tapi memakai route penyalur (§3.10). Belum ada email |
| Hasil, konfirmasi, cadangan, tahap lanjutan | ❌ | Belum ada (sudah diputuskan masuk rilis utama, `docs/penyalur.md` §5) |
| Pencairan dana & monitoring | ❌ | Belum ada (sudah diputuskan masuk rilis utama) |
| Keamanan role | ✅ | Middleware `role:penerima` terpasang 11 Desember 2026 |
| Privasi & legal | ❌ | Belum ada persetujuan data pribadi, kebijakan privasi, S&K |

---

## 3. Bug di kode saat ini (P0, bereskan dulu)

Semua poin di bagian ini memblokir rilis.

| # | Status | Masalah | Dampak | Lokasi |
|---|---|---|---|---|
| 3.1 | ⚠️ | **Model `PenerimaProfile` menunjuk ke tabel `penyalur_profile`**, dan `$fillable`-nya berisi kolom penyalur (`organization_name`, `contact_person`, ...) | Saat register, penerima dibuatkan baris di `penyalur_profile` (kemungkinan muncul di antrian verifikasi admin sebagai penyalur `pending`). Data profil penerima tidak pernah masuk ke `penerima_profile`. Semua fitur yang membaca profil (dashboard, kelengkapan, rekomendasi) selalu kosong | `app/Models/PenerimaProfile.php`, `AuthController@storeRegister` |
| 3.2 | ⚠️ | **Log status memakai kolom `from_status`/`to_status`**, padahal tabel hanya punya `status` (NOT NULL, tanpa default) | Kolom lama dibuang oleh `$fillable`, `status` kosong, insert gagal di MySQL strict mode. Karena ada di dalam transaksi, **seluruh lamaran ikut batal: penerima tidak bisa melamar** (cek di browser) | `BeasiswaPenerimaController@store`, `PersyaratanPenerimaController@reupload` & `@submit` |
| 3.3 | ⚠️ | `Application::$fillable` tidak memuat `submitted_at`. `ApplicationDocument` diisi `file_size_kb` padahal kolomnya `size_kb`, dan `mime_type` tidak diisi | `submitted_at` selalu `null` (urutan & audit lamaran hilang), ukuran dan tipe file dokumen tidak tercatat | `Application.php`, `BeasiswaPenerimaController@store`, `PersyaratanPenerimaController@reupload` |
| 3.4 | ⚠️ | Validasi profil memakai `education_level` huruf besar (`SD,SMP,...,S3`), enum di DB huruf kecil (`sd,...,s3`) | Simpan profil gagal / jenjang tidak cocok saat dibandingkan dengan beasiswa | `ProfilePenerimaController@update` |
| 3.5 | ⚠️ | Setelah simpan profil, redirect ke route `penerima.profil.show` yang **tidak ada** | Error 500 setiap kali penerima menyimpan profil | `ProfilePenerimaController@update` |
| 3.6 | ⚠️ | Filter jenjang memakai `whereJsonContains('education_levels', ...)`, padahal kolomnya `education_level` (enum, bukan JSON) | Error SQL saat penerima memfilter beasiswa per jenjang | `BeasiswaPenerimaController@index` |
| 3.7 | ⚠️ | **Upload ulang dokumen rusak di dua tempat.** Halaman Persyaratan memanggil `penerima.lamaran.reupload` (route `POST` dengan 1 parameter) memakai `PATCH` dan 2 parameter, padahal route yang benar bernama `lamaran.reupload`. Halaman detail lamaran memakai link `GET` ke route `POST`, dan method `LamaranPenerimaController@reupload` **tidak ada** | Penerima yang dokumennya ditolak **tidak bisa memperbaiki**. Akibatnya lamaran tertahan dan SPK penyalur ikut tertahan | `beasiswa-persyaratan.blade.php:203`, `lamaran/show.blade.php:280`, `routes/web.php` |
| 3.8 | ⚠️ | Dashboard membaca kolom yang tidak ada: `close_date` (seharusnya `end_date`), `identity_document_path` (seharusnya `student_id_path`), `dependents_count` (seharusnya `dependents`) | "Deadline mendekat" menampilkan semua lamaran aktif dengan sisa 0 hari. Persentase kelengkapan profil tidak pernah 100% | `DashboardPenerimaController` |
| 3.9 | ⚠️ | Detail lamaran menampilkan **skor SAW, ranking, dan label "masuk kuota"** segera setelah SPK dijalankan, sebelum penyalur menetapkan penerima dan sebelum `announcement_date`. `application_status_log` juga hampir selalu kosong karena bug 3.2 | Hasil bocor dan bisa berbeda dengan keputusan akhir (memicu komplain). Bertentangan dengan keputusan `docs/penyalur.md` §5.3 | `LamaranPenerimaController@show`, `lamaran/show.blade.php:115-160` |
| 3.10 | ⚠️ | Lonceng notifikasi di layout penerima memanggil route **penyalur** (`penyalur.notifikasi`, `markAllRead`, `dismiss`) | Klik "lihat semua" membuka halaman dengan layout penyalur. Begitu middleware role dipasang, notifikasi penerima jadi 403 | `penerima/layout/layout.blade.php:415-468` |
| 3.11 | ⚠️ | Notifikasi ke penyalur saat submit memakai kolom `message` (tabel memakai `body`) dan `json_encode` untuk `data` (dobel encode) | Error SQL saat submit lamaran draft | `PersyaratanPenerimaController@submit` |
| 3.12 | ⚠️ | Empty state halaman Persyaratan memanggil route `penerima.beasiswa.index` yang tidak ada | Penerima baru yang belum punya lamaran mendapat error 500 saat membuka menu Persyaratan | `beasiswa-persyaratan.blade.php:35` |
| 3.13 | ⚠️ | Link KTM di halaman profil memakai `Storage::url()` untuk file di disk `local` (privat) | Link KTM tidak bisa dibuka | `profile.blade.php:252` |
| 3.15 | ⚠️ | Format dokumen dibaca dari `allowed_formats`, padahal kolom dan cast di model bernama `allowed_types` | Pengaturan format dari penyalur diabaikan: validasi upload selalu jatuh ke default PDF saja, jadi pelamar ditolak saat upload JPG/PNG walaupun penyalur mengizinkannya | `BeasiswaPenerimaController@store`, `PersyaratanPenerimaController@reupload` |
| 3.14 | ✅ | ~~**Tidak ada pengecekan role.**~~ Selesai: middleware `role` (`EnsureUserRole`). Penyalur/admin bisa membuka `/penerima/*` dan melamar, penerima bisa membuka `/admin/*` | Celah keamanan utama (lihat `docs/admin.md` §4) | `routes/web.php` |

---

## 4. Fitur per area

Prioritas: **Wajib** = harus ada sebelum produksi · **Penting** = rilis berikutnya · **Nanti** = setelah produk berjalan

### 4.1 Akun & keamanan

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Daftar & login email + password | ✅ | | Validasi dan pesan sudah Bahasa Indonesia |
| Middleware role `penerima` | ✅ | | §3.14 |
| Lupa password / reset password | ❌ | Wajib | Tanpa ini, pelamar yang lupa password kehilangan akses ke lamarannya |
| Verifikasi email | ❌ | Wajib | Notifikasi email (4.7) tidak berguna kalau emailnya salah ketik |
| Ganti password dari profil | ❌ | Wajib | |
| Rate limit login & register | ❌ | Wajib | `throttle` di route login/register, cegah brute force dan spam akun |
| Login Google | ⚠️ | Penting | Tombol sudah ada di UI (commit terakhir), route/callback belum ada di `routes/web.php` (cek di browser) |
| Hapus akun | ❌ | Penting | Bagian dari hak subjek data (4.9) |
| Logout lewat `POST` | ⚠️ | Wajib | Layout penerima masih memakai `GET /logout` (`docs/admin.md` §4) |

### 4.2 Profil

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Form biodata, akademik, ekonomi, upload KTM | ⚠️ | Wajib | UI ada, penyimpanan rusak (§3.1, §3.4, §3.5, §3.13) |
| Indikator kelengkapan profil | ⚠️ | Wajib | Ada di dashboard, tapi salah hitung (§3.8) |
| Wajib profil lengkap sebelum melamar | ❌ | Wajib | Saat ini bisa melamar dengan profil kosong, penyalur tidak tahu siapa pelamarnya |
| Lihat/unduh KTM sendiri lewat route terlindungi | ❌ | Wajib | Ganti `Storage::url()` dengan route yang mengecek pemilik |
| Dokumen tersimpan yang bisa dipakai ulang | ❌ | Penting | KTM, KK, slip gaji diunggah sekali di profil lalu bisa dipilih saat melamar, tidak perlu upload ulang tiap beasiswa |
| Foto profil | ❌ | Nanti | |

### 4.3 Menemukan beasiswa

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Daftar beasiswa `Aktif` + pencarian nama/lembaga | ✅ | | Paginasi 10 |
| Filter "sedang dibuka" | ✅ | | |
| Filter jenjang | ⚠️ | Wajib | Error SQL (§3.6) |
| Detail beasiswa (kriteria, dokumen, FAQ, jadwal) | ✅ | | FAQ belum bisa diisi penyalur (`docs/penyalur.md` §4.1) |
| Label "kamu memenuhi syarat / tidak" per beasiswa | ❌ | Wajib | Dicocokkan dengan profil (jenjang, dan nanti syarat kelayakan dari `docs/penyalur.md` §4.1) |
| Rekomendasi sesuai jenjang | ⚠️ | Penting | Ada di dashboard, tapi profil selalu kosong (§3.1) |
| Filter kategori, urutkan berdasarkan deadline | ❌ | Penting | |
| Badge penyalur terverifikasi | ❌ | Penting | Membangun kepercayaan, lihat `docs/penyalur.md` §4.6 |
| Simpan/bookmark beasiswa + pengingat deadline | ❌ | Nanti | |
| Halaman beasiswa publik tanpa login | ❌ | Penting | Sekarang semua beasiswa di balik login, jadi tidak bisa dibagikan atau ditemukan lewat mesin pencari. Detail publik, tombol "Lamar" mengarah ke login |

### 4.4 Melamar

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Form isi nilai kriteria + upload dokumen syarat | ⚠️ | Wajib | Ada, tapi simpan gagal (§3.2, §3.3) |
| Validasi format & ukuran file di server | ✅ | | Berdasarkan `allowed_formats` & `max_size_kb` |
| Cegah melamar dua kali & di luar periode | ✅ | | Dicek di controller + unique index |
| Cek kelayakan sebelum melamar | ❌ | Wajib | Jenjang beasiswa vs jenjang profil belum dicek sama sekali |
| Simpan sebagai draft | ⚠️ | Penting | Logika submit draft ada (`PersyaratanPenerimaController@submit`), tapi tidak ada yang pernah membuat draft: form langsung `submitted` |
| Ringkasan sebelum kirim | ❌ | Penting | Pelamar melihat ulang semua isian sebelum lamaran terkunci |
| Nilai kriteria yang bisa dipertanggungjawabkan | ❌ | Wajib | Nilai `number` (IPK, penghasilan) diketik bebas oleh pelamar dan langsung dipakai SPK. Minimal: tiap kriteria ditautkan ke dokumen buktinya agar penyalur bisa mencocokkan, atau diisi otomatis dari profil |
| Tarik lamaran (withdraw) sebelum deadline | ❌ | Penting | Status baru `withdrawn` |
| Ubah lamaran sebelum diperiksa | ❌ | Nanti | |
| Bukti lamaran (nomor lamaran, waktu kirim) | ❌ | Penting | Ditampilkan di halaman + dikirim lewat email |

### 4.5 Dokumen & perbaikan

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Lihat status tiap dokumen + catatan penolakan | ✅ | | Di halaman Persyaratan dan detail lamaran |
| Upload ulang dokumen yang ditolak | ⚠️ | Wajib | Rusak (§3.7). Gabungkan dua jalur jadi satu route |
| Tenggat perbaikan dokumen | ❌ | Wajib | Pasangan dari `docs/penyalur.md` §4.2. Tampilkan sisa waktu dengan jelas |
| Status "gugur administrasi" beserta alasannya | ❌ | Wajib | Pasangan dari `docs/penyalur.md` §4.2 |
| Buka dokumen sendiri lewat route terlindungi | ❌ | Wajib | Pelamar perlu mengecek file yang sudah diunggah |

### 4.6 Status & hasil seleksi

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Daftar lamaran + detail per lamaran | ✅ | | |
| Riwayat status (timeline) | ⚠️ | Wajib | Tampilannya ada, datanya kosong karena §3.2 |
| Sembunyikan skor & ranking sampai pengumuman | ❌ | Wajib | §3.9. Setelah diumumkan, boleh tampilkan skor milik sendiri tanpa data pelamar lain |
| Hasil mengikuti `announcement_date` | ❌ | Wajib | Keputusan `docs/penyalur.md` §5.3 |
| Konfirmasi terima / tolak tawaran dengan batas waktu | ❌ | Wajib | Keputusan `docs/penyalur.md` §5.2 |
| Status cadangan (waitlist) + kabar saat naik | ❌ | Wajib | Keputusan `docs/penyalur.md` §5.2 |
| Jadwal tahap lanjutan (wawancara/tes) + hasilnya | ❌ | Wajib | Keputusan `docs/penyalur.md` §5.1 |
| Alasan / pesan untuk yang tidak lolos | ❌ | Penting | Minimal "tidak lolos tahap X" |
| Surat keputusan / sertifikat penerima (PDF) | ❌ | Nanti | |

### 4.7 Notifikasi

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Notifikasi in-app (lonceng) | ⚠️ | Wajib | Ada, tapi lewat route penyalur (§3.10) dan `data` dobel encode (CLAUDE.md, Gotchas) |
| Halaman & route notifikasi khusus penerima | ❌ | Wajib | `penerima.notifikasi.*` |
| Notifikasi email | ❌ | Wajib | Dokumen ditolak, tenggat perbaikan, hasil, tawaran, cadangan naik. Keputusan `docs/penyalur.md` §5.6. Butuh queue worker di server produksi |
| Pengingat otomatis (H-3 deadline, H-1 batas konfirmasi) | ❌ | Penting | Lewat scheduler |
| Pengaturan notifikasi | ❌ | Nanti | |

### 4.8 Setelah diterima

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Data rekening penerima | ❌ | Wajib | Dibutuhkan untuk pencatatan penyaluran dana. Data sensitif: simpan terenkripsi |
| Jadwal pencairan + konfirmasi "sudah diterima" / lapor "belum masuk" | ❌ | Wajib | Keputusan `docs/penyalur.md` §5.4 |
| Upload laporan monitoring (mis. KHS per semester) | ❌ | Wajib | Keputusan `docs/penyalur.md` §5.4 |
| Banding atas penghentian beasiswa | ❌ | Penting | Masuk pusat laporan admin (`docs/admin.md` §2.4) |
| Lapor penyalur / beasiswa mencurigakan | ❌ | Penting | Masuk pusat laporan admin (`docs/admin.md` §2.4) |

### 4.9 Privasi & legal

Scholr memproses data pribadi (NIK di KTM/KK, penghasilan orang tua, rekening). Di Indonesia ini tunduk pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.

| Fitur | Status | Prioritas | Keterangan |
|---|---|---|---|
| Kebijakan privasi & syarat ketentuan | ❌ | Wajib | Ditautkan di halaman register dan footer |
| Persetujuan eksplisit saat register & saat melamar | ⚠️ | Wajib | Ada checkbox `confirm` di form lamaran, tapi isinya pernyataan kebenaran data, bukan persetujuan pembagian data ke penyalur |
| Unduh data sendiri & hapus akun | ❌ | Penting | |
| Batas penyimpanan dokumen | ❌ | Nanti | Pasangan dari `docs/penyalur.md` §4.7 |

### 4.10 Kualitas & kesiapan teknis

| Hal | Status | Prioritas | Keterangan |
|---|---|---|---|
| Test fitur alur penerima (register → profil → lamar → upload ulang → hasil) | ❌ | Wajib | Test yang ada masih contoh bawaan Laravel. Bug §3.1 sampai §3.12 akan langsung tertangkap oleh test sederhana |
| Halaman error 403/404/419/500 berbahasa Indonesia | ❌ | Wajib | |
| Migrasi tampilan ke `layouts/app` + komponen `x-*` | ❌ | Penting | View penerima masih memakai class Tailwind bawaan (`teal-*`, `slate-*`), melanggar `.claude/rules/ui-components.md`. Bisa sekalian dengan perbaikan halaman yang disentuh |
| Tampilan mobile | ❌ | Wajib | Mayoritas pelamar membuka dari HP. Perlu dicek tiap halaman (cek di browser) |
| Hapus view & kode sisa | ❌ | Penting | `penerima/a.blade.php` dan `penerima/status-lamaran.blade.php` tidak dipanggil controller mana pun. `BeasiswaPenerimaController@beasiswaPersyaratan` tidak punya route |
| Bersihkan `formatsToMimes` ganda | ❌ | Nanti | Sama persis di `BeasiswaPenerimaController` dan `PersyaratanPenerimaController` |
| Query dashboard | ⚠️ | Nanti | Lamaran user diambil 3 kali dalam satu request |

---

## 5. Perubahan database yang dibutuhkan

Sesuai `.claude/rules/database.md`: Claude hanya membuat file migration, pemilik project yang menjalankan.

| Perubahan | Untuk |
|---|---|
| Tidak ada migration untuk §3.1: cukup perbaiki `$table` dan `$fillable` di model. **Tapi** baris `penyalur_profile` milik akun penerima yang sudah terlanjur dibuat perlu dibersihkan (pemilik project, manual) | 3.1 |
| Status lamaran baru `withdrawn` (enum `applications.status` dan `application_status_log.status`) | 4.4 |
| Status lamaran dari `docs/penyalur.md` §6 (`disqualified`, `shortlisted`, `offered`, `confirmed`, `declined`, `waitlisted`, `terminated`) juga harus ditambahkan ke enum `application_status_log.status` | 4.5, 4.6 |
| Kolom `email_verified_at` di `users` sudah ada dari migration bawaan, tinggal dipakai | 4.1 |
| Tabel `penerima_bank_accounts` (user, bank, nomor rekening terenkripsi, nama pemilik) | 4.8 |
| Tabel `penerima_documents` (user, jenis, file, terverifikasi) | 4.2 dokumen pakai ulang |
| Kolom `consented_at` di `users` dan `applications` | 4.9 |
| Kolom `application_number` di `applications` | 4.4 bukti lamaran |

---

## 6. Urutan pengembangan

| Fase | Isi | Status |
|---|---|---|
| 1 | Bereskan P0 (§3): model profil, log status, `$fillable`, redirect profil, filter jenjang, upload ulang, dashboard, route notifikasi penerima, sembunyikan skor | ❌ |
| 2 | Keamanan: middleware role, route terlindungi untuk dokumen & KTM, logout `POST`, rate limit (bersama `docs/admin.md` §4) | ❌ |
| 3 | Test fitur alur penerima, supaya fase berikutnya tidak merusak alur yang sudah jalan | ❌ |
| 4 | Akun: lupa password, verifikasi email, ganti password, kebijakan privasi + persetujuan | ❌ |
| 5 | Melamar yang benar: wajib profil lengkap, cek kelayakan, nilai kriteria terhubung ke bukti, ringkasan sebelum kirim, bukti lamaran | ❌ |
| 6 | Notifikasi email + pengumuman terjadwal + tenggat perbaikan dokumen (bersama fase 3-4 `docs/penyalur.md`) | ❌ |
| 7 | Hasil: konfirmasi tawaran, cadangan, tahap lanjutan (bersama fase 5 `docs/penyalur.md`) | ❌ |
| 8 | Setelah diterima: rekening, konfirmasi pencairan, laporan monitoring, banding | ❌ |
| 9 | Halaman beasiswa publik, migrasi UI ke `layouts/app`, cek mobile, bersihkan view sisa | ❌ |

Fase 1 sampai 5 adalah batas minimum untuk naik ke produksi. Fase 6 sampai 8 wajib menurut keputusan rilis utama (`docs/penyalur.md` §5), jadi rilis publik sebaiknya menunggu fase 8.
