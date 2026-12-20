# Deploying Modern School (smart_school_lite) on Render

This project is configured for **Docker-based hosting on Render** (`php:8.3-apache` + `pdo_mysql`).

## What was updated for Render
- **Docker & Render Blueprint**: Added `Dockerfile`, `docker/start.sh`, `docker/apache.conf`, `docker/php.ini`, `.dockerignore`, `.htaccess`, `render.yaml`, and `health.php`.
- **Dynamic Port Binding**: Apache automatically binds to `0.0.0.0:$PORT` (Render default: `10000`).
- **Environment-based Config**: `config/config.php` now reads all database, mail, timezone, and session settings from environment variables (supports both `DATABASE_URL` and `DB_*`, plus MySQL SSL/TLS).
- **Removed Hardcoded Secrets**: Removed the hardcoded Gmail address and App Password from `config/config.php`. **Please revoke/rotate that Gmail App Password in your Google Account settings.**
- **Proxy-aware HTTPS Sessions & Hardening**: Enabled `HttpOnly`, `SameSite=Lax`, `Secure` cookies behind Render's `X-Forwarded-Proto: https` proxy, disabled `display_errors` in production, routed logs to `/dev/stderr`, and blocked HTTP access to `config/`, `includes/`, `vendor/`, `database/`, and dotfiles.
- **Render Free-Tier Email Support**: Render **blocks outbound SMTP ports 25, 465, and 587 on Free web services**. `send_registration_otp()` now supports **Resend** and **Brevo** HTTPS APIs (port 443) automatically in addition to **PHPMailer SMTP** (for paid Render instances or local dev).
- **Database Schema & Init Script**: Added the missing `database/smart_school.sql` and CLI-only `database/init.php` (no more DDL queries on every HTTP request).
- **Bug Fixes**:
  - Completed the truncated JavaScript and missing footer include in `teacher_register.php`.
  - Fixed `subjects.php` redirecting after sending HTML headers.
  - Properly cleared session cookies in `logout.php`.
  - Wrapped `attendance.php` saves in a transaction with status validation and HTML escaping.
  - Added login buttons (`Student login` / `Teacher login`) on `index.php`.

---

## Step 1: Set up a MySQL Database
Render only provides managed PostgreSQL natively, so connect an external managed MySQL database (e.g., **Aiven for MySQL**, **TiDB Cloud Serverless**, **Railway MySQL**, or **Clever Cloud**).

1. Create a MySQL database named `smart_school` (or note the database name your provider creates).
2. Copy either:
   - The connection URI (`DATABASE_URL=mysql://user:pass@host:port/dbname?ssl-mode=REQUIRED`), **or**
   - Individual values: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
3. Import `database/smart_school.sql` into your database **OR** set `AUTO_INIT_DB=true` on your first Render deploy so `database/init.php` runs automatically. (Turn `AUTO_INIT_DB` back to `false` after the first successful boot if you prefer faster startups.)
   - If your provider gives a CA certificate file (e.g., Aiven `ca.pem`), upload it in Render under **Environment → Secret Files** as `ca.pem` and set `DB_SSL_CA=/etc/secrets/ca.pem`.

## Step 2: Configure Email for Registration OTPs
- **On Render Free tier** (SMTP ports blocked): create a free account on **Brevo** or **Resend**, verify a sender email/domain, and set:
  - Brevo: `BREVO_API_KEY=<your-key>` and `SMTP_FROM_EMAIL=<verified-sender>`
  - Resend: `RESEND_API_KEY=<your-key>` and `SMTP_FROM_EMAIL=<verified-sender>`
- **On Render Paid tier** (ports 465/587 open): set `SMTP_HOST`, `SMTP_PORT=587`, `SMTP_ENCRYPTION=tls`, `SMTP_USER`, `SMTP_PASS`, and `SMTP_FROM_EMAIL`.

## Step 3: Deploy on Render
1. Push this folder to a GitHub/GitLab repository (`.env` is gitignored).
2. In the Render Dashboard, choose **New + → Blueprint** (uses `render.yaml`) **or** **New + → Web Service** (select **Docker** runtime and Health Check Path `/health.php`).
3. Fill in the required environment variables (see `.env.example`).
4. Optional first-boot admin account: set `AUTO_INIT_DB=true`, `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` (8+ characters) for your initial deploy, then remove `ADMIN_PASSWORD` after verifying login.
5. Deploy! Check `https://<your-app>.onrender.com/health.php` — you should see `{"status":"ok","db":"connected"}`.

## Notes
- **Existing Demo Accounts**: `OTP_DEMO` defaults to `false` in production. For passwordless accounts (empty password column), login OTPs are emailed if SMTP/API mail is configured. Only set `OTP_DEMO=true` if you intentionally want OTP codes shown on screen for testing.
- **Sessions on Free Tier**: PHP file sessions are stored in `/tmp/php_sessions` on the container filesystem, which resets when Render restarts/redeploys the service.
