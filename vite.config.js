import { defineConfig } from "vite";
import { resolve } from "path";

/**
 * Vite Configuration — WordPress Theme Integration
 *
 * This file configures Vite as the asset pipeline for a WordPress theme.
 * It handles two distinct modes of operation, which mirror how WordPress
 * itself will load assets:
 *
 * MODE 1 — Development (`npm run dev` / `vite`):
 *   Vite runs a local dev server (default: http://localhost:5173).
 *   The PHP bridge in inc/enqueue.php detects this mode and injects the
 *   Vite HMR client + module scripts directly from the dev server URL.
 *   CSS is delivered via JS injection with instant hot-reloading.
 *
 * MODE 2 — Production (`npm run build` / `vite build`):
 *   Vite compiles, hashes, and outputs all assets to /dist/.
 *   A manifest.json is generated mapping original entry names -> hashed
 *   filenames. The PHP bridge reads this manifest to enqueue the correct
 *   versioned files, enabling long-term browser caching.
 *
 * @see https://vitejs.dev/config/
 * @see https://vitejs.dev/guide/backend-integration.html
 */
export default defineConfig({
    // ─────────────────────────────────────────────────────────────────────────
    // PLUGINS
    // ─────────────────────────────────────────────────────────────────────────
    plugins: [
        // Add Vite plugins here as needed.
        // Example: import react from "@vitejs/plugin-react"; then use: react()
    ],

    // ─────────────────────────────────────────────────────────────────────────
    // DEVELOPMENT SERVER
    // Configures the Vite HMR / dev server for use inside local Docker.
    // ─────────────────────────────────────────────────────────────────────────
    server: {
        /**
         * Port for the Vite dev server.
         * Ensure your Docker container exposes this port, e.g.:
         *   ports:
         *     - "5173:5173"
         */
        port: 5173,

        /**
         * strictPort: true
         * Fail with an error if port 5173 is already in use rather than
         * silently incrementing to 5174, 5175, etc. This is critical in Docker
         * environments where you must know the exact port for firewall/proxy rules.
         */
        strictPort: true,

        /**
         * CORS: true
         * The WordPress PHP page is served on a DIFFERENT origin (e.g., localhost:80
         * or your Docker hostname) than the Vite dev server (localhost:5173).
         * Enabling CORS allows the browser to load Vite's dev assets (JS modules,
         * CSS) without being blocked by the Same-Origin Policy.
         */
        cors: true,

        /**
         * host: true
         * Binds the dev server to 0.0.0.0 (all network interfaces) inside the
         * Docker container, making it reachable from the host machine or other
         * containers. Without this, the server is only available inside the container.
         */
        host: true,

        /**
         * HMR (Hot Module Replacement) Configuration for Docker.
         *
         * When running inside Docker, the container sees its own loopback address,
         * not the host machine's. We must explicitly tell Vite's HMR client which
         * host/port to connect to for the HMR WebSocket.
         *
         * Update `clientHost` to match the hostname/IP your browser uses to reach
         * the dev server (e.g., "localhost", "192.168.1.x", or your Docker hostname).
         */
        hmr: {
            host: "localhost",
            port: 5173,
        },
    },

    // ─────────────────────────────────────────────────────────────────────────
    // BUILD OUTPUT
    // Configures how and where Vite writes production assets.
    // ─────────────────────────────────────────────────────────────────────────
    build: {
        /**
         * Output Directory: /dist/
         * All compiled and hashed assets will be written here.
         * This directory is enqueued in WordPress via inc/enqueue.php.
         * Make sure /dist/ is committed to VCS (or deployed via CI/CD).
         */
        outDir: "dist",

        /**
         * emptyOutDir: true
         * Clears the /dist/ folder before each build, preventing stale hashed
         * asset files from accumulating across multiple builds.
         */
        emptyOutDir: true,

        /**
         * manifest: true
         * *** CRITICAL FOR WORDPRESS ***
         * Instructs Vite to generate a `dist/.vite/manifest.json` file.
         * This JSON file maps the original entry point names (e.g., "src/js/app.js")
         * to their content-hashed output filenames (e.g., "assets/app-Bh7kRt3j.js").
         * The PHP enqueue bridge reads this file at runtime to load the correct
         * versioned assets, enabling permanent browser caching (cache-busting).
         */
        manifest: true,

        rollupOptions: {
            /**
             * Input Entry Points
             *
             * Define each asset entry that Rollup should process as a separate bundle.
             * Using named keys (e.g., "app-css") instead of bare paths makes the
             * manifest.json easier to parse in PHP.
             *
             * - app-css: The main stylesheet. PostCSS/Tailwind will process this.
             * - app-js:  The main JavaScript module. Can import other JS/TS files.
             */
            input: {
                "app-css": resolve(__dirname, "src/css/app.css"),
                "app-js": resolve(__dirname, "src/js/app.js"),
            },

            output: {
                /**
                 * Asset File Naming Strategy
                 *
                 * [name]  — original entry name without extension
                 * [hash]  — 8-character content hash for cache-busting
                 * [ext]   — file extension
                 *
                 * All compiled assets (JS chunks, CSS) go into /dist/assets/.
                 */
                assetFileNames: "assets/[name]-[hash][extname]",
                entryFileNames: "assets/[name]-[hash].js",
                chunkFileNames: "assets/chunks/[name]-[hash].js",
            },
        },
    },
});
