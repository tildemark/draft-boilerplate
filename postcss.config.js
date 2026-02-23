/**
 * PostCSS Configuration
 *
 * PostCSS plugins run automatically as part of the Vite CSS transform pipeline.
 * Vite detects this file and applies these transformations to all CSS files
 * processed through it (including those imported by JS modules).
 *
 * Plugins (in order of execution):
 *
 * 1. tailwindcss  — Processes @tailwind directives and generates utility classes
 *                   based on your tailwind.config.js content paths.
 *
 * 2. autoprefixer — Reads CSS output and automatically adds vendor prefixes
 *                   (e.g., -webkit-, -moz-) based on your Browserslist config.
 *                   Ensures cross-browser compatibility without manual prefixing.
 *
 * @see https://postcss.org/
 * @see https://tailwindcss.com/docs/using-with-preprocessors
 */
export default {
    plugins: {
        tailwindcss: {},
        autoprefixer: {},
    },
};
