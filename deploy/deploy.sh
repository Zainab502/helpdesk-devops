# Deploys one version of the app to one EC2 server, then checks it is healthy.

set -euo pipefail

HOST="${1:?Usage: deploy.sh <server-ip>}"
: "${IMAGE_REPO:?IMAGE_REPO is not set}" "${TAG:?TAG is not set}"
: "${DB_PASSWORD:?DB_PASSWORD is not set}" "${DB_ROOT_PASSWORD:?DB_ROOT_PASSWORD is not set}"
REMOTE="${EC2_USER:-ec2-user}@${HOST}"
SSH_OPTS="-o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o BatchMode=yes -o ConnectTimeout=15"

echo "==> Deploying ${IMAGE_REPO}:${TAG} to ${HOST}"

ssh $SSH_OPTS "$REMOTE" "mkdir -p ~/helpdesk/db"

echo "==> Copying compose file and database setup script"
scp $SSH_OPTS docker-compose.deploy.yml "$REMOTE:helpdesk/docker-compose.yml"
scp $SSH_OPTS db/init.sql "$REMOTE:helpdesk/db/init.sql"

echo "==> Writing settings (passwords are not echoed)"
ssh $SSH_OPTS "$REMOTE" "umask 077 && cat > ~/helpdesk/.env" <<ENVFILE
IMAGE_REPO=${IMAGE_REPO}
TAG=${TAG}
DB_PASSWORD=${DB_PASSWORD}
DB_ROOT_PASSWORD=${DB_ROOT_PASSWORD}
WEB_PORT=80
ENVFILE

echo "==> Pulling the image and starting the containers"
ssh $SSH_OPTS "$REMOTE" "cd ~/helpdesk && docker compose pull web && docker compose up -d && docker compose ps"

echo "==> Checking /health.php on the server"
for i in $(seq 1 30); do
  code=$(ssh $SSH_OPTS "$REMOTE" "curl -s -o /dev/null -w '%{http_code}' http://localhost/health.php" || true)
  echo "attempt $i: HTTP ${code:-none}"
  if [ "$code" = "200" ]; then
    echo "==> Deployment OK: ${IMAGE_REPO}:${TAG} is healthy on ${HOST}"
    exit 0
  fi
  sleep 5
done

echo "==> Deployment FAILED: health check did not return 200" >&2
exit 1