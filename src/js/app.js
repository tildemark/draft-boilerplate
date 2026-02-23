/**
 * Main Theme JavaScript — Entry Point
 *
 * This file is the primary JS entry point processed by Vite/Rollup.
 * It is loaded as a native ES Module (`type="module"`) by the PHP
 * enqueue bridge in both development and production modes.
 *
 * ─── CAPABILITIES ────────────────────────────────────────────────────────
 *
 * - Import other JS/TS modules using standard ESM `import` syntax.
 * - Tree-shaking: Only the code you actually import and use is bundled.
 * - HMR: In development, changes here hot-reload in the browser instantly.
 *
 * ─── USAGE ────────────────────────────────────────────────────────────────
 *
 * // Import a helper module:
 * import { initNavigation } from './modules/navigation.js';
 *
 * // Import a utility:
 * import { debounce } from './utils/debounce.js';
 *
 * @see https://vitejs.dev/guide/features.html#es-modules
 */

// ── DOMContentLoaded Bootstrap ────────────────────────────────────────────
document.addEventListener("DOMContentLoaded", () => {
    console.log("[Theme] JavaScript initialized.");

    /**
     * Import and initialize your modules here.
     *
     * Example:
     *   import { initMobileMenu } from './modules/mobile-menu.js';
     *   initMobileMenu();
     */
});
