# design.md · Scholr

Panduan desain untuk seluruh UI Scholr. Setiap halaman baru atau redesign wajib mengikuti file ini. Kalau ada keputusan yang belum tercakup, tambahkan di sini dulu (beserta alasannya), baru dibangun.

```
Dial: ENERGY 2 / RHYTHM 1 / MOTION 1   (aplikasi: dashboard penerima, penyalur, admin)
Dial: ENERGY 2 / RHYTHM 2 / MOTION 2   (landing page & auth)
```

> Design Read: aplikasi seleksi beasiswa untuk pelajar/mahasiswa Indonesia dan lembaga pemberi beasiswa, dengan bahasa visual yang hangat, cerah, dan santai ala aplikasi konsumen lokal, bukan portal formal.

---

## 1. Karakter & Posisi

**Scholr itu teman yang bantu kamu dapat beasiswa**, bukan loket pendaftaran.

| Kami | Bukan |
|---|---|
| Cerah, optimis, bikin semangat | Kaku, birokratis, penuh tabel abu-abu |
| Ngobrol santai pakai "kamu" | "Bapak/Ibu", "Anda", "Saudara" |
| Jelas statusnya, jelas langkah berikutnya | User bingung lamarannya sampai mana |
| Transparan soal cara seleksi (SPK) | Hasil seleksi kayak kotak hitam |

Referensi rasa (bukan untuk ditiru): aplikasi konsumen Indonesia seperti Gojek dan Grab, yaitu ramah, warna segar, copy pendek. Scholr **tidak** memakai hijau polos ala mereka. Identitas kita: **hijau toska segar + kuning pagi di atas latar krem hangat** (lihat §2).

**Motif identitas: Jalur Lamaran.** Perjalanan lamaran (Dikirim, Dicek, Diseleksi, Diumumkan) adalah inti produk. Motif ini muncul sebagai stepper yang sama di landing page, dashboard penerima, dan detail lamaran. Ini satu-satunya "ciri khas" visual yang diulang; jangan tambah dekorasi lain.

---

## 2. Warna

Semua warna didefinisikan sebagai token di `resources/css/app.css` (`@theme`). **Dilarang menulis hex atau warna Tailwind bawaan (`teal-600`, `slate-100`, dll.) langsung di Blade.** Pakai nama token.

### 2.1 Warna inti (maksimal 3 inti + 1 aksen)

| Token | Hex | Nama | Dipakai untuk | Alasan |
|---|---|---|---|---|
| `brand` | `#13B58A` | Hijau Tunas | Isi dekoratif besar: progress bar, ilustrasi, ikon besar, highlight stepper | Hijau toska cerah = tumbuh dan harapan, beda dari hijau polos aplikasi ojol. **Jangan dipakai untuk teks atau di belakang teks putih** (kontras 2,6:1). |
| `primary` | `#087A5C` | Hijau Aksi | Tombol utama (teks putih), link, menu aktif, focus ring | Versi gelap dari Hijau Tunas yang lolos kontras: putih di atasnya 5,32:1, di atas krem 5,16:1. |
| `ink` | `#0D3D30` | Hijau Tinta | Judul, teks utama, section gelap di landing | Warisan identitas lama Scholr. Lebih hangat dari hitam, kontras 11,8:1 di atas krem. |
| `sun` | `#FFB938` | Kuning Pagi (aksen) | **Satu momen penting per layar**: badge "Deadline 3 hari lagi", tanda "Diterima", CTA di section gelap | Rasa "harapan cerah". Selalu dipasangkan dengan teks `ink` (7,09:1). **Jangan teks putih di atas kuning.** |

Varian tint/shade (dibuat di `@theme`):

| Token | Hex | Pakai |
|---|---|---|
| `primary-hover` | `#066A50` | Hover tombol utama |
| `primary-soft` | `#E3F6EF` | Latar menu aktif, latar chip sukses, latar baris terpilih |
| `sun-soft` | `#FFF3D6` | Latar banner pengumuman / peringatan lembut |
| `sun-hover` | `#F5A623` | Hover tombol kuning (teks `ink` 6,00:1) |
| `ink-soft` | `#18493B` | Permukaan/kartu di atas section `ink` |
| `ink-muted` | `#BFD3CC` | Teks sekunder di atas `ink` (7,76:1) |
| `ink-line` | `#6F968A` | Garis, border, titik stepper di atas `ink` (3,71:1) |

Di atas section `ink`, pasang `data-surface="ink"` agar focus ring otomatis berubah menjadi kuning (ring hijau tidak terlihat di latar gelap).

### 2.2 Netral (hangat, bukan abu dingin)

| Token | Hex | Pakai |
|---|---|---|
| `canvas` | `#FFFBF4` | Latar halaman (krem pagi). Membuat UI terasa hangat, bukan putih steril. |
| `surface` | `#FFFFFF` | Kartu, tabel, panel, modal |
| `line` | `#EAE4D8` | Border kartu dan pemisah (dekoratif) |
| `line-strong` | `#848D88` | Border kontrol yang harus terlihat: input, radio card, titik stepper yang belum aktif (3,3:1, memenuhi kontras non-teks 3:1) |
| `muted` | `#5C6B66` | Teks sekunder, label, placeholder (5,43:1 di krem) |
| `subtle` | `#F4F0E7` | Latar hover baris tabel, latar input disabled |

`#7A8783` **hanya** untuk ikon dekoratif, bukan teks (3,74:1).

### 2.3 Warna status (semantik, terpisah dari warna brand)

Semua pasangan teks/latar sudah dicek kontras ≥ 4,5:1.

| Token | Teks | Latar | Arti |
|---|---|---|---|
| `success` | `#087A5C` | `#E3F6EF` | Berhasil, disetujui, diterima |
| `warning` | `#8A5300` | `#FFF3D6` | Sedang diproses, butuh perhatian |
| `danger` | `#B42318` | `#FEECEB` | Ditolak, error, aksi destruktif (hover tombol: `danger-hover` `#961D14`) |
| `info` | `#1D5FC4` | `#EAF2FE` | Terkirim, informasi netral |
| `neutral` | `#475467` | `#F2F4F5` | Draft, nonaktif, selesai |

### 2.4 Pemetaan status ke warna

| Data | Nilai | Label UI | Token |
|---|---|---|---|
| `applications.status` | `draft` | Draft | neutral |
| | `submitted` | Terkirim | info |
| | `under_review` | Lagi diseleksi | warning |
| | `accepted` | Diterima 🎉 | success (+ aksen `sun` di detail) |
| | `rejected` | Belum lolos | danger |
| | `disqualified` | Gugur administrasi | danger (+ ikon `block`). Selalu tampil bersama alasannya |
| | `shortlisted` | Tahap lanjutan | info (+ ikon `groups`) |
| | `offered` | Menunggu konfirmasi | sun (+ ikon `hourglass_top`). Satu-satunya momen `sun` di halaman lamaran: penerima harus menjawab sebelum batas waktu |
| | `waitlisted` | Cadangan | info (+ ikon `format_list_numbered`), selalu bersama nomor urutnya |
| | `declined` | Tawaran ditolak | neutral. Keputusan penerima sendiri, jadi bukan warna bahaya |
| | `terminated` | Dihentikan | danger (+ ikon `block`). Selalu tampil bersama alasannya |
| | (sebelum `announced_at`) | Hasil `offered`/`waitlisted`/`accepted`/`declined`/`rejected` tampil sebagai **Lagi diseleksi** ke pelamar (`Application::publicStatus()`) | warning |
| `disbursements.status` | `scheduled` / `disbursed` / `received` / `cancelled` | Terjadwal / Sudah dicairkan / Sudah diterima / Dibatalkan | neutral / info / success / danger |
| `monitoring_reports.decision` | `lanjut` / `peringatan` / `hentikan` | Lanjut / Peringatan / Dihentikan | success / warning / danger |
| `application_document.status` | `uploaded` | Menunggu dicek | info |
| | `approved` | Valid | success |
| | `rejected` | Perlu diperbaiki | danger |
| `scholarships.status` | `Draft` | Draft | neutral |
| | `Aktif` | Buka | success |
| | `Seleksi` | Seleksi | warning |
| | `Selesai` | Selesai | neutral |
| | `Ditangguhkan` | Ditangguhkan | danger (+ ikon `pause_circle`) |
| | `Diarsipkan` | Diarsipkan | neutral (+ ikon `inventory_2`). Dipilih penyalur sendiri, jadi tidak memakai warna peringatan |
| `users.status` | `active` / `suspended` | Aktif / Di-suspend | success / danger (+ ikon `block`) |
| `reports.status` | `baru` / `diproses` / `selesai` / `ditolak` | Baru / Diproses / Selesai / Ditolak | info / warning / success (+ ikon) / neutral |
| `scholarships.review_status` (hanya saat `Draft`) | `menunggu` / `ditolak` | Menunggu review / Perlu diperbaiki | info / warning |
| `penyalur_profile.verification_status` | `pending` / `verified` / `rejected` | Menunggu verifikasi / Terverifikasi / Ditolak | warning / success / danger |

Status **tidak boleh** dibedakan hanya dengan warna: chip selalu berisi label teks (dan ikon untuk accepted/rejected).

### 2.5 Yang dilarang

- Gradien sebagai latar section/kartu/tombol. Satu-satunya pengecualian: overlay gelap di atas foto agar teks terbaca.
- Pola dot-grid / grid di latar (dihapus semua).
- Shadow berwarna (`shadow-teal-*`), glow, glassmorphism.
- Warna di luar token di atas (cyan, indigo, violet, rose, dll.).

---

## 3. Tipografi

**Font: Plus Jakarta Sans** (satu keluarga untuk semuanya), bobot 400, 500, 600, 700, 800.

Alasan: dirancang untuk identitas kota Jakarta, sehingga terasa lokal. Bentuknya geometris tapi ramah, cocok dengan nada santai. Angkanya juga jelas untuk tabel skor SPK. Satu keluarga font = halaman lebih ringan dan konsisten (menggantikan Sora + DM Sans).

Load sekali di layout dengan `display=swap`. Angka di tabel/skor pakai `tabular-nums`.

| Token | Ukuran / line-height | Bobot | Pakai |
|---|---|---|---|
| `display` | 48/56 (mobile 36/44) | 800 | Hero landing saja |
| `h1` | 30/38 (mobile 24/32) | 700 | Judul halaman (satu per halaman) |
| `h2` | 24/32 | 700 | Judul section |
| `h3` | 18/28 | 600 | Judul kartu, judul panel |
| `body-lg` | 16/26 | 400 | Paragraf landing, deskripsi beasiswa |
| `body` | 14/22 | 400/500 | Teks default aplikasi, isi tabel |
| `caption` | 12/18 | 500 | Label kecil, meta, chip |

Aturan:
- **Ukuran minimum 12px.** `text-[9px]`, `text-[10px]`, `text-[11px]` dihapus.
- Tidak ada label UPPERCASE dengan tracking lebar. Label section pakai `caption` + `muted`, kapitalisasi biasa.
- Tidak ada `text-[Npx]` arbitrer; pakai skala di atas.

---

## 4. Spacing, Radius, Elevasi

**Spacing**: kelipatan 4px (skala bawaan Tailwind). Ritme yang dipakai:
- Di dalam komponen: 8, 12, 16
- Antar komponen dalam satu section: 16, 24
- Antar section halaman aplikasi: 32
- Antar section landing: 80 (mobile 56)

**Radius** (satu skala, ramah tapi tidak serba-pil):

| Token | Nilai | Pakai |
|---|---|---|
| `rounded-control` | 10px | Tombol, input, select, tab |
| `rounded-card` | 16px | Kartu, panel, modal, tabel |
| `rounded-full` | 9999px | **Hanya** chip status, avatar, badge angka notifikasi |

**Elevasi**: kartu tampil rata dengan border `line`, tanpa shadow. Shadow hanya untuk yang benar-benar melayang di atas konten:

| Token | Pakai |
|---|---|
| `shadow-pop` (`0 8px 24px rgb(13 61 48 / 0.12)`) | Dropdown, popover, toast |
| `shadow-overlay` (`0 16px 48px rgb(13 61 48 / 0.18)`) | Modal, drawer, panel notifikasi |

Tidak ada efek "naik" (`-translate-y`) saat hover.

---

## 5. Ikon & Gambar

- **Satu set ikon: Material Symbols Rounded.** Ujung yang membulat sesuai nada ramah, dan bisa diatur bobot/fill-nya. Font Awesome dihapus.
- Ukuran ikon: 20px default, 24px untuk navigasi, 16px di dalam chip.
- Ikon harus relevan dengan isinya (dokumen = `description`, kuota = `group`, deadline = `event`). Jangan pakai ikon dekoratif (sparkle, bintang, petir).
- Ikon tanpa teks wajib punya `aria-label`; ikon di samping teks diberi `aria-hidden="true"`.
- **Logo**: belum ada logo resmi. Sementara pakai wordmark teks **"Scholr"** (Plus Jakarta Sans 800, warna `ink`). Jangan membuat logo/simbol baru sampai ada brief logo.
- **Avatar**: inisial nama di lingkaran `primary-soft` dengan teks `primary`. Tidak memakai foto orang hasil generate/stok.
- **Foto**: hanya foto yang jelas berhubungan dengan konten (mis. logo/foto lembaga penyalur yang mereka upload). Semua `<img>` wajib punya `width`/`height` dan `alt`.

---

## 6. Gaya Bahasa (Copy)

Pakai **"kamu"** di semua tempat, termasuk ke penyalur. Kalimat pendek dan aktif, langsung bilang apa yang terjadi dan apa langkah berikutnya.

| Situasi | ❌ Hindari | ✅ Pakai |
|---|---|---|
| Sukses submit lamaran | "Lamaran berhasil disubmit oleh penerima." | "Lamaranmu udah terkirim! Penyalur bakal cek dokumenmu dulu ya." |
| Dokumen ditolak | "Dokumen ditolak. Lihat catatan." | "KTM kamu perlu diperbaiki. Cek catatan dari penyalur, lalu upload ulang." |
| Empty state lamaran | "Data tidak ditemukan." | "Kamu belum melamar beasiswa apa pun. Yuk cari yang cocok buat kamu." + tombol "Cari beasiswa" |
| Error validasi | "The provided credentials do not match our records." | "Email atau password-nya belum cocok. Coba cek lagi." |
| Konfirmasi destruktif | "Apakah Anda yakin?" | "Hapus beasiswa ini? Semua kriteria dan dokumen syaratnya ikut terhapus." |

Aturan:
- **CTA spesifik**, sebut aksinya: "Lamar beasiswa ini", "Upload ulang", "Jalankan perhitungan", "Tetapkan 5 penerima". Dilarang: "Mulai Sekarang", "Pelajari Lebih Lanjut", "Klik di sini".
- **Tidak ada em dash (—)** di teks UI maupun `<title>`. Pakai koma, titik, titik dua, atau tanda kurung. Pemisah judul tab: `Dashboard · Scholr`.
- Tanpa buzzword: "revolusioner", "terdepan", "seamless", "berbasis AI", "solusi terbaik".
- Emoji boleh **maksimal satu**, hanya di momen emosional (diterima 🎉). Tidak di tombol, menu, atau judul.
- Tanggal: `12 Jan 2026`. Uang: `Rp 5.000.000`. Waktu relatif untuk notifikasi: "2 jam lalu".
- Bahasa penyalur dan admin tetap "kamu", tapi lebih ringkas dan tanpa basa-basi karena mereka sedang bekerja.

---

## 7. Layout Aplikasi (App Shell)

**Satu layout bersama** untuk tiga role (`resources/views/layouts/app.blade.php`), menggantikan tiga layout yang sekarang. Perbedaan antar role hanya pada daftar menu (diambil dari satu array per role). Notifikasi tetap lewat `NotificationViewComposer`.

### 7.1 Kerangka

```
Desktop (≥ 1024px)
┌──────────┬───────────────────────────────────────────┐
│ Sidebar  │ Topbar: judul halaman · notif · avatar    │
│ 248px    ├───────────────────────────────────────────┤
│ (bisa    │ Konten (max-width 1200px, padding 32)      │
│ diciutkan│                                            │
│ ke 72px) │                                            │
└──────────┴───────────────────────────────────────────┘
```

- **Sidebar**: latar `surface`, border kanan `line`. Wordmark di atas, menu, lalu kartu user + tombol keluar di bawah. Menu aktif: latar `primary-soft`, teks dan ikon `primary`, bobot 600.
- **Topbar** (64px): judul halaman (`h3`) + breadcrumb bila perlu, lalu tombol notifikasi dan menu avatar.
- **Konten**: latar `canvas`. Struktur tiap halaman: header halaman (h1 + deskripsi singkat + aksi utama di kanan), lalu isi.

### 7.2 Mobile & tablet (< 1024px)

- **Penerima** (paling banyak pakai HP): **bottom navigation** 4 item, yaitu Beranda, Beasiswa, Lamaran, Profil. Semuanya route yang sudah ada. Tinggi 64px, target sentuh ≥ 44px, ikut `safe-area-inset-bottom`.
- **Penyalur & admin**: sidebar menjadi **drawer** dari kiri (tombol menu di topbar). Ada overlay, bisa ditutup dengan Esc, dan fokus terkunci di dalam drawer.
- Padding konten 16px. Tabel lebar berubah jadi list kartu, atau di-scroll horizontal di dalam kontainernya sendiri (halaman tidak boleh ikut melebar).

### 7.3 Aturan halaman

- **Satu titik fokus per layar.** Hanya satu tombol `primary` per layar; aksi lain pakai `secondary` atau `ghost`.
- **Logout** wajib `POST` dengan `@csrf` dan terlihat jelas (bukan ikon samar).
- Tidak ada link/tombol tanpa tujuan (`href="#"`, `action=""`). Kalau fiturnya belum ada, jangan tampilkan.

---

## 8. Pola Halaman per Role

### Penerima
| Halaman | Titik fokus | Pola |
|---|---|---|
| Beranda | Lamaran yang sedang berjalan | Kartu "Lamaran aktif" dengan stepper Jalur Lamaran + langkah berikutnya. Di bawahnya beasiswa yang deadline-nya dekat. Kalau belum ada lamaran: empty state + "Cari beasiswa". |
| Daftar beasiswa | Pencarian | Search + chip filter (jenjang, sedang buka). Grid kartu beasiswa: nama lembaga, nama beasiswa, nilai manfaat, **deadline paling menonjol** (chip `sun` bila ≤ 7 hari). |
| Detail beasiswa | Tombol "Lamar beasiswa ini" | Desktop dua kolom: konten di kiri (deskripsi, kriteria, dokumen, FAQ), kartu ringkasan sticky di kanan (manfaat, kuota, periode, tombol). Mobile: tombol jadi **sticky bar di bawah**. |
| Tanda penyalur terverifikasi | (bukan titik fokus) | Muncul di samping nama lembaga hanya kalau `verification_status = verified`. Di kartu daftar beasiswa: ikon `verified` warna `primary` + teks untuk pembaca layar (ruangnya sempit). Di detail beasiswa: `x-chip tone="success" icon="verified"` "Penyalur terverifikasi". Alasan: pelamar perlu tahu lembaganya sudah dicek admin sebelum menyerahkan data pribadi. |
| Form lamaran | Tombol kirim | Dibagi per bagian (Data kriteria, Dokumen, Konfirmasi) dengan indikator progres. Upload menampilkan nama file, ukuran, dan format yang diterima sebelum dipilih. |
| Detail lamaran | Langkah berikutnya | Stepper di atas, lalu daftar dokumen beserta status. Dokumen ditolak menampilkan catatan penyalur + tombol "Upload ulang". |
| Laporan & bantuan (penerima & penyalur) | "Buat laporan" | List laporan milik sendiri + status chip. Buat laporan dua langkah: pilih jenis (kartu dikelompokkan: laporkan masalah, banding, masukan) lalu form (objek, cerita, bukti). Detail: thread kronologis, balasan admin berlatar `primary-soft`, catatan sistem satu baris dengan ikon. Tautan "Laporkan beasiswa ini" ditaruh di akhir detail beasiswa, kecil dan tidak bersaing dengan tombol lamar. Kalimat "Identitasmu tidak ditampilkan ke pihak yang kamu laporkan" wajib ada di form laporan, supaya pelamar berani melapor. |

### Penyalur
| Halaman | Titik fokus | Pola |
|---|---|---|
| Dashboard | "Yang perlu kamu cek" | Daftar tugas: dokumen menunggu review per beasiswa, beasiswa yang siap dihitung SPK. Angka ringkas hanya dari data asli. |
| Beasiswa (list) | "Buat beasiswa" | Tabel: nama, status chip, periode, jumlah pelamar, aksi. |
| Kriteria SPK | Total bobot | Editor baris kriteria. **Bar total bobot** yang berubah langsung: `brand` saat 100%, `warning` saat kurang, `danger` saat lebih; tombol simpan nonaktif selama total ≠ 100%. |
| Pelamar (list) | Progres verifikasi | Tabel pelamar + progress dokumen (x/y valid). Banner `warning` bila masih ada yang `submitted` (alasan tombol SPK nonaktif ditulis jelas). |
| Detail pelamar | Approve/tolak dokumen | Kiri: daftar dokumen. Kanan: preview file + tombol Valid / Perlu diperbaiki (tolak wajib isi catatan, dalam modal). |
| Ranking SPK | "Tetapkan penerima" | Tab **SAW · SMART · Perbandingan**. Tabel peringkat dengan checkbox. **Sticky action bar** di bawah: "3 dari kuota 5 dipilih · Tetapkan penerima". Konfirmasi dalam modal karena tidak bisa dibatalkan. Skor pakai `tabular-nums`, 4 desimal. |

### Admin
| Halaman | Titik fokus | Pola |
|---|---|---|
| Dashboard | Antrian verifikasi | Jumlah penyalur menunggu verifikasi + link ke antrian, beasiswa yang baru tayang, ringkasan platform. **Hanya data asli**: bagian untuk fitur yang belum dibangun tidak ditampilkan sama sekali (bukan diisi data contoh). |
| Verifikasi (list/detail) | Approve / tolak | Tabel antrian, detail profil lembaga + dokumen, tolak wajib isi alasan. |
| Beasiswa (list) | Pencarian | Form filter GET (cari nama beasiswa/lembaga + status) di atas tabel: nama + lembaga, status chip, periode, jumlah pelamar. Read-only, admin tidak mengubah beasiswa penyalur. |
| Detail beasiswa | Isi beasiswa | Dua kolom: kiri isi (tentang, kriteria SPK + bobot, dokumen syarat), kanan ringkasan (status, jadwal, kuota, jumlah pelamar per status, data penyalur). Tombol "Lihat hasil seleksi" hanya muncul kalau SPK sudah pernah dijalankan. |
| Verifikasi (detail) · keputusan | Tombol "Verifikasi lembaga ini" | Kartu berisi checklist (`x-checkbox`, poin dari `PenyalurProfile::CHECKLIST`). Semua poin wajib dicentang, error tampil di bawah poin yang kosong. Tolak lewat `x-modal` dengan alasan wajib. |
| Tindakan moderasi (tangguhkan, suspend, pulihkan, aktifkan) | (bukan titik fokus) | Selalu di kartu samping, bukan di header halaman, supaya tidak bersaing dengan aksi utama. Tombol `danger` membuka `x-modal` yang menjelaskan dampaknya (siapa yang diberi tahu, apa yang ikut terkunci) + alasan wajib. Memulihkan/mengaktifkan memakai `secondary` dengan catatan opsional. |
| Akun (list/detail) | Pencarian / status akun | List: form filter (cari, role, status) + tabel; yang di-suspend tampil paling atas. Detail: kiri beasiswa (penyalur) atau lamaran (penerima) + riwayat tindakan admin, kanan status akun + tombol moderasi + data lembaga. |
| Log aktivitas | Daftar tindakan | Form filter (cari objek, tindakan, admin bila lebih dari satu) + daftar kronologis: ikon aksi, nama aksi, link ke objek, alasan, admin, waktu. Read-only. |
| Laporan (list/detail) | Laporan yang menunggu | List: filter (cari, status, jenis), urutan mendesak lalu terlama. Chip `danger` "Mendesak" untuk dugaan pungutan biaya/dokumen palsu, chip `warning` "Menunggu balasanmu" bila pesan terakhir dari pelapor. Detail: kiri thread + form balas, kanan kartu Status, Tindakan (hanya yang relevan dengan kategori), Pelapor, Yang dilaporkan. Form tindakan dari laporan mengingatkan admin agar tidak menyebut nama pelapor. |
| Antrian review | Beasiswa terlama | List beasiswa menunggu review, tombol "Review" membuka detail beasiswa admin. Keputusan ada di kartu samping detail beasiswa ("Setujui dan tayangkan" / "Minta penyalur memperbaiki" dengan catatan wajib). |
| Pengaturan | Mode moderasi | Dua `x-radio-card` yang menjelaskan akibat tiap mode, plus jumlah penyalur wajib review dan antrian saat ini. |
| Hasil seleksi (read-only) | Tabel peringkat | Untuk menjawab keluhan "seleksinya tidak adil" dengan data. Tabel peringkat SAW + SMART + selisih, lalu tab **SAW · SMART** berisi rincian per kriteria (nilai mentah dan nilai terbobot). Tanpa checkbox dan tanpa tombol tetapkan. |

### Auth (login & register)
Desktop dua kolom: **panel informasi `ink` di kiri dengan porsi besar** (sisa lebar layar), **form di kanan dengan lebar tetap** (520px, 560px di layar ≥ 1280px), karena form auth isinya sedikit. Wordmark ada di pojok kiri atas panel. Panel setinggi layar dan menempel saat scroll; isinya: kalimat nilai Scholr, lalu contoh kartu lamaran (stepper bergerak) bersebelahan dengan satu testimoni, lalu tiga angka hitung naik (dummy dari `LandingContent`). Mobile: hanya form, wordmark pindah ke header form.
Di atas form ada tombol **"Masuk/Daftar dengan Google"** (`<x-google-button>`, logo asli dari `public/images/google-g.svg`) dan pemisah "atau pakai email". Fungsinya belum dibuat: saat diklik, tombol hanya menampilkan pesan bahwa fitur ini belum tersedia, jadi tidak ada tombol mati yang diam saja. Register memilih role lewat dua kartu pilihan besar ("Aku cari beasiswa" / "Aku mau menyalurkan beasiswa").
Banding suspend akun (`/banding-akun`) memakai layout auth yang sama: judul, alasan suspend, thread banding (tanpa tautan unduh lampiran karena pemiliknya tidak login), lalu form. Halaman masuk menampilkan `x-alert warning` berisi tautan banding hanya setelah password akun yang di-suspend terbukti benar.

### Publik
| Halaman | Pola |
|---|---|
| Aturan beasiswa (`/aturan-beasiswa`) | Satu kolom sempit (max 3xl), daftar bernomor: judul aturan + satu kalimat penjelasan, lalu kotak "Kalau aturan ini dilanggar". Ditautkan dari footer landing, kartu review, dan modal tangguhkan. |

---

## 9. Komponen

Semua komponen reusable ada di **satu folder: `resources/views/components/`** dan dipanggil dengan `<x-nama>`. Contoh pemakaian lengkap ada di komentar paling atas tiap file. **Jangan menulis ulang class tombol, kartu, chip, atau input secara manual.** Kalau butuh varian baru, tambahkan ke komponennya (dan catat di sini).

### Dasar
| Komponen | Pakai untuk | Contoh singkat |
|---|---|---|
| `x-button` | Semua tombol & link berbentuk tombol. Varian `primary`, `secondary`, `ghost`, `danger`, `sun`, `outline-light` (di atas `ink`). Ukuran `md` (44px) / `lg` (48px). Ada `href` = `<a>`, tanpa `href` = `<button type="submit">`. | `<x-button :href="route('register')">Daftar</x-button>` |
| `x-text-link` | Link di dalam kalimat. Kalau berada di tengah kalimat atau di dalam `x-alert`, tambahkan `class="underline"`: warnanya saja tidak cukup membedakan link dari teks di sekitarnya | `<x-text-link :href="route('login')">Masuk</x-text-link>` |
| `x-icon` | Ikon Material Symbols Rounded, selalu `aria-hidden` | `<x-icon name="event" size="16" />` |
| `x-wordmark` | Logo teks "Scholr" sementara | `<x-wordmark light />` |
| `x-avatar` | Avatar inisial (`sm`/`md`/`lg`) | `<x-avatar :name="$user->name" size="sm" />` |

### Status & pesan
| Komponen | Pakai untuk | Contoh singkat |
|---|---|---|
| `x-chip` | Label kecil, tone `success` `warning` `danger` `info` `neutral` `primary` `sun` | `<x-chip tone="sun" icon="event">Tutup 3 hari lagi</x-chip>` |
| `x-status-chip` | Status dari enum database (pemetaan §2.4). `type`: `application` `document` `scholarship` `verification` `report` `disbursement` `monitoring` | `<x-status-chip type="document" :status="$doc->status" />` |
| `x-alert` | Pesan inline di halaman (`success` `info` `warning` `danger`) | `<x-alert tone="warning" title="SPK belum bisa dijalankan">...</x-alert>` |
| `x-toast` | Flash session (`success`, `info`, `error`). Pasang **sekali** di layout aplikasi | `<x-toast />` |
| `x-empty-state` | Data kosong: judul + alasan + aksi | `<x-empty-state title="..." icon="school">...<x-slot:action>...</x-slot:action></x-empty-state>` |
| `x-stepper` | Jalur Lamaran (motif identitas). `current` 0 sampai 3, `compact`, `ink` | `<x-stepper :current="2" compact />` |
| `x-google-button` | Tombol login/daftar Google + pemisah "atau pakai email". Belum berfungsi, menampilkan pesan "belum tersedia" | `<x-google-button>Masuk dengan Google</x-google-button>` |
| `x-count-up` | Angka yang dihitung naik sekali saat terlihat; angka akhir sudah dirender server | `<x-count-up :value="1236" />` |
| `x-skeleton` | Balok skeleton untuk loading, bentuk diatur lewat class (§10.1) | `<x-skeleton class="h-4 w-40" />` |
| `x-page-skeleton` | Skeleton satu halaman; dipasang otomatis oleh `layouts/app` saat pindah halaman | `<x-page-skeleton :rows="5" />` |

### Form
| Komponen | Pakai untuk | Contoh singkat |
|---|---|---|
| `x-field` | Input teks/email/password/number/date. Password otomatis punya tombol lihat | `<x-field name="email" label="Email" type="email" :value="old('email')" />` |
| `x-select` | Dropdown dari array `options` | `<x-select name="jenjang" label="Jenjang" :options="$levels" :selected="old('jenjang')" />` |
| `x-textarea` | Teks panjang | `<x-textarea name="note" label="Catatan">{{ old('note') }}</x-textarea>` |
| `x-file-upload` | Upload satu file, klik atau seret. Menampilkan format & ukuran maksimal | `<x-file-upload name="documents[3]" label="KTM" :formats="['pdf','jpg']" :max-kb="2048" />` |
| `x-radio-card` | Pilihan besar berbentuk kartu (dibungkus `<fieldset>`) | `<x-radio-card name="role" value="penerima" title="Aku cari beasiswa" />` |
| `x-checkbox` | Checkbox dengan label yang bisa diklik (target 44px), hint, error inline. Untuk checklist, dibungkus `<fieldset>` | `<x-checkbox name="checklist[ktp_pj]" :checked="old('checklist.ktp_pj')">KTP terbaca</x-checkbox>` |
| `x-input-message` | Hint & error di bawah field (dipakai internal; pakai langsung untuk error grup seperti radio) | `<x-input-message id="role" :error="$errors->first('role')" />` |

Semua field: label selalu terlihat, border `line-strong`, tinggi 44px, teks 16px (mencegah zoom otomatis di iOS), error terhubung lewat `aria-describedby`. Nama array seperti `documents[3]` otomatis dicocokkan dengan error `documents.3`.

### Tata letak & data
| Komponen | Pakai untuk | Contoh singkat |
|---|---|---|
| `x-page-header` | Judul halaman aplikasi (satu `h1`) + deskripsi + slot `actions` | `<x-page-header title="Beasiswa">...</x-page-header>` |
| `x-card` | Wadah putih ber-border tanpa shadow. Opsional `title`, `description`, slot `actions`, `padding="none"` | `<x-card title="Dokumen syarat">...</x-card>` |
| `x-table` | Tabel data dengan scroll horizontal di dalam kontainer. Wajib `caption`. Slot `head` + baris | `<x-table caption="Daftar pelamar"><x-slot:head>...</x-slot:head>...</x-table>` |
| `x-tabs` + `x-tab-panel` | Tab yang bisa dipakai keyboard (panah, Home, End) | `<x-tabs :tabs="['saw' => 'SAW', 'smart' => 'SMART']">...</x-tabs>` |
| `x-modal` | Dialog. Buka `$dispatch('open-modal', 'nama')`, tutup Esc/latar/tombol, fokus terkunci. `:show="true"` membuka modal saat halaman dimuat, dipakai agar form di dalam modal yang gagal validasi langsung terlihat lagi | `<x-modal name="hapus" title="Hapus beasiswa ini?" :show="$errors->has('note')">...</x-modal>` |

### Bagian dari `layouts/app`
Sidebar (bisa diciutkan, jadi drawer di bawah 1024px), topbar, panel notifikasi, toast, dan skeleton pindah halaman sudah terpasang di `resources/views/layouts/app.blade.php`. Menu per role diatur di `App\View\Composers\SidebarComposer` (hanya halaman yang sudah ada). Ketiga role (admin, penyalur, penerima) memakai layout ini; menu penyalur yang belum terverifikasi hanya berisi Profil lembaga dan Laporan. Penerima memakai drawer yang sama di mobile (belum ada bottom navigation, ditunda sampai dicek di HP sungguhan).

### Bagian halaman lain (bukan komponen `x-*`)
Dipakai lebih dari satu halaman, tapi berupa layout/partial karena isinya terikat data tertentu:

| Bagian | Lokasi | Dipakai di |
|---|---|---|
| Layout publik (header masuk/daftar + footer legal) | `layouts/public` | Daftar & detail beasiswa publik |
| Kartu beasiswa | `beasiswa/partials/card` | Daftar beasiswa publik & penerima |
| Filter + daftar beasiswa | `beasiswa/partials/list` | Daftar beasiswa publik & penerima |
| Detail beasiswa | `beasiswa/partials/detail` (+ panel aksi `$applyPanel`) | Detail publik, detail penerima, pratinjau penyalur |
| Paginasi | `vendor/pagination/tailwind` | Semua `->links()`. Menggantikan tampilan bawaan Laravel yang memakai warna `gray-*` |
| Halaman error | `errors/layout` + `errors/{403,404,419,429,500,503}` | Otomatis oleh Laravel. Tanpa composer/query DB supaya tetap tampil saat DB bermasalah |
| Halaman legal | `legal/page` + `legal/privasi`, `legal/syarat` | Draf, bagian `[ISI: ...]` diisi pemilik project |

## 10. State Wajib

Setiap tampilan yang menampilkan data harus punya:

- **Empty**: pakai `x-empty-state` dengan kalimat yang menjelaskan *kenapa* kosong dan *apa* yang bisa dilakukan.
- **Loading: wajib skeleton.** Setiap kali konten sedang dimuat, tampilkan skeleton yang bentuknya meniru konten aslinya (judul, kartu, baris tabel), bukan spinner atau layar kosong. Rinciannya di §10.1.
- **Error**: validasi ditampilkan inline di bawah field + ringkasan di atas form bila errornya lebih dari satu. Error server memakai toast `danger` dengan kalimat yang jelas. Halaman 403/404/500 dibuat dengan gaya Scholr.
- **Disabled dengan alasan**: tombol yang nonaktif karena aturan bisnis (mis. SPK belum bisa dijalankan) wajib menampilkan alasannya di dekat tombol.

---

### 10.1 Aturan skeleton

| Situasi | Yang ditampilkan |
|---|---|
| Pindah halaman di dalam aplikasi (klik menu/link, submit form `GET` seperti filter & pencarian) | Area konten langsung diganti `<x-page-skeleton />` (sudah otomatis di `layouts/app`). Muncul setelah 150ms supaya tidak berkedip di koneksi cepat. |
| Bagian yang dimuat lewat JavaScript (fetch/Alpine) | Skeleton seukuran bagian itu, dibuat dari `<x-skeleton />`, sampai data datang. Kalau gagal, ganti dengan pesan error + tombol coba lagi. |
| Submit form `POST` (simpan, kirim, approve) | Bukan skeleton: tombol submit masuk status loading (spinner/teks "Menyimpan…") dan dikunci. Sudah otomatis di `layouts/app` (`resources/js/app.js`): tombol pengirim diberi `aria-busy` lalu dinonaktifkan, sekaligus mencegah kirim dua kali. Teksnya diganti kalau tombol punya `data-loading-text="Menyimpan…"`. |

Aturan bentuk:
- Skeleton meniru tata letak konten aslinya: jumlah kolom, tinggi baris, dan posisi tombol kira-kira sama, supaya saat konten muncul layout tidak melompat.
- Warna `line` di atas `surface`/`canvas`, radius mengikuti elemen aslinya. Animasi pulse halus; berhenti otomatis pada `prefers-reduced-motion`.
- Wadah skeleton diberi `aria-hidden="true"`, dan area kontennya `aria-busy="true"` selama loading.
- Link ke file (unduh/preview dokumen) atau tab baru diberi `data-no-skeleton` agar skeleton tidak muncul.

## 11. Landing Page

Disusun mengikuti alur produk, bukan template:

1. **Hero**: headline santai + subjudul satu kalimat. Dua CTA: "Daftar & cari beasiswa" (`primary` → `/register`) dan "Aku penyalur beasiswa" (`secondary` → `/register`). Visual: kartu beasiswa contoh + stepper Jalur Lamaran (bukan foto stok).
2. **Bedanya kalau lewat Scholr**: per jenis pengguna (pelamar, penyalur), daftar "cara lama" yang tercoret lalu "di Scholr". Sengaja bukan grid kartu fitur: perbandingan langsung lebih meyakinkan daripada daftar keunggulan.
3. **Beasiswa yang lagi buka**: 3 sampai 6 kartu beasiswa (lihat catatan dummy di bawah).
4. **Gimana seleksinya?**: jelaskan bahwa seleksi memakai perhitungan SPK (SAW & SMART) dengan bobot kriteria yang bisa dilihat pelamar. Ini pembeda utama Scholr. Visual: potongan tabel ranking.
5. **Buat penyalur**: section `ink` (teks putih) tentang cara membuka beasiswa, mengatur kriteria, dan menetapkan penerima. CTA `sun` dengan teks `ink`.
6. **Scholr sejauh ini**: satu angka utama (penerima yang sudah dapat beasiswa) dibuat paling besar, tiga angka pendukung (pengguna, lembaga penyalur, dana tersalurkan) lebih kecil. Bukan empat kartu statistik yang sama besar.
7. **Kata mereka yang udah pakai**: testimoni pelamar dan penyalur, ditandai chip jenis penggunanya. Testimoni pertama paling besar.
8. **Ajakan penutup**: satu kalimat + CTA daftar.
9. **Footer**: wordmark, link ke Login / Daftar, hak cipta. Tidak ada kolom link ke halaman yang belum ada.

Navbar landing hanya berisi anchor ke section yang benar-benar ada + Masuk + Daftar. Di mobile, navbar menjadi menu yang bisa dibuka/tutup.

### Catatan konten dummy (override yang disetujui pemilik)

Pemilik project memutuskan landing page **sementara memakai data dummy** (angka statistik, kartu beasiswa, testimoni). Ini bertentangan dengan aturan antislop R-17, R-18, dan R-38 (data, testimoni, dan konten harus asli), dan dicatat sebagai override sadar, dengan syarat:

- Semua konten dummy dikumpulkan di **satu tempat** (`app/Support/LandingContent.php`; bukan file config karena config project di-cache), bukan tersebar di markup, dengan komentar `// DUMMY: ganti sebelum production`.
- Testimoni memakai **avatar inisial**, bukan foto orang.
- Ini adalah **blocker production**: sebelum rilis, konten dummy wajib diganti dengan data asli atau dihapus.

---

## 12. Gerak

Aplikasi (dashboard): **MOTION 1**. Landing page & auth: **MOTION 2** (keputusan pemilik: landing harus terasa hidup, modern, dan santai).

### Aturan umum
- Setiap animasi punya tujuan yang ditulis di bawah. Tidak ada animasi yang berulang terus (loop, pulse, floating, bounce).
- Semua animasi berjalan **sekali**, lalu diam.
- Semua animasi dimatikan pada `prefers-reduced-motion: reduce`. Konten hanya disembunyikan untuk reveal kalau JS aktif (class `.js` di `<html>`), jadi tanpa JS semua tetap terlihat.
- Durasi 150 sampai 600ms, easing `cubic-bezier(0.2, 0.7, 0.2, 1)` (cepat di awal, mendarat halus).
- Hover/focus pada kontrol: transisi warna 150ms. Drawer, panel, dan modal: 200ms.

### Motion yang dipakai (landing & auth)
| Motion | Di mana | Tujuan | Cara pakai |
|---|---|---|---|
| Headline muncul per kata | Hero `h1` | Menarik mata ke pesan utama saat halaman dibuka | `<span class="hero-word" style="--i: N">` |
| Masuk bertahap | Subjudul, CTA, kartu pratinjau hero | Urutan baca: headline, penjelasan, lalu aksi | `class="hero-late" style="--delay: 650ms"` |
| Stepper membangun jalurnya | Kartu pratinjau hero, panel auth | Memperlihatkan inti produk (status lamaran yang bergerak) tanpa perlu dijelaskan | `<x-stepper compact animate />` |
| Scroll reveal | Judul section, kartu beasiswa, fitur penyalur, testimoni | Memberi tanda "ada hal baru" saat user sampai ke section; kartu muncul berurutan (stagger 100ms) | `data-reveal` + `style="--reveal-delay: 100ms"` |
| Angka hitung naik | "Scholr sejauh ini" | Memberi kesan skala saat angka pertama kali terlihat. Durasi 1,2 detik (pengecualian dari batas 600ms, karena angka butuh waktu untuk terbaca naik) | `<x-count-up>` |
| Cara lama tercoret | "Bedanya kalau lewat Scholr" | Garis tergambar di atas cara lama setelah barisnya muncul, jadi "di Scholr" terbaca sebagai penggantinya | `<span class="strike">` di dalam elemen `data-reveal` |
| Baris tabel bergeser (FLIP) | Contoh ranking SAW/SMART | Menunjukkan langsung bahwa ranking bisa berubah antar metode, inti section "Gimana seleksinya?" | `x-data="rankingDemo"` (di `resources/js/app.js`) |

Efek **typewriter** sengaja tidak dipakai: membuat headline tidak bisa dibaca utuh sampai animasinya selesai, dan pesannya jadi berganti-ganti.

### Scrollbar
Scrollbar dibuat ramping (6px) di seluruh aplikasi: thumb `line-strong` (kontras 3,3:1 di atas `canvas`), berubah menjadi `ink` saat di-hover, dengan track transparan. Firefox memakai `scrollbar-width: thin`.

## 13. Aksesibilitas (wajib)

- Kontras teks ≥ 4,5:1 (teks besar ≥ 3:1). Semua pasangan di §2 sudah dicek.
- Focus ring terlihat di semua elemen interaktif: `outline 2px primary`, offset 2px. Dilarang `outline: none` tanpa pengganti.
- `cursor: pointer` pada semua elemen interaktif, `not-allowed` saat disabled (diset sekali di base CSS).
- Aksi pakai `<button>`, navigasi pakai `<a href>`. Tidak ada `div` yang bisa diklik.
- Setiap halaman: `<html lang="id">`, `<title>` unik, landmark `header`/`nav`/`main`, satu `h1`.
- Target sentuh minimal 44px di mobile. Tidak ada scroll horizontal di level halaman.

---

## 14. Implementasi

- Token di `resources/css/app.css` lewat `@theme` (Tailwind v4): warna, font, radius, shadow. Hapus `cdn.tailwindcss.com` dan semua `<style>` inline di layout.
- Satu layout `layouts/app.blade.php` + satu `layouts/guest.blade.php` (landing & auth). Hapus `penerima/a.blade.php` dan layout lama setelah migrasi.
- Komponen di `resources/views/components/`.
- Email memakai template markdown Laravel (`resources/views/emails/`), isi mengikuti §6: sapa pakai nama, satu paragraf apa yang terjadi, alasan dalam panel, satu tombol yang menyebut aksinya. Tema warna email masih bawaan Laravel; disesuaikan ke token Scholr lewat `php artisan vendor:publish --tag=laravel-mail` saat ada waktu.
- Alpine.js tetap dipakai untuk interaksi (drawer, dropdown, modal, tab). DataTables boleh dipertahankan untuk tabel besar, tapi gayanya disesuaikan dengan `x-table`.
- Migrasi bertahap per role: **layout + komponen dulu**, lalu penerima, penyalur, admin, dan terakhir landing/auth.

---

## 15. Ringkasan Keputusan

| Keputusan | Alasan (satu baris) |
|---|---|
| Hijau toska + kuning pagi + krem | Cerah dan penuh harapan seperti yang diminta, tetap beda dari hijau polos aplikasi ojol, dan mewarisi hijau tinta Scholr. |
| `primary` gelap untuk aksi, `brand` terang untuk dekorasi | Warna cerah tidak lolos kontras untuk teks; dipisah agar tetap cerah *dan* terbaca. |
| Latar krem, bukan putih | Memberi rasa hangat dan santai; kartu putih jadi menonjol tanpa shadow. |
| Plus Jakarta Sans saja | Karakter lokal, ramah, angka tabel jelas, satu font = konsisten dan ringan. |
| Material Symbols Rounded saja | Ujung membulat cocok dengan nada santai; satu set ikon = konsisten. |
| Radius 10/16, pil hanya untuk chip | Ramah tanpa jadi serba-pil; radius membedakan kontrol vs wadah. |
| Kartu tanpa shadow | Shadow disimpan untuk elemen yang melayang, sehingga hierarki jelas. |
| Bottom nav untuk penerima | Pelajar mayoritas membuka dari HP; pola ini sudah familier dari aplikasi sehari-hari. |
| Stepper Jalur Lamaran sebagai motif | Status lamaran adalah hal yang paling dicari user; motif yang berasal dari fungsi, bukan dekorasi. |
| Tab SAW/SMART + sticky action bar di ranking | Halaman paling kritis untuk penyalur; keputusan final harus jelas dan sulit salah klik. |
| Bahasa "kamu" | Santai dan dekat, sesuai permintaan, konsisten untuk semua role. |
| Dark mode ditunda | Fokus ke fitur dulu (keputusan pemilik); token disiapkan agar dark mode nanti cukup menambah nilai token. |
