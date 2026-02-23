<?php

/**
 * Vite Asset Integration Bridge
 *
 * This file serves as the PHP bridge between WordPress and the Vite
 * development/production asset pipeline.
 *
 * ─── HOW IT WORKS ─────────────────────────────────────────────────────────
 *
 * DEVELOPMENT MODE  (IS_VITE_DEVELOPMENT = true):
 *   WordPress loads assets directly from the Vite dev server. HMR (Hot Module
 *   Replacement) is fully active. CSS is injected via JS; there is no separate
 *   stylesheet to enqueue. The `@vite/client` script bootstraps the HMR WebSocket.
 *
 * PRODUCTION MODE  (IS_VITE_DEVELOPMENT = false):
 *   WordPress reads `dist/.vite/manifest.json`, resolves the content-hashed
 *   filenames for each entry point, and enqueues them normally with
 *   `wp_enqueue_style()` and `wp_enqueue_script()`.
 *
 * ─── SETUP ────────────────────────────────────────────────────────────────
 *
 * 1. Include this file from functions.php:
 *      require_once get_template_directory() . '/inc/enqueue.php';
 *
 * 2. Toggle development mode by changing the constant below, or preferably
 *    by reading an environment variable set in your .env / Docker config:
 *      define('IS_VITE_DEVELOPMENT', (bool) ($_ENV['VITE_DEV_MODE'] ?? false));
 *
 * @package DraftBoilerplate
 * @since   1.0.0
 */

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────────────────────
// SECTION 1: CONFIGURATION CONSTANTS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * IS_VITE_DEVELOPMENT
 *
 * Master switch that controls which asset-loading strategy WordPress uses.
 *
 * TRUE  → Development mode. Assets load from the Vite dev server. HMR is active.
 * FALSE → Production mode. Assets load from the compiled /dist/ folder.
 *
 * *** DEPLOYMENT CHECKLIST ***
 * ALWAYS ensure this is FALSE (or reads false from your environment variable)
 * before deploying to staging or production. Leaving it TRUE in production
 * means browsers will try to load assets from localhost:5173, which will fail.
 *
 * Recommended: Drive this from a server environment variable:
 *
 *   define('IS_VITE_DEVELOPMENT', (bool) ($_ENV['VITE_DEV_MODE'] ?? false));
 *
 * In your Docker .env file:
 *   VITE_DEV_MODE=true   ← for local dev containers
 *   VITE_DEV_MODE=false  ← for staging/production containers
 */
if (!defined('IS_VITE_DEVELOPMENT')) {
    define('IS_VITE_DEVELOPMENT', true); // ← Toggle manually, or use $_ENV above.
}

/**
 * VITE_DEV_SERVER_URL
 *
 * Base URL of the Vite development server.
 * Must match the `server.port` value in vite.config.js.
 *
 * If you access your local WordPress site at a Docker hostname or IP,
 * update this accordingly. The browser (not PHP) connects to this URL.
 */
if (!defined('VITE_DEV_SERVER_URL')) {
    define('VITE_DEV_SERVER_URL', 'http://localhost:5173');
}

/**
 * VITE_MANIFEST_PATH
 *
 * Absolute filesystem path to Vite's generated manifest.json.
 * Vite 5+ places the manifest inside `dist/.vite/manifest.json`.
 * Vite 4 placed it directly at `dist/manifest.json`.
 *
 * Adjust this path if you have changed the `build.outDir` in vite.config.js.
 */
if (!defined('VITE_MANIFEST_PATH')) {
    define(
        'VITE_MANIFEST_PATH',
        get_template_directory() . '/dist/.vite/manifest.json'
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// SECTION 2: MANIFEST READER (PRODUCTION ONLY)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * get_vite_manifest()
 *
 * Reads and parses the Vite manifest.json file into a PHP array.
 *
 * The manifest maps each entry point to its hashed output files. Example:
 *
 * {
 *   "src/css/app.css": {
 *     "file": "assets/app-css-Bh7kRt3j.css",
 *     "src":  "src/css/app.css",
 *     "isEntry": true
 *   },
 *   "src/js/app.js": {
 *     "file": "assets/app-js-DkL29mPz.js",
 *     "src":  "src/js/app.js",
 *     "isEntry": true,
 *     "css": ["assets/app-js-AbCdEfGh.css"]
 *   }
 * }
 *
 * @return array<string, array<string, mixed>> Parsed manifest data, or empty array on failure.
 */
function get_vite_manifest(): array
{
    static $manifest = null;

    // Lazy-load: only read + parse the file once per request.
    if ($manifest === null) {
        if (!file_exists(VITE_MANIFEST_PATH)) {
            if (WP_DEBUG) {
                trigger_error(
                    sprintf(
                        '[Vite Bridge] manifest.json not found at: %s — Run `npm run build`.',
                        VITE_MANIFEST_PATH
                    ),
                    E_USER_WARNING
                );
            }
            $manifest = [];
        } else {
            $raw = file_get_contents(VITE_MANIFEST_PATH);

            if ($raw === false) {
                $manifest = [];
            } else {
                /** @var array<string, array<string, mixed>>|null $decoded */
                $decoded  = json_decode($raw, true);
                $manifest = is_array($decoded) ? $decoded : [];
            }
        }
    }

    return $manifest;
}

/**
 * get_vite_asset_url()
 *
 * Resolves the public URL of a production asset from the Vite manifest.
 *
 * @param string $entry_key  The entry point key from vite.config.js `rollupOptions.input`
 *                           (e.g., "src/js/app.js" or "src/css/app.css").
 * @return string|null       Full URL to the hashed asset, or null if not found in manifest.
 */
function get_vite_asset_url(string $entry_key): ?string
{
    $manifest = get_vite_manifest();

    if (empty($manifest) || !isset($manifest[$entry_key]['file'])) {
        return null;
    }

    return get_template_directory_uri() . '/dist/' . $manifest[$entry_key]['file'];
}

// ─────────────────────────────────────────────────────────────────────────────
// SECTION 3: SCRIPT TYPE="MODULE" FILTER
// ─────────────────────────────────────────────────────────────────────────────

/**
 * vite_add_module_type_attribute()
 *
 * WordPress's `wp_enqueue_script()` does not natively support `type="module"`.
 * Without this attribute, the browser treats the script as a classic script,
 * which does NOT support ES Module syntax (`import`, `export`, top-level await).
 *
 * This filter hooks into `script_loader_tag` and adds `type="module"` to any
 * `<script>` tag whose handle is registered in the `$module_handles` array.
 *
 * @param string $tag    The full `<script ...></script>` HTML tag string.
 * @param string $handle The registered script handle from `wp_register_script()`.
 * @param string $src    The script source URL (unused here).
 * @return string        Modified `<script>` tag with `type="module"` attribute.
 */
function vite_add_module_type_attribute(string $tag, string $handle, string $src): string
{
    /**
     * Add the handles of any scripts that should be loaded as ES Modules.
     * These must match the `$handle` string passed to `wp_enqueue_script()`.
     */
    $module_handles = [
        'vite-client', // Vite HMR client (dev only)
        'theme-app-js', // Main theme JS entry (dev + production)
    ];

    if (in_array($handle, $module_handles, true)) {
        // Replace generic type="text/javascript" (or absent type) with type="module".
        // The regex also removes the redundant id attribute added by WP for cleanliness.
        $tag = preg_replace(
            '/(<script)(.*?)(><\/script>|>.*?<\/script>)/is',
            '$1 type="module"$2$3',
            $tag
        ) ?? $tag;
    }

    return $tag;
}

add_filter('script_loader_tag', 'vite_add_module_type_attribute', 10, 3);

// ─────────────────────────────────────────────────────────────────────────────
// SECTION 4: ASSET ENQUEUEING
// ─────────────────────────────────────────────────────────────────────────────

/**
 * theme_enqueue_assets()
 *
 * Main asset-loading function hooked to `wp_enqueue_scripts`.
 *
 * Branches into two strategies based on the IS_VITE_DEVELOPMENT constant:
 *
 * ── DEVELOPMENT ──────────────────────────────────────────────────────────────
 *
 * Loads assets from the Vite dev server for instant HMR.
 *
 * The order of operations matters:
 *   1. Enqueue `@vite/client`  — Bootstraps the HMR WebSocket connection.
 *   2. Enqueue `app.css`       — Loaded as a module from the dev server. Vite
 *                                intercepts this and applies CSS via HMR injection.
 *   3. Enqueue `app.js`        — Main JS module. Imports flow from here.
 *
 * All dev scripts use `wp_register_script()` with `in_footer: false` and
 * rely on the `script_loader_tag` filter above to add `type="module"`.
 *
 * ── PRODUCTION ───────────────────────────────────────────────────────────────
 *
 * Reads `dist/.vite/manifest.json`, resolves the hashed filenames, and
 * enqueues CSS with `wp_enqueue_style()` and JS with `wp_enqueue_script()`.
 *
 * @return void
 */
function theme_enqueue_assets(): void
{
    /**
     * Theme Version
     * Used for cache-busting in development. In production, Vite's content
     * hashing in filenames handles cache invalidation natively.
     */
    $theme_version = wp_get_theme()->get('Version') ?: '1.0.0';

    // ── DEVELOPMENT MODE ──────────────────────────────────────────────────────
    if (IS_VITE_DEVELOPMENT) {

        /**
         * STEP 1: Vite HMR Client Script (`@vite/client`)
         *
         * This script must be loaded FIRST and as `type="module"`.
         * It establishes the WebSocket connection to the Vite dev server,
         * listening for file-change events and orchestrating hot updates.
         *
         * Note: We use `wp_register_script` + `wp_enqueue_script` rather than
         * a direct `wp_head` echo so that WordPress dependency tracking and
         * the `script_loader_tag` filter remain functional.
         */
        wp_register_script(
            'vite-client',                                   // Handle
            VITE_DEV_SERVER_URL . '/@vite/client',           // Source URL
            [],                                              // No dependencies
            null,                                            // No version (type="module" handles caching)
            ['in_footer' => false, 'strategy' => 'defer']   // Load order
        );
        wp_enqueue_script('vite-client');

        /**
         * STEP 2: Main CSS Entry (Development)
         *
         * In Vite's dev mode, CSS is imported via a JS module — not as a
         * traditional stylesheet. Vite intercepts the .css URL and serves a
         * JS module that injects styles into the DOM via <style> tags,
         * enabling instant CSS hot replacement without a page reload.
         *
         * We enqueue it as a script (not a stylesheet) for this reason.
         */
        wp_register_script(
            'theme-app-css-dev',                             // Handle
            VITE_DEV_SERVER_URL . '/src/css/app.css',        // Source URL
            ['vite-client'],                                 // Depends on HMR client
            null,
            ['in_footer' => false]
        );
        wp_enqueue_script('theme-app-css-dev');

        // Add theme-app-css-dev to the module handles so it gets type="module".
        add_filter('script_loader_tag', function (string $tag, string $handle) {
            if ($handle === 'theme-app-css-dev') {
                $tag = preg_replace('/(<script)(.*?)>/i', '$1 type="module"$2>', $tag) ?? $tag;
            }
            return $tag;
        }, 10, 2);

        /**
         * STEP 3: Main JavaScript Entry (Development)
         *
         * The primary JS module. The `script_loader_tag` filter (registered in
         * Section 3) will automatically add `type="module"` to this script tag.
         */
        wp_register_script(
            'theme-app-js',                                  // Handle
            VITE_DEV_SERVER_URL . '/src/js/app.js',          // Source URL
            ['vite-client'],                                 // Depends on HMR client
            null,
            ['in_footer' => true]
        );
        wp_enqueue_script('theme-app-js');

        return; // Exit early; production logic below is not needed in dev.
    }

    // ── PRODUCTION MODE ───────────────────────────────────────────────────────

    /**
     * STEP 1: Enqueue Production CSS
     *
     * Resolve the hashed CSS filename from the Vite manifest and register it
     * as a standard WordPress stylesheet.
     *
     * The manifest key is the original entry point path defined in
     * vite.config.js `rollupOptions.input` (e.g., "src/css/app.css").
     */
    $css_url = get_vite_asset_url('src/css/app.css');

    if ($css_url !== null) {
        wp_enqueue_style(
            'theme-app-css',   // Handle
            $css_url,          // Hashed production URL, e.g., /dist/assets/app-css-Bh7k.css
            [],                // No CSS dependencies
            null               // Omit version; filename hash serves as cache-buster
        );
    } elseif (WP_DEBUG) {
        trigger_error(
            '[Vite Bridge] Could not resolve CSS entry "src/css/app.css" from manifest.',
            E_USER_WARNING
        );
    }

    /**
     * STEP 2: Enqueue Production JavaScript
     *
     * Same pattern as CSS. The `script_loader_tag` filter adds `type="module"`.
     */
    $js_url = get_vite_asset_url('src/js/app.js');

    if ($js_url !== null) {
        wp_enqueue_script(
            'theme-app-js',   // Handle (must match entry in $module_handles above)
            $js_url,          // Hashed production URL, e.g., /dist/assets/app-js-DkL2.js
            [],               // No JS dependencies (ES Modules handle their own imports)
            null,             // No version; filename hash handles caching
            ['in_footer' => true]
        );
    } elseif (WP_DEBUG) {
        trigger_error(
            '[Vite Bridge] Could not resolve JS entry "src/js/app.js" from manifest.',
            E_USER_WARNING
        );
    }

    /**
     * STEP 3: Enqueue CSS injected by JS chunks (if any)
     *
     * Vite may extract CSS from JS chunks and list them under a "css" key
     * in the manifest. Iterate and enqueue those as well.
     *
     * Example manifest entry:
     * "src/js/app.js": {
     *   "file": "assets/app-js-DkL29mPz.js",
     *   "css":  ["assets/chunk-styles-AbCd.css"]
     * }
     */
    $manifest = get_vite_manifest();
    $js_entry = $manifest['src/js/app.js'] ?? [];

    if (!empty($js_entry['css']) && is_array($js_entry['css'])) {
        foreach ($js_entry['css'] as $index => $chunk_css_file) {
            wp_enqueue_style(
                'theme-chunk-css-' . $index,
                get_template_directory_uri() . '/dist/' . $chunk_css_file,
                ['theme-app-css'],
                null
            );
        }
    }
}

add_action('wp_enqueue_scripts', 'theme_enqueue_assets');
