# 🖥️ Local Environment Setup Guide

This guide outlines the exact workflow for developing with the **Draft Boilerplate**. 

To maintain a clean, standardized development pipeline across the team, we strictly separate our server infrastructure (managed by Docker) from our custom theme code (managed by Git). **Never install WordPress directly on your local operating system.**

## 📂 The Architecture

Your local workspace must be structured to map a disposable WordPress container to your local theme files. 

```text
your-local-machine/
├── docker-compose.yml          # The disposable server configuration
└── wp-content/                 # Mapped directly to the Docker container
    └── themes/
        └── draft-boilerplate/  # <-- THIS is the Git repository
            ├── .git/
            ├── package.json
            ├── vite.config.js
            └── functions.php

```

### 🛑 Crucial Rules for Interns & Developers

1. **Never commit WordPress core files.** The `draft-boilerplate` folder is the *only* directory tracked by Git.
2. **The Database is disposable.** Do not rely on your local database to store permanent data. If the Docker container is destroyed, the database is wiped, but your theme code remains safe in Git.
3. **Never touch the `dist/` folder manually.** It is generated automatically by Vite.

---

## 🚀 Step-by-Step Onboarding

### Phase 1: Spin Up the Docker Server

Instead of installing XAMPP or separate local servers, we use Docker to guarantee environment parity.

1. Create a root folder for the project on your machine (e.g., `wendelvega-dev`).
2. Place the standard team `docker-compose.yml` file inside this root folder.
3. Open your terminal in this root folder and run:
```bash
docker-compose up -d

```



*Docker will download WordPress and MariaDB, link them, and automatically create the `wp-content` folder on your local machine.*

### Phase 2: Clone the Master Theme

Now that the server is running, you need to pull down the actual codebase.

1. Navigate into the newly created themes directory:
```bash
cd wp-content/themes

```


2. Clone the repository from our Gitea server:
```bash
git clone [https://gitea.yourdomain.com/wendelvega/draft-boilerplate.git](https://gitea.yourdomain.com/wendelvega/draft-boilerplate.git) draft-boilerplate

```


3. Go into the theme folder:
```bash
cd draft-boilerplate

```



### Phase 3: Start the Frontend Pipeline

WordPress is running, and the code is downloaded. Now, initialize the Vite and Tailwind CSS build tools.

1. Install the Node.js dependencies:
```bash
npm install

```


2. Start the Hot Module Replacement (HMR) development server:
```bash
npm run dev

```



**You are now ready to code.** Leave the `npm run dev` terminal open. As you edit `.php` files and add Tailwind classes, Vite will compile the CSS in memory and instantly inject it into your local WordPress site at `http://localhost:8080`.

---

## 🏗️ Preparing for Production

Before pushing your final code to Gitea for deployment, you must compile the optimized assets.

1. Stop the `npm run dev` process (Ctrl+C).
2. Run the build command:
```bash
npm run build

```



*This command minifies the CSS/JS, purges unused Tailwind utility classes, and generates the `manifest.json` file inside the `/dist/` folder, which WordPress will use on the live production server.*

