import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";

/**
 * The React app talks to the PHP API under /api. In development Vite proxies
 * those calls to the PHP built-in server so the session cookie and CSRF token
 * stay first-party (no CORS, no cross-site cookie problems).
 */
export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    proxy: {
      "/api": {
        target: "http://127.0.0.1:8081",
        changeOrigin: false,
      },
      "/media": {
        target: "http://127.0.0.1:8081",
        changeOrigin: false,
      },
    },
  },
});
