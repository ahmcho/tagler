---
paths:
  - 'docker/**'
  - 'docker-compose.yml'
---

# Docker

## The app runs on Octane (Swoole)

`docker/entrypoint.sh` starts the app with `php artisan octane:start --server=swoole`. The Swoole extension is built in the `Dockerfile`. Octane keeps the application in memory between requests, so code changes do not show until the workers reload:

- After PHP changes, run `docker exec tagler-cms-app php artisan octane:reload`.
- After `.env` changes, run `docker restart tagler-cms-app`.

## The queue runs `queue:work`

`tagler-cms-queue` runs `php artisan queue:work`. It keeps the process alive, so after PHP changes that jobs use, run `docker exec tagler-cms-queue php artisan queue:restart`.

`tagler-cms-import-queue` runs only the queue connection `blog-import`, for jobs of up to one hour. The import and export of the CMS use it too. `queue:restart` restarts it too. The blog import accepts only loopback and private addresses (RFC 1918). The project network `172.60.0.0/24` is not one of them, so a database container on that network is refused. Use `host.docker.internal` for a database on the host. It does not reach a database in another Docker network.

`tagler-cms-import-db` (MariaDB) holds the uploaded dumps of old sites. It is on its own private network `tagler-cms-import`, which only the app and `tagler-cms-import-queue` join. It has no host port.

## Translations in long-lived processes

Octane workers and `queue:work` keep the translator in memory. Every write bumps a shared version token (`CachingTranslationLoader`). Each request and job clears the translator's loaded groups when the token changed. Do not remove the `RequestReceived` and `Queue::before` hooks in `TranslationServiceProvider`.
