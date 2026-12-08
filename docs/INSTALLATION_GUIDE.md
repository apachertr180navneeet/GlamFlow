# GlamFlow — Installation Guide

## Prerequisites
- **PHP**: `8.1+` (Verified on `8.3.33`)
- **Database**: MySQL `8.0+`
- **Composer**: `2.x`
- **Node.js & NPM**: `18+` (for Vite asset compilation if needed)

## Setup Steps
1. Clone the repository and enter the project directory.
2. Install PHP dependencies:
   ```bash
   composer install
   ```
3. Copy `.env.example` to `.env` and configure `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Run database migrations:
   ```bash
   php artisan migrate
   ```
5. Seed initial roles, permissions, and demo data:
   ```bash
   php artisan db:seed
   ```
6. Link storage and start server:
   ```bash
   php artisan storage:link
   php artisan serve
   ```
