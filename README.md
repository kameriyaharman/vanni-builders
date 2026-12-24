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
