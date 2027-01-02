#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

cmd="${1:-verify-all}"

run_lint() {
  find . \( -path ./vendor -o -path ./node_modules -o -path ./.git -o -path ./lib \) -prune -o -name '*.php' -print0 | xargs -0 -n1 -P 8 php -l >/dev/null
  if [ -f lib/wenpai-admin-ui/VENDOR_MANIFEST.sha256 ]; then
    (cd lib/wenpai-admin-ui && grep -v '^#' VENDOR_MANIFEST.sha256 | sha256sum -c - >/dev/null)
  fi
  python3 lib/wenpai-admin-ui/scripts/wenpai-admin-lint.py --plugin-root "$ROOT"
  python3 scripts/public-docs-gate.py --cwd "$ROOT"
  if [ -x vendor/bin/phpcs ]; then
    bash tests/release-phpcs.sh
  fi
  echo "LINT PASS"
}

run_test() {
  bash tests/static-contracts.sh
  echo "TEST PASS"
}

run_package() {
  local tmp_cand="${TMPDIR:-/tmp}/wpcomments-cand-$$.zip"
  trap 'rm -f "$tmp_cand" "$tmp_cand.sha256"' RETURN
  python3 scripts/build-candidate.py --check
  python3 scripts/build-candidate.py --output "$tmp_cand"
  unzip -tq "$tmp_cand"
  echo "PACKAGE PASS"
}

case "$cmd" in
  lint) run_lint ;;
  test) run_test ;;
  package) run_package ;;
  verify-all)
    run_lint
    run_test
    run_package
    ;;
  *) echo "Usage: $0 {lint|test|package|verify-all}" >&2; exit 2 ;;
esac
