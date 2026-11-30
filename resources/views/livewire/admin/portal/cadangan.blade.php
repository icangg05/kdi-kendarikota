@php
  $ukuran = $ringkasan['ukuran'] >= 1048576
    ? number_format($ringkasan['ukuran'] / 1048576, 1, ',', '.') . ' MB'
    : number_format($ringkasan['ukuran'] / 1024, 0, ',', '.') . ' KB';
@endphp
<div class="adm-tumpuk">
  <x-admin.kepala judul="Cadangan database" keterangan="Simpan salinan seluruh isi basis data portal sebelum perubahan besar atau secara berkala." />

  <div @class(['adm-kisi', 'adm-kisi--dua' => $bolehImpor]) style="align-items: start">
    <section class="adm-kartu" aria-labelledby="judul-unduh">
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul" id="judul-unduh">Unduh cadangan <small>Semua tabel beserta isinya dalam satu berkas SQL terkompresi.</small></h2>
      </div>
      <div class="adm-kartu__isi adm-form">
        <dl class="adm-rincian">
          <dt>Database</dt><dd>{{ $namaDatabase }}</dd>
          <dt>Jumlah tabel</dt><dd>{{ $ringkasan['tabel'] }}</dd>
          <dt>Perkiraan ukuran</dt><dd>{{ $ukuran }} sebelum dikompres</dd>
          <dt>Format berkas</dt><dd>.sql.gz</dd>
        </dl>
        <p class="adm-bantuan">Pulihkan lewat phpMyAdmin (menu Import) atau perintah <code>mysql</code> di server. Sesi login dan cache tidak ikut dicadangkan.</p>
        <form method="POST" action="{{ route('admin.cadangan.unduh') }}">
          @csrf
          <button type="submit" class="adm-tombol"><x-ikon name="download" /> Unduh cadangan</button>
        </form>
      </div>
    </section>

    @if ($bolehImpor)
      <section class="adm-kartu" aria-labelledby="judul-impor">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul" id="judul-impor">Impor database <small>Ganti isi database lokal dengan berkas cadangan, mis. salinan dari server.</small></h2>
          <x-admin.lencana jenis="peringatan" ikon="triangle-alert" title="APP_ENV={{ $lingkungan }}">Hanya {{ $lingkungan === 'local' ? 'mode lokal' : 'mode development' }}</x-admin.lencana>
        </div>
        <div class="adm-kartu__isi adm-form">
          <p class="adm-bantuan">Seluruh tabel <strong>{{ $namaDatabase }}</strong> dihapus lalu diisi dari berkas. Isi sekarang dicadangkan otomatis ke <code>storage/app/backup/database/</code> dan dipulihkan bila impor gagal. Migrasi tidak dijalankan otomatis: setelah impor, jalankan <code>php artisan migrate --force</code> sendiri. Sampai itu dilakukan, semua halaman diarahkan ke halaman "Impor berhasil".</p>

          <x-admin.isian untuk="berkas">
            <x-admin.unggah-berkas model="berkas" :berkas="$berkas" terima=".sql,.gz" bantuan="Berkas .sql atau .sql.gz dari tombol unduh di samping, phpMyAdmin, atau mysqldump. Maksimal 300 MB." />
          </x-admin.isian>

          @if ($galatImpor)
            <div class="adm-kunci" role="alert">
              <x-ikon name="circle-alert" />
              <span><strong>Impor gagal, database sudah dikembalikan.</strong> {{ $galatImpor }}</span>
            </div>
          @endif

          <div>
            <button type="button" class="adm-tombol adm-tombol--bahaya" wire:click="siapkanImpor" wire:loading.attr="disabled" wire:target="berkas, siapkanImpor">
              <x-ikon name="upload" /> Impor database
            </button>
          </div>
        </div>
      </section>
    @endif
  </div>

  @if ($konfirmasiImpor && $berkas)
    <div class="adm-modal" role="alertdialog" aria-modal="true" aria-labelledby="judul-konfirmasi-impor" x-data="modalAdmin('batalImpor')" wire:keydown.escape.window="batalImpor">
      <div class="adm-modal__kotak adm-modal__kotak--sempit">
        <div class="adm-konfirmasi">
          <span class="adm-konfirmasi__ikon"><x-ikon name="database" /></span>
          <h2 id="judul-konfirmasi-impor">Ganti seluruh isi database?</h2>
          <p>Semua tabel di <strong>{{ $namaDatabase }}</strong> diganti isi <strong>{{ \Illuminate\Support\Str::limit($berkas->getClientOriginalName(), 60) }}</strong>. Berkas besar bisa butuh beberapa menit; jangan tutup halaman ini sampai selesai.</p>
        </div>
        <div class="adm-modal__kaki">
          <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="batalImpor" wire:loading.attr="disabled" wire:target="impor">Batal</button>
          <button type="button" class="adm-tombol adm-tombol--bahaya" wire:click="impor" wire:loading.attr="disabled" wire:target="impor">
            <x-ikon name="upload" />
            <span wire:loading.remove wire:target="impor">Ya, impor</span>
            <span wire:loading wire:target="impor">Mengimpor…</span>
          </button>
        </div>
      </div>
    </div>
  @endif
</div>
