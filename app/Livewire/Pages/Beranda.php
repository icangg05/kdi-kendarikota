<?php

namespace App\Livewire\Pages;

use App\Models\Agenda;
use App\Models\Indikator;
use App\Models\Infografis;
use App\Models\Pejabat;
use App\Models\Pengumuman;
use App\Models\Popup;
use App\Models\Slider;
use App\Models\Twibbon;
use App\Models\Youtube;
use App\Support\Demografi;
use App\Support\KanalYoutube;
use App\Support\Porprov;
use Livewire\Component;

class Beranda extends Component
{
  /** Jumlah agenda di seksi Agenda beranda: satu sorotan + daftar di sampingnya. */
  private const AGENDA_JUMLAH = 5;

  /** Pengumuman dianggap baru (angka di tab Warta) selama N hari. */
  private const PENGUMUMAN_HARI = 90;

  /** Jumlah infografis terbaru yang tampil di beranda (tanpa batas umur, diurutkan tanggal rilis). */
  private const INFOGRAFIS_JUMLAH = 8;

  public function render()
  {
    // Seksi Video Kegiatan: video baru dari kanal YouTube resmi (maks. sekali per 4 jam, setelah respons terkirim).
    KanalYoutube::sinkronBilaPerlu();

    $hariIni = now(Porprov::TZ);

    // Seksi Agenda & hero, menurut tanggal: agenda terdekat mulai hari ini (bila kurang dari AGENDA_JUMLAH, ditambah agenda
    // terakhir yang tercatat); Warta: pengumuman dengan tanggal terbaru. Tanpa batas umur: tanggal relatifnya ikut tampil.
    $agenda = Agenda::where('tanggal', '>=', $hariIni->toDateString())->orderBy('tanggal')->orderBy('id')->limit(self::AGENDA_JUMLAH)->get();
    if ($agenda->count() < self::AGENDA_JUMLAH) {
      $agenda = $agenda->concat(
        Agenda::where('tanggal', '<', $hariIni->toDateString())->orderByDesc('tanggal')->orderByDesc('id')->limit(self::AGENDA_JUMLAH - $agenda->count())->get()
      );
    }
    $pengumuman = Pengumuman::orderByDesc('tanggal')->orderByDesc('id')->limit(3)->get();

    return view('livewire.pages.beranda', [
      // "Kota Kendari dalam Angka": indikator resmi dari /admin/indikator; bila tabelnya bermasalah, seksinya saja yang hilang.
      'indikator'  => rescue(fn () => Indikator::terurut(), collect(), false),
      'slider'     => Slider::where('jenis_gambar', 'slider')->get(),
      'banner'     => Slider::where('jenis_gambar', 'banner')->first(),
      'hariIni'    => $hariIni,
      'agenda'     => $agenda,
      'pengumuman' => $pengumuman,
      // Angka di tab Pengumuman (Warta) hanya untuk yang benar-benar baru: pengumuman 90 hari terakhir.
      'infoBaru'   => $pengumuman->filter(fn ($p) => $p->tanggal->gte($hariIni->copy()->subDays(self::PENGUMUMAN_HARI)))->count(),
      // Kartu hero: yang pertama dari daftar di atas (agenda terdekat, atau terakhir bila belum ada; pengumuman terbaru).
      'agendaUtama'     => $agenda->first(),
      'pengumumanUtama' => $pengumuman->first(),
      'pejabat'    => Pejabat::with('jabatan')
        ->join('jabatan', 'pejabat.jabatan_id', '=', 'jabatan.id')
        ->orderBy('jabatan.sort')
        ->select('pejabat.*')
        ->get(),
      'infografis' => Infografis::orderByDesc('release')
        ->limit(self::INFOGRAFIS_JUMLAH)
        ->get(),
      // Video pilihan admin ("Tampil di beranda", maks. 5); bila belum ada yang dipilih, 5 terbaru.
      'youtube'    => Youtube::beranda(),
      // Twibbon pilihan admin ("Tampil di beranda"); bila belum ada yang dipilih, 4 terbaru.
      // Beranda hanya menampilkan kartunya; generatornya di /all-twibbon?twibbon=ID.
      // Hanya yang dicentang di admin (maks. Twibbon::MAKS_BERANDA); tidak ada yang dicentang = seksi twibbon tidak tampil.
      'twibbon'    => Twibbon::beranda(),
      // Peta demografi kecamatan (angka dari /admin/demografi); bila datanya bermasalah, seksinya saja yang hilang.
      'demografi'  => rescue(fn () => Demografi::kota(), null, false),
      // Popup informasi (aktif dari /admin/popup); bila tabelnya belum ada/bermasalah, beranda tetap jalan tanpa popup.
      'popup'      => rescue(fn () => Popup::beranda(), null, false),
      // Kalau data Porprov bermasalah, cukup seksinya yang hilang; beranda tetap jalan.
      'porprov'    => rescue(function () {
        $porprov = Porprov::untukWeb();

        return $porprov['tampilBeranda']
          ? [...$porprov, 'caborKendari' => Porprov::caborKendari(), 'medaliTerbaru' => Porprov::medaliTerbaru()]
          : null;
      }, null),
    ]);
  }
}
