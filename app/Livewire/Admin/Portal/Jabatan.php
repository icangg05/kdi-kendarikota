<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Jabatan as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/**
 * Daftar jabatan pejabat. Urutannya (kolom sort) menentukan urutan pejabat di halaman publik.
 * Jabatan yang masih dipakai pejabat tidak bisa dihapus: migrasi lama memasang foreign key ON DELETE CASCADE
 * (pejabatnya ikut terhapus), dan di database tanpa foreign key pejabatnya kehilangan jabatan.
 */
class Jabatan extends HalamanDaftar
{
  protected string $labelData = 'jabatan';

  public string $nama = '';

  /** Jabatan yang daftar pejabatnya sedang ditampilkan di modal. */
  #[Locked]
  public ?int $lihatId = null;

  protected function query(): Builder
  {
    return Model::query()->withCount('pejabat');
  }

  protected function kolomCari(): array
  {
    return ['nama'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('sort')->orderBy('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.jabatan';
  }

  protected function judul(): string
  {
    return 'Daftar jabatan';
  }

  /** Tukar urutan dengan jabatan di atas (-1) atau di bawahnya (1). */
  public function pindah(int $id, int $arah): void
  {
    $semua = Model::orderBy('sort')->orderBy('id')->get(['id', 'sort'])->values();
    $posisi = $semua->search(fn ($j) => $j->id === $id);
    $tujuan = $posisi === false ? null : $posisi + ($arah < 0 ? -1 : 1);

    if ($tujuan === null || ! isset($semua[$tujuan])) {
      return;
    }

    $urutan = $semua->pluck('id')->all();
    [$urutan[$posisi], $urutan[$tujuan]] = [$urutan[$tujuan], $urutan[$posisi]];

    DB::transaction(function () use ($urutan) {
      foreach ($urutan as $i => $jabatanId) {
        Model::whereKey($jabatanId)->update(['sort' => $i + 1]);
      }
    });
  }

  public function tambah(): void
  {
    $this->reset('nama');
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $this->nama = (string) $this->query()->findOrFail($id)->nama;
    $this->bukaForm($id);
  }

  public function simpan(): void
  {
    $this->validate([
      'nama' => ['required', 'string', 'max:255', Rule::unique('jabatan', 'nama')->ignore($this->ubahId)],
    ], [], ['nama' => 'nama jabatan']);

    if ($this->ubahId) {
      $this->query()->findOrFail($this->ubahId)->update(['nama' => $this->nama]);
    } else {
      Model::create(['nama' => $this->nama, 'sort' => ((int) Model::max('sort')) + 1]);
    }

    $this->tutup();
    $this->toast($this->ubahId ? 'Jabatan diperbarui.' : 'Jabatan ditambahkan di urutan terakhir.');
  }

  public function lihatPejabat(int $id): void
  {
    $this->lihatId = $this->query()->findOrFail($id)->getKey();
  }

  public function tutupPejabat(): void
  {
    $this->lihatId = null;
  }

  public function konfirmasiHapus(int $id): void
  {
    if (! $this->tolakBilaDipakai([$id])) {
      parent::konfirmasiHapus($id);
    }
  }

  public function hapus(): void
  {
    if ($this->hapusId && $this->tolakBilaDipakai([$this->hapusId])) {
      $this->hapusId = null;

      return;
    }

    parent::hapus();
  }

  public function konfirmasiHapusTerpilih(): void
  {
    if (! $this->tolakBilaDipakai($this->terpilih)) {
      parent::konfirmasiHapusTerpilih();
    }
  }

  public function hapusTerpilih(): void
  {
    if ($this->tolakBilaDipakai($this->terpilih)) {
      $this->konfirmasiTerpilih = false;

      return;
    }

    parent::hapusTerpilih();
  }

  /** True (dan toast galat) bila ada jabatan di $id yang masih dipakai pejabat. */
  private function tolakBilaDipakai(array $id): bool
  {
    $dipakai = Model::whereKey($id)->has('pejabat')->withCount('pejabat')->orderBy('sort')->get(['id', 'nama']);

    if ($dipakai->isEmpty()) {
      return false;
    }

    $this->toast(count($id) === 1
      ? "Jabatan “{$dipakai[0]->nama}” masih dipakai {$dipakai[0]->pejabat_count} pejabat. Pindahkan pejabatnya ke jabatan lain dulu."
      : 'Hapus dibatalkan: ' . $dipakai->map(fn ($j) => "{$j->nama} ({$j->pejabat_count} pejabat)")->join(', ', ' dan ') . ' masih dipakai. Pindahkan pejabatnya dulu atau lepas centangnya.', 'galat');

    return true;
  }

  protected function dataTampilan(): array
  {
    return [
      'jumlah' => Model::count(),
      'lihat' => $this->lihatId
        ? Model::with(['pejabat' => fn ($q) => $q->with('opd:id,nama')->orderBy('nama')])->find($this->lihatId)
        : null,
    ];
  }
}
