# Deployment and CI/CD

The storefront runs on Render with PHP 8.5 and Apache in Docker. It uses a hosted MySQL-compatible database. The Blueprint targets the free Render web plan and TiDB Cloud Starter on port 4000. Card payment stays disabled until PayHere sandbox settings are configured on the test deployment.

GitHub Actions lints PHP and JavaScript, runs the helper tests, builds the Docker image, and imports the sample schema into a temporary MySQL instance. The smoke test checks database readiness, shop search, a catalogue photo, and protection of internal files.

A passing main branch run asks Render to deploy that exact commit. The job succeeds once the live health endpoint reports the same commit and a ready database.

## One-time setup

1. Create the hosted database named `velvet_vogue_studio`. For TiDB, use its public TLS endpoint and a provider-supported database account. Choose a limited account for the Render service. Use an account with schema creation and seed permissions for the one-time GitHub database workflow.
2. In the GitHub repository's `production` environment, set the database secrets listed below. Run **Database setup (manual)** from `main`. It creates the tables and seeds the catalogue in the existing database. To create an administrator, enable `create_admin` and provide the public-facing admin email input and the `ADMIN_PASSWORD` secret. Keep this workflow for initial provisioning. Apply later schema changes through reviewed migrations.
3. In Render, create or sync a Blueprint from this repository and `main`. Enter the runtime database account in the prompted environment settings. For a different provider, update the database name and port to match that provider and keep TLS enabled for a public endpoint. For an existing Blueprint, turn off Blueprint Auto Sync before releasing this configuration and sync it after CI passes. A Blueprint sync can itself trigger a deploy. For a service created outside a Blueprint, set the runtime to Docker, the branch to `main`, and Auto-Deploy to Off. Set the health check path to `/healthz.php` once the service serves that endpoint.
4. Copy the service's Deploy Hook from Render settings. Set it as the `RENDER_DEPLOY_HOOK_URL` secret in GitHub's `production` environment. The workflow uses `https://velvet-vogue-studio.onrender.com` by default. If you use a different service or domain, set `SITE_URL` to its HTTPS origin.
5. Run **CI/CD** manually on `main` to verify the setup. Check the test and rollout results in GitHub Actions and confirm the corresponding commit in Render's Deploys view.

| Kind | Name | Purpose |
| --- | --- | --- |
| Secret | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Hosted database access for the manual schema workflow |
| Secret | `ADMIN_PASSWORD` | Required only when the database workflow creates an administrator |
| Secret | `RENDER_DEPLOY_HOOK_URL` | Triggers deployment of the tested commit |
| Variable | `SITE_URL` | Optional override of the live HTTPS origin |

## Enable PayHere sandbox card payments

Use a staging service with a separate test database. In the PayHere Sandbox portal, register the staging hostname and wait for its integration approval. In the Render staging service's **Environment** settings, add:

| Variable | Value |
| --- | --- |
| `VV_STUDIO_PAYMENT_MODE` | `sandbox` |
| `VV_STUDIO_MERCHANT_ID` | Merchant ID from the PayHere Sandbox portal |
| `VV_STUDIO_MERCHANT_SECRET` | Merchant secret for the approved hostname |
| `VV_STUDIO_PUBLIC_URL` | The full HTTPS base URL of the staging application |

Deploy the current application with those variables. Open checkout on the approved hostname, submit a card order, and use a PayHere test card on the hosted page. Verify that the order shows the payment result after PayHere reaches `payhere-notify.php`. Payment settings are managed on the staging service so a Blueprint sync preserves the service's choice.

## Runtime verification

- `/healthz.php` returns HTTP 200 and a JSON object with `status: ok` and the Render commit SHA. It returns HTTP 503 if it cannot query the catalogue schema. The local XAMPP environment reports a null revision.
- Keep the Render webhook secret in GitHub Actions secrets. Database and gateway credentials belong in their respective environment settings.
- Set `VV_STUDIO_SUPPORT_ADDRESS`, `VV_STUDIO_SUPPORT_PHONE`, `VV_STUDIO_SUPPORT_EMAIL`, and `VV_STUDIO_SUPPORT_WHATSAPP` on Render to publish the confirmed business contact details.
- The free Render instance can sleep and its filesystem is ephemeral. Bundled catalogue images ship with each build. Uploaded product photos and file-backed PHP sessions can be lost when the instance restarts or redeploys.
- For a rollback, use the service's deploy history and recheck the health endpoint. Roll back database changes separately if the release includes a migration.
