<?php

/*
| Kunci kode samaran (App\Support\Samaran): pengganti ID database di URL & HTML publik, mis. /ppid/ipkd/show/k3Xq9B.
|
| Sengaja ditulis tetap di sini (bukan dari .env / APP_KEY) supaya kode tiap data selalu sama di lokal dan server, dan
| tidak berubah walau APP_KEY diganti. JANGAN diubah setelah situs berjalan: semua tautan berkode yang sudah dibagikan
| akan berubah dan menjadi 404. Kunci ini bukan rahasia keamanan (datanya publik); gunanya hanya agar kode tidak
| berurutan dan tidak bisa ditebak dari ID.
*/

return [
  'kunci' => '8cd40dd0fe9f9a58f41aacf243c1a38038f861048dca9e6b629e51d74cf2ad66',
];
