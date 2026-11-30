<?php

namespace App\Support;

/** Bantuan membaca config/menu.php (deskripsi halaman untuk header & meta). */
final class Menu
{
  public static function deskripsi(string $href): ?string
  {
    $menu = config('menu');

    foreach (['profil', 'event'] as $grup) {
      foreach ($menu[$grup]['menu'] as $item) {
        if ($item['href'] === $href) {
          return $item['description'];
        }
      }
    }

    foreach ($menu['tunggal'] as $item) {
      if ($item['url'] === $href) {
        return $item['description'];
      }
    }

    return null;
  }
}
