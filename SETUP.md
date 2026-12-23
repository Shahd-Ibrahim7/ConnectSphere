# ConnectSphere: local setup (XAMPP)
Needs PHP 8.3+, Composer, Node.js, and MySQL/MariaDB from XAMPP.

1. `composer install` and `npm install`
2. Copy `.env.example` to `.env`; set DB_DATABASE=connectsphere, DB_USERNAME, DB_PASSWORD, MAIL_MAILER=log, APP_URL=http://127.0.0.1:8000
3. `php artisan key:generate`
4. Create an empty `connectsphere` database, then EITHER import `database/sql/connectsphere.sql` (phpMyAdmin) OR run `php artisan migrate --seed`
5. `php artisan storage:link`
6. `npm run build`, then `php artisan serve` or composer run dev

Existing database: back it up and run only `php artisan migrate`.
Tests need an empty `connectsphere_test` database: `php artisan test`.
Demo accounts are in `database/seeders/UserSeeder.php`; the factory password is Password@123.
Emails are written to `storage/logs/laravel.log`.