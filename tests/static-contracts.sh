#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$root"

fail() {
    printf 'FAIL: %s\n' "$1" >&2
    exit 1
}

grep -q "WPComments_Core::get_instance(\$this->feature_settings)" includes/class-wpcomments-bootstrap.php \
    || fail "bootstrap does not pass effective settings to core"
! grep -q "get_option('wpcomments_settings'" includes/class-wpcomments-core.php \
    || fail "core still reads the obsolete aggregate settings option"

for asset in \
    assets/js/comment-report.js \
    assets/js/comment-limiter.js \
    assets/css/comment-limiter.css \
    assets/comment-author-role-badge.css; do
    test -f "$asset" || fail "missing referenced asset: $asset"
done

grep -q "wpcomments_comment_limiter_options" modules/class-character-limiter-module.php \
    || fail "character limiter reads the wrong option key"

for column in user_ip_hash reason report_date; do
    grep -q "$column" wpcomments.php || fail "activation schema lacks $column"
    grep -q "$column" modules/class-comment-reporting-module.php || fail "reporting module lacks $column"
done

grep -q "wpcomments_delete_data_on_uninstall" uninstall.php \
    || fail "uninstall has no explicit data deletion opt-in"

grep -Eq '^[[:space:]]*\*[[:space:]]*Version:[[:space:]]*2\.0\.1[[:space:]]*$' wpcomments.php \
    || fail "wpcomments.php header Version is not 2.0.1"
grep -Eq '^[[:space:]]*\*[[:space:]]*Domain Path:[[:space:]]*/languages[[:space:]]*$' wpcomments.php \
    || fail "wpcomments.php lacks Domain Path: /languages"
grep -Fq 'define("WPCOMMENTS_VERSION", "2.0.1");' wpcomments.php \
    || fail "WPCOMMENTS_VERSION constant is not 2.0.1"
grep -Eq '^Stable tag:[[:space:]]*2\.0\.1[[:space:]]*$' readme.txt \
    || fail "readme.txt Stable tag is not 2.0.1"
grep -Fq 'wpcomments_reinit_features' wpcomments.php \
    || fail "wpcomments.php lacks wpcomments_reinit_features handling"
grep -Fq 'wpcomments_reinit_features' uninstall.php \
    || fail "uninstall.php lacks wpcomments_reinit_features cleanup"
test -s languages/wpcomments.pot \
    || fail "languages/wpcomments.pot is missing or empty"

php tests/unit-uninstall-multisite.php >/dev/null
php tests/unit-plugincore-updater-and-abilities.php >/dev/null
php tests/unit-admin-ui-and-hooks.php >/dev/null
php tests/unit-w2-16-release-hygiene.php >/dev/null
php tests/unit-golden-template-v0162.php
php tests/unit-p0-mysql8-sqlite-schema-a11y.php
php tests/unit-release-audit-20270102.php

printf 'PASS: static contracts\n'
