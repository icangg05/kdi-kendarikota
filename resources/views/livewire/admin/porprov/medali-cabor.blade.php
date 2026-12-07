<div class="adm-tumpuk">
  <x-admin.kepala judul="Medali Kendari per cabor" keterangan="Salin angka dari rekap perolehan medali Kota Kendari, lalu tekan Simpan perubahan di bawah layar (atau Enter). Jumlahnya menjadi perolehan Kota Kendari di klasemen, dan rinciannya tampil saat warga mengeklik baris Kota Kendari.">
    <a href="{{ url('/porprov2026#klasemen') }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder"><x-ikon name="external-link" /> Lihat di halaman Porprov</a>
  </x-admin.kepala>

  {{-- Pola sama dengan Perolehan medali (livewire/admin/porprov/medali): Alpine hanya menghitung sel yang berbeda dari
       angka tersimpan untuk penanda sel, bilah simpan, dan peringatan sebelum meninggalkan halaman. --}}
  <form class="adm-form-simpan" wire:submit="simpan"
    x-data="{
      normal(v) { v = String(v ?? '').trim(); return v === '' ? '0' : (/^\d+$/.test(v) ? String(Number(v)) : v) },
      beda(id, kolom) { return this.normal(this.$wire.medali[id]?.[kolom]) !== String(this.$wire.asli[id]?.[kolom]) },
      get jumlahUbah() {
        let n = 0;
        for (const id in this.$wire.asli) for (const kolom in this.$wire.asli[id]) if (this.beda(id, kolom)) n++;
        return n;
      },
    }"
    x-on:beforeunload.window="if (jumlahUbah) { $event.preventDefault(); $event.returnValue = '' }"
    x-on:livewire:navigate.document="if (jumlahUbah && ! $event.detail?.history && ! confirm(jumlahUbah + ' angka medali belum disimpan. Tinggalkan halaman tanpa menyimpan?')) $event.preventDefault()">
    <section class="adm-kartu" aria-labelledby="judul-medali-cabor">
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul" id="judul-medali-cabor">{{ $cabor->count() }} cabang olahraga <small>{{ $meraih }} cabor sudah menyumbang medali · peringkat Kota Kendari: {{ $peringkat ?? '–' }}</small></h2>
        <a href="{{ route('porprov.medali') }}" wire:navigate class="adm-tombol adm-tombol--sekunder"><x-ikon name="trophy" /> Klasemen semua kab/kota</a>
      </div>
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--medali">
          <thead>
            <tr>
              <th scope="col" class="tengah">No</th>
              <th scope="col">Cabang olahraga</th>
              @foreach (\App\Livewire\Admin\Porprov\Medali::KOLOM as $kolom => $label)
                <th scope="col" class="tengah">{{ $label }}</th>
              @endforeach
              <th scope="col" class="tengah">Total</th>
              <th scope="col">Diubah</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($cabor as $c)
              <tr wire:key="cabor-{{ $c->id }}">
                <td data-label="No" class="tengah kolom-peringkat">{{ $c->urutan }}</td>
                <td data-label="Cabang olahraga" class="kolom-utama"><strong>{{ $c->cabor }}</strong></td>
                @foreach (\App\Livewire\Admin\Porprov\Medali::KOLOM as $kolom => $label)
                  @php($kunci = "medali.{$c->id}.{$kolom}")
                  <td data-label="{{ $label }}" class="tengah kolom-medali">
                    <input type="text" inputmode="numeric" maxlength="3" autocomplete="off" aria-label="{{ $label }} {{ $c->cabor }}"
                      class="adm-masukan adm-masukan--angka" :class="{ 'adm-masukan--berubah': beda({{ $c->id }}, '{{ $kolom }}') }"
                      @error($kunci) style="border-color: var(--bahaya)" aria-invalid="true" @enderror
                      value="{{ $medali[$c->id][$kolom] ?? $c->{$kolom} }}" wire:model="{{ $kunci }}" wire:key="sel-{{ $c->id }}-{{ $kolom }}"
                      x-on:focus="$el.select()">
                    @error($kunci)<span class="adm-galat" style="justify-content: center; margin-top: .25rem">{{ $message }}</span>@enderror
                  </td>
                @endforeach
                <td data-label="Total" class="tengah kolom-total"><strong>{{ $c->emas + $c->perak + $c->perunggu }}</strong></td>
                <td data-label="Diubah" class="kolom-diubah" style="white-space: nowrap; color: var(--redup)">{{ $c->updated_at?->locale('id')->diffForHumans() ?? '–' }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr>
              <td class="kolom-peringkat"></td>
              <td data-label="" class="kolom-utama">Total Kota Kendari</td>
              @foreach (\App\Livewire\Admin\Porprov\Medali::KOLOM as $kolom => $label)
                <td data-label="{{ $label }}" class="tengah kolom-medali">{{ $jumlah[$kolom] }}</td>
              @endforeach
              <td data-label="Total" class="tengah kolom-total">{{ $jumlah->sum() }}</td>
              <td class="kolom-diubah"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </section>

    <div class="adm-kartu adm-simpan-tetap">
      <div class="adm-kartu__kaki" style="border-top: 0">
        <p class="adm-bantuan" aria-live="polite">
          <span x-show="! jumlahUbah">Belum ada angka yang diubah.</span>
          <strong class="adm-belum-simpan" x-show="jumlahUbah" x-cloak><x-ikon name="circle-alert" /> <span x-text="jumlahUbah + ' angka belum disimpan'"></span></strong>
        </p>
        <div class="adm-kaki-aksi">
          <button type="button" class="adm-tombol adm-tombol--sekunder" x-show="jumlahUbah" x-cloak wire:click="batalkan"
            wire:confirm="Batalkan semua angka yang belum disimpan?" wire:loading.attr="disabled" wire:target="simpan, batalkan">
            <x-ikon name="undo-2" /> Batalkan
          </button>
          <button type="submit" class="adm-tombol">
            <x-ikon name="save" /> <span wire:loading.remove wire:target="simpan">Simpan perubahan</span><span wire:loading wire:target="simpan">Menyimpan…</span>
          </button>
        </div>
      </div>
    </div>
  </form>
</div>
