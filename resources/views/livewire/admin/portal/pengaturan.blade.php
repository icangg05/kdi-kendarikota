<div class="adm-tumpuk">
  <x-admin.kepala judul="Pengaturan" keterangan="Kontak dinas, media sosial, teks yang tampil di seluruh situs publik, dan batas ukuran unggahan." />

  {{-- Bilah simpan di luar kisi kartu: sticky pada item grid hanya bergerak di dalam selnya sendiri. --}}
  <form class="adm-form-simpan" wire:submit="simpan">
  <div class="adm-kisi adm-kisi--dua" style="align-items: start">
    <div class="adm-tumpuk">
      <section class="adm-kartu">
        <div class="adm-kartu__kepala"><h2 class="adm-kartu__judul">Kontak dan media sosial</h2></div>
        <div class="adm-kartu__isi adm-form">
          <x-admin.isian label="Nomor HP dinas" untuk="no_hp_dinas" galat="isian.no_hp_dinas">
            <input id="no_hp_dinas" type="text" class="adm-masukan" wire:model="isian.no_hp_dinas" inputmode="tel">
          </x-admin.isian>
          <x-admin.isian label="Instagram" untuk="ig" galat="isian.ig">
            <input id="ig" type="text" class="adm-masukan" wire:model="isian.ig" placeholder="https://instagram.com/…">
          </x-admin.isian>
          <x-admin.isian label="Facebook" untuk="fb" galat="isian.fb">
            <input id="fb" type="text" class="adm-masukan" wire:model="isian.fb" placeholder="https://facebook.com/…">
          </x-admin.isian>
          <x-admin.isian label="YouTube" untuk="yt" galat="isian.yt">
            <input id="yt" type="text" class="adm-masukan" wire:model="isian.yt" placeholder="https://youtube.com/@…">
          </x-admin.isian>
          <x-admin.isian label="Alamat" untuk="alamat" galat="isian.alamat">
            <textarea id="alamat" class="adm-teks" rows="3" wire:model="isian.alamat"></textarea>
          </x-admin.isian>
          <x-admin.isian label="Teks berjalan" untuk="teks_berjalan" galat="isian.teks_berjalan" bantuan="Pisahkan kalimat dengan tanda ### untuk memulai kalimat baru.">
            <textarea id="teks_berjalan" class="adm-teks" rows="4" wire:model="isian.teks_berjalan"></textarea>
          </x-admin.isian>
        </div>
      </section>

      <section class="adm-kartu">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul">Batas unggahan <small>Berlaku untuk semua unggahan di panel admin dan foto KTP form permohonan PPID.</small></h2>
        </div>
        <div class="adm-kartu__isi adm-form adm-form--dua">
          <x-admin.isian label="Maksimal ukuran gambar (MB)" untuk="maks_unggah_gambar" galat="batas.maks_unggah_gambar" wajib
            bantuan="JPG, PNG, dan WebP. 1 sampai {{ $plafonGambar }} MB.">
            <input id="maks_unggah_gambar" type="number" class="adm-masukan" wire:model="batas.maks_unggah_gambar" min="1" max="{{ $plafonGambar }}" step="1" inputmode="numeric" style="max-width: 10rem">
          </x-admin.isian>
          <x-admin.isian label="Maksimal ukuran berkas (MB)" untuk="maks_unggah_berkas" galat="batas.maks_unggah_berkas" wajib
            bantuan="PDF, ZIP, dan RAR. 1 sampai {{ $plafonBerkas }} MB.">
            <input id="maks_unggah_berkas" type="number" class="adm-masukan" wire:model="batas.maks_unggah_berkas" min="1" max="{{ $plafonBerkas }}" step="1" inputmode="numeric" style="max-width: 10rem">
          </x-admin.isian>
        </div>
      </section>
    </div>

    <section class="adm-kartu">
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul">Kontak darurat <small>Tombol merah di kiri bawah situs publik, berurutan seperti di sini.</small></h2>
      </div>
      <div class="adm-kartu__isi adm-ulang">
        @forelse ($kontak as $i => $k)
          <div class="adm-ulang__baris" wire:key="kontak-{{ $i }}-{{ count($kontak) }}">
            <div class="adm-ulang__kepala">
              <strong>{{ trim(($k['nama'] ?: 'Kontak baru') . ($k['nomor'] ? ' · ' . $k['nomor'] : '')) }}</strong>
              <div class="adm-ulang__alat">
                <button type="button" class="adm-tombol-ikon adm-tombol-ikon--kecil" wire:click="pindahKontak({{ $i }}, -1)" @disabled($loop->first) aria-label="Naikkan" title="Naikkan"><x-ikon name="arrow-up" /></button>
                <button type="button" class="adm-tombol-ikon adm-tombol-ikon--kecil" wire:click="pindahKontak({{ $i }}, 1)" @disabled($loop->last) aria-label="Turunkan" title="Turunkan"><x-ikon name="arrow-down" /></button>
                <button type="button" class="adm-tombol-ikon adm-tombol-ikon--kecil" wire:click="hapusKontak({{ $i }})" aria-label="Hapus kontak ini" title="Hapus"><x-ikon name="trash-2" /></button>
              </div>
            </div>
            <div class="adm-form adm-form--dua">
              <x-admin.isian label="Nama layanan" untuk="kontak-{{ $i }}-nama" maks="60" galat="kontak.{{ $i }}.nama" wajib>
                <input id="kontak-{{ $i }}-nama" aria-describedby="kontak-{{ $i }}-nama-hitung" type="text" class="adm-masukan" wire:model.blur="kontak.{{ $i }}.nama" maxlength="60" placeholder="Contoh: Pemadam Kebakaran">
              </x-admin.isian>
              <x-admin.isian label="Nomor telepon" untuk="kontak-{{ $i }}-nomor" galat="kontak.{{ $i }}.nomor" wajib bantuan="Beberapa nomor dipisah garis miring “/”.">
                <input id="kontak-{{ $i }}-nomor" type="text" class="adm-masukan" wire:model.blur="kontak.{{ $i }}.nomor" maxlength="40" placeholder="113 atau 118 / 119">
              </x-admin.isian>
              <x-admin.isian label="Keterangan singkat" untuk="kontak-{{ $i }}-keterangan" maks="80" galat="kontak.{{ $i }}.keterangan" opsional class="penuh">
                <input id="kontak-{{ $i }}-keterangan" aria-describedby="kontak-{{ $i }}-keterangan-hitung" type="text" class="adm-masukan" wire:model="kontak.{{ $i }}.keterangan" maxlength="80">
              </x-admin.isian>
              <x-admin.isian label="Ikon" untuk="kontak-{{ $i }}-ikon" galat="kontak.{{ $i }}.ikon" wajib>
                <x-admin.pilih-cari id="kontak-{{ $i }}-ikon" label="Ikon" :opsi="$ikon" :nilai="$k['ikon']" cari="Cari ikon…" wire:model="kontak.{{ $i }}.ikon" />
              </x-admin.isian>
            </div>
          </div>
        @empty
          <p class="adm-bantuan">Daftar kosong: situs publik memakai nomor darurat nasional bawaan (112, 110, 113, 118/119, 115).</p>
        @endforelse
        <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil" wire:click="tambahKontak" style="justify-self: start"><x-ikon name="plus" /> Tambah kontak darurat</button>
      </div>
    </section>

  </div>

    <div class="adm-kartu adm-simpan-tetap">
      <div class="adm-kartu__kaki" style="border-top: 0">
        <span class="adm-bantuan">Perubahan langsung berlaku di seluruh halaman portal.</span>
        <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan pengaturan</button>
      </div>
    </div>
  </form>
</div>
