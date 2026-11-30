<?php

namespace App\Livewire\Admin\Porprov;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\PorprovJadwal;
use App\Models\PorprovKontingen;
use App\Support\Porprov;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;

/** Jadwal & hasil pertandingan atlet Kendari. Begitu hasil terisi, pertandingan pindah ke tab "Hasil" di web. */
class Jadwal extends HalamanDaftar
{
  public const MEDALI = ['emas' => 'Emas', 'perak' => 'Perak', 'perunggu' => 'Perunggu'];

  protected string $kunciPanel = 'porprov';

  protected string $labelData = 'jadwal';

  #[Url(as: 'tanggal', except: '')]
  public string $saringTanggal = '';

  #[Url(as: 'cabor', except: '')]
  public string $saringCabor = '';

  #[Url(as: 'status', except: '')]
  public string $saringStatus = '';

  public bool $duplikat = false;

  public string $tanggal = '';

  public string $waktu = '';

  public string $cabor = '';

  public string $nomor = '';

  public string $atlet = '';

  public string $lawan = '';

  public string $venue = '';

  public string $hasil = '';

  public string $medali = '';

  protected function query(): Builder
  {
    return PorprovJadwal::query()
      ->when($this->saringTanggal !== '', fn ($q) => $q->whereDate('tanggal', $this->saringTanggal))
      ->when($this->saringCabor !== '', fn ($q) => $q->where('cabor', $this->saringCabor))
      ->when($this->saringStatus === 'selesai', fn ($q) => $q->whereNotNull('hasil')->where('hasil', '!=', ''))
      ->when($this->saringStatus === 'dijadwalkan', fn ($q) => $q->where(fn ($w) => $w->whereNull('hasil')->orWhere('hasil', '')));
  }

  protected function kolomCari(): array
  {
    return ['cabor', 'nomor', 'atlet'];
  }

  protected function kolomUrut(): array
  {
    return ['tanggal' => 'tanggal', 'cabor' => 'cabor'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('tanggal')->orderBy('waktu');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.porprov.jadwal';
  }

  protected function judul(): string
  {
    return 'Jadwal & hasil';
  }

  protected function namaData(Model $data): string
  {
    return trim("{$data->cabor} {$data->nomor}") . " · {$data->atlet}";
  }

  public function updated(string $properti): void
  {
    if (str_starts_with($properti, 'saring')) {
      $this->resetPage();
      $this->terpilih = [];
    }
  }

  private function isi(?PorprovJadwal $j): void
  {
    $this->tanggal = $j?->tanggal?->toDateString() ?? now(Porprov::TZ)->toDateString();
    $this->waktu = $j?->waktu ? substr((string) $j->waktu, 0, 5) : '';

    foreach (['cabor', 'nomor', 'atlet', 'lawan', 'venue', 'hasil', 'medali'] as $kolom) {
      $this->{$kolom} = (string) ($j?->{$kolom} ?? '');
    }
  }

  public function tambah(): void
  {
    $this->duplikat = false;
    $this->isi(null);
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $this->duplikat = false;
    $this->isi($this->query()->findOrFail($id));
    $this->bukaForm($id);
  }

  /** Form tambah yang terisi dari jadwal lain (cabor/venue sama), tanpa hasil dan medali. */
  public function duplikasi(int $id): void
  {
    $this->isi($this->query()->findOrFail($id));
    $this->hasil = '';
    $this->medali = '';
    $this->duplikat = true;
    $this->bukaForm();
  }

  public function simpan(): void
  {
    $this->validate([
      'tanggal' => ['required', 'date'],
      'waktu' => ['nullable', 'date_format:H:i'],
      'cabor' => ['required', 'string', 'max:100'],
      'nomor' => ['nullable', 'string', 'max:150'],
      'atlet' => ['required', 'string', 'max:255'],
      'lawan' => ['nullable', 'string', 'max:150'],
      'venue' => ['nullable', 'string', 'max:150'],
      'hasil' => ['nullable', 'string', 'max:255'],
      'medali' => ['nullable', Rule::in(array_keys(self::MEDALI))],
    ], [], ['cabor' => 'cabang olahraga', 'nomor' => 'nomor / kelas', 'atlet' => 'atlet / tim', 'waktu' => 'jam']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new PorprovJadwal;
    $data->fill([
      'tanggal' => Carbon::parse($this->tanggal)->toDateString(),
      'waktu' => $this->waktu ?: null,
      ...collect(['cabor', 'nomor', 'atlet', 'lawan', 'venue', 'hasil', 'medali'])->mapWithKeys(fn ($k) => [$k => filled($this->{$k}) ? trim($this->{$k}) : null])->all(),
    ])->save();

    $this->tutup();
    $this->toast(match (true) {
      $this->duplikat => 'Jadwal diduplikat.',
      (bool) $this->ubahId => 'Jadwal diperbarui.',
      default => 'Jadwal ditambahkan.',
    });
    $this->duplikat = false;
  }

  /** Nilai unik yang sudah pernah diisi, untuk saran isian (datalist). */
  private function pilihan(string $kolom): array
  {
    return PorprovJadwal::query()->whereNotNull($kolom)->where($kolom, '!=', '')->distinct()->orderBy($kolom)->pluck($kolom)->all();
  }

  protected function dataTampilan(): array
  {
    return [
      'daftarCabor' => $this->pilihan('cabor'),
      'daftarVenue' => $this->formTerbuka ? $this->pilihan('venue') : [],
      'daftarLawan' => $this->formTerbuka ? PorprovKontingen::where('slug', '!=', Porprov::SLUG_KENDARI)->orderBy('nama')->pluck('nama')->all() : [],
    ];
  }
}
