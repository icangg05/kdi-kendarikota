// Generator twibbon (Alpine + fabric 7) untuk halaman /all-twibbon.
//
// - pembuatTwibbon: satu panel generator untuk semua bingkai di halaman (layar penuh di ponsel, dialog dua kolom di
//   desktop). Bingkai dipilih dari kartu, atau langsung lewat tautan /all-twibbon?twibbon=KODE (kode samaran, bukan ID
//   database; dulu /twibbon/{id}). Selama panel terbuka alamatnya membawa ?twibbon=KODE; tombol kembali ponsel menutup
//   panel (x-kembali-tutup).
// - twibbon(urlBingkai, judul, tagar): kanvas satu bingkai. Foto pengguna = objek di bawah (digeser jari/mouse, tombol
//   panah, dicubit atau tombol ± untuk ukuran); bingkai = overlayImage, selalu di atas dan ikut terunduh. Kanvas
//   memakai koordinat logis 300×300 dan di-zoom mengikuti lebar wadah; hasil unduhan selalu 1200×1200 JPEG.
//
// fabric (±300 KB) baru diunduh saat panel dibuka. Foto diolah di perangkat dan tidak pernah dikirim ke server.
let modulFabric = null; // satu unduhan modul untuk semua generator di halaman
const ambilFabric = () => (modulFabric ??= import("fabric"));

const UKURAN = 300; // ukuran logis kanvas
const UKURAN_UNDUH = 1200;
const LEBAR_MAKS = 1024; // lebar tampil maksimum kanvas (px); ukuran nyata diatur wadah (mengisi kolom)
const SKALA_MIN = 0.2;
const SKALA_MAKS = 4;

/** Panel generator: bingkai aktif + keadaan buka/tutup + sinkron ?twibbon=KODE. */
export const pembuatTwibbon = ({ awal = null } = {}) => ({
  terbuka: false,
  aktif: null,
  tersalin: false,

  init() {
    // Dibuka dari tautan langsung: entri riwayat dasar dibuat tanpa ?twibbon, lalu panel dibuka sebagai entri baru,
    // supaya tombol kembali menutup panel dan menyisakan /all-twibbon (bukan membuka lagi bingkai yang sama).
    // Ditunda sampai Livewire selesai memulai halaman: saat itu Livewire menulis ulang entri riwayat dasar dengan URL awal
    // (yang masih membawa ?twibbon); bila dibuka lebih dulu, tombol kembali menyisakan ?twibbon=KODE.
    if (awal?.tersedia) {
      let sudah = false;
      const mulai = () => {
        if (sudah) return;
        sudah = true;
        history.replaceState(history.state, "", this.urlDengan(null));
        this.buka(awal);
      };
      document.addEventListener("livewire:navigated", () => requestAnimationFrame(mulai), { once: true });
      setTimeout(mulai, 1500);
    }
    this.$watch("terbuka", (buka) => {
      if (!buka) {
        this.aktif = null;
        this.tersalin = false;
      }
    });
  },

  get daftarAktif() {
    return this.aktif ? [this.aktif] : [];
  },

  urlDengan(kode) {
    const url = new URL(location.href);
    kode ? url.searchParams.set("twibbon", kode) : url.searchParams.delete("twibbon");
    return url;
  },

  buka(data) {
    if (!data?.tersedia) return;
    this.aktif = data;
    this.tersalin = false;
    this.terbuka = true;
    // Alamat ?twibbon=KODE (bisa dibagikan) ditulis ke entri riwayat milik panel, SETELAH x-kembali-tutup membuatnya
    // (direktif di dalam x-teleport bisa baru terpasang beberapa saat kemudian, terutama saat dibuka dari tautan langsung).
    const url = this.urlDengan(data.kode);
    const tandai = (sisa = 30) => {
      if (!this.terbuka) return;
      if (history.state?.modalKendari) history.replaceState(history.state, "", url);
      else if (sisa > 0) requestAnimationFrame(() => tandai(sisa - 1));
    };
    this.$nextTick(() => tandai());
  },

  tutup() {
    this.terbuka = false;
  },

  async salinTagar() {
    if (!this.aktif?.tagarTeks) return;
    try {
      await navigator.clipboard.writeText(this.aktif.tagarTeks);
      this.tersalin = true;
      setTimeout(() => (this.tersalin = false), 2500);
    } catch {}
  },
});

export default (urlBingkai, judul = "twibbon", tagar = "") => {
  // Kanvas fabric disimpan di closure (per komponen), BUKAN di data Alpine: data Alpine bersifat
  // reaktif sehingga objek fabric akan dibungkus Proxy (lambat & rawan galat identitas objek).
  let kanvas = null;
  let fabric = null;
  let persiapan = null;
  let pengamatUkuran = null;
  let dibuang = false;
  let cubit = null; // { jarak, skala } saat dua jari menyentuh kanvas
  let berkasHasil = null;

  const namaBerkas = () => `Twibbon ${judul}`.replace(/[\\/:*?"<>|]+/g, " ").replace(/\s+/g, " ").trim() + ".jpg";

  return {
    namaFile: null,
    skala: 1,
    skalaAwal: 1,
    memuat: false,
    galat: null,
    hasil: null, // URL objek hasil unduhan terakhir (pratinjau + cadangan "tekan lama untuk menyimpan")
    bisaBagikan: false,

    init() {
      this.$watch("skala", (nilai) => this.terapkanSkala(nilai));
      this.siapkan();
    },

    /** Unduh fabric, buat kanvas selebar wadah, pasang bingkai. Aman dipanggil berkali-kali. */
    siapkan() {
      persiapan ??= (async () => {
        this.memuat = true;
        try {
          fabric = await ambilFabric();
          if (dibuang) return;

          kanvas = new fabric.Canvas(this.$refs.kanvas, {
            width: UKURAN,
            height: UKURAN,
            allowTouchScrolling: false,
            backgroundColor: "#EEEEF3",
            selection: false,
            preserveObjectStacking: true,
            hoverCursor: "grab",
            moveCursor: "grabbing",
          });
          this.sesuaikanUkuran();
          pengamatUkuran = new ResizeObserver(() => this.sesuaikanUkuran());
          pengamatUkuran.observe(this.$refs.wadah);
          this.pasangCubit();
          await this.muatBingkai();
        } catch (e) {
          console.error("Gagal memuat generator twibbon:", e);
          this.galat = "Generator twibbon gagal dimuat. Periksa koneksi lalu coba lagi.";
        } finally {
          this.memuat = false;
        }
      })();
      return persiapan;
    },

    destroy() {
      // Dipanggil Alpine saat komponen dibuang (panel ditutup / pindah halaman via wire:navigate).
      dibuang = true;
      pengamatUkuran?.disconnect();
      kanvas?.dispose();
      kanvas = null;
      if (this.hasil) URL.revokeObjectURL(this.hasil);
    },

    /** Kanvas tampil selebar wadah (maks. LEBAR_MAKS), koordinat logis tetap 300×300. */
    sesuaikanUkuran() {
      if (!kanvas) return;
      const lebar = Math.max(200, Math.min(LEBAR_MAKS, Math.floor(this.$refs.wadah.clientWidth)));
      if (lebar === kanvas.getWidth()) return;
      kanvas.setDimensions({ width: lebar, height: lebar });
      kanvas.setZoom(lebar / UKURAN);
      kanvas.requestRenderAll();
    },

    /** Dua jari di kanvas: cubit untuk memperbesar/memperkecil foto (fabric tidak menangani gestur cubit). */
    pasangCubit() {
      const el = kanvas.upperCanvasEl;
      const jarak = (t) => Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY);
      el.addEventListener("touchstart", (e) => {
        if (e.touches.length === 2 && this.namaFile) cubit = { jarak: jarak(e.touches), skala: this.skala };
      }, { passive: true });
      el.addEventListener("touchmove", (e) => {
        if (!cubit || e.touches.length !== 2) return;
        e.preventDefault();
        this.skala = this.batasi(cubit.skala * (jarak(e.touches) / cubit.jarak));
      }, { passive: false });
      el.addEventListener("touchend", (e) => {
        if (e.touches.length < 2) cubit = null;
      });
    },

    async muatBingkai() {
      if (!urlBingkai) return;

      try {
        // Bingkai dari /storage (origin sama) sehingga kanvas tidak "tainted" dan bisa diunduh.
        const bingkai = await fabric.FabricImage.fromURL(urlBingkai, { crossOrigin: "anonymous" }, {
          selectable: false,
          evented: false,
          objectCaching: false,
        });
        if (!kanvas) return; // komponen sudah dibuang saat gambar selesai dimuat

        // Menutupi seluruh kanvas walau bingkai tidak persis persegi (mis. 1080×1063).
        bingkai.scale(Math.max(UKURAN / bingkai.width, UKURAN / bingkai.height));
        this.pusatkan(bingkai);
        kanvas.overlayImage = bingkai;
        kanvas.requestRenderAll();
      } catch (e) {
        console.error("Gagal memuat bingkai twibbon:", e);
        this.galat = "Bingkai twibbon gagal dimuat. Periksa koneksi lalu coba lagi.";
      }
    },

    async pilihFoto(event) {
      const input = event.target;
      const berkas = input.files?.[0];
      input.value = ""; // supaya memilih berkas yang sama lagi tetap memicu perubahan
      if (!berkas) return;
      if (!kanvas) await this.siapkan();
      if (!kanvas) return;

      if (!berkas.type.startsWith("image/")) {
        this.galat = "Berkas harus berupa gambar (JPG atau PNG).";
        return;
      }

      this.galat = null;
      this.memuat = true;
      const urlSementara = URL.createObjectURL(berkas);

      try {
        const foto = await fabric.FabricImage.fromURL(urlSementara, {}, {
          hasControls: false,
          hasBorders: false,
          lockRotation: true,
          centeredScaling: true,
          objectCaching: false,
        });
        if (!kanvas) return;

        kanvas.getObjects().forEach((o) => kanvas.remove(o));
        kanvas.add(foto);
        this.pusatkan(foto);
        this.aktifkanFoto();
        // Foto menutupi seluruh bingkai (foto lanskap tidak menyisakan ruang kosong di lubang bingkai).
        this.skalaAwal = this.batasi(Math.max(1, foto.width / foto.height));
        this.skala = this.skalaAwal;
        this.terapkanSkala(this.skala);
        this.namaFile = berkas.name;
        this.hapusHasil();
      } catch (e) {
        console.error("Gagal memuat foto:", e);
        this.galat = "Foto gagal dibaca. Coba foto lain (JPG atau PNG).";
      } finally {
        URL.revokeObjectURL(urlSementara);
        this.memuat = false;
      }
    },

    /**
     * Pusatkan objek di tengah koordinat LOGIS (150, 150). canvas.centerObject() memakai ukuran piksel kanvas tanpa
     * memperhitungkan zoom, sehingga pada kanvas yang di-zoom objek tergeser ke kanan bawah.
     */
    pusatkan(objek) {
      objek.setPositionByOrigin(new fabric.Point(UKURAN / 2, UKURAN / 2), "center", "center");
      objek.setCoords();
    },

    /**
     * Foto dijadikan objek aktif: di layar sentuh, fabric hanya menahan gulir halaman bila
     * yang disentuh adalah objek aktif. Tanpa ini, geseran jari pertama menggulir halaman
     * alih-alih memindahkan foto.
     */
    aktifkanFoto() {
      const foto = kanvas?.getObjects()[0];
      if (foto) {
        kanvas.setActiveObject(foto);
        kanvas.requestRenderAll();
      }
    },

    batasi(nilai) {
      return Math.min(SKALA_MAKS, Math.max(SKALA_MIN, Math.round(nilai * 100) / 100));
    },

    ubahSkala(selisih) {
      this.skala = this.batasi(this.skala + selisih);
    },

    /** Lebar foto = lebar kanvas × skala, titik tengah foto tetap. */
    terapkanSkala(nilai) {
      if (!kanvas) return;

      for (const foto of kanvas.getObjects()) {
        const pusat = foto.getCenterPoint();
        foto.scaleToWidth(UKURAN * nilai);
        foto.setPositionByOrigin(pusat, "center", "center");
        foto.setCoords();
      }
      kanvas.requestRenderAll();
    },

    /** Tombol panah (keyboard) memindahkan foto; Shift = langkah besar. */
    geser(dx, dy, besar = false) {
      const foto = kanvas?.getObjects()[0];
      if (!foto) return;
      const langkah = besar ? 20 : 4;
      foto.set({ left: foto.left + dx * langkah, top: foto.top + dy * langkah });
      foto.setCoords();
      kanvas.requestRenderAll();
    },

    /** Keyboard di area pratinjau: panah = geser (Shift = langkah besar), + / = perbesar, − perkecil, 0 = atur ulang. */
    tombolKanvas(e) {
      const arah = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
      if (arah) {
        e.preventDefault();
        this.geser(...arah, e.shiftKey);
      } else if (["+", "="].includes(e.key)) {
        e.preventDefault();
        this.ubahSkala(0.05);
      } else if (["-", "_"].includes(e.key)) {
        e.preventDefault();
        this.ubahSkala(-0.05);
      } else if (e.key === "0") {
        e.preventDefault();
        this.aturUlang();
      }
    },

    aturUlang() {
      const foto = kanvas?.getObjects()[0];
      if (!foto) return;
      this.skala = this.skalaAwal;
      this.terapkanSkala(this.skala);
      this.pusatkan(foto);
      this.aktifkanFoto();
    },

    hapusHasil() {
      if (this.hasil) URL.revokeObjectURL(this.hasil);
      this.hasil = null;
      berkasHasil = null;
      this.bisaBagikan = false;
    },

    /** Ekspor 1200×1200 JPEG (kualitas 0,92), unduh, lalu tampilkan keadaan berhasil + bagikan. */
    async unduh() {
      if (!this.namaFile || !kanvas) return;

      // Lepas seleksi dulu agar garis/titik kontrol tidak ikut terekam.
      kanvas.discardActiveObject();
      kanvas.renderAll();

      try {
        const elemen = kanvas.toCanvasElement(UKURAN_UNDUH / kanvas.getWidth());
        const blob = await new Promise((selesai, gagal) => elemen.toBlob((b) => (b ? selesai(b) : gagal(new Error("toBlob"))), "image/jpeg", 0.92));
        this.hapusHasil();
        berkasHasil = new File([blob], namaBerkas(), { type: "image/jpeg" });
        this.hasil = URL.createObjectURL(blob);
        this.bisaBagikan = Boolean(navigator.canShare?.({ files: [berkasHasil] }));

        const tautan = document.createElement("a");
        tautan.download = namaBerkas();
        tautan.href = this.hasil;
        document.body.appendChild(tautan);
        tautan.click();
        tautan.remove();
      } catch (e) {
        console.error("Gagal membuat twibbon:", e);
        this.galat = "Twibbon gagal dibuat. Coba lagi.";
      } finally {
        this.aktifkanFoto();
      }
    },

    async bagikan() {
      if (!berkasHasil) return;
      try {
        await navigator.share({ files: [berkasHasil], title: judul, text: tagar || judul });
      } catch {}
    },
  };
};
