<?php

namespace App\Livewire\Concerns;

use Livewire\WithPagination;

/** Paginasi Livewire dengan tampilan & label Indonesia milik situs publik. */
trait WithPublicPagination
{
  use WithPagination;

  public function paginationView(): string
  {
    return 'pagination.public';
  }
}
