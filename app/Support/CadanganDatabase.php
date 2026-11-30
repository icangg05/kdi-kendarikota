<?php

namespace App\Support;

use Closure;
use Generator;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Cadangan (dump) dan impor basis data MySQL/MariaDB tanpa mysqldump: server produksi dan kontainer app tidak selalu
 * punya binernya, jadi semuanya lewat PDO. Hasil cadangan: DROP + CREATE + INSERT per tabel, bisa dipulihkan lewat
 * phpMyAdmin, mysql, atau impor di bawah.
 *
 * Impor hanya untuk mode lokal/development (bolehImpor()): seluruh tabel diganti isi berkas, jadi isi database
 * sekarang dicadangkan dulu ke storage/app/backup/database dan dipulihkan otomatis bila impor gagal di tengah jalan.
 */
class CadanganDatabase
{
  /** APP_ENV yang menampilkan impor database dan watermark mode di panel admin. */
  public const LINGKUNGAN_UJI = ['local', 'development'];

  /** Tabel sementara: hanya strukturnya yang dicadangkan (sesi login & cache tidak perlu dibawa). */
  private const TANPA_ISI = ['sessions', 'cache', 'cache_locks'];

  /** Batas kasar satu pernyataan INSERT, jauh di bawah max_allowed_packet bawaan MySQL/MariaDB. */
  private const BATAS_INSERT = 1024 * 1024;

  private const TIPE_BINER = [
    'binary', 'varbinary', 'tinyblob', 'blob', 'mediumblob', 'longblob', 'bit',
    'geometry', 'point', 'linestring', 'polygon', 'multipoint', 'multilinestring', 'multipolygon', 'geometrycollection',
  ];

  public function __construct(private ?Connection $db = null)
  {
    $this->db ??= DB::connection();
  }

  public static function bolehImpor(): bool
  {
    return app()->environment(self::LINGKUNGAN_UJI);
  }

  public function namaDatabase(): string
  {
    return (string) $this->db->getDatabaseName();
  }

  /** Nama berkas unduhan, mis. db_kendarikota-2026-11-28-1530.sql.gz. */
  public function namaBerkas(string $awalan = ''): string
  {
    return $awalan . $this->namaDatabase() . '-' . now('Asia/Makassar')->format('Y-m-d-His') . '.sql.gz';
  }

  /** @return array{tabel:int, ukuran:int} jumlah tabel dan perkiraan ukuran data + indeks (byte). */
  public function ringkasan(): array
  {
    $baris = $this->db->selectOne(
      'SELECT COUNT(*) AS tabel, COALESCE(SUM(data_length + index_length), 0) AS ukuran FROM information_schema.TABLES WHERE table_schema = DATABASE()'
    );

    return ['tabel' => (int) $baris->tabel, 'ukuran' => (int) $baris->ukuran];
  }

  /** Tulis cadangan ber-gzip ke output (dipakai streamDownload). */
  public function keluarkan(): void
  {
    $gz = deflate_init(ZLIB_ENCODING_GZIP, ['level' => 6]);

    $this->tulis(function (string $teks) use ($gz) {
      echo deflate_add($gz, $teks, ZLIB_NO_FLUSH);
      flush();
    });

    echo deflate_add($gz, '', ZLIB_FINISH);
  }

  /** Simpan cadangan ber-gzip ke berkas lokal, mengembalikan path-nya. */
  public function simpan(string $path): string
  {
    if (! is_dir(dirname($path))) {
      mkdir(dirname($path), 0775, true);
    }

    $berkas = gzopen($path, 'wb6') ?: throw new RuntimeException("Tidak bisa menulis $path.");

    try {
      $this->tulis(fn (string $teks) => gzwrite($berkas, $teks));
    } finally {
      gzclose($berkas);
    }

    return $path;
  }

  /**
   * Tulis seluruh isi database sebagai SQL ke $tulis. Isi tabel dibaca tanpa buffer (baris demi baris) supaya
   * tabel besar tidak memenuhi memori. Zona waktu sesi dipasang +00:00 agar kolom TIMESTAMP tidak bergeser.
   */
  public function tulis(Closure $tulis): void
  {
    $pdo = $this->db->getPdo();
    $zonaLama = $this->db->selectOne('SELECT @@session.time_zone AS zona')->zona;
    $this->db->statement("SET time_zone = '+00:00'");

    try {
      $tulis(implode("\n", [
        '-- Cadangan basis data `' . $this->namaDatabase() . '` (kendarikota.go.id)',
        '-- Dibuat ' . now('Asia/Makassar')->format('Y-m-d H:i:s') . ' WITA, server ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
        '-- Pulihkan lewat phpMyAdmin (Import), perintah mysql, atau menu impor panel admin di mode lokal.',
        '',
        'SET NAMES utf8mb4;',
        'SET FOREIGN_KEY_CHECKS = 0;',
        "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';",
        "SET time_zone = '+00:00';",
        '',
      ]) . "\n");

      $daftar = $this->db->select('SHOW FULL TABLES');
      $tabel = $tampilan = [];

      foreach ($daftar as $baris) {
        [$nama, $jenis] = array_values((array) $baris);
        $jenis === 'VIEW' ? $tampilan[] = $nama : $tabel[] = $nama;
      }

      foreach ($tabel as $nama) {
        $this->tulisTabel($nama, $tulis);
      }

      foreach ($tampilan as $nama) {
        $buat = array_values((array) $this->db->selectOne('SHOW CREATE VIEW ' . $this->kutip($nama)))[1];
        // DEFINER milik server asal sering tidak ada di server tujuan.
        $buat = preg_replace('~\sDEFINER=`[^`]*`@`[^`]*`~', '', $buat);
        $tulis("\n-- Tampilan " . $this->kutip($nama) . "\nDROP VIEW IF EXISTS " . $this->kutip($nama) . ";\n$buat;\n");
      }

      $tulis("\nSET FOREIGN_KEY_CHECKS = 1;\n");
    } finally {
      $this->db->statement('SET time_zone = ' . $pdo->quote($zonaLama));
    }
  }

  private function tulisTabel(string $nama, Closure $tulis): void
  {
    $pdo = $this->db->getPdo();
    $t = $this->kutip($nama);
    $buat = array_values((array) $this->db->selectOne("SHOW CREATE TABLE $t"))[1];

    $tulis("\n-- Tabel $t\nDROP TABLE IF EXISTS $t;\n$buat;\n");

    if (in_array($nama, self::TANPA_ISI, true)) {
      return;
    }

    // Kolom generated (VIRTUAL/STORED/PERSISTENT GENERATED) tidak boleh diisi; DEFAULT_GENERATED milik MySQL 8 (kolom
    // DEFAULT CURRENT_TIMESTAMP) tetap kolom biasa. Kolom biner ditulis heksadesimal supaya aman dari charset.
    $kolom = collect($this->db->select(
      'SELECT COLUMN_NAME AS nama, DATA_TYPE AS tipe, EXTRA AS ekstra FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
      [$nama]
    ))->reject(fn ($k) => preg_match('~\b(VIRTUAL|STORED|PERSISTENT)\s+GENERATED\b~i', (string) $k->ekstra))->values();

    if ($kolom->isEmpty()) {
      return;
    }

    $biner = $kolom->map(fn ($k) => in_array(strtolower((string) $k->tipe), self::TIPE_BINER, true))->all();
    $daftarKolom = $kolom->map(fn ($k) => $this->kutip($k->nama))->join(', ');
    $awal = "INSERT INTO $t ($daftarKolom) VALUES\n";

    // Tanpa buffer supaya tabel besar tidak dimuat sekaligus; nilai sebagai string persis dari server (float tidak
    // dibulatkan PHP).
    $pdo->setAttribute(self::atributBuffer(), false);
    $pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);

    try {
      $hasil = $pdo->query("SELECT $daftarKolom FROM $t", PDO::FETCH_NUM);
      $nilai = [];
      $ukuran = 0;

      foreach ($hasil as $baris) {
        $isi = [];

        foreach ($baris as $i => $v) {
          $isi[] = match (true) {
            $v === null => 'NULL',
            $biner[$i] => $v === '' ? "''" : '0x' . bin2hex((string) $v),
            default => $pdo->quote((string) $v),
          };
        }

        $teks = '(' . implode(',', $isi) . ')';
        $nilai[] = $teks;
        $ukuran += strlen($teks);

        if ($ukuran >= self::BATAS_INSERT || count($nilai) >= 1000) {
          $tulis($awal . implode(",\n", $nilai) . ";\n");
          $nilai = [];
          $ukuran = 0;
        }
      }

      if ($nilai !== []) {
        $tulis($awal . implode(",\n", $nilai) . ";\n");
      }

      $hasil->closeCursor();
    } finally {
      $pdo->setAttribute(self::atributBuffer(), true);
      $pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, false);
    }
  }

  /**
   * Ganti seluruh isi database dengan berkas SQL (.sql atau .sql.gz). Isi sekarang dicadangkan dulu ke $cadangan;
   * bila satu pernyataan gagal, database dikembalikan dari cadangan itu lalu galatnya dilempar ulang.
   *
   * @return int jumlah pernyataan yang dijalankan
   */
  public function impor(string $berkas, string $cadangan): int
  {
    if (! self::bolehImpor()) {
      throw new RuntimeException('Impor database hanya tersedia di mode lokal/development.');
    }

    $this->simpan($cadangan);

    try {
      return $this->jalankan($berkas);
    } catch (Throwable $galat) {
      try {
        $this->jalankan($cadangan);
      } catch (Throwable $gagalPulih) {
        throw new RuntimeException($galat->getMessage() . ' Pemulihan otomatis juga gagal (' . $gagalPulih->getMessage() . '); pulihkan manual dari ' . $cadangan . '.', 0, $galat);
      }

      throw $galat;
    } finally {
      // Berkas impor bisa mengubah sql_mode, zona waktu, dsb. untuk sesi ini: mulai dengan koneksi bersih.
      $this->db->reconnect();
    }
  }

  /** Kosongkan database, lalu jalankan semua pernyataan di berkas. */
  private function jalankan(string $berkas): int
  {
    $skema = $this->db->getSchemaBuilder();
    $skema->dropAllViews();
    $skema->dropAllTables();

    // autocommit mati: INSERT tidak di-commit satu per satu (jauh lebih cepat); DDL tetap commit sendiri.
    $this->db->unprepared('SET FOREIGN_KEY_CHECKS = 0');
    $this->db->unprepared('SET autocommit = 0');
    $jumlah = 0;

    try {
      foreach (self::pernyataan($berkas) as $ke => $sql) {
        try {
          $this->db->unprepared($sql);
        } catch (Throwable $galat) {
          $cuplikan = mb_strimwidth(preg_replace('/\s+/', ' ', $sql), 0, 160, '…');
          $pesan = $galat instanceof QueryException ? ($galat->errorInfo[2] ?? $galat->getMessage()) : $galat->getMessage();

          throw new RuntimeException('Pernyataan ke-' . ($ke + 1) . " gagal: $cuplikan ($pesan)", 0, $galat);
        }

        $jumlah++;
      }

      $this->db->unprepared('COMMIT');
    } finally {
      $this->db->unprepared('SET autocommit = 1');
      $this->db->unprepared('SET FOREIGN_KEY_CHECKS = 1');
    }

    return $jumlah;
  }

  /**
   * Pecah berkas SQL (polos atau gzip, gzopen membaca keduanya) menjadi pernyataan, baris demi baris supaya hemat
   * memori. Titik koma di dalam string, identifier ber-backtick, dan komentar diabaikan; komentar bersyarat
   * MySQL (/*!40101 ... *\/) tetap dikirim karena memang dijalankan server. USE dan CREATE DATABASE dilewati agar
   * impor selalu masuk ke database aplikasi. Berkas ber-DELIMITER (prosedur/trigger) ditolak.
   *
   * @return Generator<int, string>
   */
  public static function pernyataan(string $berkas): Generator
  {
    $h = gzopen($berkas, 'rb') ?: throw new RuntimeException('Berkas SQL tidak bisa dibaca.');
    $keadaan = null; // null | ' | " | ` | /*
    $sql = '';
    $ke = 0;

    try {
      while (($baris = gzgets($h)) !== false) {
        $i = 0;
        $n = strlen($baris);

        while ($i < $n) {
          if ($keadaan === null) {
            $j = $i + strcspn($baris, "'\"`;-#/", $i);
            $sql .= substr($baris, $i, $j - $i);

            if ($j >= $n) {
              break;
            }

            $c = $baris[$j];
            $i = $j + 1;

            if ($c === ';') {
              if (($bersih = self::rapikan($sql)) !== null) {
                yield $ke++ => $bersih;
              }
              $sql = '';
            } elseif ($c === '-') {
              if (($baris[$j + 1] ?? '') === '-' && ctype_space($baris[$j + 2] ?? "\n")) {
                $sql .= "\n";
                break;
              }
              $sql .= '-';
            } elseif ($c === '#') {
              $sql .= "\n";
              break;
            } elseif ($c === '/') {
              if (($baris[$j + 1] ?? '') === '*') {
                $keadaan = '/*';
                $sql .= '/*';
                $i = $j + 2;
              } else {
                $sql .= '/';
              }
            } else {
              $keadaan = $c;
              $sql .= $c;
            }
          } elseif ($keadaan === '/*') {
            $k = strpos($baris, '*/', $i);

            if ($k === false) {
              $sql .= substr($baris, $i);
              break;
            }

            $sql .= substr($baris, $i, $k + 2 - $i);
            $i = $k + 2;
            $keadaan = null;
          } else {
            $j = $i + strcspn($baris, $keadaan === '`' ? '`' : $keadaan . '\\', $i);

            if ($j >= $n) {
              $sql .= substr($baris, $i);
              break;
            }

            if ($baris[$j] === '\\') {
              $sql .= substr($baris, $i, $j + 2 - $i);
              $i = $j + 2;
              continue;
            }

            // Kutip penutup; kutip ganda ('') otomatis terbaca sebagai tutup lalu buka lagi.
            $sql .= substr($baris, $i, $j + 1 - $i);
            $i = $j + 1;
            $keadaan = null;
          }
        }
      }
    } finally {
      gzclose($h);
    }

    if (($bersih = self::rapikan($sql)) !== null) {
      yield $ke => $bersih;
    }
  }

  private static function rapikan(string $sql): ?string
  {
    // Komentar blok biasa di depan pernyataan (bukan /*! bersyarat) dibuang; pernyataan kosong dilewati.
    $sql = trim(preg_replace('~^\s*(/\*(?!!).*?\*/\s*)+~s', '', $sql));

    if ($sql === '' || preg_match('~^(USE\s|CREATE\s+(DATABASE|SCHEMA)\s)~i', $sql)) {
      return null;
    }

    if (preg_match('~^DELIMITER\s~i', $sql)) {
      throw new RuntimeException('Berkas memakai DELIMITER (prosedur/trigger). Impor berkas seperti ini lewat phpMyAdmin.');
    }

    return $sql;
  }

  /** PHP 8.4+ memindahkan konstanta MySQL ke Pdo\Mysql (yang lama usang di 8.5). */
  private static function atributBuffer(): int
  {
    return defined('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY') ? constant('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY') : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY;
  }

  private function kutip(string $nama): string
  {
    return '`' . str_replace('`', '``', $nama) . '`';
  }
}
