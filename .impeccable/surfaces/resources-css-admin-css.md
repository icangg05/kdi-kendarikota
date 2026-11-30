---
version: 1
slug: "resources-css-admin-css"
primary_target: "resources/css/admin.css"
related_targets: ["resources/views/layouts/admin.blade.php","resources/js/admin.js","app/Admin/Panel.php","routes/admin.php"]
---

# Panel admin Livewire (keempat panel, tanpa Filament)

Scope: /admin, /admin-ppid, /admin-ipkd, /admin-porprov beserta login masing-masing. Mode: Operate (login: pintu bermerek).
Audiens: staf Diskominfo, PPID, OPD, IPKD, dan petugas Porprov; mengisi konten di PC kantor, sesekali dari ponsel (petugas venue).
Batasan dari user (26 Nov 2026): Filament dilepas sepenuhnya (paket composer dihapus); admin ditulis ulang sebagai halaman Livewire buatan sendiri dengan pola struktur admin dispusipkdi (sidebar, topbar, kepala halaman, kartu, tabel, modal, toast); tetap memakai dunia desain beranda; login berilustrasi per panel dipertahankan; mode gelap tetap ada (default terang, pengalih di topbar); dasbor = sapaan + angka yang sudah ada + pintasan. Fungsi, data, URL, dan hak akses per peran tidak berubah.

## Direction contract

THESIS: Kantor di balik beranda, kini tanpa kerangka pinjaman: satu sistem komponen milik portal (adm-*) menggantikan kulit Filament, menolak tampilan "panel template" yang seragam di semua aplikasi.

OWN-WORLD: Krem #F5F3EE dasar halaman, tinta #14161B, kolom navy main #173454 penuh tinggi, aksi nthmain #1A5590, Exo 2 untuk semua teks, Instrument Serif miring hanya untuk nama panel di merek, judul login, dan sapaan dasbor; wadah putih membulat 24px bercincin halus, tombol/lencana/tab pil, baris tabel padat. Gelap: tinta-slate dengan kolom navy lebih dalam.

STORY: Staf masuk lewat pintu berilustrasi panelnya, disambut sapaan beraksen serif dan angka panelnya, menemukan menu di kolom navy yang sama di keempat panel, memindai tabel padat, lalu bertindak lewat satu tombol pil navy; simpan selalu memberi toast.

FIRST VIEWPORT: Interior desktop: kolom navy 17rem (merek: lambang + kendarikota.go.id + nama panel serif; grup menu; pil putih aktif; kaki: pengguna + keluar), topbar krem kaca (remah kiri; tema, "Lihat situs" kanan), kepala halaman (judul 28px + deskripsi satu baris; aksi pil kanan), lalu wadah tabel putih dengan bilah cari. Login: ilustrasi penuh layar, judul kiri bawah, kartu 28rem kanan.

FORM: dipatok user: struktur admin dispusipkdi di dunia beranda. seed: none (pinned) "pada project kdi-diskominfo dan dispusipkdi memiliki tampilan yang tidak memakai template filament" + pilihan "Cara dispusipkdi".

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
