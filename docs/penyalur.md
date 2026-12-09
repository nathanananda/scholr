# Role Penyalur · Analisis & Rencana Pengembangan

Dokumen ini memetakan apa yang sudah bisa dilakukan penyalur, masalah yang ditemukan di kode, dan fitur yang masih kurang agar Scholr layak dipakai sungguhan. Dipakai sebagai acuan sebelum membangun fitur penyalur apa pun.

Terakhir diperbarui: 10 Desember 2026. Hasil analisis kode, belum diuji di browser. Keputusan pemilik project dicatat di §5.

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

| # | Masalah | Dampak | Lokasi |
|---|---|---|---|
| 3.1 | Daftar beasiswa menampilkan **beasiswa milik semua penyalur** (tidak difilter `penyalur_id`) | Penyalur melihat data lembaga lain | `BeasiswaPenyalurController@index` |
| 3.2 | **KTP penanggung jawab disimpan di disk `public`** | Bisa diakses siapa saja yang tahu URL-nya (kebocoran data pribadi). Penghapusan file lama juga gagal karena memakai disk default | `ProfilePenyalurController@update` |
| 3.3 | Link dokumen pelamar memakai `Storage::url()` untuk file di disk privat | Kemungkinan besar dokumen **tidak bisa dibuka** (403/404) tanpa URL bertanda tangan. Perlu dicek di browser | `penyalur/pelamar/detail.blade.php` |
| 3.4 | Beasiswa yang sudah punya pelamar **bisa dihapus**, dan semua lamaran ikut terhapus (cascade) | Data dan dokumen pelamar hilang tanpa pemberitahuan | `BeasiswaPenyalurController@destroy` |
| 3.5 | **Kriteria dan bobot bisa diubah atau dihapus setelah ada pelamar.** Menghapus kriteria ikut menghapus nilai pelamar (cascade) | Seleksi tidak adil, data nilai hilang | `CriteriaPenyalurController@store` |
| 3.6 | **Status beasiswa bisa dipilih bebas** di form edit (mis. langsung `Aktif` tanpa kriteria/dokumen, atau `Selesai` kembali ke `Aktif`) | Beasiswa tayang dalam keadaan belum siap | `BeasiswaPenyalurController@update` |
| 3.7 | Menolak satu dokumen mengubah lamaran jadi `under_review`, sehingga **lamaran dengan dokumen ditolak tetap ikut dihitung SPK** | Pelamar yang dokumennya tidak valid bisa masuk ranking | `PelamarBeasiswaPenyalurController@rejectDocument` |
| 3.8 | Profil yang sudah terverifikasi bisa diganti (nama lembaga, NPWP) **tanpa verifikasi ulang** | Celah penyalahgunaan setelah lolos verifikasi | `ProfilePenyalurController@update` (lihat juga `docs/admin.md` §2.1) |
| 3.9 | Setelah membuat beasiswa, redirect memakai `Scholarships::latest()->first()` | Bisa diarahkan ke beasiswa lain kalau ada dua penyalur menyimpan bersamaan | `BeasiswaPenyalurController@store` |
| 3.10 | `announcement_date` diisi tapi **tidak dipakai** | Hasil langsung terlihat pelamar, tidak menunggu tanggal pengumuman | Seluruh alur penetapan |

---

## 4. Fitur yang kurang

Prioritas: **Wajib** = masuk rilis utama · **Penting** = rilis berikutnya · **Nanti** = setelah produk berjalan

### 4.1 Siklus hidup beasiswa

| Fitur | Prioritas | Keterangan |
|---|---|---|
| **Checklist terbitkan** | Wajib | Tombol "Terbitkan" hanya aktif kalau kriteria = 100%, ada minimal 1 dokumen wajib, dan jadwal valid. Mengganti pilihan status bebas (3.6). Kalau mode moderasi admin "sebelum tayang", beasiswa masuk antrian review dulu (`docs/admin.md` §3.1) |
| **Kunci aturan main setelah ada pelamar** | Wajib | Kriteria, bobot, dan dokumen syarat jadi read-only dengan penjelasan. Yang masih boleh diubah: deskripsi, FAQ, perpanjangan deadline (3.5) |
| **Status otomatis** | Wajib | `Aktif` → `Seleksi` otomatis saat `end_date` lewat (scheduler harian). Penyalur juga bisa menutup pendaftaran lebih awal |
| **Arsipkan, bukan hapus** | Wajib | Hapus hanya untuk Draft tanpa pelamar. Selain itu: arsipkan (3.4) |
| **Kelola FAQ beasiswa** | Penting | Tabel `scholarship_faq` sudah ada dan tampil di halaman penerima, tapi penyalur belum punya UI untuk mengisinya |
| **Perpanjang deadline** | Penting | Dengan notifikasi ke pelamar yang sudah masuk |
| **Pratinjau** | Penting | Lihat halaman beasiswa persis seperti yang dilihat penerima sebelum terbit |
| **Syarat kelayakan** | Penting | Filter wajib selain jenjang (IPK minimum, semester, domisili, usia). Pelamar yang tidak memenuhi tidak bisa melamar, jadi penyalur tidak perlu memeriksa lamaran yang pasti gugur. Berbeda dengan kriteria SPK, yang dipakai untuk meranking |
| **Duplikat beasiswa** | Nanti | Untuk membuka periode berikutnya dengan pengaturan yang sama |

### 4.2 Verifikasi dokumen

| Fitur | Prioritas | Keterangan |
|---|---|---|
| **Buka dokumen lewat route terlindungi** | Wajib | Hanya penyalur pemilik beasiswa yang bisa membuka, lewat URL bertanda tangan yang kedaluwarsa (3.3) |
| **Pratinjau di halaman** | Penting | PDF dan gambar tampil di samping tombol Valid / Perlu diperbaiki, tanpa pindah tab (pola di `design.md` §8) |
| **Batas waktu perbaikan dokumen** | Wajib | Pelamar yang dokumennya ditolak punya tenggat untuk upload ulang. Lewat tenggat: gugur administrasi. Tanpa ini, SPK bisa tertahan selamanya karena satu pelamar |
| **Status "gugur administrasi"** | Wajib | Lamaran dengan dokumen tidak valid dikeluarkan dari perhitungan SPK, dengan alasan yang terlihat oleh pelamar (3.7) |
| **Template alasan penolakan** | Nanti | "Foto buram", "Dokumen kedaluwarsa", dan sebagainya, tetap bisa ditulis manual |
| **Laporkan pelamar** (dugaan dokumen palsu) | Penting | Masuk ke pusat laporan admin (`docs/admin.md` §2.4) |

### 4.3 Seleksi & penetapan

| Fitur | Prioritas | Keterangan |
|---|---|---|
| **Pengumuman mengikuti `announcement_date`** | Wajib | Hasil disimpan dulu, baru terlihat dan dinotifikasikan ke pelamar pada tanggal pengumuman (3.10). Diputuskan, §5.3 |
| **Konfirmasi penerimaan oleh penerima** | Wajib | Penerima menerima atau menolak tawaran dalam batas waktu yang diatur penyalur. Tidak menjawab sampai batas waktu = dianggap menolak. Diputuskan, §5.2 |
| **Daftar cadangan** | Wajib | Pelamar di bawah kuota jadi cadangan sesuai urutan ranking. Kalau penerima menolak atau lewat batas waktu, tawaran otomatis pindah ke cadangan teratas. Pelamar ditolak final baru setelah kuota penuh terkonfirmasi. Diputuskan, §5.2 |
| **Tahap seleksi lanjutan** (wawancara/tes) | Wajib | Opsional per beasiswa, diatur saat membuat beasiswa. SPK menghasilkan shortlist, penyalur menjadwalkan tahapnya (tanggal, lokasi/link, catatan), mengisi hasil lolos/tidak, lalu menetapkan penerima. Diputuskan, §5.1 |
| **Ekspor data** | Penting | Daftar pelamar dan hasil ranking ke Excel/PDF untuk laporan internal lembaga |
| **Pesan untuk yang tidak lolos** | Nanti | Penyalur bisa menulis pesan penutup yang sopan untuk pelamar yang tidak lolos |

### 4.4 Setelah penetapan

| Fitur | Prioritas | Keterangan |
|---|---|---|
| **Pencatatan penyaluran dana** | Wajib | Jadwal pencairan dibuat otomatis dari `benefit_amount` + `benefit_period`. Penyalur menandai "sudah dicairkan" dengan bukti transfer, penerima mengonfirmasi "sudah diterima" atau melapor "belum masuk". Scholr hanya mencatat, tidak memproses uang. Diputuskan, §5.4 |
| **Monitoring penerima** | Wajib | Penyalur menentukan laporan berkala (mis. KHS per semester) dan syarat lanjut (mis. IPK minimum). Penerima mengunggah laporan sesuai jadwal. Penyalur menilai: lanjut, peringatan, atau hentikan beasiswa dengan alasan (penerima bisa banding). Diputuskan, §5.4 |
| **Hentikan beasiswa penerima** | Wajib | Pencairan berikutnya dibatalkan, alasan tercatat, penerima dinotifikasi. Dipakai kalau syarat monitoring tidak terpenuhi |

### 4.5 Komunikasi

| Fitur | Prioritas | Keterangan |
|---|---|---|
| **Notifikasi email** | Wajib | Saat ini hanya notifikasi in-app. Pelamar belum tentu membuka Scholr setiap hari, jadi kabar penting (dokumen ditolak, hasil seleksi) harus sampai lewat email |
| **Pengumuman ke semua pelamar** | Penting | Kirim satu pesan ke semua pelamar beasiswa tertentu (mis. perubahan jadwal) |

### 4.6 Akun & lembaga

| Fitur | Prioritas | Keterangan |
|---|---|---|
| **Verifikasi ulang saat data penting berubah** | Wajib | Lihat 3.8 |
| **Banding** atas penolakan verifikasi / penangguhan beasiswa | Penting | Sudah diputuskan ada (`docs/admin.md` §3.2) |
| **Badge terverifikasi** di halaman beasiswa | Penting | Membangun kepercayaan pelamar |
| **Tim dalam satu lembaga** | Nanti | Beberapa akun per lembaga dengan peran (pengelola, pemeriksa dokumen). Tidak masuk rilis utama, §5.5 |

### 4.7 Privasi data pelamar

| Fitur | Prioritas | Keterangan |
|---|---|---|
| **Log akses dokumen** | Penting | Mencatat siapa membuka dokumen pelamar dan kapan |
| **Batas penyimpanan dokumen** | Nanti | Dokumen pelamar yang tidak lolos dihapus otomatis X bulan setelah beasiswa selesai |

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

Sesuai `.claude/rules/database.md`: Claude hanya membuat file migration, pemilik project yang menjalankan.

| Perubahan | Untuk |
|---|---|
| Nilai status `Diarsipkan` di `scholarships.status` (atau kolom `archived_at`) | 4.1 arsip |
| Kolom `published_at`, `closed_at` di `scholarships` | 4.1 checklist terbitkan & tutup pendaftaran |
| Tabel syarat kelayakan (`scholarship_requirements`: jenis, operator, nilai) | 4.1 syarat kelayakan |
| Kolom `revision_deadline` di `application_document` | 4.2 batas waktu perbaikan |
| Status lamaran baru: `disqualified` (gugur administrasi) + `disqualified_reason` | 4.2 |
| Kolom `announced_at` di `scholarships` / `applications` | 4.3 pengumuman terjadwal |
| Status lamaran `offered`, `confirmed`, `declined`, `waitlisted` + `offer_expires_at`, `responded_at` | 4.3 konfirmasi & cadangan |
| Kolom `offer_response_days` di `scholarships` | 4.3 batas waktu konfirmasi |
| Kolom `has_extra_stage` di `scholarships` + tabel `selection_stages` (nama, jadwal, lokasi/link) dan `selection_stage_results` (lamaran, hasil, catatan) | 4.3 tahap lanjutan |
| Status lamaran `shortlisted` | 4.3 lolos SPK, menunggu tahap lanjutan |
| Tabel `disbursements` (lamaran, periode ke-, nominal, jadwal, `disbursed_at`, bukti, `received_at`, status) | 4.4 penyaluran dana |
| Tabel `monitoring_requirements` (beasiswa, jenis laporan, jadwal, syarat) dan `monitoring_reports` (lamaran, file, nilai, keputusan, catatan) | 4.4 monitoring |
| Status lamaran `terminated` + `terminated_reason` | 4.4 hentikan beasiswa |
| Tabel `document_access_logs` | 4.7 |

---

## 7. Urutan pengembangan

| Fase | Isi |
|---|---|
| 1 | Bereskan P0 (§3): filter beasiswa per penyalur, pindahkan KTP ke disk privat, route dokumen terlindungi, larang hapus beasiswa berpelamar |
| 2 | Aturan main yang adil: checklist terbitkan, kunci kriteria/dokumen setelah ada pelamar, status otomatis, arsip |
| 3 | Verifikasi dokumen yang tuntas: batas waktu perbaikan, gugur administrasi, pratinjau dokumen |
| 4 | Pengumuman terjadwal + notifikasi email |
| 5 | Tahap seleksi lanjutan (opsional per beasiswa), konfirmasi penerimaan, daftar cadangan, ekspor data |
| 6 | Penyaluran dana + monitoring penerima + hentikan beasiswa |
| 7 | Kelola FAQ, perpanjang deadline, pratinjau beasiswa, syarat kelayakan |
| 8 | Redesign semua halaman penyalur ke `layouts/app` + `design.md` |
| Nanti | Tim lembaga, retensi dokumen, template alasan penolakan, duplikat beasiswa |

Redesign (fase 8) boleh dikerjakan bertahap: setiap halaman yang disentuh di fase 1 sampai 7 langsung dipindah ke `layouts/app`.

### Dampak ke role lain

- **Penerima** perlu halaman baru: konfirmasi tawaran, jadwal tahap lanjutan, konfirmasi pencairan dana, dan upload laporan monitoring.
- **Admin** menerima laporan "dana belum masuk" dan banding penghentian beasiswa di pusat laporan (`docs/admin.md` §2.4).
