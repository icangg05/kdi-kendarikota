/**
 * Pilihan bersaringan (combobox): tombol berisi pilihan aktif, panel berisi kolom cari + daftar opsi (pola ARIA
 * combobox + listbox). Opsi: [{ v, l, n }] (nilai, label, jumlah). Nilai disambungkan lewat x-modelable="nilai"
 * (mis. wire:model.live); setiap perubahan juga memicu event "pilih" berisi nilainya.
 * Dipakai <x-pilih-cari> (situs publik, app.js) dan <x-admin.pilih-cari> (panel admin, admin.js).
 *
 * `kosong`: teks tombol saat belum ada nilai yang cocok (mis. "Pilih jabatan"); tanpa itu dipakai label opsi pertama.
 * Opsi boleh membawa `k` (keterangan kecil, mis. "Pelaporan 2025" pengganti optgroup); ikut dicocokkan saat mencari.
 * Bila markup punya x-ref="panel", panel digulir masuk layar saat dibuka (penting di dalam modal yang bergulir sendiri).
 */
const normalTeks = (s) => String(s ?? "").toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");

export default ({ id, opsi = [], nilai = "", kosong = null } = {}) => ({
  opsi,
  nilai,
  buka: false,
  kata: "",
  aktif: 0,
  get tersaring() {
    const kata = normalTeks(this.kata).split(/\s+/).filter(Boolean);
    if (!kata.length) return this.opsi;
    return this.opsi.filter((o) => {
      const teks = normalTeks(o.k ? `${o.l} ${o.k}` : o.l);
      return kata.every((k) => teks.includes(k));
    });
  },
  get terpilih() {
    return this.opsi.find((o) => o.v === String(this.nilai ?? "")) ?? null;
  },
  get labelTerpilih() {
    return this.terpilih?.l ?? kosong ?? this.opsi[0]?.l ?? "";
  },
  get aktifId() {
    return this.tersaring.length ? `${id}-o-${this.aktif}` : null;
  },
  bukaPanel() {
    this.kata = "";
    this.buka = true;
    this.aktif = Math.max(0, this.opsi.findIndex((o) => o.v === String(this.nilai ?? "")));
    this.$nextTick(() => {
      this.$refs.panel?.scrollIntoView({ block: "nearest" });
      this.$refs.cari.focus({ preventScroll: true });
      this.gulirKeAktif();
    });
  },
  tutup(fokus = true) {
    if (!this.buka) return;
    this.buka = false;
    if (fokus) this.$refs.tombol.focus();
  },
  gerak(arah) {
    const n = this.tersaring.length;
    if (!n) return;
    this.aktif = (this.aktif + arah + n) % n;
    this.$nextTick(() => this.gulirKeAktif());
  },
  ujung(akhir) {
    this.aktif = akhir ? Math.max(0, this.tersaring.length - 1) : 0;
    this.$nextTick(() => this.gulirKeAktif());
  },
  gulirKeAktif() {
    this.$refs.daftar.querySelector(`[data-i="${this.aktif}"]`)?.scrollIntoView({ block: "nearest" });
  },
  pilihAktif() {
    const o = this.tersaring[this.aktif];
    if (o) this.pilih(o);
  },
  pilih(o) {
    const berubah = o.v !== String(this.nilai ?? "");
    this.nilai = o.v;
    this.tutup();
    if (berubah) this.$dispatch("pilih", o.v);
  },
});
