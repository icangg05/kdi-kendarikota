<?php

namespace App\Livewire\Admin\Portal;

use App\Admin\Panel;
use App\Livewire\Admin\Concerns\AturUlangSandi;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;

/**
 * Akun admin panel lain (/admin/akun-admin), dikelola admin Diskominfo: tambah (kata sandi SANDI_BAWAAN), ubah
 * nama/email/peran, atur ulang kata sandi, dan hapus. Menggantikan halaman Petugas di panel Porprov. Akun OPD tidak di
 * sini: dikelola admin PPID di /admin-ppid/opd. Akun admin Diskominfo sendiri diubah lewat Profil saya.
 */
class AkunAdmin extends HalamanDaftar
{
  use AturUlangSandi;

  /** Peran yang dikelola di halaman ini, berurutan seperti di pilihan. */
  public const PERAN = ['admin-ppid', 'admin-ipkd', 'admin-porprov'];

  protected string $labelData = 'akun';

  #[Url(as: 'peran', except: '')]
  public string $saringPeran = '';

  public string $name = '';

  public string $email = '';

  public string $role = 'admin-ppid';

  protected function query(): Builder
  {
    return User::query()
      ->whereIn('role', self::PERAN)
      ->when(in_array($this->saringPeran, self::PERAN, true), fn ($q) => $q->where('role', $this->saringPeran));
  }

  protected function kolomCari(): array
  {
    return ['name', 'email'];
  }

  protected function kolomUrut(): array
  {
    return ['nama' => 'name', 'email' => 'email', 'peran' => 'role'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByRaw('FIELD(role, ' . implode(', ', array_fill(0, count(self::PERAN), '?')) . ')', self::PERAN)->orderBy('name');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.akun-admin';
  }

  protected function judul(): string
  {
    return 'Akun admin';
  }

  protected function namaData(Model $data): string
  {
    return "{$data->name} ({$data->email})";
  }

  public function updatedSaringPeran(): void
  {
    $this->resetPage();
    $this->terpilih = [];
  }

  public function tambah(): void
  {
    $this->reset('name', 'email');
    $this->role = in_array($this->saringPeran, self::PERAN, true) ? $this->saringPeran : 'admin-ppid';
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->name = (string) $data->name;
    $this->email = (string) $data->email;
    $this->role = (string) $data->role;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'name' => ['required', 'string', 'max:255'],
      'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->ubahId)],
      'role' => ['required', Rule::in(self::PERAN)],
    ], [], ['name' => 'nama', 'role' => 'peran']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new User(['password' => Hash::make(self::SANDI_BAWAAN)]);
    $data->fill(['name' => $this->name, 'email' => $this->email, 'role' => $this->role])->save();

    $this->tutup();
    $this->toast($this->ubahId
      ? 'Akun diperbarui.'
      : 'Akun dibuat dengan kata sandi ' . self::SANDI_BAWAAN . '. Minta pemiliknya menggantinya di Profil saya setelah masuk.');
  }

  protected function dataTampilan(): array
  {
    return [
      'jumlahPeran' => User::query()->whereIn('role', self::PERAN)->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role'),
      'aturUlangData' => $this->akunAturUlang(),
      'panelPeran' => collect(self::PERAN)->mapWithKeys(fn (string $peran) => [$peran => Panel::untukPeran($peran)]),
    ];
  }
}
