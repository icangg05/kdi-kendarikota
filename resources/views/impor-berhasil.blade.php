{{--
  /impor-berhasil: tampil setelah impor database di panel admin (mode lokal) selama migrasi belum dijalankan. Semua
  halaman lain diarahkan ke sini oleh App\Http\Middleware\TahanSetelahImpor. Memakai layout halaman error (hero
  beranda, CSS sebaris) dan TANPA kueri database: struktur database belum cocok dengan kode. Data dari berkas
  penanda (App\Support\PenandaImpor::baca()).
--}}
@php
  $waktu = isset($info['waktu']) ? \Illuminate\Support\Carbon::parse($info['waktu'])->timezone('Asia/Makassar')->locale('id') : null;
  $tertunda = (int) ($info['tertunda'] ?? 0);
  $perintah = 'docker compose exec -T apache php artisan migrate --force';
@endphp

@extends('errors.minimal', ['tautanCepat' => false])

@section('title', 'Impor database berhasil')

@section('lencana')
  <x-ikon name="circle-check" class="lencana-ikon" /> Impor database <span class="lencana-kode">Berhasil</span>
@endsection

@section('judul')
  Database berhasil <span class="aksen">diimpor.</span>
@endsection

@section('keterangan')
  Isi berkas <strong>{{ $info['berkas'] ?? 'SQL' }}</strong> sudah menggantikan database <strong>{{ $info['database'] ?? config('database.connections.' . config('database.default') . '.database') }}</strong>.
  Portal ditahan di halaman ini karena struktur database belum mengikuti kode terbaru{{ $tertunda ? ": masih ada $tertunda migrasi yang perlu dijalankan" : '' }}.
@endsection

@section('gaya')
  .lencana-ikon { width: 16px; height: 16px; color: #4ade80; }

  /* Kartu kaca langkah berikutnya, sama dengan kartu jalan pintas hero beranda. */
  .langkah {
    width: 100%; max-width: 40rem; margin-top: 28px; padding: 20px;
    border-radius: 24px;
    background: rgb(255 255 255 / 0.88);
    color: var(--tinta);
    text-align: left;
    box-shadow: 0 20px 50px -24px rgb(0 0 0 / 0.55), 0 0 0 1px rgb(255 255 255 / 0.6);
    -webkit-backdrop-filter: blur(12px);
    backdrop-filter: blur(12px);
  }
  .langkah-judul { display: flex; align-items: center; gap: 10px; font-size: 0.875rem; font-weight: 600; }
  .langkah-judul span {
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    width: 36px; height: 36px; border-radius: 14px;
    background: var(--main); color: #fff;
  }
  .langkah-judul svg { width: 18px; height: 18px; }
  .langkah ol { margin: 16px 0 0; padding: 0; list-style: none; counter-reset: langkah; }
  .langkah li { position: relative; padding-left: 36px; counter-increment: langkah; font-size: 0.875rem; line-height: 1.5; color: var(--slate-600); }
  .langkah li + li { margin-top: 14px; }
  .langkah li::before {
    content: counter(langkah);
    position: absolute; left: 0; top: 0;
    display: flex; align-items: center; justify-content: center;
    width: 24px; height: 24px; border-radius: 9999px;
    background: rgb(26 85 144 / 0.12); color: var(--nthmain);
    font-size: 0.75rem; font-weight: 700;
  }
  .langkah li strong { color: var(--tinta); font-weight: 600; }
  .perintah {
    display: flex; align-items: center; gap: 8px;
    margin-top: 8px; padding: 6px 6px 6px 14px;
    border-radius: 16px;
    background: var(--tinta); color: #fff;
  }
  .perintah code {
    flex: 1; min-width: 0; overflow-x: auto; white-space: nowrap;
    font-family: ui-monospace, monospace; font-size: 0.8125rem;
    scrollbar-width: none;
  }
  .perintah code::-webkit-scrollbar { display: none; }
  .salin {
    display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0;
    height: 36px; padding: 0 12px;
    border: 0; border-radius: 12px;
    background: rgb(255 255 255 / 0.12); color: #fff;
    font-size: 0.75rem; font-weight: 600;
    transition: background-color 0.15s;
  }
  .salin:hover { background: rgb(255 255 255 / 0.2); }
  .salin svg { width: 14px; height: 14px; }
  .langkah-kecil { margin-top: 6px; font-size: 0.75rem; color: var(--slate-500); }
  .langkah-kecil code { font-family: ui-monospace, monospace; color: var(--tinta); }
  .rincian {
    display: grid; gap: 4px;
    margin: 18px 0 0; padding-top: 14px;
    border-top: 1px solid rgb(20 22 27 / 0.1);
    font-size: 0.75rem; color: var(--slate-500);
  }
  .rincian div { display: flex; gap: 8px; }
  .rincian dt { flex-shrink: 0; width: 7.5rem; }
  .rincian dd { margin: 0; min-width: 0; overflow-wrap: anywhere; color: var(--slate-600); font-variant-numeric: tabular-nums; }
@endsection

@section('ekstra')
  <section class="langkah" aria-labelledby="judul-langkah">
    <h2 class="langkah-judul" id="judul-langkah"><span><x-ikon name="database" /></span> Langkah berikutnya</h2>
    <ol>
      <li>
        <strong>Jalankan migrasi</strong> dari folder proyek:
        <div class="perintah">
          <code id="perintah-migrasi">{{ $perintah }}</code>
          <button type="button" class="salin" data-salin="perintah-migrasi"><x-ikon name="copy" /> <span>Salin</span></button>
        </div>
        <p class="langkah-kecil">Tanpa Docker: <code>php artisan migrate --force</code></p>
      </li>
      <li>
        <strong>Muat ulang halaman ini.</strong> Begitu migrasi selesai, portal kembali normal dan Anda dibawa ke panel admin.
        @if (($info['akun'] ?? true) === false)
          Akun Anda tidak ada di database baru, jadi masuk dengan akun admin dari database itu.
        @endif
      </li>
    </ol>
    <dl class="rincian">
      @if ($waktu)
        <div><dt>Waktu impor</dt><dd>{{ $waktu->translatedFormat('j F Y, H.i') }} WITA</dd></div>
      @endif
      @isset($info['pernyataan'])
        <div><dt>Pernyataan SQL</dt><dd>{{ number_format((int) $info['pernyataan'], 0, ',', '.') }}</dd></div>
      @endisset
      @isset($info['cadangan'])
        <div><dt>Cadangan lama</dt><dd>{{ $info['cadangan'] }}</dd></div>
      @endisset
    </dl>
  </section>
@endsection

@section('tombol')
  <button type="button" class="tombol tombol-utama" onclick="location.reload()">
    <x-ikon name="rotate-ccw" /> Muat ulang setelah migrasi
  </button>

  <script>
    // Salin perintah migrasi; di luar konteks aman (http lewat IP) clipboard API tidak ada, jadi teksnya diseleksi saja.
    document.querySelectorAll('[data-salin]').forEach((tombol) => {
      tombol.addEventListener('click', async () => {
        const kode = document.getElementById(tombol.dataset.salin);
        const label = tombol.querySelector('span');

        try {
          await navigator.clipboard.writeText(kode.textContent.trim());
          label.textContent = 'Tersalin';
          setTimeout(() => (label.textContent = 'Salin'), 1600);
        } catch {
          const rentang = document.createRange();
          rentang.selectNodeContents(kode);
          getSelection().removeAllRanges();
          getSelection().addRange(rentang);
        }
      });
    });
  </script>
@endsection
