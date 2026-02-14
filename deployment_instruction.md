# Deployment Instructions (OCI)

These steps deploy the Laravel app on an OCI VM with Docker installed. The commands assume you deploy under `/var/oled/rda` to use the larger volume mounted at `/var/oled`.

**1) Copy the app to OCI**
1. SSH into the server.
2. Create a target directory:
```
mkdir -p /var/oled/rda
```
3. Copy the code to `/var/oled/rda` (use `git clone` or `scp` from your workstation).

**2) Configure environment**
1. Create `.env`:
```
cp /var/oled/rda/.env.example /var/oled/rda/.env
```
2. Edit `.env` and set at least:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=http://YOUR_PUBLIC_IP_OR_DOMAIN`
- `GROQ_API_KEY=...`
- `SWAGGER_ENABLED=true` (or false if you do not want docs)

**3) Prepare SQLite**
```
mkdir -p /var/oled/rda/database
touch /var/oled/rda/database/database.sqlite
```

**4) Install dependencies and migrate**
```
docker run --rm -v /var/oled/rda:/app -w /app laravelsail/php83-composer:latest composer install --no-dev --optimize-autoloader
```
```
docker run --rm -v /var/oled/rda:/app -w /app laravelsail/php83-composer:latest php artisan key:generate
```
```
docker run --rm -v /var/oled/rda:/app -w /app laravelsail/php83-composer:latest php artisan migrate --force
```

**5) Run the app**
Use port 80 if available; otherwise use 8080.
```
docker run -d --name rda --restart unless-stopped -p 80:8000 -v /var/oled/rda:/app -w /app laravelsail/php83-composer:latest php artisan serve --host=0.0.0.0 --port=8000
```
If port 80 is unavailable:
```
docker run -d --name rda --restart unless-stopped -p 8080:8000 -v /var/oled/rda:/app -w /app laravelsail/php83-composer:latest php artisan serve --host=0.0.0.0 --port=8000
```

**6) Open OCI firewall**
Ensure the OCI security list allows inbound traffic on the port you used (80 or 8080).

**7) Verify**
- App: `http://YOUR_PUBLIC_IP_OR_DOMAIN/`
- Health: `http://YOUR_PUBLIC_IP_OR_DOMAIN/health`
- Swagger: `http://YOUR_PUBLIC_IP_OR_DOMAIN/docs` (only if `SWAGGER_ENABLED=true`)

**Updates**
1. Pull new code into `/var/oled/rda`.
2. Re-run composer install (if dependencies changed).
3. Run migrations.
4. Restart container:
```
docker restart rda
```
