<?php

namespace App\Livewire\Admin\Ppid;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\DokumenPPID;
use App\Models\User;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * Dokumen informasi publik per kategori (berkala, serta merta, setiap saat). Akun OPD hanya melihat dan mengubah
 * dokumennya sendiri; admin PPID melihat semua dan memilih OPD pemilik dokumen.
 */
class Dokumen extends HalamanDaftar
{
  use SimpanBerkas;

  public const JENIS = [
    'berkala' => ['kategori' => 'informasi-berkala', 'judul' => 'Informasi berkala', 'ikon' => 'clock', 'ket' => 'Informasi yang wajib disediakan dan diumumkan secara berkala.'],
    'serta-merta' => ['kategori' => 'informasi-serta-merta', 'judul' => 'Informasi serta merta', 'ikon' => 'zap', 'ket' => 'Informasi yang menyangkut hajat hidup orang banyak dan wajib diumumkan tanpa penundaan.'],
    'setiap-saat' => ['kategori' => 'informasi-setiap-saat', 'judul' => 'Informasi setiap saat', 'ikon' => 'hourglass', 'ket' => 'Informasi yang wajib tersedia dan bisa diminta warga kapan pun.'],
  ];

  protected string $kunciPanel = 'ppid';

  protected string $labelData = 'dokumen';

  #[Locked]
  public string $jenis = 'berkala';

  public string $judulDokumen = '';

  public string $tanggal_publish = '';

  public string|int|null $users_id = '';

  public ?string $lampiran = null;

  public $berkasBaru = null;

  public int|string $total_unduh = 0;

  public int|string $total_lihat = 0;

  public function mount(string $jenis = 'berkala'): void
  {
    abort_unless(isset(self::JENIS[$jenis]), 404);
    $this->jenis = $jenis;
    parent::mount();
  }

  private function opd(): bool
  {
    return $this->pengguna()->role === 'admin-opd';
  }

  protected function query(): Builder
  {
    return DokumenPPID::query()
      ->with('user:id,name')
      ->where('kategori', self::JENIS[$this->jenis]['kategori'])
      ->when($this->opd(), fn ($q) => $q->where('users_id', $this->pengguna()->id));
  }

  protected function kolomCari(): array
  {
    return [
      'judul',
      fn (Builder $q, string $kata) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%' . addcslashes($kata, '%_\\') . '%')),
    ];
  }

  /** Terbaru dulu menurut tanggal; data bertanggal sama yang terakhir masuk di atas. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('tanggal_publish')->orderByDesc('id');
  }

  protected function kolomUrut(): array
  {
    return ['judul' => 'judul', 'tanggal' => 'tanggal_publish'];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.ppid.dokumen';
  }

  protected function judul(): string
  {
    return self::JENIS[$this->jenis]['judul'];
  }

  public function tambah(): void
  {
    $this->reset('judulDokumen', 'lampiran', 'berkasBaru');
    $this->tanggal_publish = now()->toDateString();
    $this->users_id = $this->opd() ? (string) $this->pengguna()->id : '';
    $this->total_unduh = 0;
    $this->total_lihat = 0;
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('berkasBaru');
    $this->judulDokumen = (string) $data->judul;
    $this->tanggal_publish = (string) $data->tanggal_publish;
    $this->users_id = (string) $data->users_id;
    $this->lampiran = $data->lampiran;
    $this->total_unduh = (int) $data->total_unduh;
    $this->total_lihat = (int) $data->total_lihat;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    if ($this->opd()) {
      $this->users_id = (string) $this->pengguna()->id;
    }

    $this->validate([
      'judulDokumen' => ['required', 'string', 'max:255'],
      'tanggal_publish' => ['required', 'date'],
      'users_id' => ['nullable', 'exists:users,id'],
      'berkasBaru' => ['nullable', 'file', 'mimes:pdf', 'max:' . BatasUnggah::berkasKb()],
      'total_unduh' => ['nullable', 'integer', 'min:0'],
      'total_lihat' => ['nullable', 'integer', 'min:0'],
    ], ['berkasBaru.mimes' => 'Hanya berkas PDF yang diperbolehkan.'], [
      'judulDokumen' => 'nama dokumen',
      'users_id' => 'OPD',
      'berkasBaru' => 'dokumen',
      'total_unduh' => 'jumlah unduhan',
      'total_lihat' => 'jumlah dilihat',
    ]);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new DokumenPPID(['kategori' => self::JENIS[$this->jenis]['kategori']]);

    if (! $data->exists || $data->judul !== $this->judulDokumen) {
      $data->slug = $this->slugUnik($this->judulDokumen, $data->id);
    }

    $data->fill([
      'judul' => $this->judulDokumen,
      'tanggal_publish' => $this->tanggal_publish,
      'users_id' => filled($this->users_id) ? (int) $this->users_id : null,
      'lampiran' => $this->berkasBaru ? $this->simpanDokumen($this->berkasBaru, 'dokumen-ppid') : $data->lampiran,
      'total_unduh' => (int) $this->total_unduh,
      'total_lihat' => (int) $this->total_lihat,
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Dokumen diperbarui.' : 'Dokumen ditambahkan.');
  }

  private function slugUnik(string $judul, ?int $kecuali): string
  {
    $dasar = Str::slug($judul) ?: 'dokumen';
    $slug = $dasar;

    for ($i = 1; DokumenPPID::where('slug', $slug)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists(); $i++) {
      $slug = "{$dasar}-{$i}";
    }

    return $slug;
  }

  protected function dataTampilan(): array
  {
    return [
      'info' => self::JENIS[$this->jenis],
      'akunOpd' => $this->opd(),
      'daftarOpd' => $this->opd() ? collect() : User::where('role', 'admin-opd')->orderBy('name')->pluck('name', 'id'),
    ];
  }
}
