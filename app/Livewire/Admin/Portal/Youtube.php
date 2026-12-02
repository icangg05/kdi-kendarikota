<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Youtube as Model;
use App\Support\InfoYoutube;
use App\Support\JudulYoutube;
use App\Support\KanalYoutube;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;

/**
 * Video kegiatan. Tautan YouTube utuh boleh ditempel; model menyimpan ID-nya dan mengisi judul kosong dari YouTube, juga
 * tanggal unggah & deskripsi kosong saat video baru atau tautannya diganti. Form menampilkan pratinjau langsung dari ID
 * yang diketik (lihat pratinjauYoutube di admin.js). Beranda otomatis menampilkan Model::MAKS_BERANDA video terbaru.
 */
class Youtube extends HalamanDaftar
{
  protected string $labelData = 'video';

  public string $link = '';

  public string $judul = '';

  public string $tanggal = '';

  public string $deskripsi = '';

  /** ID video dan isian yang terakhir diisi otomatis dari YouTube (lihat isiDariYoutube). */
  #[Locked]
  public array $otomatis = [];

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['judul', 'link'];
  }

  protected function kolomUrut(): array
  {
    return ['judul' => 'judul', 'tanggal' => 'tanggal'];
  }

  /** Sama dengan urutan beranda dan halaman Video: terbaru dulu. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->terbaru();
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.youtube';
  }

  protected function judul(): string
  {
    return 'Video YouTube';
  }

  protected function namaData(Eloquent $data): string
  {
    return $data->judulTampil();
  }

  public function tambah(): void
  {
    $this->reset('link', 'judul', 'tanggal', 'deskripsi', 'otomatis');
    $this->bukaForm();
  }

  /**
   * Isi judul, tanggal unggah, dan deskripsi dari YouTube begitu pratinjau memastikan videonya ada (x-effect di form),
   * supaya admin melihat dan bisa mengubahnya sebelum menyimpan. Ketikan admin tidak ditimpa: yang diisi hanya isian kosong
   * atau yang masih berisi nilai otomatis video sebelumnya (tautannya diganti). Semua sudah terisi: tanpa permintaan ke YouTube.
   */
  public function isiDariYoutube(string $id): void
  {
    if (! Model::idSah($id) || ($this->otomatis['id'] ?? null) === $id) {
      return;
    }

    $kolom = array_values(array_filter(['judul', 'tanggal', 'deskripsi'], fn (string $k) => trim($this->{$k}) === '' || $this->{$k} === ($this->otomatis[$k] ?? null)));
    $this->otomatis = ['id' => $id];
    if ($kolom === []) {
      return;
    }

    $info = InfoYoutube::ambil($id);
    $nilai = [
      'judul' => in_array('judul', $kolom, true) ? JudulYoutube::ambil($id) : null,
      'tanggal' => $info['tanggal'],
      'deskripsi' => $info['deskripsi'],
    ];
    foreach ($kolom as $k) {
      $this->{$k} = (string) $nilai[$k];
      $this->otomatis[$k] = $this->{$k};
    }
  }

  /**
   * Tombol "Ambil dari YouTube": KanalYoutube::JUMLAH video terbaru kanal yang belum ada di daftar ditambahkan sekarang juga,
   * termasuk yang pernah dihapus (baris lamanya dipulihkan). Video yang sudah ada dilewati, jadi tidak pernah ganda.
   */
  public function ambilDariKanal(): void
  {
    try {
      ['baru' => $baru, 'dikembalikan' => $kembali] = KanalYoutube::sinkron(kembalikanTerhapus: true);
    } catch (\Throwable $e) {
      Log::warning('Ambil video kanal YouTube gagal: ' . $e->getMessage());
      $this->toast('Kanal YouTube tidak bisa dihubungi. Coba lagi beberapa saat lagi.', 'galat');

      return;
    }

    if ($baru + $kembali === 0) {
      $this->toast('Tidak ada video baru: semua video terbaru di kanal YouTube sudah ada di daftar.');

      return;
    }

    $this->resetPage();
    $this->toast(ucfirst(implode(' dan ', array_filter([
      $baru ? "$baru video baru ditambahkan" : null,
      $kembali ? "$kembali video yang pernah dihapus dikembalikan" : null,
    ]))) . ' dari kanal YouTube.');
  }

  public function ubah(int $id): void
  {
    $this->reset('otomatis');
    $data = $this->query()->findOrFail($id);
    $this->link = (string) $data->link;
    $this->judul = (string) $data->judul;
    $this->tanggal = (string) $data->tanggal?->toDateString();
    $this->deskripsi = (string) $data->deskripsi;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'link' => ['required', 'string', 'max:100', function (string $atribut, $nilai, $gagal) {
        if (! Model::idSah(Model::idDari((string) $nilai))) {
          $gagal('Tautan atau ID video YouTube tidak dikenali. ID video terdiri dari 11 karakter, mis. RJO4fpahbxM.');
        }
      }],
      'judul' => ['nullable', 'string', 'max:255'],
      'tanggal' => ['nullable', 'date'],
      'deskripsi' => ['nullable', 'string', 'max:5000'],
    ], [], ['link' => 'video YouTube', 'judul' => 'judul video', 'tanggal' => 'tanggal unggah', 'deskripsi' => 'deskripsi']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
    $data->fill([
      'link' => $this->link,
      'judul' => filled($this->judul) ? $this->judul : null,
      'tanggal' => filled($this->tanggal) ? $this->tanggal : null,
      'deskripsi' => filled(trim($this->deskripsi)) ? trim($this->deskripsi) : null,
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Video diperbarui.' : 'Video ditambahkan.');
  }

  protected function dataTampilan(): array
  {
    // Video yang sedang tampil di beranda (terbaru), ditandai di tabel.
    return ['idBeranda' => Model::beranda()->pluck('id')->all(), 'maks' => Model::MAKS_BERANDA];
  }
}
