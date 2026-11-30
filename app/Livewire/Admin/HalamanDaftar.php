<?php

namespace App\Livewire\Admin;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use ReflectionClass;
use ReflectionProperty;

/**
 * Dasar halaman daftar data: cari, urut kolom, jumlah per halaman, pilih baris, hapus satu/terpilih (dengan konfirmasi),
 * dan form modal tambah/ubah. Subkelas menentukan query, kolom cari & urut, field form, serta tambah/ubah/simpan.
 *
 * Tombol Reset di bilah alat (x-admin.alat) muncul bila ada pencarian, urutan kolom, atau saringan aktif; resetFilter()
 * mengembalikan semua properti ber-#[Url] (cari, urut, arah, dan saring* di subkelas) ke nilai awalnya.
 *
 * Hapus selalu lewat query() supaya batas data ikut berlaku (mis. akun OPD hanya bisa menghapus dokumennya sendiri),
 * dan per model (->delete()) supaya event model yang membersihkan berkas tetap jalan.
 */
abstract class HalamanDaftar extends Komponen
{
  use WithPagination;

  public const PILIHAN_PER_HALAMAN = [10, 25, 50, 100];

  #[Url(as: 'cari', except: '')]
  public string $cari = '';

  #[Url(as: 'urut', except: '')]
  public string $urut = '';

  #[Url(as: 'arah', except: '')]
  public string $arah = '';

  public int $perHalaman = 25;

  /** @var list<int|string> */
  public array $terpilih = [];

  #[Locked]
  public ?int $hapusId = null;

  public bool $konfirmasiTerpilih = false;

  public bool $formTerbuka = false;

  #[Locked]
  public ?int $ubahId = null;

  /** Kata benda data untuk pesan, mis. "pengumuman", "dokumen". */
  protected string $labelData = 'data';

  /** Bisa dihapus dari halaman ini? */
  protected bool $bolehHapus = true;

  abstract protected function query(): Builder;

  abstract protected function tampilan(): string;

  /** Kolom yang dicari: nama kolom, atau closure fn (Builder $q, string $kata) untuk pencarian khusus. */
  protected function kolomCari(): array
  {
    return [];
  }

  /** Kolom yang bisa diurutkan: [kunci di URL => kolom database]. */
  protected function kolomUrut(): array
  {
    return [];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc($query->getModel()->getQualifiedKeyName());
  }

  /** Nama data di dialog hapus, mis. judul pengumuman. */
  protected function namaData(Model $data): string
  {
    return (string) ($data->judul ?? $data->nama ?? $data->title ?? $data->name ?? "#{$data->getKey()}");
  }

  protected function judul(): string
  {
    return ucfirst($this->labelData);
  }

  /** Pintasan dasbor "?tambah=1" langsung membuka form tambah. */
  public function mount(): void
  {
    if (request()->boolean('tambah') && method_exists($this, 'tambah')) {
      $this->tambah();
    }
  }

  public function updatedCari(): void
  {
    $this->resetPage();
    $this->terpilih = [];
  }

  /** Properti filter: semua properti publik ber-#[Url] (cari, urut, arah, saring*). @return list<string> */
  protected function propertiFilter(): array
  {
    return array_values(array_map(
      fn (ReflectionProperty $p) => $p->getName(),
      array_filter((new ReflectionClass($this))->getProperties(ReflectionProperty::IS_PUBLIC), fn (ReflectionProperty $p) => $p->getAttributes(Url::class) !== []),
    ));
  }

  /** Ada pencarian, urutan, atau saringan yang tidak sama dengan nilai awalnya? */
  public function adaFilter(): bool
  {
    $awal = (new ReflectionClass($this))->getDefaultProperties();

    foreach ($this->propertiFilter() as $nama) {
      if ($this->{$nama} !== ($awal[$nama] ?? null)) {
        return true;
      }
    }

    return false;
  }

  /** Tombol Reset: bersihkan pencarian, urutan kolom, dan semua saringan, lalu kembali ke halaman 1. */
  public function resetFilter(): void
  {
    $this->reset($this->propertiFilter());
    $this->resetPage();
    $this->terpilih = [];
  }

  public function updatedPerHalaman(): void
  {
    if (! in_array($this->perHalaman, self::PILIHAN_PER_HALAMAN, true)) {
      $this->perHalaman = 25;
    }

    $this->resetPage();
  }

  public function urutkan(string $kolom): void
  {
    if (! array_key_exists($kolom, $this->kolomUrut())) {
      return;
    }

    [$this->urut, $this->arah] = match (true) {
      $this->urut !== $kolom => [$kolom, 'asc'],
      $this->arah === 'asc' => [$kolom, 'desc'],
      default => ['', ''],
    };

    $this->resetPage();
  }

  /** Centang/lepas semua baris di halaman ini. */
  public function pilihHalaman(array $id): void
  {
    $id = array_map('strval', $id);
    $sudah = array_map('strval', $this->terpilih);

    $this->terpilih = array_values(count(array_diff($id, $sudah)) === 0 ? array_diff($sudah, $id) : array_unique([...$sudah, ...$id]));
  }

  public function konfirmasiHapus(int $id): void
  {
    abort_unless($this->bolehHapus, 403);
    $this->hapusId = $this->query()->findOrFail($id)->getKey();
  }

  public function hapus(): void
  {
    abort_unless($this->bolehHapus && $this->hapusId, 403);

    $data = $this->query()->findOrFail($this->hapusId);
    $nama = $this->namaData($data);
    $data->delete();

    $this->hapusId = null;
    $this->terpilih = array_values(array_diff($this->terpilih, [$data->getKey(), (string) $data->getKey()]));
    $this->toast(ucfirst($this->labelData) . " “{$nama}” dihapus.");
  }

  public function konfirmasiHapusTerpilih(): void
  {
    abort_unless($this->bolehHapus, 403);
    $this->konfirmasiTerpilih = $this->terpilih !== [];
  }

  public function hapusTerpilih(): void
  {
    abort_unless($this->bolehHapus, 403);

    $data = $this->query()->whereKey($this->terpilih)->get();
    $data->each->delete();

    $this->terpilih = [];
    $this->konfirmasiTerpilih = false;
    $this->toast($data->count() . " {$this->labelData} dihapus.");
  }

  public function batalHapus(): void
  {
    $this->hapusId = null;
    $this->konfirmasiTerpilih = false;
  }

  public function tutup(): void
  {
    $this->formTerbuka = false;
    $this->resetValidation();
  }

  protected function bukaForm(?int $id = null): void
  {
    $this->ubahId = $id;
    $this->resetValidation();
    $this->formTerbuka = true;
  }

  protected function data(): LengthAwarePaginator
  {
    $query = $this->query();
    $kata = trim($this->cari);

    if ($kata !== '' && ($kolom = $this->kolomCari()) !== []) {
      $query->where(function (Builder $q) use ($kolom, $kata) {
        foreach ($kolom as $k) {
          $k instanceof Closure
            ? $q->orWhere(fn (Builder $sub) => $k($sub, $kata))
            : $q->orWhere($k, 'like', '%' . addcslashes($kata, '%_\\') . '%');
        }
      });
    }

    $urut = $this->kolomUrut()[$this->urut] ?? null;

    if ($urut) {
      $query->reorder()->orderBy($urut, $this->arah === 'desc' ? 'desc' : 'asc');
    } else {
      $this->urutanBawaan($query);
    }

    return $query->paginate($this->perHalaman);
  }

  /** Data tambahan untuk tampilan (pilihan select, dsb.). */
  protected function dataTampilan(): array
  {
    return [];
  }

  public function render()
  {
    $data = $this->data();

    // Hapus pilihan yang tidak lagi ada (sudah dihapus di tab lain, dsb.) tidak perlu: hapusTerpilih() memakai query().
    return view($this->tampilan(), [
      'data' => $data,
      'adaFilter' => $this->adaFilter(),
      'hapusNama' => $this->hapusId ? $this->namaData($this->query()->find($this->hapusId) ?? $this->query()->getModel()) : null,
      ...$this->dataTampilan(),
    ])->title($this->judul());
  }
}
