#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey Engineering Team
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$PROJECT_ROOT"

if [[ $# -lt 2 ]]; then
  echo "Usage: $0 <environment> <build|deploy|promote|smoke> [image-tag]"
  exit 1
fi

ENVIRONMENT="$1"
ACTION="$2"
IMAGE_TAG_ARG="${3:-}"
ENV_FILE="${PROJECT_ROOT}/deploy/environments/${ENVIRONMENT}.env"

if [[ ! -f "${ENV_FILE}" ]]; then
  echo "Missing environment file: ${ENV_FILE}"
  echo "Copy deploy/environments/${ENVIRONMENT}.env.example to ${ENV_FILE} and fill it in first."
  exit 1
fi

set -a
source .env
source "${ENV_FILE}"
set +a

export ENV_FILE
export ENVIRONMENT_NAME="${ENVIRONMENT}"
if [[ -n "${IMAGE_TAG_ARG}" ]]; then
  export IMAGE_TAG="${IMAGE_TAG_ARG}"
fi

case "${ACTION}" in
  build)
    "${PROJECT_ROOT}/scripts/build-and-push-with-cloud-build.sh"
    ;;
  deploy)
    "${PROJECT_ROOT}/scripts/deploy-to-vms.sh"
    ;;
  smoke)
    "${PROJECT_ROOT}/scripts/smoke-test-mobile-api.sh" "${WORDPRESS_URL}"
    ;;
  promote)
    "${PROJECT_ROOT}/scripts/build-and-push-with-cloud-build.sh"
    "${PROJECT_ROOT}/scripts/deploy-to-vms.sh"
    "${PROJECT_ROOT}/scripts/smoke-test-mobile-api.sh" "${WORDPRESS_URL}"
    ;;
  *)
    echo "Unknown action: ${ACTION}"
    exit 1
    ;;
esac
