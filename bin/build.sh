#!/usr/bin/env bash
# Gera dist/evo-connect-core.zip (plugin) e dist/evo-connect.zip (tema) para instalar no WordPress.
set -euo pipefail
cd "$(dirname "$0")/.."
rm -rf dist && mkdir -p dist
zip -rq dist/evo-connect-core.zip evo-connect-core -x '*.DS_Store'
zip -rq dist/evo-connect.zip evo-connect -x '*.DS_Store'
echo "Pronto: dist/evo-connect-core.zip e dist/evo-connect.zip"
