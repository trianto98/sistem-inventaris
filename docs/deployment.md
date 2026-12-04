# Docker deployment

Use Docker Engine and Compose v2. This stack binds HTTP to loopback only. Do not expose HTTP login publicly. For remote demo use SSH local forwarding; for public deployment configure a trusted HTTPS reverse proxy, Laravel trusted proxies, APP_URL=https://... and SESSION_SECURE_COOKIE=true before allowing access.

Initialize a separate .env.docker from the example using the installer-generated setup instructions. Never commit secrets or regenerate APP_KEY on an existing deployment. PostgreSQL initialization credentials only apply to a new volume. The database and private uploads are separate from the WSL application.

Use `docker compose --env-file .env.docker` for every operation. Build, start db, run migration and role seeding as one-off commands, then start app and web. For a new demo database only, explicitly seed categories, warehouses, items and stocks. Do not use migrate:fresh or down -v on a database you want to retain.

Backup both the database and uploads, and store the APP_KEY securely. Stop web/app before taking a coordinated backup. Test restores on a separate instance before deployment. PostgreSQL dump contains private application data. Do not commit it.

Update: back up first, build new images, stop web/app, run migrations, start the new containers, verify /up and browser workflows. Image tags track supported major versions; pin digests for reproducible releases. No queue worker is required for the configured sync queue. No scheduler jobs are installed. The stack is a single-host MVP, not a fully hardened internet-facing production deployment.
