#!/usr/bin/env bash
# Builds everything into dist/release.tar.gz, ready to unpack on the server.
set -euo pipefail
cd "$(dirname "$0")"

(cd frontend && npm ci && npm run build)

rm -rf dist
mkdir -p dist/release
tar -C backend --exclude=./vendor --exclude=./tests --exclude=./.env --exclude='./storage/logs/*.log' \
    --exclude='./storage/framework/views/*.php' --exclude='./bootstrap/cache/*.php' -cf - . | tar -C dist/release -xf -
composer install --working-dir=dist/release --no-dev --optimize-autoloader --no-interaction --prefer-dist
tar -C dist/release -czf dist/release.tar.gz .
echo "Built dist/release.tar.gz"
