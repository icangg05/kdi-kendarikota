<?php

namespace App\Observers;

use App\Models\Twibbon;
use Illuminate\Support\Facades\Storage;

class TwibbonObserver
{
  /**
   * Handle the Twibbon "created" event.
   */
  public function created(Twibbon $twibbon): void
  {
    //
  }

  /**
   * Handle the Twibbon "updated" event.
   */
  public function updated(Twibbon $twibbon): void
  {
    // Versi terkompres dan versi HD dihapus bila diganti.
    foreach (['img', 'img_hd'] as $kolom) {
      if ($twibbon->wasChanged($kolom) && ($lama = $twibbon->getOriginal($kolom))) {
        Storage::disk('public')->delete($lama);
      }
    }
  }

  /**
   * Handle the Twibbon "deleted" event.
   */
  public function deleted(Twibbon $twibbon): void
  {
    foreach (array_filter([$twibbon->img, $twibbon->img_hd]) as $berkas) {
      Storage::disk('public')->delete($berkas);
    }
  }

  /**
   * Handle the Twibbon "restored" event.
   */
  public function restored(Twibbon $twibbon): void
  {
    //
  }

  /**
   * Handle the Twibbon "force deleted" event.
   */
  public function forceDeleted(Twibbon $twibbon): void
  {
    //
  }
}
