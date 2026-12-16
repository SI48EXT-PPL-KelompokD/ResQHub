#!/usr/bin/env bash
# Target forced command dari kunci SSH khusus runner ResQHub.
set -euo pipefail
umask 077
export PATH=/usr/local/bin:/usr/bin:/bin
cd "$HOME/apps/resqhub"

if [[ ! ${SSH_ORIGINAL_COMMAND:-} =~ ^([0-9a-f]{40})\ (sha256:[0-9a-f]{64})$ ]]; then
    echo "Diperlukan commit main dan digest image ResQHub." >&2
    exit 1
fi
commit=${BASH_REMATCH[1]}
digest=${BASH_REMATCH[2]}
repo=SI48EXT-PPL-KelompokD/ResQHub
image=ghcr.io/si48ext-ppl-kelompokd/resqhub

exec 9>.deploy.lock
flock -w 300 9
main=$(git ls-remote --exit-code "https://github.com/$repo.git" refs/heads/main | cut -f1)
if [[ "$commit" != "$main" ]]; then
    echo "Commit ini sudah disusul push lain ke main. Rilis dilewati."
    exit 0
fi

IFS= read -r actor
export DOCKER_CONFIG
DOCKER_CONFIG=$(mktemp -d)
trap 'rm -rf -- "$DOCKER_CONFIG"' EXIT
docker login ghcr.io --username "$actor" --password-stdin
docker pull "$image:main-$commit"
docker image inspect --format '{{range .RepoDigests}}{{println .}}{{end}}' "$image:main-$commit" |
    grep -Fx "$image@$digest" >/dev/null

release="releases/$commit/${digest#sha256:}"
mkdir -p "$release"
file="$release/docker-compose.yml"
curl -fsSL --retry 3 "https://raw.githubusercontent.com/$repo/$commit/docker-compose.yml" |
    sed "s|\${RESQHUB_IMAGE:?}|$image@$digest|g" > "$file.tmp"
mv "$file.tmp" "$file"
compose=(docker compose --project-directory "$PWD" --env-file .env -f "$file")
"${compose[@]}" config --quiet
"${compose[@]}" up -d --wait --wait-timeout 180 db
"${compose[@]}" run --rm -T --no-deps web php artisan migrate --force --no-interaction
if ! "${compose[@]}" up -d --wait --wait-timeout 180 ||
   ! "${compose[@]}" exec -T web curl -fsS -o /dev/null http://127.0.0.1:8080/login; then
    "${compose[@]}" ps --all >&2
    if [[ -L docker-compose.yml && $(readlink docker-compose.yml) != "$file" ]]; then
        echo "Mengaktifkan kembali image rilis sebelumnya." >&2
        docker compose --project-directory "$PWD" --env-file .env -f docker-compose.yml up -d --wait --wait-timeout 180
    fi
    exit 1
fi
ln -sfn "$file" .compose-next
mv -Tf .compose-next docker-compose.yml
echo "ResQHub $commit sehat ($digest)."
