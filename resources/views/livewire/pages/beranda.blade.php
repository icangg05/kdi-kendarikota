{{-- Beranda gaya remake (dasar krem, judul sans tipis + aksen serif miring, kartu foto gelap). Hanya seksi yang ada
     datanya; urutan tetap mendahulukan urusan warga (PRODUCT.md, "Temukan, bukan jelajahi"): hero dengan pencarian,
     info hari ini dan cuaca, Kota Kendari dalam Angka, layanan, pimpinan daerah, lalu konten kota lainnya. --}}
<div class="bg-krem text-tinta">
  <x-beranda.hero :slider="$slider" :hari-ini="$hariIni" :agenda="$agendaUtama" :pengumuman="$pengumumanUtama" />
  <x-beranda.angka :indikator="$indikator" />
  <x-beranda.banner :banner="$banner" />
  <x-beranda.layanan />
  <x-beranda.pimpinan :pejabat="$pejabat" />

  <x-public.marquee />

  {{-- Perolehan medali Porprov XV Sultra 2026 (bisa dimatikan dari /admin-porprov) --}}
  @if ($porprov)
    <x-porprov.perolehan-medali :data="$porprov" />
  @endif

  {{-- Warta (berita + widget GPR Komdigi) sebelum Agenda: widget GPR wajib terlihat jelas di beranda. --}}
  <x-beranda.warta :pengumuman="$pengumuman" :info-baru="$infoBaru" />
  <x-beranda.agenda :agenda="$agenda" />
  <x-beranda.aplikasi />
  <x-beranda.infografis :infografis="$infografis" />
  <x-beranda.demografi :data="$demografi" />
  <x-beranda.video-twibbon :youtube="$youtube" :twibbon="$twibbon" />
  <x-beranda.ajakan :slider="$slider" />

  {{-- Form kontak: seksi terakhir sebelum footer; pesan masuk ke /admin/pesan --}}
  <livewire:form-kontak />

  {{-- Popup informasi saat beranda dibuka (kelola di /admin/popup) --}}
  @if ($popup)
    <x-beranda.popup :popup="$popup" />
  @endif
</div>
