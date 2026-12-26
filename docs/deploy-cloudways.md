# Putting the site on Cloudways

Names of buttons on Cloudways can change. The steps have been tested on Apache with PHP, but not on Cloudways itself.

## First time

1. On Cloudways, create a **Custom PHP** application with PHP 8.3 or newer.
2. Set the application's web root to `public_html/public`. This matters: the folder above it holds the passwords.
3. Point your domain at the server and turn on the free HTTPS certificate, with redirects from HTTP to HTTPS.
4. On your computer, run `./build-release.sh`. It makes `dist/release.tar.gz`.
5. Upload that file with SFTP to the application folder, next to `public_html`.
6. Connect with SSH, go to the application folder, and run:

   ```sh
   tar -xzf release.tar.gz -C public_html
   cd public_html
   cp .env.example .env
   php artisan key:generate
   nano .env
   ```

7. In `.env`, set:
   - `APP_ENV=production` and `APP_DEBUG=false`
   - `APP_URL` to the full address, such as `https://example.com`
   - the `DB_` lines, from the Access Details page
   - the `OPERATOR_` lines, which appear on the contact page
8. Then run:

   ```sh
   php artisan migrate --force
   php artisan admin:save you@example.com
   php artisan optimize
   ```

   To show the invented sample shops, also run `php artisan db:seed --force`.
9. Add this cron job, which clears old data once a day (use your application's real path):

   ```
   * * * * * php /path/to/public_html/artisan schedule:run
   ```

Keep a private copy of `APP_KEY`. Without it, stored owner requests cannot be read.

## Each update

Back up the database, build and upload the release again, then run:

```sh
tar -xzf release.tar.gz -C public_html
cd public_html
php artisan migrate --force
php artisan optimize
```

`.env` is not in the release, so your settings stay.

## Before you tell people about it

- Remove the samples: `php artisan site:remove-samples`
- Check that `https://example.com/.env` does **not** show a file.
- Fill in every `OPERATOR_` line and read the privacy, prices and contact pages.
- Choose a map provider (see "Map pictures" in [design.md](design.md)).
- Set `SITE_INDEXABLE=true`, run `php artisan optimize`, and add `https://example.com/sitemap.xml` in Google Search Console.
