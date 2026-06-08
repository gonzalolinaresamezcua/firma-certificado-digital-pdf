#!/bin/bash
# Crea el repo en GitHub y sube el código.
# Uso: export GITHUB_TOKEN=tu_token; bash push_to_github.sh

set -euo pipefail
cd "$(dirname "$0")"

GIT="git -c safe.directory=$(pwd)"
GITHUB_USER="gonzalolinaresamezcua"
REPO_NAME="firma-certificado-digital-pdf"
REPO_DESC="FIRMA Certificado digital PDF"
REMOTE_URL="https://github.com/${GITHUB_USER}/${REPO_NAME}.git"

if [[ -z "${GITHUB_TOKEN:-}" ]]; then
  echo "Define GITHUB_TOKEN con tu Personal Access Token de GitHub:"
  echo "  export GITHUB_TOKEN=ghp_xxxx..."
  echo "  bash push_to_github.sh"
  echo "Token: https://github.com/settings/tokens (permiso repo)"
  exit 1
fi

if ! $GIT rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  $GIT init -b main
  $GIT add .
  GIT_AUTHOR_NAME="${GITHUB_USER}" GIT_AUTHOR_EMAIL="${GITHUB_USER}@users.noreply.github.com" \
  GIT_COMMITTER_NAME="${GITHUB_USER}" GIT_COMMITTER_EMAIL="${GITHUB_USER}@users.noreply.github.com" \
    $GIT commit -m "$(cat <<'EOF'
Añadir aplicación web para firmar PDF con AutoFirma.

Permite subir un PDF, seleccionar la zona de firma visible y firmarlo con certificado digital de Windows.
EOF
)"
fi

HTTP_CODE=$(curl -s -o /tmp/gh_create_repo.json -w "%{http_code}" \
  -H "Authorization: token ${GITHUB_TOKEN}" \
  -H "Accept: application/vnd.github+json" \
  -d "{\"name\":\"${REPO_NAME}\",\"description\":\"${REPO_DESC}\",\"private\":false}" \
  "https://api.github.com/user/repos")

if [[ "${HTTP_CODE}" != "201" && "${HTTP_CODE}" != "422" ]]; then
  echo "Error al crear el repositorio (HTTP ${HTTP_CODE}):"
  cat /tmp/gh_create_repo.json
  exit 1
fi

$GIT remote remove origin 2>/dev/null || true
$GIT remote add origin "https://${GITHUB_TOKEN}@github.com/${GITHUB_USER}/${REPO_NAME}.git"
$GIT push -u origin main
$GIT remote set-url origin "${REMOTE_URL}"

echo ""
echo "Repositorio creado y código subido:"
echo "https://github.com/${GITHUB_USER}/${REPO_NAME}"
