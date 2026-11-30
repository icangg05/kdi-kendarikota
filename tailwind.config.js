import defaultTheme from "tailwindcss/defaultTheme";

/** @type {import('tailwindcss').Config} */
export default {
  darkMode: ["class"],
  content: [
    "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
    "./storage/framework/views/*.php",
    "./resources/views/**/*.blade.php",
    "./resources/js/**/*.js",
    "./app/Livewire/**/*.php",
    "./app/Support/**/*.php",
    "./config/menu.php",
  ],

  theme: {
    extend: {
      typography: {
        DEFAULT: {
          css: {
            maxWidth: "100%",
          },
        },
      },
      animation: {
        "accordion-down": "accordion-down 0.2s ease-out",
        "accordion-up": "accordion-up 0.2s ease-out",
        marquee: "marquee 30s linear infinite",
        muncul: "muncul 0.8s ease-out both",
        kedip: "kedip 1.6s ease-in-out infinite",
      },
      keyframes: {
        muncul: {
          from: { opacity: "0", transform: "translateY(6px)" },
          to: { opacity: "1", transform: "translateY(0)" },
        },
        kedip: {
          "0%, 100%": { opacity: "1" },
          "50%": { opacity: "0" },
        },
        "accordion-down": {
          from: {
            height: "0",
          },
          to: {
            height: "var(--radix-accordion-content-height)",
          },
        },
        "accordion-up": {
          from: {
            height: "var(--radix-accordion-content-height)",
          },
          to: {
            height: "0",
          },
        },
        // Isi marquee digandakan (lihat components/public/marquee): geser setengah lebar = satu putaran mulus.
        marquee: {
          "0%": { transform: "translateX(0)" },
          "100%": { transform: "translateX(-50%)" },
        },
      },
      container: {
        center: true,
        padding: {
          DEFAULT: "1rem",
          lg: "1rem",
          xl: "8rem",
        },
      },
      screens: {
        sm: "600px",
        md: "900px",
        lg: "1200px",
        xl: "1400px",
        "2xl": "1580px",
      },
      // Satu font untuk seluruh situs publik: Exo 2 (di-host sendiri, lihat resources/css/app.css).
      fontFamily: {
        sans: ['"Exo 2"', ...defaultTheme.fontFamily.sans],
        // Aksen serif miring untuk kata penekanan di judul (beranda, navbar, footer). Hanya file italic latin.
        aksen: ['"Instrument Serif"', "Georgia", "serif"],
      },
      borderRadius: {
        lg: "var(--radius)",
        md: "calc(var(--radius) - 2px)",
        sm: "calc(var(--radius) - 4px)",
      },
      colors: {
        main: "#173454",
        nthmain: "#1A5590",
        // Palet tampilan baru (beranda, navbar, footer): dasar krem, tinta hampir hitam, merah darurat 112.
        krem: { DEFAULT: "#F5F3EE", tua: "#ECE8DF" },
        tinta: { DEFAULT: "#14161B" },
        darurat: "#E0393B",
        background: "hsl(var(--background))",
        foreground: "hsl(var(--foreground))",
        card: {
          DEFAULT: "hsl(var(--card))",
          foreground: "hsl(var(--card-foreground))",
        },
        popover: {
          DEFAULT: "hsl(var(--popover))",
          foreground: "hsl(var(--popover-foreground))",
        },
        primary: {
          DEFAULT: "hsl(var(--primary))",
          foreground: "hsl(var(--primary-foreground))",
        },
        secondary: {
          DEFAULT: "hsl(var(--secondary))",
          foreground: "hsl(var(--secondary-foreground))",
        },
        muted: {
          DEFAULT: "hsl(var(--muted))",
          foreground: "hsl(var(--muted-foreground))",
        },
        accent: {
          DEFAULT: "hsl(var(--accent))",
          foreground: "hsl(var(--accent-foreground))",
        },
        destructive: {
          DEFAULT: "hsl(var(--destructive))",
          foreground: "hsl(var(--destructive-foreground))",
        },
        border: "hsl(var(--border))",
        input: "hsl(var(--input))",
        ring: "hsl(var(--ring))",
        chart: {
          1: "hsl(var(--chart-1))",
          2: "hsl(var(--chart-2))",
          3: "hsl(var(--chart-3))",
          4: "hsl(var(--chart-4))",
          5: "hsl(var(--chart-5))",
        },
      },
    },
  },

  // Plugin bg-grid/bg-dot dan variabel CSS untuk setiap warna (sisa efek UI-kit) dihapus: tidak dipakai lagi.
  plugins: [
    require("@tailwindcss/typography"),
    require("tailwindcss-animate"),
  ],
};
