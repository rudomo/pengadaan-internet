# Deploying to WHM/cPanel

Do everything as the **cPanel account user**, never as `root`, so file ownership stays right.

## Server settings
- PHP 8.3 or 8.4 for the domain (MultiPHP Manager), with `intl`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip`.
- PHP limits: `upload_max_filesize = 12M`, `post_max_size = 14M`.
- Domain document root: the project's `public/` folder. Never the project folder itself (it holds `.env`).
- HTTPS certificate on the domain.
- A MySQL database and user.

## Build (on your computer)
    npm ci
    npm run build
Copy `public/build/` to the server after the code. It is not in Git.

## First install
    composer install --no-dev --optimize-autoloader
    cp .env.example .env        # then edit, see below
    php artisan key:generate
    php artisan migrate --force --seed
    php artisan storage:link
    php artisan optimize

## `.env` on the server
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://<your domain>      # sign-in links are built from this
    APP_TIMEZONE=Asia/Jakarta
    SESSION_SECURE_COOKIE=true
    QUEUE_CONNECTION=database
    DB_DATABASE= DB_USERNAME= DB_PASSWORD=
    MAIL_MAILER=smtp
    MAIL_HOST= MAIL_PORT= MAIL_USERNAME= MAIL_PASSWORD=
    MAIL_SCHEME=                       # smtps for port 465, empty for 587 (STARTTLS)
    MAIL_FROM_ADDRESS= MAIL_FROM_NAME="Kominfo Ponorogo"
    KEYCLOAK_BASE_URL=                 # e.g. https://sso.example.go.id (older Keycloak: add /auth)
    KEYCLOAK_REALM= KEYCLOAK_CLIENT_ID= KEYCLOAK_CLIENT_SECRET=
    KEYCLOAK_ADMIN_ROLE=procurement-admin
    KEYCLOAK_ROLE_CLIENT=              # empty for a realm role

Put each setting on its own line. Keep a copy of `APP_KEY` with your secrets.

## Keycloak client
- Confidential client, standard flow.
- Valid redirect URI: `https://<your domain>/admin/sso/callback`
- Valid post logout redirect URI: `https://<your domain>` and `https://<your domain>/`
- Create the role and give it only to administrators.

## Cron (cPanel > Cron Jobs)
    * * * * * cd /home/<user>/<project> && /usr/local/bin/ea-php83 artisan schedule:run >> /dev/null 2>&1
Without it no email is sent.

## Updating
    php artisan down
    git pull && composer install --no-dev --optimize-autoloader
    php artisan migrate --force && php artisan optimize
    php artisan up
Copy the new `public/build/` too.

## Backups
The MySQL database and `storage/app/` (submitted and official PDFs).

## Check after installing
1. Open `/`, `/paket`, `/jadwal`.
2. Request a sign-in link with your own address and confirm the email arrives.
3. Open `/admin` and sign in through Keycloak; an account without the role must be refused.
4. Upload a PDF of about 9 MB as a participant and download it in the admin.
