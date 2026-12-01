# Free Staging Deployment Guide — Render + Aiven MySQL + GitHub Actions

This guide walks through deploying **PriceScout** live for free with automatic TLS, managed MySQL 8.0, and daily automated 12-store scraping.

---

## 1. Create a Free MySQL 8.0 Database on Aiven

1. Sign up or log in at [Aiven Console](https://console.aiven.io/) (free tier requires no credit card for MySQL trial/free plans or use any managed MySQL 8.0 provider).
2. Click **Create service** → choose **MySQL** (`MySQL 8.x`) on the **Free** tier in your nearest region (e.g. `ap-south` / `eu-west`).
3. Once the service status becomes **Running**, copy these connection details from the **Overview** tab:
   - `Host` (`DB_HOST`)
   - `Port` (`DB_PORT`)
   - `Database name` (defaultdb or create `pricescout` → `DB_DATABASE`)
   - `User` (`DB_USERNAME`)
   - `Password` (`DB_PASSWORD`)
   - Download or copy the **CA Certificate** PEM contents (`-----BEGIN CERTIFICATE-----...`) for `MYSQL_SSL_CA_CERT` (optional but recommended for strict TLS).

### Optional: Seed Existing Local Catalog Snapshot Immediately
Instead of waiting for a live scrape on the first deploy, you can export your local Docker MySQL catalog (`7,402` listings / `5,599+` products) and load it into Aiven right away:

```bash
# Export local catalog from Docker MySQL
docker exec pricescout-mysql mysqldump -upricescout -psecret --single-transaction --no-tablespaces pricescout > /tmp/pricescout_dump.sql

# Import into Aiven MySQL (replace placeholders with your Aiven credentials)
mysql -h <DB_HOST> -P <DB_PORT> -u <DB_USERNAME> -p'<DB_PASSWORD>' --ssl-mode=REQUIRED <DB_DATABASE> < /tmp/pricescout_dump.sql
```

> If you skip importing, the container automatically runs migrations + `StoreSeeder` on boot, and GitHub Actions (Step 3) populates all 12 stores cleanly on demand.

---

## 2. Deploy the Web Service on Render (Using `render.yaml`)

1. Log in at [Render Dashboard](https://dashboard.render.com/) using your GitHub account.
2. Click **New +** → **Blueprint** and select the **`salllman84/PriceScout`** GitHub repository (`master` branch).
3. Render automatically reads [`render.yaml`](../render.yaml), configures `docker/production/Dockerfile`, sets `/up` as the health check, and generates `APP_KEY`.
4. Fill in the prompted environment variables (`sync: false` fields):
   - `APP_URL`: your Render service URL once assigned (e.g. `https://pricescout.onrender.com` — update and redeploy once created if unknown initially)
   - `DB_HOST`: Aiven MySQL host
   - `DB_PORT`: Aiven MySQL port
   - `DB_DATABASE`: Aiven database name
   - `DB_USERNAME`: Aiven username
   - `DB_PASSWORD`: Aiven password
   - `MYSQL_SSL_CA_CERT`: *(optional)* full PEM certificate text from Aiven Console
5. Click **Apply** and wait ~3–4 minutes for Docker build + `migrate --force` + `StoreSeeder` to finish.
6. Verify your live deployment:
   - `https://<your-app>.onrender.com/up` → HTTP 200
   - `https://<your-app>.onrender.com/` → Multi-department homepage with 12 store logos
   - `https://<your-app>.onrender.com/sitemap.xml` → Dynamic XML sitemap index

---

## 3. Enable Daily Automated Scrapes via GitHub Actions

[`daily-scrape.yml`](../.github/workflows/daily-scrape.yml) runs `php artisan pricescout:scrape` daily at **03:00 AM PKT (`0 22 * * *` UTC)** and clears homepage/navigation caches afterward.

1. Open your GitHub repository → **Settings → Secrets and variables → Actions → New repository secret**.
2. Add these secrets:
   - `APP_KEY` — copy the exact `base64:...` value generated in Render Environment settings
   - `DB_HOST`
   - `DB_PORT`
   - `DB_DATABASE`
   - `DB_USERNAME`
   - `DB_PASSWORD`
   - `MYSQL_SSL_CA_CERT` *(optional, same Aiven CA PEM used on Render)*
3. Open the **Actions** tab → select **Daily Store Scrape** → click **Run workflow** to trigger an immediate scrape and inspect per-store counts + `pricescout:stats` output in the workflow logs.
