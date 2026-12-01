// Fancybox (lightbox perbesar gambar) beserta CSS-nya, dimuat terpisah lewat import() dari app.js (pasangLightbox):
// baru diunduh saat pengunjung menyentuh/mengarahkan kursor ke gambar yang bisa diperbesar, bukan saat halaman dibuka.
import { Fancybox } from "@fancyapps/ui/dist/fancybox/fancybox.esm.js";
import "@fancyapps/ui/dist/fancybox/fancybox.css";

export { Fancybox };
