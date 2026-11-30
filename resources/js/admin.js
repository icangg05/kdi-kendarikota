// Entry JS panel admin (layouts/admin.blade.php dan login). Livewire + Alpine dibundel dari paket Livewire, sama seperti
// situs publik (resources/js/app.js); komponen Alpine didaftarkan sebelum Livewire.start().
import { Livewire, Alpine } from "../../vendor/livewire/livewire/dist/livewire.esm";
import { bukaModal, tutupModal, pasangModalKembali } from "./modal-kembali";
import pilihCari from "./pilih-cari";

// Tombol kembali (ponsel/peramban) menutup modal dan menu samping ponsel, bukan meninggalkan halaman.
pasangModalKembali(Alpine, Livewire);

const KUNCI_TEMA = "kdi:admin-tema";

/** Terapkan tema tersimpan ke <html>; dipanggil lagi setiap wire:navigate menukar halaman. */
function terapkanTema() {
  let tema = "terang";
  try {
    tema = localStorage.getItem(KUNCI_TEMA) === "gelap" ? "gelap" : "terang";
  } catch {}
  document.documentElement.dataset.tema = tema;
}

document.addEventListener("livewire:navigated", terapkanTema);

/**
 * Penghitung karakter <x-admin.isian maks="…">. Mengikuti ketikan (event input, juga untuk wire:model.blur) dan nilai
 * Livewire lewat x-effect="dariWire()" (form ubah dibuka, nilai diubah server). Kuning saat sisa ≤10 (atau ≤10% untuk
 * batas besar), merah saat penuh.
 */
Alpine.data("hitungKarakter", (untuk, maks) => ({
  maks,
  panjang: 0,
  init() {
    this.dengar = (e) => {
      if (e.target?.id === untuk) this.panjang = [...e.target.value].length;
    };
    document.addEventListener("input", this.dengar);
  },
  destroy() {
    document.removeEventListener("input", this.dengar);
  },
  dariWire() {
    const el = document.getElementById(untuk);
    const model = el && [...el.attributes].find((a) => a.name.startsWith("wire:model"))?.value;
    this.panjang = [...String((model ? this.$wire.get(model) : el?.value) ?? "")].length;
  },
  get kelas() {
    const sisa = this.maks - this.panjang;
    return { penuh: sisa <= 0, hampir: sisa > 0 && sisa <= Math.max(10, Math.ceil(this.maks / 10)) };
  },
}));

/** Pilihan bersaringan untuk <x-admin.pilih-cari> (logika sama dengan situs publik, lihat pilih-cari.js). */
Alpine.data("pilihCari", pilihCari);

/**
 * Pratinjau video YouTube di form admin, langsung saat tautan/ID diketik. ID diambil seperti Youtube::idDari, lalu
 * thumbnail mqdefault dimuat untuk memeriksa videonya: ID yang tidak ada tetap mendapat gambar (pengganti abu-abu
 * 120×90, HTTP 404), video yang ada 320×180; gagal dimuat berarti koneksi bermasalah. Tombol putar memuat pemutar
 * YouTube di tempat untuk memastikan isinya. Status: kosong | format | memeriksa | ada | tidak-ada | gagal.
 */
Alpine.data("pratinjauYoutube", (awal = "") => ({
  nilai: awal,
  id: "",
  status: "kosong",
  putar: false,
  init() {
    this.periksa();
    this.$watch("nilai", () => this.periksa());
  },
  idDari(teks) {
    const bersih = String(teks ?? "").trim();
    const cocok = bersih.match(/(?:v=|youtu\.be\/|\/embed\/|\/shorts\/|\/live\/)([A-Za-z0-9_-]{11})/);
    return cocok ? cocok[1] : bersih;
  },
  periksa() {
    const id = this.idDari(this.nilai);
    if (id === this.id && this.status !== "kosong") return;
    this.id = id;
    this.putar = false;
    if (id === "") return void (this.status = "kosong");
    if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return void (this.status = "format");

    this.status = "memeriksa";
    const gambar = new Image();
    gambar.onload = () => {
      if (this.id === id) this.status = gambar.naturalWidth > 120 ? "ada" : "tidak-ada";
    };
    gambar.onerror = () => {
      if (this.id === id) this.status = "gagal";
    };
    gambar.src = this.sampul;
  },
  get sampul() {
    return `https://i.ytimg.com/vi/${this.id}/mqdefault.jpg`;
  },
  get pemutar() {
    return `https://www.youtube-nocookie.com/embed/${this.id}?autoplay=1&rel=0`;
  },
}));

/** Pengalih terang/gelap di topbar. */
Alpine.data("temaAdmin", () => ({
  gelap: document.documentElement.dataset.tema === "gelap",
  ganti() {
    this.gelap = !this.gelap;
    try {
      localStorage.setItem(KUNCI_TEMA, this.gelap ? "gelap" : "terang");
    } catch {}
    terapkanTema();
  },
}));

/** Kolom menu mengingat posisi gulirnya antarhalaman (wire:navigate merender ulang sidebar). */
Alpine.data("gulirMenu", () => ({
  init() {
    try {
      this.$el.scrollTop = Number(sessionStorage.getItem("kdi:admin-gulir-menu")) || 0;
    } catch {}
    // Menu aktif di luar pandangan: gulir kolom menu saja (scrollIntoView ikut menggulir halaman).
    const aktif = this.$el.querySelector(".aktif");
    if (aktif) {
      const a = aktif.getBoundingClientRect();
      const n = this.$el.getBoundingClientRect();
      if (a.top < n.top || a.bottom > n.bottom) {
        this.$el.scrollTop += a.top - n.top - (n.height - a.height) / 2;
      }
    }
  },
  simpan() {
    try {
      sessionStorage.setItem("kdi:admin-gulir-menu", String(this.$el.scrollTop));
    } catch {}
  },
}));

/** Toast di pojok layar: dari event Livewire `toast` atau flash session setelah redirect. */
Alpine.data("toastAdmin", (awal = null) => ({
  daftar: [],
  urut: 0,
  init() {
    if (awal?.pesan) this.tambah(awal);
  },
  tambah({ pesan, jenis = "sukses" }) {
    if (!pesan) return;
    const id = ++this.urut;
    this.daftar.push({ id, pesan, jenis });
    setTimeout(() => this.tutup(id), jenis === "galat" ? 7000 : 4500);
  },
  tutup(id) {
    this.daftar = this.daftar.filter((t) => t.id !== id);
  },
}));

/**
 * Modal panel admin (dirender server di dalam @if): kunci gulir halaman selama terbuka, dan tombol kembali menutupnya
 * lewat aksi Livewire `aksi` (sama dengan tombol tutup/Escape) alih-alih meninggalkan halaman. Modal yang ditutup lewat
 * antarmuka dibuang dari DOM oleh Livewire; destroy() lalu memundurkan entri riwayat milik modal itu.
 */
let urutModal = 0;
Alpine.data("modalAdmin", (aksi = "tutup") => ({
  idKembali: null,
  init() {
    document.documentElement.style.overflow = "hidden";
    if (matchMedia("(pointer: fine)").matches) {
      this.$nextTick(() => this.$el.querySelector("input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=file]), select, textarea")?.focus());
    }
    this.idKembali = `modal-admin-${++urutModal}`;
    // Pindah halaman (mis. redirect setelah hapus) tidak perlu memanggil server: halamannya akan diganti.
    bukaModal(this.idKembali, (opsi) => opsi?.navigasi || this.$wire[aksi]());
  },
  destroy() {
    document.documentElement.style.overflow = "";
    tutupModal(this.idKembali);
  },
}));

/**
 * Editor teks kaya. `isi` dientangle ke properti Livewire; elemen editor ber-wire:ignore. Bila `gambar` aktif, komponen
 * Livewire harus punya properti $lampiranEditor dan metode simpanLampiranEditor() yang mengembalikan URL gambar.
 */
Alpine.data("editorTeks", ({ isi, placeholder = "", gambar = false }) => {
  let editor = null;

  return {
    isi,
    siap: false,
    aktif: {},
    mengunggah: false,
    init() {
      import("./admin/editor").then(({ buatEditor }) => {
        editor = buatEditor(this.$refs.isi, {
          konten: this.isi,
          placeholder,
          gambar,
          saatUbah: (html) => (this.isi = html),
          saatKeadaan: (k) => (this.aktif = k),
        });
        this.siap = true;
      });
    },
    destroy() {
      editor?.destroy();
      editor = null;
    },
    jalankan(perintah, ...arg) {
      if (!editor) return;
      const rantai = editor.chain().focus();
      ({
        bold: () => rantai.toggleBold(),
        italic: () => rantai.toggleItalic(),
        underline: () => rantai.toggleUnderline(),
        strike: () => rantai.toggleStrike(),
        h2: () => rantai.toggleHeading({ level: 2 }),
        h3: () => rantai.toggleHeading({ level: 3 }),
        bulletList: () => rantai.toggleBulletList(),
        orderedList: () => rantai.toggleOrderedList(),
        blockquote: () => rantai.toggleBlockquote(),
        codeBlock: () => rantai.toggleCodeBlock(),
        undo: () => rantai.undo(),
        redo: () => rantai.redo(),
        gambar: () => rantai.setImage({ src: arg[0] }),
      })[perintah]?.().run();
    },
    tautan() {
      if (!editor) return;
      const lama = editor.getAttributes("link").href ?? "";
      const alamat = window.prompt("Alamat tautan (kosongkan untuk menghapus tautan):", lama);
      if (alamat === null) return;
      const rantai = editor.chain().focus().extendMarkRange("link");
      alamat.trim() === "" ? rantai.unsetLink().run() : rantai.setLink({ href: alamat.trim() }).run();
    },
    unggahGambar(event) {
      const berkas = event.target.files?.[0];
      event.target.value = "";
      if (!berkas) return;
      this.mengunggah = true;
      this.$wire.upload(
        "lampiranEditor",
        berkas,
        () => {
          this.$wire
            .simpanLampiranEditor()
            .then((url) => url && this.jalankan("gambar", url))
            .finally(() => (this.mengunggah = false));
        },
        () => (this.mengunggah = false),
      );
    },
  };
});

Livewire.start();
