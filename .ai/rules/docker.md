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

## Translations in long-lived processes

Octane workers and `queue:work` keep the translator in memory. Every write bumps a shared version token (`CachingTranslationLoader`). Each request and job clears the translator's loaded groups when the token changed. Do not remove the `RequestReceived` and `Queue::before` hooks in `TranslationServiceProvider`.
