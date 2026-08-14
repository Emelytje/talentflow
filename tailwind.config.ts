import type { Config } from "tailwindcss";

const config: Config = {
  content: [
    "./src/**/*.{js,ts,jsx,tsx,mdx}",
  ],
  theme: {
    extend: {
      colors: {
        // TalentFlow brand palette (from the design)
        forest: {
          50: "#eef3ef",
          100: "#d6e2da",
          200: "#adc5b5",
          300: "#7fa389",
          400: "#568063",
          500: "#3a6647",
          600: "#2c5238",
          700: "#234a34",
          800: "#1c3a29",
          900: "#16301f",
          950: "#0f2116",
        },
        copper: {
          50: "#f8f1ea",
          100: "#ead8c4",
          200: "#d7b592",
          300: "#c49463",
          400: "#b3793f",
          500: "#8b5e3c",
          600: "#754d31",
          700: "#5f3e28",
          800: "#4a3020",
          900: "#3a261a",
        },
        cream: {
          50: "#faf7f0",
          100: "#f5f1e8",
          200: "#ece5d5",
          300: "#ddd2ba",
        },
      },
      fontFamily: {
        sans: ["var(--font-sans)", "system-ui", "sans-serif"],
      },
      boxShadow: {
        card: "0 1px 3px rgba(22, 48, 31, 0.08), 0 1px 2px rgba(22, 48, 31, 0.04)",
        cardhover: "0 8px 24px rgba(22, 48, 31, 0.12)",
      },
    },
  },
  plugins: [],
};

export default config;
