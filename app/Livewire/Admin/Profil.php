<?php

namespace App\Livewire\Admin;

use App\Admin\Panel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;

/** Profil saya (keempat panel): nama, email, dan kata sandi baru akun yang sedang masuk, mis. setelah sandi diatur ulang. */
class Profil extends Komponen
{
  #[Locked]
  public string $panelKunci = 'admin';

  public string $name = '';

  public string $email = '';

  public string $password = '';

  public string $password_confirmation = '';

  public function mount(string $panel): void
  {
    $this->panelKunci = Panel::dari($panel)->kunci;
    $this->fill($this->pengguna()->only(['name', 'email']));
  }

  public function panel(): Panel
  {
    return Panel::dari($this->panelKunci);
  }

  public function simpan(): void
  {
    $user = $this->pengguna();

    $data = $this->validate([
      'name' => ['required', 'string', 'max:255'],
      'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
      'password' => ['nullable', 'confirmed', Password::min(8)],
    ], [], [
      'name' => 'nama',
      'password' => 'kata sandi baru',
    ]);

    $user->fill(['name' => $data['name'], 'email' => $data['email']]);

    if (filled($data['password'])) {
      $user->password = Hash::make($data['password']);
    }

    $user->save();
    $this->reset('password', 'password_confirmation');
    $this->toast('Profil berhasil diperbarui.');
  }

  public function render()
  {
    return view('livewire.admin.profil')->title('Profil saya');
  }
}
