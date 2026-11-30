<div class="adm-tumpuk">
  <header class="adm-sapaan">
    <h1>{{ $salam }}, <span class="aksen">{{ $nama }}</span></h1>
    <p>{{ $tanggal }} · {{ $p->keterangan }}</p>
  </header>

  <section class="adm-kartu" aria-labelledby="judul-angka">
    <div class="adm-kartu__kepala">
      <h2 class="adm-kartu__judul" id="judul-angka">{{ $judulAngka }}</h2>
    </div>
    @if ($angka === [])
      <x-admin.kosong ikon="files" judul="Belum ada dokumen" teks="Angka per tahun pelaporan muncul setelah dokumen pertama diunggah." />
    @else
      <div class="adm-angka">
        @foreach ($angka as $a)
          <a href="{{ $a['url'] }}" wire:navigate class="adm-angka__sel">
            <span class="adm-angka__label"><x-ikon :name="$a['ikon']" /> {{ $a['label'] }}</span>
            <span class="adm-angka__nilai">{{ is_int($a['nilai']) ? number_format($a['nilai'], 0, ',', '.') : $a['nilai'] }}</span>
            <span class="adm-angka__ket">{{ $a['ket'] }}</span>
          </a>
        @endforeach
      </div>
    @endif
  </section>

  <section class="adm-kartu" aria-labelledby="judul-pintasan">
    <div class="adm-kartu__kepala">
      <h2 class="adm-kartu__judul" id="judul-pintasan">Pintasan</h2>
    </div>
    <div class="adm-pintasan">
      @foreach ($pintasan as $s)
        @php($luar = ! str_starts_with($s['url'], url('/' . $p->awalan)))
        <a href="{{ $s['url'] }}" @if ($luar) target="_blank" rel="noopener" @else wire:navigate @endif>
          <span class="adm-pintasan__ikon"><x-ikon :name="$s['ikon']" /></span>
          <span class="adm-pintasan__teks">
            <strong>{{ $s['label'] }}</strong>
            <small>{{ $s['ket'] }}</small>
          </span>
          <x-ikon :name="$luar ? 'arrow-up-right' : 'chevron-right'" />
        </a>
      @endforeach
    </div>
  </section>
</div>
