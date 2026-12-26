# Menu Finder

Search for an item, such as shawarma, and see on a map which shops in Beirut sell it, at what price, and when that price was checked. English and Arabic.

"Menu Finder" is a working name. Change it with `APP_NAME`.

- `backend/`: PHP (Laravel 13) and MySQL. The API, the admin login, and pages that search engines can read.
- `frontend/`: Angular 22.
- [How it is built and why](docs/design.md)
- [How to put it on Cloudways](docs/deploy-cloudways.md)

## Run it on your computer

You need PHP 8.3 or newer with the `intl` and `pdo_mysql` extensions, Composer, Node 24, and MySQL 8 or MariaDB 10.6 or newer.

Create an empty database called `menu`. Then:

```sh
cd backend
composer install
cp .env.example .env          # then fill in the DB_ lines
php artisan key:generate
php artisan migrate --seed    # --seed adds the invented sample shops
php artisan admin:save you@example.com
php artisan serve
```

In a second terminal:

```sh
cd frontend
npm install
npm start
```

Open http://localhost:4200. The admin page is at http://localhost:4200/admin.

`npm start` does not show the text that PHP adds for search engines. To see that, run `npm run build` in `frontend`, set `APP_URL=http://localhost:8000` in `backend/.env`, and open http://localhost:8000.

## Tests

The backend tests use a second empty database, `menu_test`, with the same user.

```sh
cd backend && php artisan test
cd frontend && npm test -- --watch=false
```
