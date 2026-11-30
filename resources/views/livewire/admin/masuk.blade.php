<div class="adm-masuk">
  @php($foto = 'img/login/' . $p->kunci)
  <div class="adm-masuk__foto-wadah">
    <img src="{{ asset($foto . '-1600.webp') }}" srcset="{{ asset($foto . '-828.webp') }} 828w, {{ asset($foto . '-1600.webp') }} 1600w" sizes="100vw"
      alt="" width="1600" height="1000" fetchpriority="high" decoding="async" class="adm-masuk__foto" style="--fokus: {{ $p->fokus }}">
    <div class="adm-masuk__tirai" aria-hidden="true"></div>

    <div class="adm-masuk__sampul">
      <div class="adm-masuk__atas">
        <img src="{{ asset('img/logo.svg') }}" alt="kendarikota.go.id, Portal Resmi Pemerintah Kota Kendari" width="476" height="86" class="adm-masuk__logo">
        <a href="{{ url('/') }}" class="adm-masuk__kembali"><x-ikon name="arrow-left" /> Kembali ke portal</a>
      </div>
      <div>
        <p class="adm-masuk__judul">Panel admin <span class="aksen">{{ $p->aksen }}</span></p>
        <p class="adm-masuk__ket">{{ $p->keterangan }}</p>
      </div>
    </div>
  </div>

  <div class="adm-masuk__panel">
    <form class="adm-masuk__kartu" wire:submit="masuk" novalidate>
      <h1>Masuk ke akun Anda</h1>

      @if (session('pesan-masuk'))
        <p class="adm-kunci adm-kunci--info" role="status">
          <x-ikon name="info" />
          <span>{{ session('pesan-masuk') }}</span>
        </p>
      @endif

      @if ($sisaKunci > 0)
        {{-- Hitung mundur tiap detik di browser; saat habis komponen dirender ulang dan form terbuka lagi. wire:key berganti
             tiap render supaya hitungan mulai dari sisa terbaru server. --}}
        <p class="adm-kunci" role="alert" wire:key="kunci-{{ $sisaKunci }}" x-data="{ sisa: {{ $sisaKunci }} }"
          x-init="const jam = setInterval(() => { if (--sisa <= 0) { clearInterval(jam); $wire.$refresh(); } }, 1000)">
          <x-ikon name="lock" />
          <span>Terlalu banyak percobaan yang salah. Login dikunci sementara, coba lagi dalam <strong aria-hidden="true" x-text="sisa">{{ $sisaKunci }}</strong><span class="adm-sr">{{ $sisaKunci }}</span> detik.</span>
        </p>
      @endif

      {{-- Selama terkunci semua isian dan tombol nonaktif lewat fieldset: atribut disabled langsung di tombol akan
           dihapus wire:loading.attr setiap request selesai. --}}
      <fieldset class="adm-masuk__isian" @disabled($sisaKunci > 0)>
        <x-admin.isian label="Alamat email" untuk="email" wajib>
          <input id="email" type="email" class="adm-masukan" wire:model="email" autocomplete="username" autofocus required
            @error('email') aria-invalid="true" aria-describedby="email-galat" @enderror>
        </x-admin.isian>

        <x-admin.isian label="Kata sandi" untuk="password" wajib>
          <x-admin.sandi id="password" wire:model="password" autocomplete="current-password" required />
        </x-admin.isian>

        <label class="adm-centang-baris">
          <input type="checkbox" class="adm-centang" wire:model="ingat"> Ingat saya di perangkat ini
        </label>

        <button type="submit" class="adm-tombol" wire:loading.attr="disabled">
          <span wire:loading.remove wire:target="masuk">Masuk</span>
          <span wire:loading wire:target="masuk">Memeriksa…</span>
        </button>
      </fieldset>

      <p class="adm-masuk__bantuan">Lupa kata sandi atau akun terkunci? Hubungi pengelola panel di Diskominfo Kota Kendari untuk mengatur ulang akun Anda.</p>
    </form>
  </div>
</div>
