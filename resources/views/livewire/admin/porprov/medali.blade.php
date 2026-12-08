<div class="adm-tumpuk">
  <x-admin.kepala judul="Perolehan medali" keterangan="{{ $ringkasan['statusLabel'] }} Porprov XV Sultra 2026. Ubah angka di tabel, lalu tekan Simpan perubahan di bawah layar (atau Enter). Angka Kota Kendari dihitung dari medali per cabor. Peringkat di web dihitung sendiri.">
    <a href="{{ url('/porprov2026#klasemen') }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder"><x-ikon name="external-link" /> Lihat di halaman Porprov</a>
    <button type="button" class="adm-tombol" wire:click="bukaPengaturan"><x-ikon name="settings" /> Pengaturan Porprov</button>
  </x-admin.kepala>

  {{-- Form flex (adm-form-simpan) supaya bilah simpan sticky bisa menempel di dasar layar sepanjang tabel. Alpine hanya
       menghitung sel yang berbeda dari angka tersimpan ($wire.asli) untuk penanda sel, ringkasan di bilah simpan, dan
       peringatan sebelum meninggalkan halaman; penyimpanan tetap lewat Livewire (simpan). --}}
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
    <section class="adm-kartu" aria-labelledby="judul-medali">
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul" id="judul-medali">{{ $ringkasan['jumlahKontingen'] }} kontingen <small>Terakhir diperbarui: {{ $ringkasan['diperbarui'] ?? 'belum pernah' }}</small></h2>
        <div style="display: flex; flex-wrap: wrap; gap: .5rem">
          @unless ($ringkasan['tampilKontingenLain'])
            <x-admin.lencana jenis="peringatan" ikon="eye-off">Kab/kota lain disembunyikan dari web</x-admin.lencana>
          @endunless
          <x-admin.lencana :jenis="$ringkasan['tampilBeranda'] ? 'sukses' : null" :ikon="$ringkasan['tampilBeranda'] ? 'eye' : 'eye-off'">{{ $ringkasan['tampilBeranda'] ? 'Tampil di beranda' : 'Disembunyikan dari beranda' }}</x-admin.lencana>
        </div>
      </div>
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--medali">
          <thead>
            <tr>
              <th scope="col" class="tengah">Peringkat</th>
              <th scope="col">Kontingen</th>
              @foreach (\App\Livewire\Admin\Porprov\Medali::KOLOM as $kolom => $label)
                <th scope="col" class="tengah">{{ $label }}</th>
              @endforeach
              <th scope="col" class="tengah">Total</th>
              <th scope="col">Diubah</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($kontingen as $k)
              @php($kendari = $k->slug === \App\Support\Porprov::SLUG_KENDARI)
              <tr wire:key="kontingen-{{ $k->id }}" @class(['sorot' => $kendari])>
                <td data-label="Peringkat" class="tengah kolom-peringkat"><strong>{{ $peringkat[$k->id] ?? '–' }}</strong></td>
                <td data-label="Kontingen" class="kolom-utama">
                  @if ($kendari)
                    <strong style="display: inline-flex; align-items: center; gap: .375rem"><x-ikon name="star" /> {{ $k->nama }}</strong>
                    <small>Jumlah medali per cabor · <a href="{{ route('porprov.medali-kendari') }}" wire:navigate>Ubah per cabor</a></small>
                  @else
                    {{ $k->nama }}
                  @endif
                </td>
                @foreach (\App\Livewire\Admin\Porprov\Medali::KOLOM as $kolom => $label)
                  @php($kunci = "medali.{$k->id}.{$kolom}")
                  <td data-label="{{ $label }}" class="tengah kolom-medali">
                    @if ($kendari)
                      {{-- Tidak diketik di sini: jumlah dari halaman Medali Kendari per cabor. --}}
                      <strong>{{ $k->{$kolom} }}</strong>
                    @else
                      <input type="text" inputmode="numeric" maxlength="3" autocomplete="off" aria-label="{{ $label }} {{ $k->nama }}"
                        class="adm-masukan adm-masukan--angka" :class="{ 'adm-masukan--berubah': beda({{ $k->id }}, '{{ $kolom }}') }"
                        @error($kunci) style="border-color: var(--bahaya)" aria-invalid="true" @enderror
                        value="{{ $medali[$k->id][$kolom] ?? $k->{$kolom} }}" wire:model="{{ $kunci }}" wire:key="sel-{{ $k->id }}-{{ $kolom }}"
                        x-on:focus="$el.select()">
                      @error($kunci)<span class="adm-galat" style="justify-content: center; margin-top: .25rem">{{ $message }}</span>@enderror
                    @endif
                  </td>
                @endforeach
                <td data-label="Total" class="tengah kolom-total"><strong>{{ $k->emas + $k->perak + $k->perunggu }}</strong></td>
                <td data-label="Diubah" class="kolom-diubah" style="white-space: nowrap; color: var(--redup)">{{ $k->updated_at?->locale('id')->diffForHumans() ?? '–' }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr>
              <td class="kolom-peringkat"></td>
              <td data-label="" class="kolom-utama">Jumlah</td>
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

    {{-- Bilah simpan yang selalu terlihat (pola sama dengan halaman Pengaturan portal). --}}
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

  @if ($pengaturanTerbuka)
    <x-admin.modal judul="Pengaturan Porprov" tutup="tutupPengaturan">
      <form id="form-pengaturan-porprov" class="adm-form" wire:submit="simpanPengaturan">
        <x-admin.isian label="Tampilkan perolehan medali di beranda?" galat="porprov_tampil_beranda" wajib>
          <div class="adm-opsi" role="radiogroup">
            <label><input type="radio" name="tampil" value="1" wire:model="porprov_tampil_beranda"> Ya</label>
            <label><input type="radio" name="tampil" value="0" wire:model="porprov_tampil_beranda"> Tidak</label>
          </div>
        </x-admin.isian>
        <x-admin.sakelar model="porprov_tampil_kontingen_lain" label="Tampilkan kab/kota selain Kota Kendari"
          bantuan="Matikan selama rekap kab/kota lain belum diperbarui: beranda dan halaman Porprov hanya menampilkan medali Kota Kendari, tanpa peringkat dan klasemen. Angka kab/kota lain tetap tersimpan." />
        <x-admin.isian label="Status klasemen" untuk="porprov_status" wajib bantuan="Ubah ke “Klasemen Akhir” setelah penutupan Porprov (12 Desember 2026).">
          <x-admin.pilih-cari id="porprov_status" label="Status klasemen" :opsi="['sementara' => 'Klasemen Sementara', 'akhir' => 'Klasemen Akhir']" :nilai="$porprov_status" cari="Cari status…" wire:model="porprov_status" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutupPengaturan">Batal</button>
        <button type="submit" form="form-pengaturan-porprov" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpanPengaturan"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif
</div>
