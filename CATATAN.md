# Patch: login, subdomain super admin, register + trial 30 hari

## .env
APP_DOMAIN=kasirku.id
SUPERADMIN_DOMAIN=admin.kasirku.id
(lokal: APP_DOMAIN=localhost, SUPERADMIN_DOMAIN=admin.localhost; kosongkan keduanya = mode satu host)
SESSION_DOMAIN dibiarkan kosong/null (sesi super admin terpisah per host).

## Langkah
1. Salin file ke project (timpa yang sama).
2. php artisan migrate   (menambah tenants.trial_ends_at)
3. php artisan config:clear && php artisan route:clear
4. DNS + server_name nginx/apache untuk subdomain admin diarahkan ke folder public yang sama.

## File
Diganti: routes/web.php, config/kasir.php (+3 key), resources/views/auth/login.blade.php, portal.blade.php, lupa.blade.php
Baru: RegisterController, migration trial, layouts/auth, auth/_form, auth/register, public/assets/kasir/auth.css & auth.js
Catatan: folder resources/ tidak ikut di-upload; jika view Anda sudah diedit, gabungkan manual.
