<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Dasbor;
use App\Livewire\Admin\Portal\AgendaForm;
use App\Livewire\Admin\Portal\Pengumuman;
use App\Livewire\Admin\Portal\PengumumanForm;
use App\Livewire\Pages\Pengumuman as HalamanPengumuman;
use App\Models\Agenda as ModelAgenda;
use App\Models\Pengumuman as ModelPengumuman;
use App\Models\User;
use App\Support\Gambar;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Pengumuman: form di halaman khusus dengan editor teks (deskripsi opsional); portal menampilkan kutipan dan modal. */
class PengumumanFormTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    $this->actingAs(User::create(['name' => 'Uji pengumuman', 'email' => uniqid('pengumuman') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
  }

  public function test_buat_dan_ubah_lewat_halaman_form_dengan_editor(): void
  {
    $lama = ModelPengumuman::create(['judul' => 'Pengumuman Lama Uji', 'link' => 'https://contoh.test/a.pdf', 'sumber' => 'Diskominfo', 'tanggal' => now()]);

    // Daftar: tombol buat & ubah menuju halaman form; deskripsi kosong ditandai.
    Livewire::test(Pengumuman::class)->set('cari', 'Pengumuman Lama Uji')
      ->assertSeeHtml('href="' . route('admin.pengumuman.tambah') . '"')
      ->assertSeeHtml('href="' . route('admin.pengumuman.ubah', $lama->id) . '"')
      ->assertSee('Belum diisi');

    // Buat: judul dibatasi 90 karakter (kolom varchar(90)); deskripsi HTML editor tersimpan apa adanya, emoji aman (utf8mb4).
    Livewire::test(PengumumanForm::class)
      ->assertSeeHtml('editorTeks(')
      ->assertSeeHtml('id="judul-hitung"')
      ->set('judul', str_repeat('a', 91))->set('link', 'https://contoh.test/b.pdf')->set('sumber', 'BPKAD')
      ->call('simpan')->assertHasErrors(['judul' => 'max'])
      ->set('judul', 'Pendaftaran Beasiswa Uji ✓')
      ->set('deskripsi', '<p>Dibuka untuk <strong>pelajar</strong> → daftar 😀</p><ul><li>KTP</li><li>Rapor</li></ul>')
      ->call('simpan')->assertHasNoErrors()->assertRedirect(route('admin.pengumuman'));

    $baru = ModelPengumuman::where('judul', 'Pendaftaran Beasiswa Uji ✓')->firstOrFail();
    $this->assertSame('<p>Dibuka untuk <strong>pelajar</strong> → daftar 😀</p><ul><li>KTP</li><li>Rapor</li></ul>', $baru->deskripsi);
    $this->assertSame('Dibuka untuk pelajar → daftar 😀 KTP Rapor', $baru->deskripsiTeks());

    // Ubah: deskripsi opsional; editor kosong ('') disimpan null.
    Livewire::test(PengumumanForm::class, ['id' => $baru->id])
      ->assertSet('deskripsi', $baru->deskripsi)
      ->set('deskripsi', '')->call('simpan')->assertHasNoErrors();
    $this->assertNull($baru->fresh()->deskripsi);

    // Sidebar: menu Pengumuman tetap aktif di halaman form.
    $this->get(route('admin.pengumuman.ubah', $lama->id))->assertOk()
      ->assertSeeHtml('<a href="' . route('admin.pengumuman') . '" wire:navigate class="adm-nav__tautan aktif"');
  }

  public function test_portal_menampilkan_kutipan_dan_modal_selengkapnya(): void
  {
    $p = ModelPengumuman::create([
      'judul' => 'Seleksi Uji Teluk', 'link' => 'https://contoh.test/seleksi.pdf', 'sumber' => 'BKPSDM', 'tanggal' => now()->addMinute(),
      'deskripsi' => '<p>Seleksi <strong>terbuka</strong> untuk warga.</p><h3>Syarat</h3><ol><li>KTP Kendari</li></ol>',
    ]);

    // Halaman Pengumuman: kutipan teks biasa, tombol "Selengkapnya", modal berisi HTML lengkap dan gambar bawaan.
    Livewire::test(HalamanPengumuman::class)->set('cari', 'Seleksi Uji Teluk')
      ->assertSee('Seleksi terbuka untuk warga. Syarat KTP Kendari')
      ->assertSeeHtml('Selengkapnya<span class="sr-only"> Seleksi Uji Teluk</span>')
      ->assertSeeHtml('id="judul-detail-pengumuman-' . $p->id . '"')
      ->assertSeeHtml('<h3>Syarat</h3><ol><li>KTP Kendari</li></ol>')
      ->assertSeeHtml('<img src="' . Gambar::bawaan('pengumuman') . '" alt="" width="1600" height="1000" loading="lazy"');

    // Beranda (tab Pengumuman di seksi Warta): pengumuman terbaru dengan tombol "Selengkapnya" dan modalnya.
    $this->get('/')->assertOk()
      ->assertSeeHtml('Selengkapnya<span class="sr-only"> Seleksi Uji Teluk</span>')
      ->assertSeeHtml('<p>Seleksi <strong>terbuka</strong> untuk warga.</p>');
  }

  public function test_pintasan_dasbor_dan_batas_lokasi_agenda(): void
  {
    // Pintasan dasbor langsung ke halaman form (bukan ?tambah=1 yang tidak lagi membuka apa pun).
    Livewire::test(Dasbor::class, ['panel' => 'admin'])
      ->assertSeeHtml('href="' . route('admin.pengumuman.tambah') . '"')
      ->assertSeeHtml('href="' . route('admin.agenda.tambah') . '"');

    // Lokasi agenda dibatasi 90 karakter (kolom varchar(90)), sebelumnya lolos validasi lalu galat database.
    Livewire::test(AgendaForm::class)
      ->assertSeeHtml('id="lokasi-hitung"')
      ->set('nama', 'Agenda Uji Lokasi')->set('deskripsi', '<p>x</p>')->set('lokasi', str_repeat('a', 91))
      ->call('simpan')->assertHasErrors(['lokasi' => 'max']);
    $this->assertFalse(ModelAgenda::where('nama', 'Agenda Uji Lokasi')->exists());
  }
}
