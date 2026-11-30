/**
 * Tombol "kembali" (ponsel/peramban) menutup modal yang sedang terbuka, bukan meninggalkan halaman.
 *
 * Saat modal dibuka, satu entri riwayat ditambahkan (URL sama, state disalin + penanda). Tombol kembali memicu
 * popstate: handler capture di sini menutup modal teratas dan menghentikan event sebelum sampai ke Livewire
 * (wire:navigate), jadi halaman tidak ditukar. Modal yang ditutup lewat tombol/Escape/latar memundurkan entri
 * tambahannya sendiri. Bila tautan wire:navigate diklik saat modal terbuka, entri modal dimundurkan dulu lalu
 * navigasi dilanjutkan, sehingga riwayat tetap rapi.
 *
 * Pakai: Alpine `x-kembali-tutup="namaVariabel"` pada modal Alpine, atau bukaModal()/tutupModal() (mis. Fancybox,
 * modal panel admin di resources/js/admin.js). Fungsi `tutup` menerima `{ navigasi: true }` bila modal ditutup karena
 * pindah halaman (bukan tombol kembali): modal yang ditutup lewat server cukup diabaikan, halamannya akan diganti.
 */
const tumpukan = []; // [{ id, tutup }]; modal teratas di akhir
let popstateSendiri = 0; // popstate hasil history.back() kita sendiri, diabaikan
let setelahMundur = null;
let livewire = null;

export function bukaModal(id, tutup) {
  if (tumpukan.some((m) => m.id === id)) return;
  tumpukan.push({ id, tutup });
  history.pushState({ ...(history.state ?? {}), modalKendari: id }, "");
}

/** Dipanggil saat modal ditutup lewat antarmuka (bukan tombol kembali). */
export function tutupModal(id, { mundur = true } = {}) {
  const i = tumpukan.findIndex((m) => m.id === id);
  if (i === -1) return;
  tumpukan.splice(i, 1);
  if (mundur && history.state?.modalKendari === id) {
    popstateSendiri++;
    history.back();
  }
}

window.addEventListener(
  "popstate",
  (e) => {
    if (popstateSendiri > 0) {
      popstateSendiri--;
      e.stopImmediatePropagation();
      const lanjut = setelahMundur;
      setelahMundur = null;
      lanjut?.();
      return;
    }
    const atas = tumpukan.pop();
    if (atas) {
      e.stopImmediatePropagation();
      atas.tutup();
      return;
    }
    // Maju ke entri modal yang sudah tertutup: tidak ada yang perlu ditukar.
    if (e.state?.modalKendari) e.stopImmediatePropagation();
  },
  { capture: true }
);

// Navigasi wire:navigate dari dalam modal (mis. tautan menu ponsel): tutup modal, mundurkan entrinya, lalu pindah.
document.addEventListener("livewire:navigate", (e) => {
  if (e.detail?.history || (!tumpukan.length && popstateSendiri === 0)) return;
  if (tumpukan.length) {
    const entri = tumpukan.length;
    const adaEntri = Boolean(history.state?.modalKendari);
    tumpukan.splice(0).reverse().forEach((m) => m.tutup({ navigasi: true }));
    if (adaEntri) {
      popstateSendiri++;
      history.go(-entri);
    }
  }
  // Riwayat sedang dimundurkan (modal baru saja ditutup): pindah halaman setelah mundurnya selesai.
  if (popstateSendiri > 0) {
    e.preventDefault();
    const tujuan = e.detail.url.toString();
    setelahMundur = () => livewire?.navigate(tujuan);
  }
});

/** Alpine: `x-kembali-tutup="buka"` — selama `buka` bernilai benar, tombol kembali menutupnya (buka = false). */
export function pasangModalKembali(Alpine, Livewire) {
  livewire = Livewire;
  let urut = 0;
  Alpine.directive("kembali-tutup", (el, { expression }, { effect, evaluateLater, evaluate, cleanup }) => {
    const id = `modal-${++urut}`;
    const ambil = evaluateLater(expression);
    effect(() =>
      ambil((terbuka) => (terbuka ? bukaModal(id, () => evaluate(`${expression} = false`)) : tutupModal(id)))
    );
    // Elemen dibuang (pindah halaman) saat modal masih terbuka: lepas dari tumpukan tanpa mengubah riwayat.
    cleanup(() => tutupModal(id, { mundur: false }));
  });
}
