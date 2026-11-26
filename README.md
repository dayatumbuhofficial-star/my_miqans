# My MIQANS (my.miqa.web.id)

Aplikasi internal dan manajemen MIQANS berbasis Laravel 13 dan Filament v5.

## Tech Stack
- **Framework:** Laravel 13
- **Admin Panel:** Filament v5
- **Frontend / Styling:** Tailwind CSS, Alpine.js, Vite
- **Database:** MySQL
- **PHP Version:** >= 8.2 (Tested on PHP 8.5)

## Local Development Setup

1. **Clone repository:**
   ```bash
   git clone https://github.com/dayatumbuhofficial-star/my_miqans.git
   cd my_miqans
   ```

2. **Install PHP and Node dependencies:**
   ```bash
   composer install
   npm install
   ```

3. **Environment setup:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Database setup:**
   Pastikan MySQL sudah berjalan, buat database `my_miqans`:
   ```bash
   php artisan migrate --seed
   ```

5. **Build Frontend Assets:**
   ```bash
   npm run build
   # atau untuk mode development:
   # npm run dev
   ```

6. **Jalankan Aplikasi:**
   ```bash
   php artisan serve
   ```
   Akses aplikasi di:
   - Web: [http://127.0.0.1:8000](http://127.0.0.1:8000)
   - Filament Admin Panel: [http://127.0.0.1:8000/admin](http://127.0.0.1:8000/admin)

## Akun Super Admin Testing
- **Email:** `admin@miqa.web.id`
- **Password:** `password`
