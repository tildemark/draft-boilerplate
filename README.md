# ⛵ Draft Boilerplate

> A modern, blazing-fast WordPress theme boilerplate powered by Vite and Tailwind CSS. Built for the Wendel Vega development team.

Draft Boilerplate abandons legacy build tools (like Webpack and Gulp) in favor of a lightning-fast, modern frontend pipeline. It bridges the standard WordPress PHP hierarchy directly with Vite, providing instant Hot Module Replacement (HMR) and utility-first styling via Tailwind CSS.

This repository serves as the master template for our corporate web projects.

## 📦 Prerequisites

Before cloning this repository, ensure your local development machine has the following installed:
* **Docker & Docker Compose:** For running the isolated local WordPress and MariaDB containers.
* **Node.js (v18+) & npm:** For managing the Vite and Tailwind CSS build pipeline.
* **Nginx Proxy Manager:** (Highly Recommended) For routing your local Docker container to a clean `.local` domain.

## 🚀 Getting Started (For OJT Interns)

Do **not** install WordPress directly on your host machine. We use Docker to keep our environments identical and clean.

### 1. Set Up the WordPress Environment
1. Create a new project folder on your machine (e.g., `wendelvega-dev`).
2. Set up your `docker-compose.yml` file to spin up standard WordPress and MariaDB images, mapping your local `./wp-content` folder to the container.
3. Start the server:

```bash
   docker-compose up -d

```

### 2. Install the Draft Boilerplate

Navigate into your newly created themes directory and clone this repository from our Gitea server:

```bash
cd wp-content/themes
git clone [https://gitea.yourdomain.com/wendelvega/draft-boilerplate.git](https://gitea.yourdomain.com/wendelvega/draft-boilerplate.git) your-theme-name
cd your-theme-name

```

### 3. Install Node Dependencies

Install the required packages for Vite and Tailwind:

```bash
npm install

```

---

## 🛠️ Development Workflow

We use Vite to compile our CSS and JavaScript. Vite does not write to the hard drive during development; instead, it serves assets from memory, making it incredibly fast.

To start compiling your Tailwind classes and enable Hot Module Replacement:

```bash
npm run dev

```

* **What happens:** Vite starts a local server (usually on port 3000 or 5173). As you add Tailwind classes (e.g., `text-vega-red`) to your PHP files, Vite instantly updates the browser without requiring a manual page refresh.
* **Note:** Ensure your WordPress `functions.php` is configured with `define('IS_VITE_DEVELOPMENT', true);` so WordPress knows to load the assets from the Vite dev server.

---

## 🏗️ Production Build

When the theme design is finished and ready to be deployed to the live server, you must compile the final, optimized assets.

```bash
npm run build

```

* **What happens:** Vite minifies your CSS and JS, purges unused Tailwind classes, and outputs the final files into the `/dist/` directory. It also generates a `manifest.json` file.
* **WordPress Integration:** Change your constant to `define('IS_VITE_DEVELOPMENT', false);`. Our custom PHP bridge will now read the `manifest.json` file and automatically enqueue the hashed production files into WordPress.

---

## 📂 File Structure Overview

```text
draft-boilerplate/
├── src/
│   ├── css/
│   │   └── app.css       # Tailwind entry point
│   └── js/
│       └── app.js        # Main JavaScript entry point
├── inc/
│   └── enqueue.php       # The PHP bridge connecting WP to Vite
├── template-parts/       # Reusable, Tailwind-styled PHP components
├── dist/                 # Generated automatically after running 'npm run build'
├── functions.php         # Core theme logic
├── tailwind.config.js    # Design tokens and brand colors
└── vite.config.js        # Build pipeline configuration

```

## 🎨 Modifying the Design Tokens

To adapt this boilerplate for a new client, **do not** write custom CSS.
Instead, open `tailwind.config.js` and modify the theme extension object to match the client's brand guidelines. The changes will instantly cascade throughout the entire theme and the Gutenberg block editor.

***

