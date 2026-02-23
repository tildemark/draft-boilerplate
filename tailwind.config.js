/** @type {import('tailwindcss').Config} */

/**
 * Tailwind CSS Configuration
 *
 * This file configures Tailwind's JIT (Just-In-Time) compiler by telling it
 * exactly where to look for class names. Only the classes found in these files
 * will be included in the final production CSS bundle, keeping it minimal.
 *
 * @see https://tailwindcss.com/docs/configuration
 */
export default {
  /**
   * Content Paths (Purge / JIT Source Files)
   *
   * Tailwind scans these file globs to generate only the CSS classes that
   * are actually used in your theme. Ensures zero unused CSS in production.
   *
   * Paths covered:
   * - Theme root:          *.php (index.php, page.php, etc.)
   * - /inc/:               *.php (helper functions, hooks, classes)
   * - /template-parts/:   *.php (reusable partial templates)
   * - /src/js/:            *.{js,ts} (any class names built dynamically in JS)
   */
  content: [
    "./*.php",
    "./inc/**/*.php",
    "./template-parts/**/*.php",
    "./src/js/**/*.{js,ts}",
  ],

  /**
   * Theme Customization
   *
   * Extend Tailwind's default design system here. Add custom colors,
   * fonts, spacing, breakpoints, etc. that match your corporate brand.
   *
   * Using `extend` merges your values with Tailwind defaults rather
   * than replacing them entirely.
   */
  theme: {
    extend: {
      /**
       * Custom Colors
       * Define your corporate brand palette here.
       * Usage in PHP/HTML: class="bg-brand-primary text-brand-secondary"
       */
      colors: {
        brand: {
          primary:   "#1a56db",
          secondary: "#7e3af2",
          accent:    "#ff5a1f",
          neutral:   "#374151",
          light:     "#f9fafb",
        },
      },

      /**
       * Custom Fonts
       * Register font family names here. Load the actual fonts via
       * @font-face rules or Google Fonts in src/css/app.css.
       * Usage: class="font-heading font-body"
       */
      fontFamily: {
        heading: ["Inter", "sans-serif"],
        body:    ["Manrope", "system-ui", "sans-serif"],
      },

      /**
       * Custom Screen Breakpoints
       * Extend or override Tailwind's default responsive breakpoints.
       */
      screens: {
        "3xl": "1920px",
      },
    },
  },

  /**
   * Plugins
   * Add official Tailwind plugins or custom ones here.
   *
   * Recommended for WordPress projects:
   * - @tailwindcss/typography  -> for styling wp-content prose blocks
   * - @tailwindcss/forms       -> for consistent form element styling
   * - @tailwindcss/aspect-ratio
   *
   * Install: npm install -D @tailwindcss/typography @tailwindcss/forms
   */
  plugins: [
    // require("@tailwindcss/typography"),
    // require("@tailwindcss/forms"),
  ],
};
