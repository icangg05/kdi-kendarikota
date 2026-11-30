@php($jenis = \App\Livewire\Admin\Portal\Slider::JENIS)
<div class="adm-tumpuk">
  <x-admin.kepala judul="Slider beranda" keterangan="Foto hero beranda. Slider bergantian di beranda; banner dan hero halaman cukup diganti gambarnya.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah slider</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar gambar">
    @if ($data->isEmpty())
      <x-admin.kosong ikon="images" judul="Belum ada gambar" teks="Tambahkan foto lanskap minimal 1920 piksel lebarnya agar tajam di layar besar.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah slider</button>
      </x-admin.kosong>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--gambar">
          <thead>
            <tr>
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Gambar</th>
              <th scope="col">Tampil sebagai</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="slider-{{ $a->id }}">
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td class="kolom-gambar" data-label="Gambar"><img src="{{ \App\Support\Gambar::kecil($a->image, 600, $a->jenis_gambar === 'banner' ? 'banner' : 'slider') }}" alt="" class="adm-gambar-kecil adm-gambar-kecil--slider" loading="lazy"></td>
                <td data-label="Tampil sebagai"><x-admin.lencana :jenis="$jenis[$a->jenis_gambar]['lencana'] ?? null">{{ $jenis[$a->jenis_gambar]['label'] ?? $a->jenis_gambar }}</x-admin.lencana></td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="ubah({{ $a->id }})"><x-ikon name="pencil" /><span class="adm-aksi__teks">Ganti gambar</span></button>
                    @if ($a->jenis_gambar === 'slider')
                      <button type="button" class="bahaya" wire:click="konfirmasiHapus({{ $a->id }})"><x-ikon name="trash-2" /><span class="adm-aksi__teks">Hapus</span></button>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

    <x-admin.paginasi :data="$data" />
  </section>

  @if ($formTerbuka)
    <x-admin.modal :judul="$ubahId ? 'Ganti gambar ' . mb_strtolower($jenis[$jenis_gambar]['label'] ?? '') : 'Tambah slider'">
      <form id="form-slider" class="adm-form" wire:submit="simpan">
        <x-admin.isian label="Tampil sebagai">
          <input type="text" class="adm-masukan" value="{{ $jenis[$jenis_gambar]['label'] ?? $jenis_gambar }}" readonly>
        </x-admin.isian>
        <x-admin.isian label="Gambar" untuk="gambarBaru" :wajib="blank($image)">
          <x-admin.unggah-gambar model="gambarBaru" :berkas="$gambarBaru" :path="$image"
            :bantuan="'Foto lanskap, idealnya 1920 piksel lebarnya. JPG, PNG, atau WebP, paling besar ' . \App\Support\BatasUnggah::gambarMb() . ' MB; disimpan sebagai WebP terkompres.'" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-slider" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,gambarBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" label="gambar" />
</div>
