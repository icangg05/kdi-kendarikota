# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

**Pengguna utama: warga Kota Kendari yang membuka portal dari ponsel**, sering lewat jaringan seluler. Mereka datang untuk tugas tertentu: membaca pengumuman dan agenda, mengikuti berita kota, mencari dokumen resmi (perda, arsip, statistik, laporan keuangan), menemukan alamat atau lokasi layanan, dan membuka aplikasi layanan Pemkot. Jika kebutuhan beberapa kelompok bertabrakan, kebutuhan kelompok ini didahulukan.

Kelompok lain yang dilayani fitur yang sudah ada di repo:

- **Pemohon informasi publik (PPID):** mengajukan permohonan informasi atau keberatan, mengecek status, dan mengunduh dokumen PPID serta IPKD.
- **Admin pengelola konten:** staf Diskominfo, PPID, IPKD, dan panitia Porprov yang mengisi konten lewat panel admin Filament.

## Product Purpose

kendarikota.go.id adalah Portal Resmi Pemerintah Daerah Kota Kendari, dikelola oleh Diskominfo Kota Kendari. Portal ini menjadi pintu masuk resmi ke informasi, dokumen, layanan informasi publik, dan event Pemerintah Kota.

Menurut Diskominfo, portal ini berhasil bila:

1. **Informasi cepat ditemukan.** Warga menemukan pengumuman, perda, arsip, atau dokumen tanpa harus bertanya.
2. **Citra Pemkot terpercaya.** Pemerintah kota dan pimpinannya tampil resmi, terkini, dan bisa dipercaya.
3. **Kanal event kota ramai.** Saat ada event kota, misalnya Porprov XV Sultra 2026, portal ini menjadi rujukan utama warga.

Nilai SPBE dan Monev Keterbukaan Informasi tidak dipilih sebagai ukuran keberhasilan utama. Fitur PPID dan embed survei kepuasan SPBE tetap ada sebagai kewajiban yang berjalan.

## Positioning

Ini satu-satunya kanal resmi Pemkot Kendari di domain go.id. Dokumen, pengumuman, data pejabat, dan layanan PPID di sini adalah sumber primer, bukan salinan. Berita ditarik langsung dari portal berita resmi kota (berita.kendarikota.go.id), dan data event seperti perolehan medali Porprov diisi langsung oleh panitia kota.

## Operating Context

- **Perangkat dan jaringan:** mayoritas ponsel dengan sinyal seluler yang sering lemah.
- **Bahasa dan waktu:** Bahasa Indonesia (`lang="id"`); jam di situs memakai WITA (Asia/Makassar).
- **Teknologi situs publik:** Laravel 12, Livewire 4 (halaman pindah dengan `wire:navigate`), Blade, Alpine, dan Tailwind 3. Layout utamanya `resources/views/layouts/public.blade.php`, dan menunya ada di `config/menu.php`.
- **Panel admin (Filament 5):** `/admin` (konten umum: slider, pejabat, OPD, agenda, pengumuman, arsip, perda, infografis, YouTube, twibbon, direktori, aplikasi, halaman profil), `/admin-ppid`, `/admin-ipkd`, dan `/admin-porprov` (jadwal, kontingen, petugas).
- **Sumber data luar:** setiap sumber punya cadangan agar halaman tetap tampil saat sumber itu gagal.
  - Berita "Kendari Kini" diambil dari WordPress REST berita.kendarikota.go.id, dengan cache 5 menit dan salinan cadangan.
  - Widget GPR Komdigi berupa script eksternal yang punya tombol muat ulang.
  - Angka pengunjung diambil dari Google Analytics sejak 1 Januari 2025, dengan angka cadangan dan jeda percobaan ulang.
- **Embed survei SPBE:** hanya tampil bila halaman dibuka dari https://kendarikota.go.id (dicek dari Referer). Di localhost atau domain lain, embed ini menolak tampil.
- **Tautan luar:** menu Program Kotaku menautkan PDF lokal dan situs luar (http://103.12.84.58).

## Capabilities and Constraints

**Fitur publik yang ada:**

- **Beranda:**
  - slider dan banner
  - marquee
  - perolehan medali Porprov (bisa dimatikan dari `/admin-porprov`)
  - Kendari Kini (5 berita terbaru)
  - Berita Komdigi
  - daftar aplikasi/subdomain
  - pejabat dan infografis
  - video YouTube dan twibbon
  - widget statistik pengunjung
- **Profil (Kendari Kita):** sejarah, visi-misi, ruang lingkup, Walikota, Wakil Walikota, pejabat pemerintah, dan perangkat daerah.
- **Event:** agenda, pengumuman, dan Porprov XV 2026 di `/porprov2026` (perolehan medali, jadwal dan hasil, klasemen, kontingen Kota Kendari).
- **Dokumen dalam tabel:** arsip, peraturan daerah, dan statistik.
- **Direktori:** lokasi per kategori beserta detail lokasi.
- **Aplikasi dan twibbon:** halaman semua aplikasi/subdomain dan daftar twibbon.
- **PPID:**
  - informasi berkala, serta merta, dan setiap saat, beserta detail dokumen
  - form permohonan dan form keberatan, dilindungi captcha dan batas percobaan
  - cek status permohonan dan keberatan
  - IPKD: pelaporan per tahun, detail, dan unduhan
- **Lain-lain:** menu Program Kotaku dan sitemap.

**Batasan mengikat:**

- **Ringan di sinyal lemah.** Setiap pekerjaan desain wajib tetap cepat di jaringan seluler lambat.

**Keputusan terbuka:**

- Standar aksesibilitas formal (misalnya WCAG) belum ditetapkan sebagai syarat.
- Logo dan identitas visual saat ini belum dikonfirmasi sebagai batasan mengikat.

## Brand Commitments

- **Nama resmi:** Portal Resmi Pemerintah Daerah Kota Kendari. Domain kendarikota.go.id, pengelola Diskominfo Kota Kendari.
- **Aset logo:**
  - `public/img/logo.svg` untuk latar gelap
  - `public/img/logo-hitam.svg` untuk latar terang
  - `public/img/kdi-logo.png` untuk favicon dan gambar OG
- **Suara:** Bahasa Indonesia formal pemerintahan, melayani warga. Deskripsi baku situs diambil dari visi kota: "Kami siap untuk melayani masyarakat demi Terwujudnya Kota Kendari Tahun 2029 sebagai Kota Layak Huni yang Semakin Maju, Berdaya Saing, Adil, Sejahtera, dan Berkelanjutan."

## Evidence on Hand

- **Konten nyata dari basis data** (dump: `db_kendarikota.sql`): slider, pejabat, OPD, agenda, pengumuman, arsip, perda, infografis, video, twibbon, direktori lokasi, dokumen PPID dan IPKD, serta data Porprov.
- **Data langsung:** berita dari berita.kendarikota.go.id dan angka pengunjung dari Google Analytics.
- **Yang tidak ada di repo dan tidak boleh dikarang:** testimoni warga, angka kepuasan masyarakat (hasil survei SPBE berada di sistem SPBE), capaian program, dan statistik kinerja selain yang diisi admin atau ditarik dari sumber di atas.

## Product Principles

1. **Warga di ponsel didahulukan.** Setiap keputusan diuji dengan satu pertanyaan: apakah warga yang membuka dari HP di sinyal lemah tetap cepat selesai urusannya?
2. **Temukan, bukan jelajahi.** Navigasi, judul, dan tata letak melayani orang yang mencari satu hal tertentu, seperti pengumuman, dokumen, atau alamat. Konten pajangan tidak boleh menghalangi jalan ke sana.
3. **Ringan adalah syarat.** Widget, media, dan sumber dari luar tidak boleh menahan konten utama, dan setiap sumber luar harus punya keadaan gagal yang jelas.
4. **Resmi berarti akurat.** Kepercayaan dibangun dari informasi yang benar, terkini, dan bersumber primer, misalnya pejabat yang sedang menjabat, dokumen asli, dan tanggal yang jelas. Klaim yang tidak ada datanya tidak boleh dibuat.
5. **Event kota punya panggung sementara.** Saat event kota berjalan, portal menonjolkannya di beranda dan menu. Setelah event selesai, panggung itu bisa dimatikan dari admin tanpa mengubah kode.
