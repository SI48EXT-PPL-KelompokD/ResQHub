#!/usr/bin/env bash
set -eu
workflow=si48ext-ppl-kelompokd/resqhub/.github/workflows/deploy.yml@refs/heads/main
ref=${GITHUB_WORKFLOW_REF:-}
if [[ "${ref,,}" == "$workflow" && "$GITHUB_REF" == refs/heads/main ]]; then
    case "$GITHUB_EVENT_NAME" in
        push|workflow_dispatch) exit 0 ;;
    esac
fi
echo "Runner ResQHub hanya menerima workflow deploy dari main." >&2
exit 1
