# Role Admin · Job Desc & Rencana Pengembangan

Dokumen ini menjelaskan apa saja tugas admin di Scholr, aturan mainnya, dan urutan pengembangannya. Dipakai sebagai acuan sebelum membangun fitur admin apa pun.

Terakhir diperbarui: 10 Desember 2026.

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

### 2.1 Verifikasi penyalur ✅ (perlu diperkuat)

| Tugas | Status | Catatan |
|---|---|---|
| Melihat antrian penyalur (`pending`, `verified`, `rejected`) | ✅ | `VerifikasiAdminController@index` |
| Approve penyalur + notifikasi | ✅ | |
| Tolak penyalur dengan catatan + notifikasi | ✅ | Catatan wajib diisi |
| Checklist verifikasi (NPWP, KTP penanggung jawab, kontak, legalitas/website) | ❌ | Admin mencentang poin per poin, hasilnya disimpan |
| Verifikasi ulang otomatis saat data penting berubah (nama lembaga, NPWP, penanggung jawab) | ❌ | Status kembali ke `pending` |
| Badge "Penyalur terverifikasi" di halaman beasiswa untuk penerima | ❌ | |

### 2.2 Moderasi beasiswa ❌

| Tugas | Status | Catatan |
|---|---|---|
| Mode moderasi yang bisa diatur | ❌ | Lihat keputusan §3.1 |
| Antrian review beasiswa (saat mode "sebelum tayang") | ❌ | Setujui atau tolak dengan alasan |
| Menangguhkan (takedown) beasiswa dengan alasan | ❌ | Status baru `Ditangguhkan`, data tidak dihapus |
| Notifikasi ke penyalur **dan semua pelamarnya** saat beasiswa ditangguhkan | ❌ | Pelamar jangan dibiarkan menunggu tanpa kepastian |
| Memulihkan beasiswa yang ditangguhkan | ❌ | |
| Aturan konten yang terlihat publik, misalnya "beasiswa tidak boleh memungut biaya pendaftaran" | ❌ | Jadi dasar alasan takedown |

### 2.3 Moderasi akun ⚠️

| Tugas | Status | Catatan |
|---|---|---|
| Kolom `users.status` (`active`, `suspended`) | ⚠️ | Kolom sudah ada di database, tapi belum dipakai di mana pun |
| Suspend akun penyalur dengan alasan | ❌ | |
| Saat penyalur di-suspend: semua beasiswa aktifnya ikut ditangguhkan + pelamar diberi tahu | ❌ | |
| User yang di-suspend tidak bisa login dan melihat alasan suspend | ❌ | Dicek saat login dan di setiap request (middleware) |
| Mengaktifkan kembali akun | ❌ | |
| Suspend akun penerima (misalnya dokumen palsu) | ❌ | Belum diputuskan, lihat §3.3 |

### 2.4 Pusat laporan, keluhan & kritik ❌

| Tugas | Status | Catatan |
|---|---|---|
| Penerima melaporkan beasiswa/penyalur | ❌ | Contoh: diminta biaya, tidak ada kabar, data mencurigakan |
| Penyalur melaporkan pelamar | ❌ | Contoh: dokumen palsu |
| Kritik & saran umum dari penerima maupun penyalur | ❌ | |
| Penerima melaporkan dana beasiswa belum masuk | ❌ | Dari fitur penyaluran dana (`docs/penyalur.md` §4.4). Admin menengahi dengan melihat catatan pencairan dan bukti transfer |
| Banding penerima atas penghentian beasiswa | ❌ | Dari fitur monitoring penerima (`docs/penyalur.md` §4.4) |
| Banding atas penolakan verifikasi, penangguhan beasiswa, atau suspend akun | ❌ | Diputuskan: **ada** (§3.2). Dibuat sebagai jenis laporan khusus |
| Isi laporan: kategori, deskripsi, lampiran bukti, tautan ke objek yang dilaporkan | ❌ | |
| Status laporan: `Baru` → `Diproses` → `Selesai` / `Ditolak` | ❌ | |
| Thread balasan antara admin dan pelapor | ❌ | |
| Identitas pelapor **tidak** ditampilkan ke pihak yang dilaporkan | ❌ | Supaya penerima berani melapor |
| Mengambil tindakan langsung dari laporan (tangguhkan beasiswa, suspend akun), tercatat di laporan | ❌ | |

### 2.5 Akses baca hasil seleksi ❌

| Tugas | Status | Catatan |
|---|---|---|
| Melihat ranking & perhitungan SAW/SMART suatu beasiswa (read-only) | ❌ | Untuk menjawab keluhan "seleksinya tidak adil" dengan data |

### 2.6 Log aktivitas admin ❌

| Tugas | Status | Catatan |
|---|---|---|
| Mencatat semua tindakan admin | ❌ | Siapa, kapan, aksi, objek, alasan |
| Halaman riwayat aktivitas (filter per admin, per objek) | ❌ | |

### 2.7 Dashboard admin ⚠️

| Tugas | Status | Catatan |
|---|---|---|
| Antrian verifikasi penyalur | ✅ | Dibuat ulang mengikuti `design.md` |
| Ringkasan platform (penyalur terverifikasi, beasiswa aktif, penerima terdaftar) | ✅ | Data asli dari database |
| Laporan baru yang belum ditangani | ⚠️ | Tampilan sudah ada, isi masih **dummy** |
| Banding yang menunggu keputusan | ⚠️ | Tampilan sudah ada, isi masih **dummy** |
| Moderasi beasiswa (mode, antrian review, jumlah ditangguhkan) | ⚠️ | Tampilan sudah ada, isi masih **dummy** |
| Akun yang disuspend | ⚠️ | Tampilan sudah ada, isi masih **dummy** |
| Aktivitas admin terbaru | ⚠️ | Tampilan sudah ada, isi masih **dummy** |

Data dummy dashboard ada di `app/Support/AdminDashboardDummy.php` (satu method per fitur) dan diberi label "Data contoh" di tampilan. Saat sebuah fitur dibangun, ganti method-nya dengan query asli dan hapus labelnya. **Semua dummy wajib hilang sebelum production.**

---

## 3. Keputusan

| # | Pertanyaan | Keputusan |
|---|---|---|
| 3.1 | Moderasi beasiswa: sebelum atau setelah tayang? | **Fleksibel.** Mode bisa diatur oleh admin: `setelah_tayang` (beasiswa dari penyalur terverifikasi langsung tayang, admin bertindak bila ada laporan) atau `sebelum_tayang` (setiap beasiswa direview dulu). Usulan teknis: satu pengaturan global, ditambah opsi "wajib review" per penyalur (mis. penyalur baru atau yang pernah dilaporkan). |
| 3.2 | Perlu banding? | **Ya.** Untuk penolakan verifikasi, penangguhan beasiswa, dan suspend akun. |
| 3.3 | Suspend akun penerima? | **Belum diputuskan.** |
| 3.4 | Satu admin atau ada superadmin yang mengelola admin lain? | **Belum diputuskan.** |
| 3.5 | Boleh kirim kritik tanpa login? | **Belum diputuskan.** Usulan: hanya user yang sudah login (mencegah spam). |

---

## 4. Prasyarat keamanan (kerjakan paling awal)

Temuan dari kode saat ini. Harus beres sebelum fitur admin lain ditambah.

1. **Route belum dicek role-nya.** `/admin/*` dan `/penerima/*` hanya dilindungi `auth`. Penerima atau penyalur yang login bisa membuka halaman admin dan meng-approve penyalur, termasuk dirinya sendiri. Perlu middleware role (mis. `role:admin`) di setiap grup route.
2. **Status suspend belum ditegakkan.** User `suspended` masih bisa login. Perlu dicek di `AuthController@authenticate` dan lewat middleware untuk sesi yang sudah berjalan.
3. **Logout masih `GET`.** Sebaiknya `POST` dengan CSRF agar tidak bisa dipicu dari link luar. (Layout baru sudah memakai `POST`; route `GET` lama masih dipertahankan untuk layout penyalur/penerima yang belum dimigrasi.)

---

## 5. Perubahan database yang dibutuhkan

Sesuai `.claude/rules/database.md`: Claude hanya membuat file migration, pemilik project yang menjalankan.

| Perubahan | Untuk |
|---|---|
| Tambah nilai `Ditangguhkan` di enum `scholarships.status` + kolom `takedown_reason`, `taken_down_at`, `taken_down_by` | §2.2 |
| Kolom review beasiswa (`review_status`, `reviewed_by`, `reviewed_at`, `review_note`) | §2.2 mode `sebelum_tayang` |
| Tabel pengaturan (`settings`: `key`, `value`) atau kolom per penyalur `requires_review` | §3.1 |
| Kolom `users.suspended_reason`, `suspended_at`, `suspended_by` | §2.3 |
| Tabel `reports` (pelapor, kategori, jenis objek + id objek, deskripsi, status, ditangani oleh) | §2.4 |
| Tabel `report_messages` (thread balasan + lampiran) | §2.4 |
| Tabel `admin_activity_logs` (admin, aksi, jenis objek + id objek, alasan, waktu) | §2.6 |
| Kolom/tabel checklist verifikasi penyalur | §2.1 |

---

## 6. Urutan pengembangan

| Fase | Isi | Status |
|---|---|---|
| 0 | Layout admin & dashboard baru mengikuti `design.md` | ✅ |
| 1 | Prasyarat keamanan (§4): middleware role, cek suspend, logout `POST` | ❌ |
| 2 | Log aktivitas admin (§2.6). Dibangun lebih dulu supaya semua fitur berikutnya langsung tercatat | ❌ |
| 3 | Moderasi akun: suspend & aktifkan kembali (§2.3) | ❌ |
| 4 | Moderasi beasiswa: tangguhkan, pulihkan, mode moderasi (§2.2) | ❌ |
| 5 | Pusat laporan & banding (§2.4) | ❌ |
| 6 | Penguatan verifikasi penyalur (§2.1) dan akses baca hasil seleksi (§2.5) | ❌ |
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
