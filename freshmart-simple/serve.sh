#!/usr/bin/env bash
# Usage: ./serve.sh [port]   (default 8000), then open http://localhost:8000/
# PHP's built-in server, pointed at this folder directly — there is
# no router/front-controller here, each .php file is its own page.
PORT="${1:-8000}"
cd "$(dirname "$0")" || exit 1
exec php -S "localhost:$PORT"
