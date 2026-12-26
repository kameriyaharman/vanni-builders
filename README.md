# Vaani Builders

Website and admin panel for Vaani Builders, Hisar. Node.js 22, Express, EJS and SQLite.

- Website: `/`
- Admin panel: `/admin` (also opens at the root of any `admin.` subdomain)
- All data, meaning the database and uploaded photos, lives in the folder set by `DATA_DIR`

## Run locally

```bash
npm ci
ADMIN_PASSWORD=choose-a-password npm start   # http://localhost:3000
npm test
```

`npm ci` compiles the SQLite driver, so it needs Python 3, `make` and a C++ compiler. The Docker build brings its own.

The first start creates the tables, the sample content from the design and one admin user.
`ADMIN_PASSWORD` is only read when no admin user exists. After that, change it in Admin > Settings.

`.env.example` lists every setting.

## cPanel hosting (PHP version)

`php/` holds the same site in PHP 8.3 for hosting without Node.js. It shares `public/`, `src/icons.json` and the database layout with the Node version, so a change to a page must be made in both `views/` and `php/views/`. `SITE=php npm test` runs the test suite against it.

- Clone this branch into `~/vaani-app` and set the domain's document root to `vaani-app/public`.
- The database and photos live in `~/vaani-data`, outside the website folder. Back this folder up.
- Settings such as `SITE_URL` go into `~/vaani-data/config.php`, which returns an array with the names from `.env.example`.
- `php ~/vaani-app/php/cli/setup-link.php` prints a one-time link for creating the first admin login.
- `php/cli/deploy.sh` runs from cron every 15 minutes, so every push to `bigrock` goes live. It logs to `~/vaani-deploy.log`.

## Railway

The service builds from the `Dockerfile`, needs a volume mounted at `/data` and uses `/healthz` as its health check.
Set `ADMIN_PASSWORD`. Every push to `main` deploys.

## Linux server

With Docker:

```bash
git clone https://github.com/kameriyaharman/vanni-builders.git && cd vanni-builders
docker build -t vaani .
docker run -d --name vaani --restart unless-stopped -p 127.0.0.1:3000:3000 \
  -v /var/lib/vaani:/data -e ADMIN_PASSWORD='choose-a-password' -e SITE_URL=https://vaanibuilders.in vaani
```

nginx in front of it, then run `certbot --nginx` for SSL:

```nginx
server {
  server_name vaanibuilders.in www.vaanibuilders.in admin.vaanibuilders.in;
  client_max_body_size 20m;
  location / {
    proxy_pass http://127.0.0.1:3000;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $remote_addr;
    proxy_set_header X-Forwarded-Proto $scheme;
  }
}
```

### Moving data and backups

Stop the app and copy the whole `DATA_DIR` folder (`vaani.db`, any `vaani.db-wal` and `vaani.db-shm` files, and `uploads/`) to the new server.

## WhatsApp alerts

Without setup, visitors get a button that sends their enquiry to the company's WhatsApp.
For automatic alerts, fill in the `WHATSAPP_*` settings from a Meta WhatsApp Cloud API account.
The approved template must have one body variable, `{{1}}`.
