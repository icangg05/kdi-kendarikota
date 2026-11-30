import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
  // server: {
  //   host: "0.0.0.0",
  //   port: 5173,
  //   strictPort: true,
  // },
  plugins: [
    laravel({
      // admin.css/admin.js: panel admin (layouts/admin.blade.php), terpisah dari bundel situs publik.
      input: ["resources/css/app.css", "resources/js/app.js", "resources/css/admin.css", "resources/js/admin.js"],
      refresh: true,
    }),
  ],
});
