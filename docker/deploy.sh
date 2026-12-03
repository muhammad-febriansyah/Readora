#!/usr/bin/env bash
# Pull the latest code and roll it out. Run from the project folder on the server.
set -euo pipefail

cd "$(dirname "$0")/.."

git pull --ff-only
docker compose build
docker compose up -d mysql
docker compose run --rm app php artisan migrate --force
docker compose up -d --remove-orphans
docker image prune -f
docker compose ps
