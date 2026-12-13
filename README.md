# TSN-Ranksystem

![license: GPL v3](https://img.shields.io/badge/license-GPL%20v3-brightgreen.svg) ![forks](https://img.shields.io/github/forks/Newcomer1989/TSN-Ranksystem.svg) ![stars](https://img.shields.io/github/stars/Newcomer1989/TSN-Ranksystem.svg) [![GitHub issues](https://img.shields.io/github/issues/Newcomer1989/TSN-Ranksystem.svg)](https://github.com/Newcomer1989/TSN-Ranksystem/issues)

The TSN Ranksystem is an easy to handle Level System to automatically grant ranks (servergroups) to users on a TeamSpeak Server for online time or online activity. You can create your own servergroups, with permissions, icons etc. of your choice, and define these for the Ranksystem. Its open source and so its free to use under the GNU license with version 3.

#### Official website: [TS-Ranksystem.com](https://ts-ranksystem.com) 

## About this fork

This repository is a fork of [TSN-Ranksystem](https://github.com/Newcomer1989/TSN-Ranksystem)
maintained by [VineVax](https://github.com/vinevax/TSN-Ranksystem). The original work and this
fork are licensed under the GNU General Public License version 3 (see [LICENSE](LICENSE)); the
fork adds no further restrictions.

The changes made in this fork (PHP 8.6 support, Docker packaging, removal of the upstream
self-updater) are recorded in [NOTICE](NOTICE), and each modified file carries a notice at the
top stating that it was changed and when.

## Requirements

- PHP 8.6 or newer (both the web server PHP and the CLI PHP used for `jobs/bot.php`)
- PHP extensions: PDO, SimpleXML, cURL, Zip, mbstring, OpenSSL (plus COM/.NET on Windows)
- A MySQL/MariaDB database
- A TeamSpeak 3 server

The web interface and the bot both enforce the PHP version check at startup, so a mismatched
web/CLI PHP version is reported on the login page.

## Docker

Docker images are published to GitHub Container Registry when a version tag (for example
`v1.2.3` or `1.2.3`) is pushed or a GitHub release is published:

```text
ghcr.io/vinevax/tsn-ranksystem
```

The application version is baked into the image from the pushed tag: tag `v1.4.0` becomes
`RS_VERSION=1.4.0`. Untagged local builds report `dev`, and the bot leaves the installed
database version untouched for those builds.

Images are currently built for `linux/amd64`. The image contains the web interface and the bot.
The MySQL/MariaDB database, the TeamSpeak server and the TLS reverse proxy are external. The
container listens on plain HTTP port `80`.

### Quick start with Compose

1. Create a dedicated MySQL/MariaDB database and user. The installer can create the schema,
   but it will drop an existing database after confirmation, so do not point it at a database
   that is already in use.
2. Copy the example environment file and fill in the database settings:

   ```sh
   cp .env.example .env
   ```

3. Start the container:

   ```sh
   docker compose up -d
   ```

4. Open `http://<host>:8080/install.php` and complete the installer. Because the database
   settings come from the environment, the installer only shows a summary of that
   configuration and asks for the webinterface login credentials; database host, name, user
   and password are never requested.
5. After installation, log in at `http://<host>:8080/webinterface/` and configure the
   TeamSpeak connection and ranks.

The installer deletes itself after a successful installation. On later container recreations,
the entrypoint removes the bundled `install.php` again as soon as it detects an initialized
database, so the installation cannot be accidentally repeated.

Without Compose, the same image can be started directly:

```sh
docker run -d --name ranksystem \
  --restart unless-stopped \
  --stop-timeout 30 \
  -p 8080:80 \
  -e DB_HOST=db.example.com \
  -e DB_NAME=ts3_ranksystem \
  -e DB_USER=ts3_ranksystem \
  -e DB_PASSWORD=change-me \
  -v ranksystem-logs:/var/www/html/logs \
  -v ranksystem-avatars:/var/www/html/avatars \
  ghcr.io/vinevax/tsn-ranksystem:latest
```

### Environment variables

| Variable | Default | Description |
| --- | --- | --- |
| `DB_TYPE` | `mysql` | PDO driver; the application currently supports `mysql`/MariaDB. |
| `DB_HOST` | empty | Database host (MariaDB port `3306`). When set, `other/dbconfig.php` is generated on start and the installer uses these settings instead of asking for database credentials. |
| `DB_NAME` | `ts3_ranksystem` | Database name. |
| `DB_USER` | empty | Database user. |
| `DB_PASSWORD` | empty | Database password. |
| `RS_BOT_AUTOSTART` | `1` | Start the bot and restart it when it exits. The web interface start/stop buttons keep working. |
| `RS_BOT_CHECK_INTERVAL` | `30` | Seconds between bot watchdog checks. |
| `RS_KEEP_INSTALLER` | `0` | Keep `install.php` even when the database is already initialized. |
| `RS_HTTP_PORT` | `8080` | Host port used by `compose.yaml`. |

`DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` should be provided through the environment
(or an `.env` file for Compose) so they survive container recreation. If they are omitted, the
installer writes `other/dbconfig.php` inside the container layer, which is lost when the
container is recreated; in that case mount that file explicitly:

```sh
-v "$PWD/dbconfig.php:/var/www/html/other/dbconfig.php"
```

### Persistent data

| Volume | Container path | Contents |
| --- | --- | --- |
| `ranksystem-logs` | `/var/www/html/logs` | Application log, bot PID/autostart flag, database exports, Smarty cache |
| `ranksystem-avatars` | `/var/www/html/avatars` | Downloaded TeamSpeak avatars |

The image follows the upstream permission model: the installer and bot require the application
tree to be writable, so files are owned by `www-data` (UID/GID `82`). Do not mount the
application directory read-only. When using bind mounts instead of named volumes, make the
runtime directories writable by UID/GID `82`.

### Reverse proxy

The container already handles `X-Forwarded-Proto`, `X-Forwarded-Host`, `X-Forwarded-Port` and
`X-Forwarded-For` from the proxy in front of it. Attach the service to the same Docker network
as Traefik and use these labels:

```yaml
labels:
  - traefik.enable=true
  - traefik.http.routers.ranksystem.rule=Host(`ranks.example.com`)
  - traefik.http.routers.ranksystem.entrypoints=websecure
  - traefik.http.routers.ranksystem.tls.certresolver=letsencrypt
  - traefik.http.services.ranksystem.loadbalancer.server.port=80
```

A plain nginx proxy can be configured like this:

```nginx
server {
    listen 443 ssl;
    server_name ranks.example.com;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_set_header X-Forwarded-Port $server_port;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    }
}
```

The container should only be reachable from your proxy when it is exposed to the internet,
because reverse-proxy headers from clients are trusted.

### Operations

- Follow logs with `docker compose logs -f`. Application logs are also written to the
  `ranksystem-logs` volume as `ranksystem.log`.
- Stop and start the bot through the web interface. The entrypoint's watchdog respects the
  `autostart_deactivated` flag, so a stopped bot is not immediately started again.
- Upgrade by pulling a newer image and recreating the container. The database is external and
  is not affected. For `docker run`, pass `--stop-timeout 30` so the bot has time to shut down:

  ```sh
  docker compose pull
  docker compose up -d
  ```

- The webinterface shows an update badge and a dashboard alert when a newer GitHub release
  exists. It checks `https://github.com/vinevax/TSN-Ranksystem/tags.atom` at most once every
  12 hours, caches the result as `version_check.json` in the logs volume, and skips
  development builds (`RS_VERSION=dev`). It only links to the release; nothing is downloaded
  or installed automatically.

- Build the image locally with:

  ```sh
  docker build -t tsn-ranksystem .
  ```

  Local builds default to `dev`. Pass a version explicitly to test upgrades:

  ```sh
  docker build --build-arg RS_VERSION=1.4.0 -t tsn-ranksystem .
  ```

The base image is `php:8.6-fpm-alpine` with a small nginx in front of PHP-FPM. Build tools and
temporary package dependencies are removed from the final image.
