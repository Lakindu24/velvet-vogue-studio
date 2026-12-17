# Deployment and CI/CD

GitHub Pages cannot run PHP/MySQL, so the app is hosted on **Render** (Docker, PHP 8.2 + Apache) with an external **MySQL-compatible database** (e.g. TiDB Cloud Serverless free tier). GitHub Actions tests every push and deploys `main`.

```
git push ─► GitHub Actions: lint + tests + Docker build + smoke test ─► Render deploy hook ─► live site
```

## One-time setup

### 1. Database (TiDB Cloud Serverless, free)
1. Create a cluster at https://tidbcloud.com and a database named `velvet_vogue_studio`.
2. Note the host, port (4000), user and password (Connect → generate password).

### 2. Render web service
1. Render dashboard → **New → Blueprint** → select this repository (it reads `render.yaml`).
2. Fill in the prompted env vars: `VV_STUDIO_DB_HOST`, `VV_STUDIO_DB_USER`, `VV_STUDIO_DB_PASSWORD`.
3. In the service → **Settings → Deploy Hook**, copy the URL.

### 3. GitHub secrets and variables
Repository → Settings → Secrets and variables → Actions:

| Type | Name | Value |
|---|---|---|
| Secret | `RENDER_DEPLOY_HOOK_URL` | Render deploy hook URL |
| Secret | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Same database values as Render |
| Secret | `ADMIN_PASSWORD` | Password for the admin account |
| Variable | `SITE_URL` | `https://<your-service>.onrender.com` (no trailing slash) |

### 4. Initialise the database
Actions → **Database setup (manual)** → Run workflow. It imports `database/schema.sql` and creates the admin account.

## Notes
- Render's free tier sleeps after inactivity (first request is slow) and its disk is ephemeral: product photos uploaded through the admin are lost on redeploy. Use the bundled catalogue images for review, or move uploads to object storage for production.
- Optional env vars: `VV_STUDIO_SUPPORT_ADDRESS`, `VV_STUDIO_SUPPORT_EMAIL`, `VV_STUDIO_SUPPORT_PHONE`, `VV_STUDIO_SUPPORT_WHATSAPP`.
- Payment stays in `demo` mode (no real card processing).
