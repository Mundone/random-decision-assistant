# OCI Deployment Instructions (Production Docker)

This is the **current, working deployment flow** for the Random Decision Assistant on OCI.
It matches the real Dockerfile, entrypoint, and runtime behavior.

---

## 1) Local Build (Windows)
Run these from `backend/`:

```bash
docker build --platform=linux/amd64 -t rda:latest .
docker save rda:latest -o rda.tar
```

Notes:
- `--platform=linux/amd64` avoids `exec format error` when deploying to OCI (amd64 CPUs).
- On an amd64 Windows PC you can omit it, but keeping it is safe.

---

## 2) Upload to OCI (FileZilla)
Upload the tar file to the OCI VM:
- **Local file**: `rda.tar`
- **Remote path**: `/home/opc/app/rda.tar`

---

## 3) Create `.env` on OCI
SSH into OCI:

```bash
ssh oci
```

Create the app folder and `.env` file:

```bash
mkdir -p /home/opc/app
cd /home/opc/app
nano .env
```

Recommended `.env` contents:
```
APP_NAME="Random Decision Assistant"
APP_ENV=production
APP_KEY=base64:PASTE_YOUR_KEY_HERE
APP_DEBUG=false
APP_URL=http://130.162.40.172

LOG_CHANNEL=stderr

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/database/database.sqlite

GROQ_API_KEY=YOUR_GROQ_KEY
GROQ_MODEL=llama-3.3-70b-versatile
GROQ_TIMEOUT_MS=6000
GROQ_MAX_INPUT_CHARS=20000

MAX_REROLL=2
SWAGGER_ENABLED=false
```

Generate `APP_KEY` (run locally):
```bash
docker run --rm -v ${PWD}:/app -w /app laravelsail/php83-composer:latest php artisan key:generate --show
```

---

## 4) Load Image on OCI
```bash
cd /home/opc/app
docker load -i rda.tar
```

---

## 5) Run Container
This is the **final working command**:

```bash
docker run -d \
  --name rda \
  --env-file /home/opc/app/.env \
  -e MIGRATE_ON_START=true \
  -v rda-db:/var/www/html/database \
  -p 80:80 \
  --restart unless-stopped \
  rda:latest
```

What this does:
- Uses `.env` for config.
- Creates or opens SQLite at `/var/www/html/database/database.sqlite`.
- Runs migrations at boot when `MIGRATE_ON_START=true`.
- Serves on **port 80**.

---

## 6) Firewall / Security List
OCI Security List (Ingress):
- Allow TCP **port 80** from `0.0.0.0/0`.
- Do **not** open 8000 or other ports.

If firewalld is enabled on the VM:
```bash
sudo firewall-cmd --permanent --add-service=http
sudo firewall-cmd --reload
```

---

## 7) Verification
```bash
docker ps
docker logs rda --tail 100
curl http://127.0.0.1/health
curl http://130.162.40.172/health
curl http://130.162.40.172/
```

---

## 8) Troubleshooting

**exec format error**
- The image was built for the wrong CPU architecture.
- Fix by building with:
  ```bash
  docker build --platform=linux/amd64 -t rda:latest .
  ```

**.env not found**
- You forgot to create `/home/opc/app/.env`.

**BOM or CRLF errors (e.g., `/bin/sh^M`)**
- The Dockerfile strips BOM and CRLF from `entrypoint.sh`, `supervisord.conf`, and `nginx.conf`.
- If you edit these files manually in Windows, rebuild the image to re-apply the fix.

**Port blocked**
- Check OCI security list and any local firewall rules.

**SQLite not writable**
- Ensure the volume is mounted and the container owns `/var/www/html/database`.

**/docs is exposed**
- Set `SWAGGER_ENABLED=false` in `.env`.

---

## 9) Rebuild & Redeploy
If you change the code:

```bash
# local
docker build --platform=linux/amd64 -t rda:latest .
docker save rda:latest -o rda.tar

# upload rda.tar again

# on OCI
docker stop rda
docker rm rda
docker load -i rda.tar

docker run -d \
  --name rda \
  --env-file /home/opc/app/.env \
  -e MIGRATE_ON_START=true \
  -v rda-db:/var/www/html/database \
  -p 80:80 \
  --restart unless-stopped \
  rda:latest
```
