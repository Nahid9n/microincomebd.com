# MicroIncomeBD setup (Laravel 12)

Needs PHP 8.3+, Composer, Node 20.19+ and MySQL 8.0.16+. Start from a **new, empty folder**: files from
earlier zips have been removed and must not be left over.

```bash
composer create-project laravel/laravel:^12.0 microincomebd
cd microincomebd
composer require spatie/laravel-permission:^8.0
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

Unzip this project over that folder and overwrite. Then:

```bash
rm -f resources/css/app.css resources/views/welcome.blade.php tests/Feature/ExampleTest.php database/database.sqlite
```

(On Windows delete those four files by hand.)

Create the databases `microincomebd` and `marketplace_test`, and set in `.env`:

```dotenv
APP_NAME=MicroIncomeBD
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=microincomebd
DB_USERNAME=root
DB_PASSWORD=
DB_QUEUE_TABLE=queue_jobs
SESSION_DRIVER=database
MAIL_MAILER=log
ADMIN_EMAIL=admin@microincomebd.com
ADMIN_PASSWORD=choose-a-long-password
```

```bash
npm install && npm run build
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

`migrate:fresh` erases the database. Never run it on a live site.

Log in as the admin with `ADMIN_EMAIL`. With `APP_ENV=local` you also get `client@example.test` and
`worker@example.test`, password `password`. Verification and reset links are written to
`storage/logs/laravel.log`.

## Notes

- If migration `000008` fails with error 1419, set `log_bin_trust_function_creators = 1` in MySQL.
- In production do not give the app's database user `DROP` (which covers `TRUNCATE`).
