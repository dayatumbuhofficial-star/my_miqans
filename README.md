# My MIQANS (my.miqa.web.id)

Aplikasi internal ERP dan portal peserta/alumni MIQANS berbasis **Laravel 13** dan **Filament v5**.

## Tech Stack
- **Framework:** Laravel 13
- **Multi-Panel UI:** Filament v5 (`MIQA Internal ERP` di `/admin` & `My MIQANS` di `/miqans`)
- **RBAC & Permission:** Spatie Laravel Permission v8.5 & Filament Shield v4.3
- **Frontend / Styling:** Tailwind CSS v4, Alpine.js, Vite
- **Brand Identity:** MIQA Gold (`#D4AF37`) & Dark Navy (`#061E3A`)
- **Database:** MySQL

## Struktur Multi-Panel & RBAC (4 Pilar Organisasi MIQA)

1. **Panel Internal (`/admin` - `MIQA Internal ERP`)**
   - Diakses oleh role internal:
     - **System:** `super_admin`
     - **Pilar Operasional:** `admin_internal`, `finance`, `hrd`, `general_affair`
     - **Pilar Program & Produk:** `mentor`, `ketua_protokoler`, `protokoler`
     - **Pilar Marketing:** `marketing`
   - Dilengkapi `UserResource` (mendukung multi-role per akun) dan `RoleResource` (Filament Shield).

2. **Panel MIQANS (`/miqans` - `My MIQANS`)**
   - Diakses oleh:
     - **Pilar Audience:** `miqans` (Peserta / Murid & Alumni)
     - **Preview/Testing:** `super_admin`
   - Fitur Login (`/miqans/login`) & Registrasi mandiri (`/miqans/register`) aktif dan otomatis memberikan role `miqans` bagi pendaftar baru.

## Akun Testing Lokal

| Akun | Email | Password | Role | Akses Panel |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@miqa.web.id` | `password` | `super_admin` | `/admin` & `/miqans` |
| **Demo Murid/Peserta** | `miqans@miqa.web.id` | `password` | `miqans` | `/miqans` (Ditolak 403 di `/admin`) |

## Local Development Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```
