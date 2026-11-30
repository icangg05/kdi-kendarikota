---
name: Panel Admin Pemkot Kendari
description: Admin Livewire keempat panel (/admin, /admin-ppid, /admin-ipkd, /admin-porprov) tanpa Filament, dalam dunia desain beranda portal publik
colors:
  navy-main: "#173454"
  navy-dalam: "#10263f"
  navy-aksi: "#1a5590"
  navy-aksi-hover: "#154676"
  basuh: "oklch(0.972 0.012 250)"
  basuh-kuat: "oklch(0.935 0.028 250)"
  krem: "#f5f3ee"
  krem-kepala: "#faf8f4"
  garis: "#ece8df"
  garis-tombol: "oklch(0.84 0.014 85)"
  tepi-isian: "oklch(0.62 0.032 257)"
  tinta: "#14161b"
  redup: "oklch(0.446 0.04 257)"
  samar: "oklch(0.535 0.042 257)"
  permukaan: "#ffffff"
  bahaya: "oklch(0.577 0.245 27.325)"
  bahaya-teks: "oklch(0.505 0.213 27.518)"
  sukses-teks: "oklch(0.448 0.119 151.328)"
  peringatan-teks: "oklch(0.476 0.114 61.907)"
  gelap-dasar: "oklch(0.2 0.009 265)"
  gelap-permukaan: "oklch(0.245 0.014 265)"
  gelap-navy: "oklch(0.235 0.05 255)"
  gelap-aksi: "oklch(0.52 0.13 254)"
typography:
  sapaan:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 600
    lineHeight: 1.1
    letterSpacing: "-0.025em"
  login:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(3rem, 4.2vw, 4rem)"
    fontWeight: 600
    lineHeight: 1.05
    letterSpacing: "-0.025em"
  aksen:
    fontFamily: "\"Instrument Serif\", Georgia, serif"
    fontStyle: "italic"
    fontWeight: 400
  judul-halaman:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 650
    lineHeight: 1.2
    letterSpacing: "-0.02em"
  judul-kartu:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 650
    letterSpacing: "-0.01em"
  isi:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.43
  label:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 650
  bantuan:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.78125rem"
    fontWeight: 400
    lineHeight: 1.45
  angka:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 650
    lineHeight: 1
    letterSpacing: "-0.03em"
    fontFeature: "\"tnum\""
rounded:
  centang: "6px"
  isian: "12px"
  unggah: "16px"
  wadah: "24px"
  modal: "28px"
  kartu-login: "32px"
  pil: "9999px"
spacing:
  rapat: "8px"
  isian: "18px"
  wadah: "24px"
  halaman: "32px"
components:
  tombol-utama:
    backgroundColor: "{colors.navy-aksi}"
    textColor: "{colors.permukaan}"
    typography: "{typography.isi}"
    rounded: "{rounded.pil}"
    height: "40px"
    padding: "0 18px"
  tombol-utama-hover:
    backgroundColor: "{colors.navy-aksi-hover}"
  tombol-sekunder:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.pil}"
    height: "40px"
  tombol-bahaya:
    backgroundColor: "{colors.bahaya}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.pil}"
  isian:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.isian}"
    height: "40px"
  isian-login:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.pil}"
    height: "48px"
  menu-sidebar:
    backgroundColor: "{colors.navy-main}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.pil}"
    height: "40px"
  menu-sidebar-aktif:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.navy-main}"
    rounded: "{rounded.pil}"
  wadah:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.wadah}"
  kepala-tabel:
    backgroundColor: "{colors.krem-kepala}"
    textColor: "{colors.redup}"
    typography: "{typography.label}"
  modal:
    backgroundColor: "{colors.permukaan}"
    rounded: "{rounded.modal}"
  kartu-login:
    backgroundColor: "{colors.permukaan}"
    rounded: "{rounded.kartu-login}"
  toast:
    backgroundColor: "{colors.navy-main}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.unggah}"
---

# Design System: Panel Admin Pemkot Kendari

> **Cakupan.** Empat panel admin `/admin`, `/admin-ppid`, `/admin-ipkd`, `/admin-porprov` beserta login masing-masing. Sejak 27 Nov 2026 admin **tidak lagi memakai Filament**: halamannya komponen Livewire buatan sendiri (`app/Livewire/Admin`) dengan pola struktur admin dispusipkdi, di dunia desain beranda portal publik. Tema lama berbasis Filament dicadangkan di `storage/app/backup/admin-filament-sebelum-livewire-2026-11-26.tar.gz`.

Sumber kebenaran: token di `:root` dan `:root[data-tema="gelap"]` pada `resources/css/admin.css` (entri Vite terpisah dari situs publik), kerangka di `resources/views/layouts/admin.blade.php`, komponen `resources/views/components/admin/*`, identitas dan menu tiap panel di `App\Admin\Panel`. Ikon: Lucide lewat `<x-ikon>` (`resources/icons/lucide.php` + `lucide-admin.php`).

## Overview

**Creative North Star: "Kantor di Balik Beranda"**

Staf masuk lewat pintu yang sama indahnya dengan beranda warga, lalu bekerja di ruang krem-navy yang rapi dan padat. Login adalah hero beranda versi panel: ilustrasi khas panel memenuhi layar dengan tirai gelap, logo putih dan tautan kembali ke portal, judul "Panel admin" dengan nama panel dalam serif miring, lalu kartu form putih solid. Ilustrasi membedakan pintu: senja Teluk Kendari (Portal), Balai Kota pagi (PPID), dokumen dan grafik keuangan (IPKD), lintasan stadion malam (Porprov).

Di dalam, satu sistem komponen milik portal menggantikan kulit template: kolom navy penuh tinggi di kiri dengan merek, menu berkelompok, dan pengguna di kaki; topbar krem kaca dengan remah, pengalih tema, dan "Lihat situs"; kepala halaman berjudul besar dengan aksi pil di kanan; lalu wadah putih membulat berisi bilah cari, tabel padat, dan paginasi. Form singkat terbuka sebagai dialog, form panjang (pejabat, permohonan, halaman berisi editor) sebagai halaman sendiri. Setiap simpan memberi toast navy di pojok.

**Key Characteristics:**
- Login berilustrasi khas panel, judul beraksen serif, kartu putih solid; di ponsel pita gambar dengan kartu menumpang di tepinya.
- Kolom navy 17rem, menu aktif berupa pil putih, label grup kalimat biasa.
- Dasar krem, permukaan putih, tinta hampir hitam, teks sekunder slate; mode gelap tinta-slate dengan kolom navy lebih dalam.
- Navy aksi untuk tombol utama, tautan, fokus, sakelar, dan pilihan; navy main untuk kolom menu, toast, dan halaman paginasi aktif.
- Tombol, lencana, sakelar, bilah cari, paginasi berbentuk pil; wadah 24px; dialog 28px; kartu login 32px.
- Exo 2 untuk semua teks; Instrument Serif miring hanya untuk nama panel di merek, judul login, dan nama pada sapaan dasbor.

## Colors

### Primary
- **Navy main** (#173454): kolom menu, toast, halaman paginasi aktif, teks menu aktif.
- **Navy aksi** (#1A5590): tombol utama, tautan, cincin fokus, sakelar aktif, opsi terpilih. Hover lebih gelap (navy aksi hover), bukan lebih terang, supaya teks putih tetap kontras.
- **Basuh** dan **basuh kuat**: latar ikon pintasan, baris terpilih, hover aksi tabel, lencana info.

### Neutral
- **Krem** (#F5F3EE): dasar halaman, sama dengan beranda. **Krem kepala**: kepala tabel, bilah editor, kaki dialog.
- **Garis** (#ECE8DF): pemisah di dalam wadah. **Tepi isian**: tepi kotak isian (3,6:1 di atas putih).
- **Tinta** (#14161B) untuk teks utama; **redup** untuk teks sekunder; **samar** untuk placeholder dan ikon diam.

### Status
Lencana memakai pasangan basuh + teks gelap: sukses (Disetujui, Selesai, aktif), peringatan (Menunggu), bahaya (Ditolak), plus emas/perak/perunggu untuk medali Porprov. Merah bahaya hanya untuk hapus dan galat. Merah darurat beranda (#E0393B) tidak dipakai di admin.

### Named Rules
**The Token Rule.** Warna komponen selalu dari variabel `:root` di admin.css; tidak ada heks lepas di komponen, supaya mode gelap ikut otomatis.

**The Dark Hover Rule.** Hover tombol berwarna selalu menggelap, tidak pernah menerang.

## Typography

Exo 2 (`public/fonts/exo-2`) untuk semua teks, angka tabel tabular. Instrument Serif miring (`public/fonts/instrument-serif`) hanya untuk kata aksen. Tidak ada kapital berjarak.

### Hierarchy
- **Login** (600, clamp 3–4rem): "Panel admin *Porprov XV 2026*".
- **Sapaan** (600, 2.25rem; 1.75rem di ponsel): "Selamat siang, *Nama*" di dasbor.
- **Judul halaman** (650, 1.75rem; 1.5rem di ponsel) dengan keterangan 0.9375rem satu atau dua baris.
- **Judul kartu** (650, 1.0625rem) dengan keterangan kecil di bawahnya.
- **Isi** (400, 0.875rem): tabel dan form. **Label** (650, 0.8125rem): label isian dan kepala tabel. **Bantuan** (0.78125rem).
- **Angka** (650, 2.25rem, tabular): angka dasbor.

### Named Rules
**The One Accent Rule.** Serif miring hanya pada satu kata/frasa per layar dan tidak pernah di label, tombol, atau tabel.

## Layout

- Kerangka dua kolom: kolom menu 17rem sticky setinggi layar, isi maksimal 88rem dengan jarak 2rem (1.5rem di tablet, 1rem di ponsel).
- Di bawah 64rem kolom menu menjadi laci dari kiri dengan tirai; topbar menampilkan tombol menu dan merek.
- Di bawah 40rem tabel menjadi tumpukan kartu (setiap sel diberi judul kolom lewat `data-label`), dialog menjadi lembar dari bawah, aksi kepala halaman selebar layar.
- Halaman ubah yang panjang memakai kisi utama + samping (konten kiri, berkas dan tombol simpan di kartu kanan 21rem).
- Login: kisi dua kolom di atas ilustrasi penuh layar (judul kiri bawah, kartu 28rem kanan); di ponsel pita ilustrasi ≥38svh dengan kartu menumpang -2.25rem.

## Elevation & Depth

- **Diam**: cincin 1px tinta 7% + bayang 0 10px 30px -24px, untuk wadah.
- **Naik**: 0 24px 56px -24px navy 45%, untuk dialog, toast, kartu login, laci menu.
- Menu aktif: bayang 0 10px 24px -14px hitam 70% di bawah pil putih.
- Topbar: krem 86% dengan blur 12px, satu-satunya permukaan kaca (isi bergulir di bawahnya).

## Shapes

Pil (9999px) untuk tombol, lencana, sakelar, bilah cari, saringan, paginasi, item menu, dan isian login. Isian 12px, kotak unggah dan baris berulang 16px, wadah 24px (20px di ponsel), dialog 28px, kartu login 32px, kotak centang 6px. Baris tabel tidak dibulatkan.

## Components

### Navigation
Item menu pil 40px: ikon putih 66%, label putih 90%; hover putih 8%; aktif pil putih dengan label navy main 650 dan ikon navy aksi. Lencana angka di kanan (dokumen PPID, permohonan menunggu). Kolom mengingat posisi gulirnya antarhalaman.

### Buttons
Utama navy aksi, sekunder putih bertepi `garis-tombol`, hantu transparan, bahaya merah. Tinggi 40px (kecil 32px), selalu ikon + kata kerja ("Simpan", "Buat pengumuman", "Ya, hapus"). Aksi baris tabel berupa tautan berikon kecil (Ubah, Rincian, Hapus merah).

### Cards / Containers
Wadah putih 24px berisi kepala (judul + aksi), bilah alat (cari pil, saringan pil, jumlah terpilih + Hapus), tabel, dan kaki paginasi (rentang, per halaman, nomor halaman pil). Dasbor: satu wadah angka bersel pembatas (bukan deret kartu kembar) dan satu wadah pintasan dua kolom.

### Inputs / Fields
Label 650 di atas, tanda wajib merah, "(opsional)" redup. Tepi 1px `tepi-isian`; hover tinta; fokus tepi navy aksi + cincin 4px; galat tepi merah dan pesan berikon di bawah. Sakelar pil untuk ya/tidak, opsi radio berbentuk pil, unggah gambar dengan pratinjau dan bilah kemajuan, unggah berkas dengan nama berkas dan tautan berkas lama. Editor teks kaya (TipTap) bertepi sama dengan bilah alat krem, isinya HTML.

### Dialog dan konfirmasi
Dialog 40rem (lebar 56rem, sempit 28rem): kepala judul + tutup, isi bergulir, kaki krem dengan Batal dan aksi utama. Konfirmasi hapus selalu menyebut nama data dan apa yang ikut terhapus. Konfirmasi yang tidak menghapus (atur ulang kata sandi) memakai `adm-konfirmasi--info`: ikon di basuh kuat, tombol utama navy.

### Penanda mode lokal
Bila APP_ENV `local`/`development`, `x-mode-lokal` dipasang di admin, login, situs publik, dan halaman error: pita amber 3px di tepi atas layar dengan tab kecil "Mode lokal" di tengahnya (tidak menangkap klik). Tanpa watermark di latar. Gaya sebaris di komponennya karena halaman error tidak memuat Vite. Di produksi tidak dirender sama sekali.

### Toast
Navy main, ikon centang hijau atau galat merah muda, hilang sendiri (4,5 detik, galat 7 detik), juga muncul setelah pindah halaman.

## Do's and Don'ts

### Do:
- Ambil warna dari variabel `:root` admin.css; tambahkan nilai gelapnya di `:root[data-tema="gelap"]` setiap kali menambah token.
- Pakai serif miring hanya untuk satu kata/frasa aksen.
- Jaga baris tabel padat (sel 10px 14px, tanggal dan sumber tidak terlipat); ekspresi beranda berhenti di wadah.
- Bedakan keadaan kosong "belum ada data" (dengan tombol tambah) dari "pencarian tidak menemukan apa pun" (dengan hapus pencarian).
- Gambar login: 16:10, WebP 828/1600, ≤150 KB, pokok gambar di sepertiga kiri-atas; titik fokus di `App\Admin\Panel`.

### Don't:
- Jangan kembalikan kulit Filament atau komponen template generik; halaman baru memakai komponen `x-admin.*`.
- Jangan pakai kaca/blur untuk kartu form login (kontras isian tidak boleh bergantung pada foto).
- Jangan pakai merah darurat #E0393B di admin.
- Jangan bulatkan baris tabel atau naikkan tinggi baris demi gaya.
- Jangan pakai garis tebal di satu sisi wadah atau menu aktif; aktif = pil penuh.
- Jangan tambahkan keluarga huruf ketiga.
