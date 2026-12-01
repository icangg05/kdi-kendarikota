// Swiper (slider hero beranda) dimuat terpisah lewat import() dari Alpine "slider" di app.js: tidak ikut bundel awal
// yang diunduh bersama isi halaman. Slide pertama sudah tampil tanpa JS (CSS Swiper tetap di bundel awal), jadi Swiper
// cukup terpasang sesaat kemudian. Autoplay mode bertahap memang baru mulai setelah halaman selesai dimuat.
import Swiper from "swiper";
import { Autoplay, EffectFade, Navigation } from "swiper/modules";

export { Swiper, Autoplay, EffectFade, Navigation };
