# Installation Guide

## Prerequisites
- PHP 8.1+
- Composer
- Node.js & NPM
- MySQL 5.7+ or MariaDB 10.3+

## Setup Steps

1. **Clone the repository:**
   ```bash
   git clone <repository-url>
   cd academy-lms
   ```

2. **Install Dependencies:**
   ```bash
   composer install
   npm install
   ```

3. **Environment Configuration:**
   Copy the example environment file and update your database and API credentials.
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Storage Link (Crucial):**
   The application requires a symbolic link from `public/storage` to `storage/app/public` to serve uploaded files correctly.
   ```bash
   php artisan storage:link
   ```

5. **Database Setup:**
   Run migrations and seeders (if available).
   ```bash
   php artisan migrate --seed
   ```

6. **Build Frontend Assets:**
   ```bash
   npm run build
   ```

## Post-Installation
- Visit `/install` to complete the initial setup via the web interface.
- Ensure `storage/` and `bootstrap/cache/` directories are writable by the web server.
- Configure `APP_URL` in `.env` to ensure Stripe and other redirects work correctly.
