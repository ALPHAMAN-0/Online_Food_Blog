---
tags: [Online_Food_Blog]
---
## Run
- Dev (PHP built-in server): `cd MVC && php -S localhost:8000` -> http://localhost:8000/
- DB setup (local): `mysql -u root -p < MVC/database/schema.sql` then `... < MVC/database/seed.sql`, or `php MVC/database/install.php --seed`
- Production image: `docker build -f Dockerfile.vercel -t foodly .` (Apache, PHP 8.5; deployed to Vercel's container runtime)
- Live: https://online-food-blog.vercel.app (Vercel project online-food-blog, TiDB Cloud Starter in ap-southeast-1)

## Test
- Test MySQL: `docker run -d --name foodly-test-mysql -e MYSQL_ROOT_PASSWORD=testroot -p 127.0.0.1:3399:3306 mysql:8.4`
- `composer install && composer test` (unit + feature; feature tests start php -S themselves)
- `APP_URL=http://127.0.0.1:8088 vendor/bin/phpunit --testsuite feature` = feature tests against the Docker image
- `LIVE_URL=... LIVE_ADMIN_PASSWORD=... vendor/bin/phpunit --testsuite live` = end-to-end check of the deployed site

## Rules
- `MVC/database/schema.sql` is the shared schema — do not modify; hosting-only tables go in `MVC/database/hosting.sql`
- Deletes must be POST + `require_post()` (CSRF), never GET links
- Deploy with the Vercel CLI from a copy without `.git` (the CLI sends the last commit's author, and the GitHub noreply author is not a member of the Vercel team, so the deploy is blocked)

## Read first
- MVC/index.php — front controller / router, all routes defined here
- README.md — folder layout, setup, seeded accounts, deploying, tests
- MVC/config/db.php — DB connection config (env vars: DB_HOST/DB_PORT/DB_NAME/DB_USER/DB_PASS/DB_SSL, TIDB_*, DATABASE_URL)

Architecture: see ARCHITECTURE.md — read before structural changes
