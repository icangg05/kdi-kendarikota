{{-- Keadaan kosong: menjelaskan apa yang bisa dilakukan, bukan sekadar "tidak ada data". --}}
@props(['ikon' => 'inbox', 'judul', 'teks' => null])
<div class="adm-kosong">
  <span class="adm-kosong__ikon"><x-ikon :name="$ikon" /></span>
  <strong>{{ $judul }}</strong>
  @if ($teks)
    <p>{{ $teks }}</p>
  @endif
  {{ $slot }}
</div>
