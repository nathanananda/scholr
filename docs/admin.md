# Role Admin · Job Desc & Rencana Pengembangan

Dokumen ini menjelaskan apa saja tugas admin di Scholr, aturan mainnya, dan urutan pengembangannya. Dipakai sebagai acuan sebelum membangun fitur admin apa pun.

Terakhir diperbarui: 11 Desember 2026 (Tier 1, 2, dan 3 selesai, lihat §8).

---

## 1. Peran admin

Admin adalah **penjaga kepercayaan** di Scholr. Admin tidak ikut menyeleksi pelamar dan tidak mengelola beasiswa milik penyalur. Tugasnya memastikan:

- **Penerima** aman dari beasiswa palsu, penyalur fiktif, dan penipuan (misalnya beasiswa yang meminta biaya).
- **Penyalur** diperlakukan adil: setiap tindakan terhadap mereka punya alasan, diberitahukan, dan bisa dibanding.

### Prinsip setiap tindakan admin

1. **Ada alasannya.** Tindakan yang merugikan pihak lain (tolak, tangguhkan, suspend) wajib disertai alasan tertulis.
2. **Diberitahukan.** Pihak yang terkena, dan pihak lain yang terdampak (misalnya pelamar beasiswa yang ditangguhkan), mendapat notifikasi.
3. **Tercatat.** Setiap tindakan masuk log aktivitas admin (siapa, kapan, apa, terhadap siapa, alasannya).
4. **Bisa dipulihkan.** Pakai status (tangguhkan, suspend), bukan menghapus data. Data tetap ada sebagai bukti kalau terjadi sengketa.
5. **Bisa dibanding.** Pihak yang terkena tindakan bisa mengajukan banding.

---

## 2. Daftar tugas

Legenda status: ✅ sudah ada · ⚠️ sebagian · ❌ belum ada

### 2.1 Verifikasi penyalur ✅

| Tugas | Status | Catatan |
|---|---|---|
| Melihat antrian penyalur (`pending`, `verified`, `rejected`) | ✅ | `VerifikasiAdminController@index` |
| Antrian hanya berisi profil akun penyalur yang sudah diisi | ✅ | Scope `PenyalurProfile::siapDiverifikasi()`. Sebelumnya profil kosong dari register (dan profil penerima, bug `docs/penerima.md` §3.1) ikut masuk |
| Keputusan hanya untuk profil `pending`, tidak bisa diputuskan dua kali | ✅ | `VerifikasiAdminController@alreadyDecided` |
| Approve penyalur + notifikasi | ✅ | |
| Tolak penyalur dengan catatan + notifikasi | ✅ | Catatan wajib diisi |
| Checklist verifikasi (NPWP, KTP penanggung jawab, kontak, legalitas/website) | ✅ | `PenyalurProfile::CHECKLIST`, semua wajib dicentang sebelum verifikasi, disimpan di `verification_checklist` |
| Verifikasi ulang otomatis saat data penting berubah (nama lembaga, NPWP, penanggung jawab) | ✅ | `PenyalurProfile::SENSITIVE_FIELDS` (+ jenis lembaga, KTP PJ). Status kembali ke `pending` dan semua fitur beasiswa dikunci sampai dicek ulang (keputusan pemilik, 11 Des 2026) |
| Badge "Penyalur terverifikasi" di halaman beasiswa untuk penerima | ✅ | Daftar & detail beasiswa penerima, juga di daftar beasiswa admin (`design.md` §8) |

### 2.2 Moderasi beasiswa ✅

| Tugas | Status | Catatan |
|---|---|---|
| Daftar semua beasiswa (cari, filter status) + detail, read-only | ✅ | `BeasiswaAdminController`, menu "Beasiswa". Dasar untuk takedown |
| Mode moderasi yang bisa diatur | ✅ | Menu "Pengaturan" (`settings.moderation_mode`), plus tanda "wajib review" per penyalur di detail akun (`penyalur_profile.requires_review`) |
| Antrian review beasiswa (saat mode "sebelum tayang") | ✅ | Menu "Antrian review". Penyalur yang mengubah Draft ke status lain dikirim ke antrian (tetap Draft). Disetujui = langsung `Aktif`; ditolak = tetap Draft dengan catatan, penyalur bisa mengirim ulang. Beasiswa yang sudah disetujui **tidak** direview ulang saat diedit (diawasi lewat laporan & penangguhan) |
| Menangguhkan (takedown) beasiswa dengan alasan | ✅ | Status `Ditangguhkan`, data tidak dihapus. Penyalur tidak bisa mengubah, menghapus, memeriksa dokumen, menjalankan SPK, atau menetapkan penerima |
| Notifikasi ke penyalur **dan semua pelamarnya** saat beasiswa ditangguhkan | ✅ | In-app + email. | Pelamar jangan dibiarkan menunggu tanpa kepastian |
| Memulihkan beasiswa yang ditangguhkan | ✅ | Kembali ke status sebelum ditangguhkan |
| Aturan konten yang terlihat publik, misalnya "beasiswa tidak boleh memungut biaya pendaftaran" | ✅ | Halaman publik `/aturan-beasiswa` (link di footer landing). **Isinya draf, perlu ditinjau pemilik** |

### 2.3 Moderasi akun ✅

| Tugas | Status | Catatan |
|---|---|---|
| Kolom `users.status` (`active`, `suspended`) | ✅ | Ditegakkan di login & middleware `active`, diubah dari menu Akun |
| Daftar akun (cari, filter role & status) + detail | ✅ | `AkunAdminController`, menu "Akun" |
| Suspend akun penyalur dengan alasan | ✅ | |
| Saat penyalur di-suspend: semua beasiswa aktifnya ikut ditangguhkan + pelamar diberi tahu | ✅ | Beasiswa `Aktif`/`Seleksi`, ditandai `taken_down_with_account`, dipulihkan otomatis saat akun diaktifkan |
| User yang di-suspend tidak bisa login dan melihat alasan suspend | ✅ | Alasan tampil di halaman login (`EnsureUserActive::messageFor`) |
| Mengaktifkan kembali akun | ✅ | |
| Suspend akun penerima (misalnya dokumen palsu) | ✅ | Diputuskan §3.3. Lamarannya tetap tersimpan dan **masih ikut seleksi**: belum ada cara mengeluarkannya dari SPK (lihat `docs/penyalur.md` §4.2 gugur administrasi) |

### 2.4 Pusat laporan, keluhan & kritik ✅

| Tugas | Status | Catatan |
|---|---|---|
| Penerima melaporkan beasiswa/penyalur | ✅ | Menu "Laporan & bantuan" (`LaporanController`), juga tautan "Laporkan beasiswa ini" di detail beasiswa. Kategori & objek yang boleh dilaporkan ada di `Report::CATEGORIES` |
| Penyalur melaporkan pelamar | ✅ | Kategori "Dugaan dokumen palsu", hanya pelamar di beasiswa miliknya |
| Kritik & saran umum dari penerima maupun penyalur | ✅ | Wajib login (keputusan §3.5) |
| Penerima melaporkan dana beasiswa belum masuk | ⚠️ | Penerima yang diterima bisa melapor. Admin membuka thread terpisah ke penyalur ("Minta konfirmasi penyalur", kategori `konfirmasi_dana`) dan penyalur membalas dengan bukti transfer sebagai lampiran. Belum ada catatan pencairan terstruktur karena fitur penyaluran dana (`docs/penyalur.md` §4.4) belum dibangun |
| Banding penerima atas penghentian beasiswa | ❌ | Menunggu fitur monitoring penerima (`docs/penyalur.md` §4.4). Tinggal tambah kategori di `Report::CATEGORIES` |
| Banding atas penolakan verifikasi, penangguhan beasiswa, atau suspend akun | ✅ | Kategori banding (`is_appeal`). Banding suspend lewat `/banding-akun`: dibuka hanya setelah email & password terbukti benar di login, karena pemilik akun tidak bisa masuk. Admin menerima banding langsung dari laporan: verifikasi ulang, pulihkan beasiswa, aktifkan akun |
| Isi laporan: kategori, deskripsi, lampiran bukti, tautan ke objek yang dilaporkan | ✅ | Lampiran JPG/PNG/PDF maks. 5 MB di disk `local` (privat), diunduh lewat `laporan.lampiran` |
| Status laporan: `Baru` → `Diproses` → `Selesai` / `Ditolak` | ✅ | Menutup laporan wajib dengan catatan untuk pelapor. Laporan mendesak (pungutan biaya, dokumen palsu) di urutan teratas |
| Thread balasan antara admin dan pelapor | ✅ | Pelapor dapat notifikasi + email setiap balasan. Sidebar admin menghitung laporan yang menunggu balasan admin |
| Identitas pelapor **tidak** ditampilkan ke pihak yang dilaporkan | ✅ | Laporan hanya bisa dibuka pelapor dan admin. Form tindakan mengingatkan admin agar tidak menyebut nama pelapor. Pengecualian: "dana belum masuk" (nama penerima disebut ke penyalur, sudah dijelaskan ke pelapor) |
| Mengambil tindakan langsung dari laporan (tangguhkan beasiswa, suspend akun), tercatat di laporan | ✅ | Memakai aksi yang sama dengan menu Beasiswa/Akun (`report_id`), dicatat sebagai pesan sistem di thread |

### 2.5 Akses baca hasil seleksi ✅

| Tugas | Status | Catatan |
|---|---|---|
| Melihat ranking & perhitungan SAW/SMART suatu beasiswa (read-only) | ✅ | `admin.beasiswa.hasil-seleksi`: peringkat SAW vs SMART + rincian per kriteria. Untuk menjawab keluhan "seleksinya tidak adil" dengan data |

### 2.6 Log aktivitas admin ✅

| Tugas | Status | Catatan |
|---|---|---|
| Mencatat semua tindakan admin | ✅ | `AdminActivityLog::record()`: verifikasi, suspend/aktifkan, tangguhkan/pulihkan, review, wajib review, mode moderasi, status laporan |
| Halaman riwayat aktivitas (filter per admin, per objek) | ✅ | Menu "Log aktivitas", juga 5 terbaru di dashboard dan riwayat per akun |

### 2.7 Dashboard admin ✅

| Tugas | Status | Catatan |
|---|---|---|
| Antrian verifikasi penyalur | ✅ | Dibuat ulang mengikuti `design.md` |
| Ringkasan platform (penyalur terverifikasi, beasiswa aktif, penerima terdaftar) | ✅ | Data asli dari database |
| Beasiswa yang baru tayang + jumlah beasiswa buka & tahap seleksi | ✅ | Data asli, link ke daftar beasiswa admin |
| Akun di-suspend, beasiswa ditangguhkan, aktivitas admin terbaru | ✅ | Data asli |
| Laporan baru, banding, antrian review beasiswa | ✅ | Kotak ringkasan + kartu "Laporan perlu ditangani" |

Dashboard sekarang hanya berisi data asli.

---

## 3. Keputusan

| # | Pertanyaan | Keputusan |
|---|---|---|
| 3.1 | Moderasi beasiswa: sebelum atau setelah tayang? | **Fleksibel.** Mode bisa diatur oleh admin: `setelah_tayang` (beasiswa dari penyalur terverifikasi langsung tayang, admin bertindak bila ada laporan) atau `sebelum_tayang` (setiap beasiswa direview dulu). Usulan teknis: satu pengaturan global, ditambah opsi "wajib review" per penyalur (mis. penyalur baru atau yang pernah dilaporkan). |
| 3.2 | Perlu banding? | **Ya.** Untuk penolakan verifikasi, penangguhan beasiswa, dan suspend akun. |
| 3.3 | Suspend akun penerima? | **Ya** (11 Des 2026). Penyalur dan penerima sama-sama bisa di-suspend dengan alasan. |
| 3.4 | Satu admin atau ada superadmin yang mengelola admin lain? | **Belum diputuskan.** |
| 3.5 | Boleh kirim kritik tanpa login? | **Tidak** (11 Des 2026). Kritik, saran, dan laporan hanya dari user yang login. Satu-satunya pengecualian adalah banding suspend akun, yang dibuka setelah password terbukti benar. |

---

## 4. Prasyarat keamanan (kerjakan paling awal)

Temuan dari kode saat ini. Harus beres sebelum fitur admin lain ditambah.

1. ✅ **Route belum dicek role-nya.** *Selesai: middleware `role` (`EnsureUserRole`) di grup admin, penyalur, penerima. Route notifikasi penyalur sementara juga terbuka untuk penerima (`docs/penerima.md` §3.10).* `/admin/*` dan `/penerima/*` hanya dilindungi `auth`. Penerima atau penyalur yang login bisa membuka halaman admin dan meng-approve penyalur, termasuk dirinya sendiri. Perlu middleware role (mis. `role:admin`) di setiap grup route.
2. ✅ **Status suspend belum ditegakkan.** *Selesai: dicek di `AuthController@authenticate` dan middleware `active` (`EnsureUserActive`).* User `suspended` masih bisa login. Perlu dicek di `AuthController@authenticate` dan lewat middleware untuk sesi yang sudah berjalan.
3. **Logout masih `GET`.** Sebaiknya `POST` dengan CSRF agar tidak bisa dipicu dari link luar. (Layout baru sudah memakai `POST`; route `GET` lama masih dipertahankan untuk layout penyalur/penerima yang belum dimigrasi.)

---

## 5. Perubahan database yang dibutuhkan

Sesuai `.claude/rules/database.md`: Claude hanya membuat file migration, pemilik project yang menjalankan.

| Perubahan | Untuk |
|---|---|
| ✅ Tambah nilai `Ditangguhkan` di enum `scholarships.status` + kolom `takedown_reason`, `taken_down_at`, `taken_down_by` (+ `status_before_takedown`, `taken_down_with_account`) · `2026_12_11_134747_add_takedown_columns_to_scholarships_table` | §2.2 |
| ✅ Kolom review beasiswa (`review_status`, `review_note`, `submitted_for_review_at`, `reviewed_at`, `reviewed_by`) + `penyalur_profile.requires_review` · `2026_12_11_140351_add_review_columns_for_moderation` | §2.2 mode `sebelum_tayang` |
| ✅ Tabel `settings` (`key`, `value`) · `2026_12_11_140351_create_settings_table` | §3.1 |
| ✅ Kolom `users.suspended_reason`, `suspended_at`, `suspended_by` · `2026_12_11_134744_add_suspension_columns_to_users_table` | §2.3 |
| ✅ Tabel `reports` (pelapor, kategori, jenis objek + id objek, deskripsi, status, ditangani oleh, `parent_id` untuk thread ke penyalur) · `2026_12_11_140349_create_reports_table` | §2.4 |
| ✅ Tabel `report_messages` (thread balasan + lampiran) · `2026_12_11_140350_create_report_messages_table` | §2.4 |
| ✅ Tabel `admin_activity_logs` (admin, aksi, jenis objek + id objek, alasan, waktu) · `2026_12_11_134742_create_admin_activity_logs_table` | §2.6 |
| ✅ Kolom `penyalur_profile.verification_checklist` (JSON) · `2026_12_11_134750_add_verification_checklist_to_penyalur_profile_table` | §2.1 |

---

## 6. Urutan pengembangan

| Fase | Isi | Status |
|---|---|---|
| 0 | Layout admin & dashboard baru mengikuti `design.md` | ✅ |
| 1 | Prasyarat keamanan (§4): middleware role, cek suspend, logout `POST` | ⚠️ Tinggal logout `POST` |
| 2 | Log aktivitas admin (§2.6). Dibangun lebih dulu supaya semua fitur berikutnya langsung tercatat | ✅ |
| 3 | Moderasi akun: suspend & aktifkan kembali (§2.3) | ✅ |
| 4 | Moderasi beasiswa: tangguhkan, pulihkan, mode moderasi (§2.2) | ✅ |
| 5 | Pusat laporan & banding (§2.4) | ✅ |
| 6 | Penguatan verifikasi penyalur (§2.1) dan akses baca hasil seleksi (§2.5) | ✅ |
| 7 | Restyle halaman verifikasi penyalur (`admin/verifikasi/*`) mengikuti `design.md` | ❌ |

## 7. Halaman admin (target)

| Menu | Isi |
|---|---|
| Dashboard | Antrian pekerjaan: verifikasi, laporan baru, review beasiswa |
| Verifikasi penyalur | Antrian + detail + checklist |
| Beasiswa | Semua beasiswa, filter status, tangguhkan/pulihkan, antrian review |
| Akun | Daftar penyalur & penerima, suspend/aktifkan |
| Laporan | Kotak masuk laporan, keluhan, kritik, dan banding |
| Log aktivitas | Riwayat tindakan admin |
| Pengaturan | Mode moderasi beasiswa |

Menu hanya ditampilkan di sidebar **setelah halamannya benar-benar ada** (tidak boleh ada link ke halaman yang belum dibuat).

---

## 8. Prioritas: usaha vs dampak

Fitur yang belum ada dikelompokkan dari yang paling mudah tapi dampaknya besar. Usaha: **S** < 1 hari, **M** 2 sampai 4 hari, **L** 1 sampai 2 minggu.

### Tier 1 · mudah, dampak besar (tanpa migration) ✅ selesai 11 Desember 2026

| # | Fitur | Status |
|---|---|---|
| 1 | Middleware role di semua grup route | ✅ |
| 2 | Tegakkan suspend saat login + middleware | ✅ |
| 3 | Rapikan antrian verifikasi (hanya penyalur, profil terisi, tidak bisa diputuskan dua kali, `data` notifikasi tanpa `json_encode`) | ✅ |
| 4 | Badge "Penyalur terverifikasi" untuk penerima | ✅ |
| 5 | Daftar semua beasiswa + detail (read-only) | ✅ |
| 6 | Hasil seleksi SAW/SMART read-only | ✅ |
| 7 | Hapus bagian dummy dari dashboard | ✅ |

### Tier 2 · sedang, dampak besar ✅ selesai 11 Desember 2026

Keputusan pemilik: suspend berlaku untuk penyalur & penerima, email lewat queue, verifikasi ulang mengunci semua fitur penyalur.

| # | Fitur | Usaha | Migration |
|---|---|---|---|
| 8 | Daftar akun + suspend/aktifkan dengan alasan (§2.3) | M | Ya |
| 9 | Log aktivitas admin (§2.6), dibangun sebelum #8 dan #10 | M | Ya |
| 10 | Tangguhkan/pulihkan beasiswa + notifikasi pelamar (§2.2) | M | Ya |
| 11 | Verifikasi ulang saat data penting penyalur berubah (§2.1) | S–M | Tidak |
| 12 | Checklist verifikasi (§2.1) | M | Ya |
| 13 | Email untuk tindakan admin | M | Tidak (butuh setup mail + queue) |

### Tier 3 · besar ✅ selesai 11 Desember 2026

Keputusan pemilik: kritik & saran wajib login (§3.5).

| # | Fitur | Status |
|---|---|---|
| 14 | Pusat laporan + banding + thread (§2.4) | ✅ |
| 15 | Mode moderasi "sebelum tayang" + antrian review + pengaturan + aturan beasiswa publik (§2.2) | ✅ |
| 16 | Menengahi laporan "dana belum masuk" | ⚠️ Lewat thread ke penyalur. Catatan pencairan terstruktur menunggu fitur penyaluran dana |

### Belum tercatat di bagian lain

| Fitur | Usaha | Catatan |
|---|---|---|
| Kelola akun admin | M | Menunggu keputusan §3.4. Sekarang admin hanya bisa dibuat lewat database |
| Statistik platform + ekspor | M | Datanya sudah ada |
| Banner pengumuman ke semua user / per role | S–M | |
| Kelola konten landing (`LandingContent.php`) | M | Nanti |
| Master data kategori & jenjang | M | Nanti, sekarang enum |
