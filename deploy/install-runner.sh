#!/usr/bin/env bash
# Jalankan di VPS. Token registrasi runner repo diterima melalui stdin.
set -euo pipefail
umask 077
cd "$HOME/apps/resqhub"
test -x release.sh
test -x runner-guard.sh
IFS= read -r registration_token

runner_image=ghcr.io/actions/actions-runner:2.338.2
runner_name=resqhub-runner
docker volume create resqhub-runner-home >/dev/null
options=(--mount type=volume,source=resqhub-runner-home,target=/home/runner
         --cap-drop ALL --security-opt no-new-privileges --add-host vps-ivantans:host-gateway)

# Hanya kunci publik yang keluar dari volume runner.
public_key=$(docker run --rm "${options[@]}" "$runner_image" bash -ec '
    mkdir -p -m 700 ~/.ssh
    if [ ! -f ~/.ssh/id_ed25519 ]; then
        ssh-keygen -q -t ed25519 -N "" -C resqhub-runner -f ~/.ssh/id_ed25519
    fi
    cat ~/.ssh/id_ed25519.pub')
mkdir -p "$HOME/.ssh"
entry="restrict,command=\"$PWD/release.sh\" $public_key"
touch "$HOME/.ssh/authorized_keys"
grep -Fxq "$entry" "$HOME/.ssh/authorized_keys" || printf '%s\n' "$entry" >> "$HOME/.ssh/authorized_keys"

printf 'Host resqhub-deploy\n  HostName vps-ivantans\n  User %s\n  IdentitiesOnly yes\n  StrictHostKeyChecking yes\n' "$(id -un)" |
    docker run --rm -i "${options[@]}" "$runner_image" bash -ec 'umask 077; cat > ~/.ssh/config'
awk '{print "vps-ivantans " $1 " " $2}' /etc/ssh/ssh_host_ed25519_key.pub |
    docker run --rm -i "${options[@]}" "$runner_image" bash -ec 'umask 077; cat > ~/.ssh/known_hosts'

printf '%s\n' "$registration_token" | docker run --rm -i "${options[@]}" "$runner_image" bash -ec '
    read -r token
    if [ ! -f .runner ]; then
        ./config.sh --unattended --url https://github.com/SI48EXT-PPL-KelompokD/ResQHub \
            --token "$token" --name vps-ivantans-resqhub --labels vps-ivantans,resqhub
    fi'
unset registration_token

if docker container inspect "$runner_name" >/dev/null 2>&1; then
    docker start "$runner_name"
else
    docker run -d --name "$runner_name" --restart unless-stopped --init \
        --memory 512m --cpus 0.5 "${options[@]}" \
        --mount "type=bind,source=$PWD/runner-guard.sh,target=/opt/resqhub/runner-guard.sh,readonly" \
        -e ACTIONS_RUNNER_HOOK_JOB_STARTED=/opt/resqhub/runner-guard.sh \
        "$runner_image" ./run.sh
fi
