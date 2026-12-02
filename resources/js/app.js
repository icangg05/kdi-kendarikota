// Entry JS situs publik (Livewire + Alpine). Alpine dibundel Livewire; komponen
// Alpine didaftarkan di sini sebelum Livewire.start() (layout memakai @livewireScriptConfig).
import { Livewire, Alpine } from "../../vendor/livewire/livewire/dist/livewire.esm";

// JS Swiper dimuat saat slider dipasang (resources/js/swiper.js); CSS-nya tetap di sini supaya slide pertama sudah
// tertata sebelum JS berjalan.
import "swiper/css";
import "swiper/css/effect-fade";
import "swiper/css/navigation";

import twibbon, { pembuatTwibbon } from "./twibbon";
import { bukaModal, tutupModal, pasangModalKembali } from "./modal-kembali";
import pilihCari from "./pilih-cari";

pasangModalKembali(Alpine, Livewire);

/**
 * Opsi Fancybox bersama: tombol kembali menutup gambar yang diperbesar (lihat modal-kembali.js), bukan meninggalkan
 * halaman. Plugin Hash bawaan Fancybox dimatikan supaya tidak ikut mengubah riwayat.
 * Gambar asli (sampai ±3000px / beberapa MB) hanya diunduh untuk slide yang sedang diperbesar: halaman hanya memuat
 * thumbnail (Gambar::kecil), strip thumbnail lightbox memakai <img> pemicu yang sama, dan preload slide tetangga
 * (bawaan Carousel: 1 di kiri-kanan) dimatikan supaya membuka satu gambar tidak ikut mengunduh gambar asli sebelahnya.
 */
let urutFancybox = 0;
const opsiFancybox = (opsi = {}) => ({
  ...opsi,
  Carousel: { preload: 0, ...(opsi.Carousel ?? {}) },
  Hash: false,
  on: {
    ...(opsi.on ?? {}),
    init: (fb, ...lain) => {
      fb.idKembali = `fancybox-${++urutFancybox}`;
      bukaModal(fb.idKembali, () => fb.close());
      opsi.on?.init?.(fb, ...lain);
    },
    destroy: (fb, ...lain) => {
      tutupModal(fb.idKembali);
      opsi.on?.destroy?.(fb, ...lain);
    },
  },
});

/**
 * Lightbox untuk [data-fancybox] di dalam `el`; mengembalikan fungsi pelepas (panggil di destroy()).
 * Fancybox (JS ±45 KB gzip + CSS, resources/js/lightbox.js) tidak ikut bundel awal: mulai diunduh saat kursor/jari/fokus
 * menyentuh pemicunya, jadi biasanya sudah siap saat diklik. Klik yang datang sebelum modul siap ditahan, lalu diulang
 * setelah Fancybox terpasang (Fancybox sendiri juga memakai delegasi klik di `el`, jadi daftar yang berganti tetap jalan).
 * Klik dengan Ctrl/Cmd/Shift/Alt atau tombol tengah dibiarkan ke peramban (buka gambar di tab baru). Modul gagal dimuat
 * (mis. koneksi putus): gambar asli dibuka langsung.
 */
const PEMICU_LIGHTBOX = "[data-fancybox]";
let modulLightbox = null;
const muatLightbox = () => (modulLightbox ??= import("./lightbox").then((m) => m.Fancybox).catch((galat) => {
  modulLightbox = null;
  throw galat;
}));

const pasangLightbox = (el, opsi = {}) => {
  let Fancybox = null;
  let dilepas = false;
  const siapkan = () =>
    muatLightbox().then((fb) => {
      if (!dilepas && !Fancybox) {
        Fancybox = fb;
        fb.bind(el, PEMICU_LIGHTBOX, opsiFancybox(opsi));
      }
    });
  const pemicuDari = (e) => (e.target instanceof Element ? e.target.closest(PEMICU_LIGHTBOX) : null);
  const dekat = (e) => {
    if (!Fancybox && pemicuDari(e)) siapkan().catch(() => {});
  };
  const klik = (e) => {
    if (Fancybox || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    const pemicu = pemicuDari(e);
    if (!pemicu || !el.contains(pemicu)) return;
    e.preventDefault();
    siapkan()
      .then(() => !dilepas && pemicu.click())
      .catch(() => pemicu.href && location.assign(pemicu.href));
  };
  el.addEventListener("pointerover", dekat, { passive: true });
  el.addEventListener("touchstart", dekat, { passive: true });
  el.addEventListener("focusin", dekat);
  el.addEventListener("click", klik);

  return () => {
    dilepas = true;
    el.removeEventListener("pointerover", dekat);
    el.removeEventListener("touchstart", dekat);
    el.removeEventListener("focusin", dekat);
    el.removeEventListener("click", klik);
    Fancybox?.unbind(el);
  };
};

/**
 * Jam digital WITA (kartu jam di hero beranda): jam, menit, detik terpisah supaya bisa dihidupkan. Setiap detik berganti,
 * angka detik bergulir masuk dari atas (x-ref="detik"); titik dua berkedip lewat CSS (.jam-titik). Keduanya diam saat
 * gerak dikurangi. `waktu` (string utuh "09:43:27 WITA") tetap tersedia.
 */
Alpine.data("jamWita", ({ detik = true } = {}) => ({
  jam: "",
  menit: "",
  detik: "",
  waktu: "",
  init() {
    const format = new Intl.DateTimeFormat("en-GB", {
      timeZone: "Asia/Makassar",
      hour: "2-digit",
      minute: "2-digit",
      second: "2-digit",
      hour12: false,
    });
    const perbarui = () => {
      const [j, m, d] = format.format(new Date()).split(":");
      const berganti = this.detik && this.detik !== d;
      Object.assign(this, { jam: j, menit: m, detik: d, waktu: `${j}:${m}${detik ? `:${d}` : ""} WITA` });
      if (berganti && !gerakDikurangi()) {
        this.$refs.detik?.animate(
          [{ transform: "translateY(-60%)", opacity: 0 }, { transform: "translateY(0)", opacity: 1 }],
          { duration: 360, easing: "cubic-bezier(0.16, 1, 0.3, 1)" }
        );
      }
    };
    perbarui();
    // Kedipan titik dua (CSS) diselaraskan dengan pergantian detik.
    this.$root.querySelector(".jam-titik")?.style.setProperty("animation-delay", `-${Date.now() % 1000}ms`);
    // Selaraskan ke awal detik berikutnya supaya kedipan & guliran jatuh tepat saat angka berganti.
    this.awal = setTimeout(() => {
      perbarui();
      this.timer = setInterval(perbarui, 1000);
    }, 1000 - (Date.now() % 1000));
  },
  destroy() {
    clearTimeout(this.awal);
    clearInterval(this.timer);
  },
}));

/** Gerak dikurangi: pengaturan perangkat, atau "Hentikan animasi" di panel aksesibilitas. */
const gerakDikurangi = () =>
  window.matchMedia("(prefers-reduced-motion: reduce)").matches ||
  document.documentElement.hasAttribute("data-henti-animasi");

/** Jalankan fn setelah event load halaman (langsung bila sudah lewat). */
const setelahHalamanDimuat = (fn) =>
  document.readyState === "complete" ? fn() : window.addEventListener("load", fn, { once: true });

/**
 * Slider Swiper. Kontainer swiper = x-ref="kontainer" (atau elemen x-data itu sendiri);
 * tombol navigasi luar opsional: x-ref="sebelum" dan x-ref="berikut".
 * Opsi `fancybox` (objek) mengaktifkan lightbox untuk [data-fancybox] di dalamnya.
 * Opsi `bertahap: true`: gambar slide memakai data-src (kecuali slide pertama), lihat muatBertahap().
 * Autoplay tidak jalan selama gerak dikurangi (pengaturan perangkat atau panel aksesibilitas),
 * dan ikut berhenti/jalan lagi saat pilihan di panel diubah.
 * JS Swiper dimuat terpisah (muatSwiper) dan dipasang begitu tiba; sampai saat itu slide pertama tampil apa adanya.
 */
let modulSwiper = null;
const muatSwiper = () => (modulSwiper ??= import("./swiper").catch((galat) => {
  modulSwiper = null;
  throw galat;
}));

Alpine.data("slider", (opsi = {}) => ({
  // Nomor slide aktif (mulai 1), untuk penanda "01 / 04" di hero beranda.
  posisi: 1,
  init() {
    const { fancybox } = opsi;
    if (fancybox) this.lepasLightbox = pasangLightbox(this.$el, fancybox === true ? {} : fancybox);
    muatSwiper()
      .then((modul) => !this.dilepas && this.pasangSwiper(modul))
      .catch(() => {});
  },

  pasangSwiper({ Swiper, Autoplay, EffectFade, Navigation }) {
    const { fancybox, bertahap, ...opsiSwiper } = opsi;
    const kontainer = this.$refs.kontainer ?? this.$el;
    const navigasi = this.$refs.sebelum && this.$refs.berikut
      ? { prevEl: this.$refs.sebelum, nextEl: this.$refs.berikut }
      : undefined;
    const autoplayDiminta = Boolean(opsiSwiper.autoplay);

    this.swiper = new Swiper(kontainer, {
      modules: [Autoplay, EffectFade, Navigation],
      slidesPerView: 1,
      ...opsiSwiper,
      ...(navigasi ? { navigation: navigasi } : {}),
    });
    this.swiper.on("slideChange", () => (this.posisi = this.swiper.realIndex + 1));

    // Slider bertahap baru boleh berputar setelah slide berikutnya siap (lihat muatBertahap).
    this.siap = !bertahap;
    this.bolehAutoplay = () => autoplayDiminta && this.siap && !gerakDikurangi();
    if (autoplayDiminta) {
      if (!this.bolehAutoplay()) this.swiper.autoplay.stop();
      this.aturGerak = () => (this.bolehAutoplay() ? this.swiper.autoplay.start() : this.swiper.autoplay.stop());
      window.addEventListener("aksesibilitas:berubah", this.aturGerak);
    }

    if (bertahap) this.muatBertahap();
  },

  /**
   * Efek fade menumpuk semua slide di satu posisi, jadi loading="lazy" tidak menunda apa pun:
   * semua gambar ikut terunduh bersama slide pertama. Di sini slide berikutnya baru diunduh setelah
   * halaman selesai dimuat, autoplay baru mulai saat gambar itu siap, dan tiap pergantian slide
   * menyiapkan satu slide sesudahnya.
   */
  muatBertahap() {
    const swiper = this.swiper;
    const muat = (slide) =>
      new Promise((selesai) => {
        const img = slide?.querySelector("img[data-src]");
        if (!img) return selesai();
        img.addEventListener("load", selesai, { once: true });
        img.addEventListener("error", selesai, { once: true });
        img.src = img.dataset.src;
        img.removeAttribute("data-src");
      });
    const berikut = () => swiper.slides[(swiper.activeIndex + 1) % swiper.slides.length];

    // Digeser manual sebelum halaman selesai dimuat: slide yang dituju dan sesudahnya ikut diunduh.
    swiper.on("slideChange", () => {
      muat(swiper.slides[swiper.activeIndex]);
      muat(berikut());
    });
    setelahHalamanDimuat(() =>
      muat(berikut()).then(() => {
        this.siap = true;
        if (this.bolehAutoplay() && !swiper.destroyed) swiper.autoplay.start();
      })
    );
  },
  destroy() {
    this.dilepas = true;
    if (this.aturGerak) window.removeEventListener("aksesibilitas:berubah", this.aturGerak);
    this.swiper?.destroy(true, true);
    this.lepasLightbox?.();
  },
}));

/* --- Aksesibilitas (panel di components/public/alat-bantu) ----------------------------------- */

// Pilihan disimpan di localStorage "aksesibilitas"; window.terapkanAksesibilitas (skrip di <head> layout)
// memasangnya ke <html> sebelum halaman dilukis, dan dipanggil lagi setiap pilihan berubah.
const KUNCI_AKSESIBILITAS = "aksesibilitas";
const OPSI_AKSESIBILITAS = ["kontras", "abu", "renggang", "sorot-tautan", "henti-animasi", "baca-klik"];
const suara = "speechSynthesis" in window ? window.speechSynthesis : null;

const bacaPilihan = () => {
  try {
    return JSON.parse(localStorage.getItem(KUNCI_AKSESIBILITAS) || "{}") || {};
  } catch {
    return {};
  }
};

Alpine.store("suara", { bicara: false });

let ucapanTerakhir = null;
const hentikanSuara = () => {
  suara?.cancel();
  Alpine.store("suara").bicara = false;
};

/** Bacakan teks dengan suara bahasa Indonesia bawaan peramban (bila ada). */
const bacakan = (teks) => {
  if (!suara) return;
  suara.cancel();
  const logat = suara.getVoices().find((v) => /^id[-_]/i.test(v.lang)) ?? null;
  // Chrome memutus ucapan panjang di tengah jalan, jadi teks dipecah per kalimat lalu diantrekan.
  const kalimat = teks.split(/(?<=[.!?])\s+|\n+/).filter((k) => k.trim());
  for (const k of kalimat) {
    const ucapan = new SpeechSynthesisUtterance(k);
    ucapan.lang = "id-ID";
    ucapan.voice = logat;
    ucapan.onend = ucapan.onerror = () => {
      if (ucapan === ucapanTerakhir) Alpine.store("suara").bicara = false;
    };
    suara.speak(ucapan);
    ucapanTerakhir = ucapan;
  }
  Alpine.store("suara").bicara = kalimat.length > 0;
};

Alpine.data("aksesibilitas", () => ({
  buka: false,
  pilihan: bacaPilihan(),
  adaSuara: Boolean(suara),

  init() {
    // Panel ditutup (tombol tutup, Escape, klik di luar): fokus kembali ke tombol Aksesibilitas.
    this.$watch("buka", (terbuka) => terbuka || this.$nextTick(() => this.$refs.pemicu?.focus()));
  },

  get skala() {
    return Number(this.pilihan.skala) || 100;
  },
  get jumlahAktif() {
    return (this.skala !== 100 ? 1 : 0) + OPSI_AKSESIBILITAS.filter((k) => this.pilihan[k]).length;
  },
  aktif(kunci) {
    return Boolean(this.pilihan[kunci]);
  },
  alih(kunci) {
    this.simpan({ ...this.pilihan, [kunci]: !this.pilihan[kunci] });
  },
  ubahSkala(selisih) {
    this.simpan({ ...this.pilihan, skala: Math.min(150, Math.max(80, this.skala + selisih)) });
  },
  aturUlang() {
    hentikanSuara();
    this.simpan({});
  },
  simpan(baru) {
    this.pilihan = baru;
    try {
      localStorage.setItem(KUNCI_AKSESIBILITAS, JSON.stringify(baru));
    } catch {}
    window.terapkanAksesibilitas?.();
    window.dispatchEvent(new CustomEvent("aksesibilitas:berubah"));
  },
  bacaHalaman() {
    bacakan(document.querySelector("main")?.innerText ?? "");
  },
  berhenti() {
    hentikanSuara();
  },
}));

// "Baca dengan ketukan": ketukan pada teks membacakannya. Tautan/tombol: ketukan pertama hanya membaca,
// ketukan kedua pada kontrol yang sama baru menjalankannya. Fase capture supaya jalan sebelum handler lain.
let kontrolDibaca = null;
const bacaKlikAktif = () => document.documentElement.hasAttribute("data-baca-klik");
const kontrolBacaan = (e) => {
  if (!bacaKlikAktif() || e.target.closest?.("[data-alat-bantu], #panel-aksesibilitas")) return null;
  return e.target.closest?.("a[href], button") ?? null;
};
// Tautan wire:navigate (dan lightbox) sudah berpindah saat mousedown→mouseup, sebelum "click": tahan mousedown pada
// ketukan pertama supaya teksnya dibacakan dulu (handler "click" di bawah), bukan langsung pindah halaman.
document.addEventListener(
  "mousedown",
  (e) => {
    const kontrol = kontrolBacaan(e);
    if (!kontrol || kontrol === kontrolDibaca || e.button !== 0) return;
    // Kontrol tanpa teks terbaca tidak ditahan (handler "click" juga melepasnya).
    if (!(kontrol.innerText.trim() || kontrol.getAttribute("aria-label"))) return;
    e.preventDefault();
    e.stopPropagation();
  },
  true
);
document.addEventListener(
  "click",
  (e) => {
    if (!document.documentElement.hasAttribute("data-baca-klik")) return;
    if (e.target.closest("[data-alat-bantu], #panel-aksesibilitas")) return;
    const el = e.target.closest("p, h1, h2, h3, h4, h5, h6, li, dt, dd, td, th, figcaption, blockquote, label, a, button");
    const kontrol = e.target.closest("a[href], button");
    // Tautan/tombol dibacakan utuh (nama tujuannya), bukan hanya potongan teks di bawah jari.
    const teks = kontrol
      ? kontrol.innerText.trim() || kontrol.getAttribute("aria-label")
      : el?.innerText.trim();
    if (!teks || (kontrol && kontrol === kontrolDibaca)) return;
    kontrolDibaca = kontrol;
    if (kontrol) {
      e.preventDefault();
      e.stopPropagation();
    }
    bacakan(teks);
  },
  true
);

addEventListener("pagehide", hentikanSuara);
document.addEventListener("livewire:navigating", (e) => {
  hentikanSuara();
  kontrolDibaca = null;
  // wire:navigate menukar halaman; pasang lagi pilihan aksesibilitas ke <html> sebelum halaman baru dilukis.
  e.detail?.onSwap?.(() => window.terapkanAksesibilitas?.());
});

/** Lightbox untuk elemen [data-fancybox] di dalam komponen ini (Fancybox dimuat saat dibutuhkan, lihat pasangLightbox). */
Alpine.data("galeri", (opsi = {}) => ({
  init() {
    this.lepasLightbox = pasangLightbox(this.$el, opsi);
  },
  destroy() {
    this.lepasLightbox?.();
  },
}));

/**
 * Deretan pil antarhalaman Kendari Kita (components/kendari-kita/kerangka). Pindah lewat pil memakai
 * wire:navigate.preserve-scroll, jadi posisi gulir halaman tetap; posisi geser deretan pil disimpan saat pil diklik dan
 * dipulihkan di halaman berikutnya. Dibuka langsung (tanpa klik pil): pil aktif digulir ke tengah.
 * Tepi yang masih menyimpan pil tersembunyi memudar (mask); tepi yang sudah di ujung gulir tidak.
 */
let geserPilProfil = null;
Alpine.data("pilProfil", () => ({
  kiri: false,
  kanan: false,
  init() {
    // $root = deretan pil; $el di metode yang dipanggil dari x-on:click pada tautan akan merujuk ke tautan itu.
    const el = this.$root;
    const simpanan = geserPilProfil;
    geserPilProfil = null;
    // Saat wire:navigate menukar halaman, deretan baru belum ditata ketika init berjalan (scrollLeft diabaikan),
    // jadi posisi dipasang pada frame berikutnya.
    requestAnimationFrame(() => {
      if (simpanan !== null) {
        el.scrollLeft = simpanan;
      } else {
        const aktif = el.querySelector("[aria-current]");
        if (aktif) el.scrollLeft = aktif.offsetLeft - (el.clientWidth - aktif.offsetWidth) / 2;
      }
      this.ukur();
    });
  },
  ukur() {
    const el = this.$root;
    this.kiri = el.scrollLeft > 2;
    this.kanan = el.scrollLeft + el.clientWidth < el.scrollWidth - 2;
  },
  simpan() {
    geserPilProfil = this.$root.scrollLeft;
  },
  get masker() {
    return maskerTepi(this.kiri, this.kanan);
  },
}));

/** Mask tepi deretan yang bisa digeser: tepi yang masih menyimpan isi tersembunyi memudar. */
function maskerTepi(kiri, kanan) {
  const awal = kiri ? "transparent, #000 1.25rem" : "#000, #000";
  const akhir = kanan ? "#000 calc(100% - 1.25rem), transparent" : "#000, #000";
  return { maskImage: `linear-gradient(to right, ${awal}, ${akhir})` };
}

/**
 * Deretan chip saringan satu baris yang bisa digeser (mis. sumber pengumuman). Tepi yang masih menyimpan chip memudar;
 * saat dibuka, chip aktif (aria-pressed / aria-selected) digulir ke tengah.
 */
Alpine.data("deretGeser", () => ({
  kiri: false,
  kanan: false,
  init() {
    requestAnimationFrame(() => {
      const el = this.$root;
      const aktif = el.querySelector('[aria-pressed="true"], [aria-selected="true"]');
      if (aktif && el.scrollWidth > el.clientWidth) el.scrollLeft = aktif.offsetLeft - (el.clientWidth - aktif.offsetWidth) / 2;
      this.ukur();
    });
  },
  ukur() {
    const el = this.$root;
    this.kiri = el.scrollLeft > 2;
    this.kanan = el.scrollLeft + el.clientWidth < el.scrollWidth - 2;
  },
  get masker() {
    return maskerTepi(this.kiri, this.kanan);
  },
}));

/** Pilihan bersaringan untuk <x-pilih-cari>, lihat pilih-cari.js (dipakai juga panel admin). */
Alpine.data("pilihCari", pilihCari);

/**
 * Teks yang diringkas (line-clamp) dengan tombol "Selengkapnya" yang hanya muncul bila teksnya memang terpotong.
 * Diukur ulang setelah font termuat dan saat lebar layar berubah. Butuh x-ref="teks".
 */
Alpine.data("ringkasTeks", () => ({
  buka: false,
  panjang: false,
  init() {
    this.$nextTick(() => this.ukur());
    document.fonts?.ready.then(() => this.ukur());
  },
  ukur() {
    if (this.buka) return;
    const teks = this.$refs.teks;
    this.panjang = teks.scrollHeight > teks.clientHeight + 1;
  },
}));

/** Kirim event Google Analytics (gtag dari layouts/public). Bila gtag diblokir atau belum dimuat, diam saja. */
const kirimGa = (nama, data) => {
  if (typeof window.gtag === "function") window.gtag("event", nama, data);
};

// Unduhan dokumen PPID, IPKD, dan Laporan Keuangan lewat rute tanpa ekstensi berkas (/ppid/download-dokumen/KODE,
// /ppid/ipkd/download/KODE, /laporan-keuangan/unduh/KODE),
// jadi pengukuran unduhan otomatis GA4 (yang mengenali ekstensi .pdf dst.) melewatkannya: event file_download dikirim
// sendiri. Satu pendengar di document, tetap hidup selama wire:navigate. Nama berkas dari teks tautan ("Unduh <judul>");
// bila teksnya umum (mis. "Unduh PDF" di halaman detail), dipakai judul halaman.
document.addEventListener("click", (e) => {
  const a = e.target.closest?.('a[href*="/ppid/download-dokumen/"], a[href*="/ppid/ipkd/download/"], a[href*="/laporan-keuangan/unduh/"]');
  if (!a) return;
  const teks = (a.querySelector(".sr-only")?.textContent || a.textContent || "").replace(/\s+/g, " ").replace(/^\s*unduh\s*/i, "").trim();
  kirimGa("file_download", {
    link_url: a.href,
    file_name: (teks.length > 12 ? teks : document.title.split(" | ")[0]).slice(0, 100),
    content_type: a.href.includes("/laporan-keuangan/") ? "laporan_keuangan" : a.href.includes("/ipkd/") ? "ipkd" : "ppid",
  });
});

/** Tombol bagikan: menu bagikan bawaan ponsel bila ada, selain itu salin teks + tautan (label sementara "Tautan disalin"). */
Alpine.data("bagikan", (data) => ({
  tersalin: false,
  bagikan() {
    kirimGa("share", {
      method: navigator.share ? "menu_bagikan" : "salin_tautan",
      content_type: location.pathname.split("/").filter(Boolean)[0] || "beranda",
      item_id: data.url,
    });
    if (navigator.share) {
      navigator.share(data).catch(() => {});
      return;
    }
    navigator.clipboard?.writeText(`${data.text} ${data.url}`).then(() => {
      this.tersalin = true;
      setTimeout(() => (this.tersalin = false), 2500);
    });
  },
}));

/**
 * Cuaca Kota Kendari (BMKG) di kartu "Waktu & cuaca" hero beranda + panel prakiraan per jam.
 * Data dari /cuaca-kendari (cache server, lihat App\Support\CuacaBmkg). Gagal = bagian cuaca disembunyikan.
 */
Alpine.data("cuacaKendari", () => ({
  data: null,
  memuat: true,
  gagal: false,
  buka: false,
  async init() {
    try {
      const respons = await fetch("/cuaca-kendari", { headers: { Accept: "application/json" } });
      const isi = respons.ok ? await respons.json() : null;
      if (isi?.tersedia) this.data = isi;
      else this.gagal = true;
    } catch {
      this.gagal = true;
    } finally {
      this.memuat = false;
    }
  },
  get sekarang() {
    return this.data?.sekarang ?? null;
  },
}));

/** Pencarian berita di hero: membuka hasil pencarian portal berita di tab baru. */
Alpine.data("cariBerita", () => ({
  nilai: "",
  kirim() {
    if (!this.nilai.trim()) return;
    window.open("https://berita.kendarikota.go.id/?s=" + encodeURIComponent(this.nilai), "_blank");
    this.nilai = "";
  },
}));

/**
 * Popup informasi beranda (components/beranda/popup). Muncul saat beranda dibuka (langsung, dimuat ulang, atau lewat
 * menu/tautan dari halaman lain di situs), lalu istirahat `jedaMenit` menit di tab ini saja (sessionStorage: tab atau
 * jendela baru, termasuk incognito, langsung memunculkannya). Kembali ke beranda dengan tombol kembali peramban tidak
 * memunculkannya. Popup yang baru disunting admin (versi lain) langsung muncul tanpa menunggu jeda.
 */
let lewatTombolKembali = false;
document.addEventListener("livewire:navigate", (e) => (lewatTombolKembali = Boolean(e.detail?.history)));

Alpine.data("popupBeranda", ({ versi, jedaMenit = 10 }) => ({
  buka: false,
  init() {
    // Beranda dibuka menuju bagian tertentu (mis. /#kontak dari halaman PPID): popup jangan menutupi bagian itu.
    if (lewatTombolKembali || location.hash) return;
    // Baca dan tulis dipisah: isi yang tidak terbaca (mis. teks polos dari versi popup sebelumnya) dianggap kosong lalu
    // ditimpa, bukan membuat penanda baru tidak pernah tersimpan (popup jadi muncul di setiap muat ulang).
    let lalu = null;
    try {
      lalu = JSON.parse(sessionStorage.getItem("popup-beranda"));
    } catch {}
    const umur = Date.now() - (Number(lalu?.waktu) || 0);
    if (lalu?.versi === versi && umur >= 0 && umur < jedaMenit * 60_000) return;
    try {
      sessionStorage.setItem("popup-beranda", JSON.stringify({ versi, waktu: Date.now() }));
    } catch {}
    setTimeout(() => (this.buka = true), 400);
  },
}));

Alpine.data("twibbon", twibbon);
Alpine.data("pembuatTwibbon", pembuatTwibbon);

/* --- Terjemahan ID ⇄ EN (Google Translate, komponen components/public/pilih-bahasa) ----------------------------
 * Skrip Google hanya dimuat bila warga memilih EN (tidak membebani pengunjung lain). Pilihan disimpan Google di
 * kuki "googtrans" (/id/en), jadi halaman berikutnya ikut diterjemahkan. Selama EN aktif, perpindahan halaman
 * wire:navigate diganti muat penuh: Google tidak menerjemahkan isi <body> yang ditukar Livewire. */
const KUKI_TERJEMAH = "googtrans";
const bahasaAktif = () =>
  (document.cookie.match(/(?:^|; )googtrans=([^;]*)/)?.[1] ?? "").endsWith("/en") ? "en" : "id";

const aturKukiTerjemah = (nilai) => {
  const host = location.hostname;
  // Google memasang kuki di host dan domain induknya; keduanya diatur/dihapus agar tidak tertinggal.
  for (const domain of [null, host, "." + host.replace(/^www\./, "")]) {
    document.cookie = `${KUKI_TERJEMAH}=${nilai ?? ""}; path=/;${domain ? ` domain=${domain};` : ""}${nilai ? "" : " expires=Thu, 01 Jan 1970 00:00:00 GMT;"}`;
  }
};

let skripTerjemah;
const muatGoogleTranslate = () => {
  // Halaman dibuka dengan EN aktif: skrip sudah dimuat sejak <head> (layouts/public.blade.php), pakai janji itu.
  if (!skripTerjemah && window.__terjemahAwal) {
    skripTerjemah = window.__terjemahAwal;
    window.__terjemahAwal = undefined;
    skripTerjemah.catch(() => (skripTerjemah = undefined));
  }
  return muatSkripTerjemah();
};
const muatSkripTerjemah = () =>
  (skripTerjemah ??= new Promise((selesai, gagal) => {
    window.googleTranslateElementInit = () => {
      new window.google.translate.TranslateElement(
        { pageLanguage: "id", includedLanguages: "en,id", autoDisplay: false },
        "google_translate_element"
      );
      selesai();
    };
    const skrip = document.createElement("script");
    skrip.src = "https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit";
    skrip.async = true;
    skrip.onerror = () => {
      skripTerjemah = undefined;
      gagal(new Error("Google Translate tidak dapat dimuat"));
    };
    document.head.appendChild(skrip);
  }));

/** Pilih bahasa Inggris di pemilih bawaan Google (tersembunyi) begitu pemilih itu siap. */
const terjemahkanKeInggris = () =>
  new Promise((selesai, gagal) => {
    const coba = (sisa) => {
      const pilihan = document.querySelector("#google_translate_element select.goog-te-combo");
      if (pilihan && [...pilihan.options].some((o) => o.value === "en")) {
        pilihan.value = "en";
        pilihan.dispatchEvent(new Event("change"));
        return selesai();
      }
      if (sisa <= 0) return gagal(new Error("Pemilih bahasa Google tidak muncul"));
      setTimeout(() => coba(sisa - 1), 250);
    };
    coba(40);
  });

Alpine.data("terjemah", () => ({
  bahasa: bahasaAktif(),
  memuat: false,
  galat: false,
  async pilih(kode) {
    if (kode === this.bahasa || this.memuat) return;
    if (kode === "id") {
      // Cara paling bersih mengembalikan teks asli: hapus kuki lalu muat ulang.
      aturKukiTerjemah(null);
      location.reload();
      return;
    }
    this.memuat = true;
    this.galat = false;
    aturKukiTerjemah("/id/en");
    try {
      await muatGoogleTranslate();
      await terjemahkanKeInggris();
      this.bahasa = "en";
    } catch {
      aturKukiTerjemah(null);
      this.galat = true;
    } finally {
      this.memuat = false;
    }
  },
}));

// Selama EN aktif: pindah halaman dengan muat penuh (lihat catatan di atas).
document.addEventListener("livewire:navigate", (e) => {
  if (bahasaAktif() !== "en" || e.detail?.history) return;
  e.preventDefault();
  window.location.href = e.detail.url.toString();
});

// Halaman dibuka dengan EN aktif: muat Google Translate (ia membaca kuki dan menerjemahkan sendiri).
// Bila halaman ini hasil tukar wire:navigate (mis. tombol kembali) saat skrip sudah ada, muat ulang penuh.
let halamanPertama = true;
document.addEventListener("livewire:navigated", () => {
  const pertama = halamanPertama;
  halamanPertama = false;
  if (bahasaAktif() !== "en") return;
  if (!pertama) return window.location.reload();
  muatGoogleTranslate().catch(() => {});
});

/**
 * Widget GPR Komdigi: memuat script eksternal, menampilkan status memuat/gagal/siap.
 * Script baru diunduh saat widget mendekati layar (di ponsel letaknya jauh di bawah).
 */
// Tanggal bawaan widget Komdigi ("20-11-2026 07:58", jam WIB dari feed mereka) diganti waktu relatif
// ("2 hari yang lalu") seperti kolom Kendari Kini; tanggal aslinya tetap muncul di tooltip.
const relatifGpr = new Intl.RelativeTimeFormat("id", { numeric: "always" });
const tanggalGpr = new Intl.DateTimeFormat("id", { day: "2-digit", month: "long", year: "numeric", timeZone: "Asia/Makassar" });
const satuanGpr = [["year", 31536000], ["month", 2592000], ["week", 604800], ["day", 86400], ["hour", 3600], ["minute", 60], ["second", 1]];

function waktuRelatifGpr(el) {
  const cocok = el.textContent.trim().match(/^(\d{2})-(\d{2})-(\d{4}) (\d{2}):(\d{2})$/);
  if (!cocok) return; // sudah diubah, atau format widget berubah: biarkan apa adanya
  const [, hari, bulan, tahun, jam, menit] = cocok;
  const waktu = new Date(`${tahun}-${bulan}-${hari}T${jam}:${menit}:00+07:00`);
  const detik = Math.max(1, Math.round((Date.now() - waktu) / 1000));
  const [satuan, panjang] = satuanGpr.find(([, s]) => detik >= s);
  el.title = tanggalGpr.format(waktu);
  el.textContent = relatifGpr.format(-Math.floor(detik / panjang), satuan);
}

Alpine.data("widgetGpr", () => ({
  status: "memuat",
  init() {
    // Widget mengisi daftarnya sendiri (juga saat "Muat ulang"), jadi tanggal diubah setiap isinya berubah.
    this.pengubahTanggal = new MutationObserver(() =>
      this.$el.querySelectorAll(".gpr-small-date").forEach(waktuRelatifGpr)
    );
    this.pengubahTanggal.observe(this.$el, { childList: true, subtree: true });

    this.pengamat = new IntersectionObserver((entri) => {
      if (!entri.some((e) => e.isIntersecting)) return;
      this.pengamat.disconnect();
      this.muat();
    }, { rootMargin: "600px" });
    this.pengamat.observe(this.$el);
  },
  muat() {
    this.status = "memuat";
    document.querySelector("script[data-gpr-komdigi]")?.remove();

    const script = document.createElement("script");
    script.src = "https://widget.komdigi.go.id/gpr-widget-kominfo.min.js";
    script.async = true;
    script.dataset.gprKomdigi = "1";
    script.onerror = () => (this.status = "gagal");
    document.body.appendChild(script);

    clearInterval(this.cek);
    this.cek = setInterval(() => {
      if (document.querySelector("#gpr-kominfo-widget-body")) {
        this.status = "siap";
        clearInterval(this.cek);
      }
    }, 500);
  },
  destroy() {
    this.pengamat?.disconnect();
    this.pengubahTanggal?.disconnect();
    clearInterval(this.cek);
  },
}));

Livewire.start();
