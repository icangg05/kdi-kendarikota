<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Agenda;
use App\Livewire\Admin\Portal\AgendaForm;
use App\Livewire\Pages\Agenda as HalamanAgenda;
use App\Models\Agenda as ModelAgenda;
use App\Models\User;
use App\Support\Gambar;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Agenda: form di halaman khusus dengan editor teks; portal menampilkan kutipan dan modal "Detail agenda". */
class AgendaFormTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    $this->actingAs(User::create(['name' => 'Uji agenda', 'email' => uniqid('agenda') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
  }

  public function test_tambah_dan_ubah_lewat_halaman_form_dengan_editor(): void
  {
    // Daftar: tombol tambah & ubah menuju halaman form, tidak ada modal form lagi.
    $lama = ModelAgenda::create(['nama' => 'Agenda Lama Uji', 'tanggal' => now()->addDays(3)->toDateString(), 'lokasi' => 'Aula', 'deskripsi' => "Baris satu\nbaris dua & tiga"]);
    Livewire::test(Agenda::class)->set('cari', 'Agenda Lama Uji')
      ->assertSeeHtml('href="' . route('admin.agenda.tambah') . '"')
      ->assertSeeHtml('href="' . route('admin.agenda.ubah', $lama->id) . '"')
      ->assertSee('Baris satu baris dua & tiga');

    // Tambah: deskripsi wajib (editor kosong mengirim ''), HTML editor tersimpan apa adanya.
    Livewire::test(AgendaForm::class)
      ->assertSet('tanggal', now()->toDateString())
      ->assertSeeHtml('editorTeks(')
      ->set('nama', 'Rapat Koordinasi Uji')->set('lokasi', 'Balai Kota')->set('tanggal', now()->addDays(5)->toDateString())
      ->set('deskripsi', '')->call('simpan')->assertHasErrors(['deskripsi' => 'required'])
      ->set('deskripsi', '<p>Dihadiri <strong>seluruh OPD</strong>.</p><ul><li>Pembukaan</li><li>Diskusi</li></ul>')
      ->call('simpan')->assertHasNoErrors()->assertRedirect(route('admin.agenda'));

    $baru = ModelAgenda::where('nama', 'Rapat Koordinasi Uji')->firstOrFail();
    $this->assertSame('<p>Dihadiri <strong>seluruh OPD</strong>.</p><ul><li>Pembukaan</li><li>Diskusi</li></ul>', $baru->deskripsi);
    $this->assertSame('Dihadiri seluruh OPD. Pembukaan Diskusi', $baru->deskripsiTeks());
    $this->assertStringContainsString(urlencode('Dihadiri seluruh OPD.'), $baru->tautanKalender());

    // Ubah data lama (teks biasa): dibuka di editor sebagai paragraf, pindah baris dipertahankan.
    Livewire::test(AgendaForm::class, ['id' => $lama->id])
      ->assertSet('deskripsi', "<p>Baris satu<br>\nbaris dua &amp; tiga</p>")
      ->set('nama', 'Agenda Lama Diubah')->call('simpan')->assertRedirect(route('admin.agenda'));
    $this->assertSame('Agenda Lama Diubah', $lama->fresh()->nama);

    // Sidebar: menu Agenda tetap aktif di halaman form.
    $this->get(route('admin.agenda.ubah', $lama->id))->assertOk()
      ->assertSeeHtml('<a href="' . route('admin.agenda') . '" wire:navigate class="adm-nav__tautan aktif"');
  }

  public function test_portal_menampilkan_kutipan_dan_modal_detail(): void
  {
    $agenda = ModelAgenda::create([
      'nama' => 'Festival Uji Teluk', 'tanggal' => now()->addDay()->toDateString(), 'lokasi' => 'Kendari Beach',
      'deskripsi' => '<p>Acara <strong>tahunan</strong> warga.</p><h3>Susunan acara</h3><ol><li>Parade</li></ol>',
    ]);

    // Halaman Agenda: kutipan teks biasa, tombol "Selengkapnya", modal berisi HTML lengkap.
    Livewire::test(HalamanAgenda::class)->set('cari', 'Festival Uji Teluk')
      ->assertSee('Acara tahunan warga. Susunan acara Parade')
      ->assertSeeHtml('Selengkapnya<span class="sr-only"> Festival Uji Teluk</span>')
      ->assertDontSee('Lihat detail')
      ->assertSeeHtml('id="judul-detail-agenda-' . $agenda->id . '"')
      ->assertSeeHtml('<h3>Susunan acara</h3><ol><li>Parade</li></ol>')
      // Tanpa foto, modal tetap menampilkan sampul (gambar bawaan agenda).
      ->assertSeeHtml('<img src="' . Gambar::bawaan('agenda') . '" alt="" width="1280" height="800"');

    // Beranda: agenda terdekat disorot dengan tombol "Selengkapnya" dan modalnya.
    $this->get('/')->assertOk()
      ->assertSeeHtml('Selengkapnya<span class="sr-only"> Festival Uji Teluk</span>')
      ->assertSeeHtml('<p>Acara <strong>tahunan</strong> warga.</p>');
  }
}
