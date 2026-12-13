# Role Penyalur · Analisis & Rencana Pengembangan

Dokumen ini memetakan apa yang sudah bisa dilakukan penyalur, masalah yang ditemukan di kode, dan fitur yang masih kurang agar Scholr layak dipakai sungguhan. Dipakai sebagai acuan sebelum membangun fitur penyalur apa pun.

Terakhir diperbarui: 12 Desember 2026 (fase 4 sampai 8 dibangun, belum diuji di browser). Analisis awal 10 Desember 2026, hasil analisis kode, belum diuji di browser. Keputusan pemilik project dicatat di §5.

**Penanda status:** ✅ selesai · ⏳ sebagian · ❌ belum · ❓ perlu dicek
**Bobot:** 🟢 ringan (beberapa jam, tanpa migration) · 🟡 sedang (UI baru atau migration kecil) · 🔴 berat (alur baru, migration besar, menyentuh role lain)
**Dampak UI/UX:** Tinggi · Sedang · Rendah

---

## 1. Peran penyalur

Penyalur adalah lembaga (perusahaan, yayasan, pemerintah, perguruan tinggi) yang membuka beasiswa di Scholr. Tugasnya: **membuka beasiswa, menyeleksi pelamar secara adil dan transparan, lalu menetapkan penerima.**

### Prinsip

1. **Adil untuk pelamar.** Aturan main (kriteria, bobot, dokumen syarat, jadwal) tidak boleh berubah setelah orang mulai melamar.
2. **Data pelamar dijaga.** Dokumen pribadi pelamar (KTM, KK, slip gaji) hanya bisa dibuka penyalur beasiswa itu, lewat jalur yang terlindungi.
3. **Pelamar tidak dibiarkan menunggu.** Setiap perubahan status, jadwal, atau keputusan diberitahukan.
4. **Tidak ada yang hilang diam-diam.** Beasiswa yang sudah punya pelamar tidak bisa dihapus, hanya diarsipkan.

---

## 2. Yang sudah ada

| Area | Fitur | Catatan |
|---|---|---|
| Akun | Daftar, lengkapi profil lembaga (logo, KTP PJ, NPWP), menunggu verifikasi admin | Fitur dikunci sampai terverifikasi (`PenyalurVerified`) |
| Beasiswa | Buat, lihat, ubah, hapus beasiswa | Nama, kategori, jenjang, manfaat, kuota, periode, tanggal pengumuman |
| Beasiswa | Atur kriteria SPK + bobot (wajib total 100%) | Input angka atau rentang dengan skor |
| Beasiswa | Atur dokumen syarat (wajib/opsional, format, ukuran) | |
| Seleksi | Daftar pelamar per beasiswa + progres verifikasi dokumen | |
| Seleksi | Approve / tolak dokumen dengan catatan | Pelamar dapat notifikasi dan bisa upload ulang |
| Seleksi | Hitung SAW + SMART sekaligus, halaman ranking + perbandingan | Minimal 2 pelamar, tidak boleh ada yang masih `submitted` |
| Seleksi | Tetapkan penerima sesuai kuota | Sisanya otomatis `rejected`, beasiswa jadi `Selesai` |
| Lainnya | Dashboard, notifikasi in-app | |

---

## 3. Masalah di kode saat ini (P0, bereskan dulu)

| # | Status | Bobot | Dampak UI/UX | Masalah | Dampak | Lokasi |
|---|---|---|---|---|---|---|
| 3.1 | ✅ | 🟢 | Tinggi | Daftar beasiswa menampilkan **beasiswa milik semua penyalur** (tidak difilter `penyalur_id`) | Penyalur melihat data lembaga lain | `BeasiswaPenyalurController@index` |
| 3.2 | ✅ | 🟢 | Rendah | **KTP penanggung jawab disimpan di disk `public`** | Bisa diakses siapa saja yang tahu URL-nya (kebocoran data pribadi). Penghapusan file lama juga gagal karena memakai disk default | `ProfilePenyalurController@update`. Sekarang disimpan di disk `local`, dibuka lewat `penyalur.profile.ktp` dan `admin.verifikasi-penyalur.ktp`. **Sisa:** file KTP lama di `storage/app/public/penyalur/ktp` masih bisa diakses publik sampai dipindah manual atau penyalur mengunggah ulang |
| 3.3 | ✅ | 🟢 | Tinggi | Link dokumen pelamar memakai `Storage::url()` untuk file di disk privat | Kemungkinan besar dokumen **tidak bisa dibuka** (403/404) tanpa URL bertanda tangan | Sekarang lewat `penyalur.pelamar.document.file` (signed URL, 30 menit, cek pemilik beasiswa). Belum diuji di browser |
| 3.4 | ✅ | 🟢 | Sedang | Beasiswa yang sudah punya pelamar **bisa dihapus**, dan semua lamaran ikut terhapus (cascade) | Data dan dokumen pelamar hilang tanpa pemberitahuan | `BeasiswaPenyalurController@destroy` menolak lewat `Scholarships::hasApplicants()`, dan tombol hapus di daftar beasiswa hanya muncul untuk Draft tanpa pelamar |
| 3.5 | ✅ | 🟢 | Sedang | **Kriteria dan bobot bisa diubah atau dihapus setelah ada pelamar.** Menghapus kriteria ikut menghapus nilai pelamar (cascade) | Seleksi tidak adil, data nilai hilang | `CriteriaPenyalurController@store` dan `@storeDocuments` menolak. Halaman kriteria jadi read-only (`fieldset disabled`) dengan penjelasan dan link ke halaman edit beasiswa |
| 3.6 | ✅ | 🟡 | Tinggi | **Status beasiswa bisa dipilih bebas** di form edit (mis. langsung `Aktif` tanpa kriteria/dokumen, atau `Selesai` kembali ke `Aktif`) | Beasiswa tayang dalam keadaan belum siap | `BeasiswaPenyalurController@update` tidak lagi menerima `status`. Status hanya berubah lewat aksi terbitkan, tutup pendaftaran, arsip, dan penetapan penerima (4.1) |
| 3.7 | ✅ | 🟡 | Tinggi | ~~Menolak satu dokumen mengubah lamaran jadi `under_review`, sehingga **lamaran dengan dokumen ditolak tetap ikut dihitung SPK**~~ Selesai: lamaran dengan dokumen ditolak kembali ke `submitted` sampai diperbaiki atau gugur. Catatan penolakan juga dulu ditulis ke `review_note` yang tidak ada di `$fillable` (catatan hilang), sekarang ke `rejection_note` | Pelamar yang dokumennya tidak valid bisa masuk ranking | `PelamarBeasiswaPenyalurController@rejectDocument` |
| 3.8 | ✅ | 🟢 | Rendah | Profil yang sudah terverifikasi bisa diganti (nama lembaga, NPWP) **tanpa verifikasi ulang** | Celah penyalahgunaan setelah lolos verifikasi | `ProfilePenyalurController@update` memakai `PenyalurProfile::SENSITIVE_FIELDS` |
| 3.9 | ✅ | 🟢 | Rendah | Setelah membuat beasiswa, redirect memakai `Scholarships::latest()->first()` | Bisa diarahkan ke beasiswa lain kalau ada dua penyalur menyimpan bersamaan | `BeasiswaPenyalurController@store` |
| 3.10 | ✅ | 🟡 | Tinggi | `announcement_date` diisi tapi **tidak dipakai** | Hasil langsung terlihat pelamar, tidak menunggu tanggal pengumuman | Seluruh alur penetapan |
| 3.11 | ✅ | 🟢 | Tinggi | Beasiswa berstatus `Seleksi` **tidak muncul** di Manajemen Pelamar (hanya `Aktif` dan `Selesai`) | Penyalur tidak bisa membuka pelamar saat tahap seleksi | `PelamarBeasiswaPenyalurController@index`. Ditemukan 12 Desember 2026 |

---

## 4. Fitur yang kurang

Prioritas: **Wajib** = masuk rilis utama · **Penting** = rilis berikutnya · **Nanti** = setelah produk berjalan

### 4.1 Siklus hidup beasiswa

| Fitur | Status | Bobot | Dampak UI/UX | Prioritas | Keterangan |
|---|---|---|---|---|---|
| **Checklist terbitkan** | ✅ | 🟡 | Tinggi | Wajib | Tombol "Terbitkan" hanya aktif kalau kriteria = 100%, ada minimal 1 dokumen wajib, dan jadwal valid. Mengganti pilihan status bebas (3.6). Kalau mode moderasi admin "sebelum tayang", beasiswa masuk antrian review dulu (`docs/admin.md` §3.1). Kartu "Siap diterbitkan?" di halaman detail beasiswa, logika di `Scholarships::publishChecklist()`. Ada satu poin tambahan: setiap kriteria rentang wajib punya pilihan nilai |
| **Kunci aturan main setelah ada pelamar** | ✅ | 🟢 | Sedang | Wajib | Kriteria, bobot, dan dokumen syarat jadi read-only dengan penjelasan. Yang masih boleh diubah: deskripsi, FAQ, perpanjangan deadline (3.5). Form edit beasiswa juga dikunci: setelah ada pelamar hanya deskripsi, detail benefit, tanggal pengumuman, dan tanggal tutup (hanya dimundurkan, selama masih buka) yang bisa diubah (`Scholarships::EDITABLE_WITH_APPLICANTS`) |
| **Status otomatis** | ✅ | 🟡 | Sedang | Wajib | `Aktif` → `Seleksi` otomatis saat `end_date` lewat (scheduler harian). Penyalur juga bisa menutup pendaftaran lebih awal. Command `beasiswa:tutup-pendaftaran` dijadwalkan tiap hari 00.05 di `routes/console.php`. **Butuh scheduler Laravel berjalan di server** (cron `schedule:run` tiap menit). Penyalur dan pelamar dapat notifikasi in-app |
| **Arsipkan, bukan hapus** | ✅ | 🟡 | Sedang | Wajib | Hapus hanya untuk Draft tanpa pelamar. Selain itu: arsipkan (3.4). Bisa diarsipkan: beasiswa Selesai, atau yang tayang tapi belum punya pelamar. Arsip punya tampilan sendiri (`?arsip=1`) dan bisa dikembalikan |
| **Kelola FAQ beasiswa** | ✅ | 🟡 | Sedang | Penting | Tabel `scholarship_faq` sudah ada dan tampil di halaman penerima, tapi penyalur belum punya UI untuk mengisinya. Editor FAQ di detail beasiswa (`storeFaqs`, pola sync) |
| **Perpanjang deadline** | ✅ | 🟡 | Sedang | Penting | Dengan notifikasi ke pelamar yang sudah masuk. Dikerjakan bersama fase 2 lewat form edit beasiswa |
| **Pratinjau** | ✅ | 🟡 | Sedang | Penting | Lihat halaman beasiswa persis seperti yang dilihat penerima sebelum terbit. `penyalur.beasiswa.preview` memakai view penerima yang sama dengan tombol lamar dimatikan |
| **Syarat kelayakan** | ✅ | 🔴 | Tinggi | Penting | Filter wajib selain jenjang (IPK minimum, semester, domisili, usia). Pelamar yang tidak memenuhi tidak bisa melamar, jadi penyalur tidak perlu memeriksa lamaran yang pasti gugur. Berbeda dengan kriteria SPK, yang dipakai untuk meranking. Kolom di `scholarships` (IPK, semester, usia, provinsi), dicek `Scholarships::eligibilityFailures()` saat membuka form dan mengirim lamaran. Profil penerima dapat isian provinsi. Ikut dikunci setelah ada pelamar |
| **Duplikat beasiswa** | ✅ | 🟡 | Sedang | Nanti | Untuk membuka periode berikutnya dengan pengaturan yang sama. `Scholarships::duplicate()`: Draft baru dengan kriteria, rentang, dokumen, FAQ, dan syarat. Jadwal diisi sementara 30 hari dari hari ini |

### 4.2 Verifikasi dokumen

| Fitur | Status | Bobot | Dampak UI/UX | Prioritas | Keterangan |
|---|---|---|---|---|---|
| **Buka dokumen lewat route terlindungi** | ✅ | 🟢 | Tinggi | Wajib | Hanya penyalur pemilik beasiswa yang bisa membuka, lewat URL bertanda tangan yang kedaluwarsa (3.3) |
| **Pratinjau di halaman** | ✅ | 🟡 | Tinggi | Penting | PDF dan gambar tampil di samping tombol Valid / Perlu diperbaiki, tanpa pindah tab (pola di `design.md` §8). PDF lewat iframe, gambar lewat `<img>`, keduanya dengan skeleton; format lain diberi tombol buka di tab baru |
| **Batas waktu perbaikan dokumen** | ✅ | 🟡 | Tinggi | Wajib | Pelamar yang dokumennya ditolak punya tenggat untuk upload ulang. Lewat tenggat: gugur administrasi. Tanpa ini, SPK bisa tertahan selamanya karena satu pelamar. Penyalur memilih 1 sampai 14 hari (default 3) di modal tolak. Pengecekan jalan tiap jam (`lamaran:gugurkan-kedaluwarsa`) dan juga saat penyalur membuka daftar pelamar atau menjalankan SPK |
| **Status "gugur administrasi"** | ✅ | 🟡 | Tinggi | Wajib | Lamaran dengan dokumen tidak valid dikeluarkan dari perhitungan SPK, dengan alasan yang terlihat oleh pelamar (3.7). Otomatis saat tenggat lewat, atau manual lewat tombol **Gugurkan lamaran** di detail pelamar |
| **Template alasan penolakan** | ✅ | 🟢 | Rendah | Nanti | "Foto buram", "Dokumen kedaluwarsa", dan sebagainya, tetap bisa ditulis manual. Lima template di modal tolak dokumen (`pelamar/detail.blade.php`), ditambahkan ke catatan tanpa menghapus tulisan yang sudah ada |
| **Laporkan pelamar** (dugaan dokumen palsu) | ✅ | 🟡 | Rendah | Penting | Masuk ke pusat laporan admin (`docs/admin.md` §2.4), yang sudah ada. Link di detail pelamar ke kategori `dokumen_palsu` |

### 4.3 Seleksi & penetapan

| Fitur | Status | Bobot | Dampak UI/UX | Prioritas | Keterangan |
|---|---|---|---|---|---|
| **Pengumuman mengikuti `announcement_date`** | ✅ | 🟡 | Tinggi | Wajib | Hasil disimpan dulu, baru terlihat dan dinotifikasikan ke pelamar pada tanggal pengumuman (3.10). Diputuskan, §5.3. Penetapan mengisi `results_finalized_at`, pengumuman mengisi `announced_at`. Sebelum itu pelamar melihat "Lagi diseleksi" (`Application::publicStatus()`). Diumumkan oleh command `seleksi:proses-jadwal` tiap jam, dan saat halaman ranking dibuka |
| **Konfirmasi penerimaan oleh penerima** | ✅ | 🔴 | Tinggi | Wajib | Penerima menerima atau menolak tawaran dalam batas waktu yang diatur penyalur. Tidak menjawab sampai batas waktu = dianggap menolak. Diputuskan, §5.2. Batas waktu `offer_response_days` (3/5/7/14 hari) diatur di form beasiswa. Tawaran kedaluwarsa ditolak otomatis (`Application::expireOffers()`) |
| **Daftar cadangan** | ✅ | 🔴 | Tinggi | Wajib | Pelamar di bawah kuota jadi cadangan sesuai urutan ranking. Kalau penerima menolak atau lewat batas waktu, tawaran otomatis pindah ke cadangan teratas. Pelamar ditolak final baru setelah kuota penuh terkonfirmasi. Diputuskan, §5.2. Semua kandidat yang tidak dipilih jadi `waitlisted` urut ranking SAW. `Scholarships::fillOpenSlots()` menawarkan kursi kosong ke cadangan teratas, dan menolak sisa cadangan setelah kuota penuh terkonfirmasi |
| **Tahap seleksi lanjutan** (wawancara/tes) | ✅ | 🔴 | Tinggi | Wajib | Opsional per beasiswa, diatur saat membuat beasiswa. SPK menghasilkan shortlist, penyalur menjadwalkan tahapnya (tanggal, lokasi/link, catatan), mengisi hasil lolos/tidak, lalu menetapkan penerima. Diputuskan, §5.1. Shortlist dari halaman ranking → halaman `penyalur.pelamar.tahap` (jadwal + hasil per pelamar) → penetapan hanya dari yang lolos semua tahap. Jadwal langsung dikirim ke shortlist, hasil tahap ikut diumumkan bersama hasil akhir |
| **Ekspor data** | ✅ | 🟡 | Sedang | Penting | Daftar pelamar dan hasil ranking ke Excel/PDF untuk laporan internal lembaga. CSV (terbaca Excel) dan halaman cetak untuk PDF, di halaman pelamar dan ranking |
| **Pesan untuk yang tidak lolos** | ✅ | 🟢 | Rendah | Nanti | Penyalur bisa menulis pesan penutup yang sopan untuk pelamar yang tidak lolos. Field opsional `rejection_message` di form tetapkan penerima, ikut ke catatan status lamaran dan notifikasi. Perlu disesuaikan lagi saat daftar cadangan (4.3) dibangun, karena penolakan final baru terjadi setelah kuota terkonfirmasi |

### 4.4 Setelah penetapan

| Fitur | Status | Bobot | Dampak UI/UX | Prioritas | Keterangan |
|---|---|---|---|---|---|
| **Pencatatan penyaluran dana** | ✅ | 🔴 | Sedang | Wajib | Jadwal pencairan dibuat otomatis dari `benefit_amount` + `benefit_period`. Penyalur menandai "sudah dicairkan" dengan bukti transfer, penerima mengonfirmasi "sudah diterima" atau melapor "belum masuk". Scholr hanya mencatat, tidak memproses uang. Diputuskan, §5.4. `Disbursement::scheduleFor()` saat penerima menerima tawaran. Halaman `penyalur.penerima.index`. "Belum masuk" dari penerima diteruskan ke laporan `dana_belum_masuk` |
| **Monitoring penerima** | ✅ | 🔴 | Sedang | Wajib | Penyalur menentukan laporan berkala (mis. KHS per semester) dan syarat lanjut (mis. IPK minimum). Penerima mengunggah laporan sesuai jadwal. Penyalur menilai: lanjut, peringatan, atau hentikan beasiswa dengan alasan (penerima bisa banding). Diputuskan, §5.4. `monitoring_requirements` + `monitoring_reports`. Banding lewat kategori laporan baru `banding_penghentian` |
| **Hentikan beasiswa penerima** | ✅ | 🔴 | Sedang | Wajib | Pencairan berikutnya dibatalkan, alasan tercatat, penerima dinotifikasi. Dipakai kalau syarat monitoring tidak terpenuhi. `Application::terminate()`, dari penilaian laporan atau tombol di kartu penerima |

### 4.5 Komunikasi

| Fitur | Status | Bobot | Dampak UI/UX | Prioritas | Keterangan |
|---|---|---|---|---|---|
| **Notifikasi email** | ✅ | 🟡 | Tinggi | Wajib | Saat ini hanya notifikasi in-app. Pelamar belum tentu membuka Scholr setiap hari, jadi kabar penting (dokumen ditolak, hasil seleksi) harus sampai lewat email. `app/Mail/NoticeMail` bisa jadi contoh. `App\Support\UserNotice` (dulu `AdminNotice`) + `App\Mail\NoticeMail`. Dipakai untuk dokumen ditolak, gugur, shortlist, jadwal tahap, hasil, tawaran, pencairan, monitoring, penghentian, perpanjangan, dan pengumuman. **Butuh queue worker** karena email dikirim lewat queue |
| **Pengumuman ke semua pelamar** | ✅ | 🟡 | Sedang | Penting | Kirim satu pesan ke semua pelamar beasiswa tertentu (mis. perubahan jadwal). Modal "Kirim pengumuman" di halaman pelamar, dibatasi 5 kali per menit |

### 4.6 Akun & lembaga

| Fitur | Status | Bobot | Dampak UI/UX | Prioritas | Keterangan |
|---|---|---|---|---|---|
| **Verifikasi ulang saat data penting berubah** | ✅ | 🟢 | Rendah | Wajib | Lihat 3.8 |
| **Banding** atas penolakan verifikasi / penangguhan beasiswa | ✅ | 🟡 | Sedang | Penting | Sudah dibangun lewat pusat laporan (`docs/admin.md` §3.2) |
| **Badge terverifikasi** di halaman beasiswa | ✅ | 🟢 | Sedang | Penting | Membangun kepercayaan pelamar. Sudah tampil: ikon `verified` di `penerima/beasiswa/index` dan chip "Penyalur terverifikasi" di `penerima/beasiswa/show` |
| **Tim dalam satu lembaga** | ❌ | 🔴 | Rendah | Nanti | Beberapa akun per lembaga dengan peran (pengelola, pemeriksa dokumen). Tidak masuk rilis utama, §5.5 |

### 4.7 Privasi data pelamar

| Fitur | Status | Bobot | Dampak UI/UX | Prioritas | Keterangan |
|---|---|---|---|---|---|
| **Log akses dokumen** | ✅ | 🟡 | Rendah | Penting | Mencatat siapa membuka dokumen pelamar dan kapan. Titik pasangnya sekarang satu: `PelamarBeasiswaPenyalurController@viewDocument`. Tabel `document_access_logs`, dicatat di `viewDocument`, ringkasannya tampil di bawah tiap dokumen |
| **Batas penyimpanan dokumen** | ❌ | 🟡 | Rendah | Nanti | Dokumen pelamar yang tidak lolos dihapus otomatis X bulan setelah beasiswa selesai |

---

## 5. Keputusan

Diputuskan pemilik project pada 10 Desember 2026.

| # | Pertanyaan | Keputusan |
|---|---|---|
| 5.1 | Perlu tahap seleksi lanjutan (wawancara/tes) setelah SPK? | **Ya**, sebagai tahap opsional per beasiswa |
| 5.2 | Perlu konfirmasi penerimaan + daftar cadangan? | **Ya** |
| 5.3 | Hasil seleksi tampil langsung atau menunggu `announcement_date`? | **Menunggu tanggal pengumuman** |
| 5.4 | Pencatatan penyaluran dana & monitoring penerima masuk scope Scholr? | **Ya, masuk rilis utama** |
| 5.5 | Satu lembaga bisa punya beberapa akun (tim)? | **Belum**, satu lembaga satu akun |
| 5.6 | Notifikasi email masuk rilis utama? | **Ya** |

---

## 6. Perubahan database yang dibutuhkan

Sesuai `.claude/rules/database.md`: Claude hanya membuat file migration, pemilik project yang menjalankan. Kolom **File** terisi kalau file migration-nya sudah dibuat.

| Perubahan | Untuk | File |
|---|---|---|
| Nilai status `Diarsipkan` di `scholarships.status` (atau kolom `archived_at`) | 4.1 arsip | `2026_12_12_091919_add_lifecycle_columns_to_scholarships_table` (status `Diarsipkan` + `archived_at` + `status_before_archive`) |
| Kolom `published_at`, `closed_at` di `scholarships` | 4.1 checklist terbitkan & tutup pendaftaran | migration yang sama |
| Syarat kelayakan sebagai kolom di `scholarships` (`min_gpa`, `min_semester`, `max_semester`, `min_age`, `max_age`, `allowed_provinces`), bukan tabel generik, karena jenis syaratnya tetap. Ditambah `penerima_profile.province` | 4.1 syarat kelayakan | `2026_12_12_130200_add_eligibility_and_document_access_logs` |
| Kolom `revision_deadline` di `application_document` | 4.2 batas waktu perbaikan | `2026_12_12_092846_add_revision_deadline_and_disqualification_columns` |
| Status lamaran baru: `disqualified` (gugur administrasi) + `disqualified_reason`, `disqualified_at` | 4.2 | migration yang sama (juga mengembalikan lamaran `under_review` yang punya dokumen ditolak ke `submitted`) |
| Kolom `results_finalized_at`, `announced_at`, `rejection_message` di `scholarships` | 4.3 pengumuman terjadwal | `2026_12_12_130000_add_announcement_offer_and_stage_columns` |
| Status lamaran `offered`, `declined`, `waitlisted` + `waitlist_position`, `offer_expires_at`, `responded_at` (menerima tawaran langsung jadi `accepted`, tanpa `confirmed`) | 4.3 konfirmasi & cadangan | migration yang sama |
| Kolom `offer_response_days` di `scholarships` | 4.3 batas waktu konfirmasi | migration yang sama |
| Kolom `has_extra_stage` di `scholarships` + tabel `selection_stages` (nama, jadwal, lokasi/link) dan `selection_stage_results` (lamaran, hasil, catatan) | 4.3 tahap lanjutan | migration yang sama |
| Status lamaran `shortlisted` | 4.3 lolos SPK, menunggu tahap lanjutan | migration yang sama |
| Tabel `disbursements` (lamaran, periode ke-, nominal, jadwal, `disbursed_at`, bukti, `received_at`, status) + kolom `benefit_total_periods` di `scholarships` | 4.4 penyaluran dana | `2026_12_12_130100_create_disbursement_and_monitoring_tables` |
| Tabel `monitoring_requirements` (beasiswa, jenis laporan, jadwal, syarat) dan `monitoring_reports` (lamaran, file, nilai, keputusan, catatan) | 4.4 monitoring | migration yang sama |
| Status lamaran `terminated` + `terminated_reason`, `terminated_at` | 4.4 hentikan beasiswa | migration yang sama |
| Tabel `document_access_logs` | 4.7 | migration yang sama |

---

## 7. Urutan pengembangan

| Fase | Status | Isi |
|---|---|---|
| 1 | ✅ | Bereskan P0 (§3): filter beasiswa per penyalur, pindahkan KTP ke disk privat, route dokumen terlindungi, larang hapus beasiswa berpelamar. Sisa P0 (3.6, 3.7, 3.10) ikut fase 2 sampai 4 |
| 2 | ✅ | Aturan main yang adil: checklist terbitkan, kunci kriteria/dokumen setelah ada pelamar, status otomatis, arsip. Ikut dikerjakan: perpanjang deadline (dari fase 7) |
| 3 | ✅ | Verifikasi dokumen yang tuntas: batas waktu perbaikan, gugur administrasi, pratinjau dokumen |
| 4 | ✅ | Pengumuman terjadwal + notifikasi email |
| 5 | ✅ | Tahap seleksi lanjutan (opsional per beasiswa), konfirmasi penerimaan, daftar cadangan, ekspor data |
| 6 | ✅ | Penyaluran dana + monitoring penerima + hentikan beasiswa |
| 7 | ✅ | Kelola FAQ, perpanjang deadline, pratinjau beasiswa, syarat kelayakan |
| 8 | ✅ | Redesign semua halaman penyalur ke `layouts/app` + `design.md`. Semua view penyalur sudah memakai `layouts/app`, menu di `SidebarComposer::penyalur()`, warna bawaan diganti token, Font Awesome diganti Material Symbols. `penyalur.layout.layout` dihapus. Halaman lama masih memakai markup sendiri di beberapa tempat (belum semua pindah ke `x-card`/`x-button`) |
| Nanti | ⏳ | Template alasan penolakan (✅), duplikat beasiswa (✅). Sisa: tim lembaga, retensi dokumen |
Redesign (fase 8) boleh dikerjakan bertahap: setiap halaman yang disentuh di fase 1 sampai 7 langsung dipindah ke `layouts/app`.

### Yang perlu dijalankan pemilik project

1. `php artisan migrate` untuk tiga migration `2026_12_12_130000`, `130100`, `130200`.
2. Scheduler (`schedule:run` tiap menit) untuk `seleksi:proses-jadwal` (tiap jam), selain dua command yang sudah ada.
3. Queue worker (`queue:work`) supaya email `NoticeMail` terkirim.
4. Kalau route di-cache di server: `php artisan route:cache` ulang setelah deploy.

### Dampak ke role lain

- **Penerima**: konfirmasi tawaran, jadwal tahap lanjutan, konfirmasi pencairan dana, dan upload laporan monitoring sudah ada di detail lamaran (`penerima/lamaran/partials/tindak-lanjut`). Model `PenerimaProfile` sekarang menunjuk ke `penerima_profile` (memperbaiki `docs/penerima.md` 3.1).
- **Admin** menerima laporan "dana belum masuk" dan banding penghentian beasiswa di pusat laporan (`docs/admin.md` §2.4).
