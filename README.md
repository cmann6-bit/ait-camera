# AIT Camera

Photo app for AIT, served at https://camera.bigairnetworks.com.

The server runs `update.php` by cron every 5 minutes; it copies `index.html` and `sw.js` from the newest commit on `main`.

Deploy: every push to `main` that changes `index.html` or `sw.js` runs `.github/workflows/deploy.yml`, which posts both files to `receive.php` on the server (needs the `DEPLOY_TOKEN` repository secret).
