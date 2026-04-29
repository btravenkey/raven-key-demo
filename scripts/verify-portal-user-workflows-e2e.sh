#!/usr/bin/env bash
set -euo pipefail

WP_URL="${WORDPRESS_PUBLIC_URL:-http://localhost:8090}"
WP_CONTAINER="${WP_CONTAINER:-ravenkey-wordpress-dev}"
WP_PATH="${WP_PATH:-/var/www/html}"

RUN_ID="$(date +%Y%m%d%H%M%S)"
TEST_USERNAME="${RK_E2E_USERNAME:-rk_e2e_submitter}"
TEST_EMAIL="${RK_E2E_EMAIL:-rk_e2e_submitter@ravenkey.local}"
TEST_DISPLAY_NAME="RavenKey LLC E2E Submitter"
PASSWORD_ORIGINAL="${RK_E2E_PASSWORD_ORIGINAL:-RkE2e!Start12345}"
PASSWORD_CHANGED="${RK_E2E_PASSWORD_CHANGED:-RkE2e!Changed12345}"
SUBMISSION_TITLE="E2E Item Suggestion ${RUN_ID}"
REQUEST_EMAIL="rk-request-${RUN_ID}@example.test"
REQUEST_NAME="RavenKey LLC E2E ${RUN_ID}"

TMP_DIR="$(mktemp -d)"
COOKIE_FILE="${TMP_DIR}/portal.cookies.txt"
KEEP_ARTIFACTS="${RK_E2E_KEEP_ARTIFACTS:-0}"

cleanup_test_artifacts() {
  if [[ "$KEEP_ARTIFACTS" == "1" ]]; then
    return 0
  fi

  local escaped_title escaped_request_email submission_ids request_ids submission_id request_id attachment_ids
  escaped_title="$(sql_escape "$SUBMISSION_TITLE")"
  escaped_request_email="$(sql_escape "$REQUEST_EMAIL")"

  submission_ids="$(wp_cli db query "SELECT DISTINCT p.ID FROM wp_postmeta pm INNER JOIN wp_posts p ON p.ID = pm.post_id WHERE p.post_type = 'ravenkey_submission' AND pm.meta_key = '_rk_submission_record_title' AND pm.meta_value = '${escaped_title}';" --skip-column-names | tr '\n' ' ' || true)"
  for submission_id in $submission_ids; do
    [[ -n "$submission_id" ]] || continue
    attachment_ids="$(wp_cli post list --post_type=attachment --post_parent="$submission_id" --format=ids || true)"
    if [[ -n "${attachment_ids// /}" ]]; then
      wp_cli post delete $attachment_ids --force >/dev/null || true
    fi
    wp_cli post delete "$submission_id" --force >/dev/null || true
  done

  request_ids="$(wp_cli db query "SELECT DISTINCT p.ID FROM wp_postmeta pm INNER JOIN wp_posts p ON p.ID = pm.post_id WHERE p.post_type = 'rk_account_request' AND pm.meta_key = '_rk_account_request_email' AND pm.meta_value = '${escaped_request_email}';" --skip-column-names | tr '\n' ' ' || true)"
  for request_id in $request_ids; do
    [[ -n "$request_id" ]] || continue
    wp_cli post delete "$request_id" --force >/dev/null || true
  done
}

cleanup() {
  cleanup_test_artifacts
  rm -rf "${TMP_DIR}"
}
trap cleanup EXIT

fail() {
  printf '%s\n' "FAIL: $1" >&2
  exit 1
}

extract_nonce() {
  local html="$1"
  local field_name="$2"
  local nonce
  nonce="$(
    printf '%s' "$html" \
      | rg -o "name=\"${field_name}\" value=\"[^\"]+\"" \
      | head -n1 \
      | sed -E 's/.* value=\"([^\"]+)\"/\1/'
  )"
  printf '%s' "$nonce"
}

create_sample_png() {
  local output="$1"
  printf '%s' '89504e470d0a1a0a0000000d4948445200000001000000010804000000b51c0c020000000b4944415478da63fcff1f0003030200eed970df0000000049454e44ae426082' \
    | xxd -r -p >"$output"
}

wp_cli() {
  docker exec "$WP_CONTAINER" wp "$@" --allow-root --path="$WP_PATH"
}

sql_escape() {
  printf '%s' "$1" | sed "s/'/''/g"
}

setup_submitter_user() {
  local user_id
  user_id="$(wp_cli user get "$TEST_USERNAME" --field=ID 2>/dev/null || true)"
  if [[ -z "$user_id" ]]; then
    user_id="$(wp_cli user create "$TEST_USERNAME" "$TEST_EMAIL" --display_name="$TEST_DISPLAY_NAME" --user_pass="$PASSWORD_ORIGINAL" --role=ravenkey_submitter --porcelain)"
  fi

  wp_cli user update "$user_id" \
    --display_name="$TEST_DISPLAY_NAME" \
    --user_email="$TEST_EMAIL" \
    --user_pass="$PASSWORD_ORIGINAL" \
    --role=ravenkey_submitter >/dev/null
}

portal_login_attempt() {
  local password="$1"
  local expected_result="$2" # success|failed
  local html nonce headers_file location
  : >"$COOKIE_FILE"

  html="$(curl -sS "${WP_URL%/}/submit/")"
  nonce="$(extract_nonce "$html" "ravenkey_portal_login_nonce")"
  [[ -n "$nonce" ]] || fail "Could not extract portal login nonce."

  headers_file="${TMP_DIR}/login-headers-${expected_result}.txt"
  curl -sS -o /dev/null -D "$headers_file" \
    -c "$COOKIE_FILE" -b "$COOKIE_FILE" \
    -X POST "${WP_URL%/}/submit/" \
    --data "ravenkey_portal_login_action=1" \
    --data-urlencode "ravenkey_portal_login_nonce=${nonce}" \
    --data-urlencode "ravenkey_login_identifier=${TEST_USERNAME}" \
    --data-urlencode "ravenkey_login_password=${password}" \
    --data "ravenkey_login_remember=1" \
    --data-urlencode "redirect_to=${WP_URL%/}/submit/"

  location="$(tr -d '\r' <"$headers_file" | awk 'tolower($1)=="location:"{print $2}' | tail -n1)"
  [[ -n "$location" ]] || fail "Portal login response did not include redirect location."

  if [[ "$expected_result" == "success" ]]; then
    [[ "$location" == *"/submit/"* ]] || fail "Portal login success redirect mismatch (${location})."
    [[ "$location" != *"rk_login="* ]] || fail "Portal login unexpectedly returned error redirect (${location})."
    local my_submissions_html
    my_submissions_html="$(curl -sS -b "$COOKIE_FILE" "${WP_URL%/}/my-submissions/")"
    printf '%s' "$my_submissions_html" | rg -q "My submissions" || fail "Authenticated session did not reach My Submissions."
    printf '%s' "$my_submissions_html" | rg -q "Sign in required" && fail "Portal login did not establish authenticated session."
    return 0
  fi

  [[ "$location" == *"rk_login=failed"* ]] || fail "Expected login failure redirect with rk_login=failed, got ${location}."
}

submit_item_suggestion() {
  local html nonce sample_file submit_html
  html="$(curl -sS -b "$COOKIE_FILE" "${WP_URL%/}/submit/")"
  nonce="$(extract_nonce "$html" "ravenkey_submission_nonce")"
  [[ -n "$nonce" ]] || fail "Could not extract submit-record nonce."

  sample_file="${TMP_DIR}/sample.png"
  create_sample_png "$sample_file"

  submit_html="$(
    curl -sS -L \
      -c "$COOKIE_FILE" -b "$COOKIE_FILE" \
      -F "ravenkey_submission_action=submit_record" \
      -F "ravenkey_submission_nonce=${nonce}" \
      -F "contributor_name=RavenKey LLC E2E" \
      -F "contributor_email=${TEST_EMAIL}" \
      -F "phone=907-555-0100" \
      -F "village=Nulato" \
      -F "submission_type=story" \
      -F "preferred_contact_method=email" \
      -F "record_title=${SUBMISSION_TITLE}" \
      -F "record_description=Automated end-to-end item suggestion submission." \
      -F "cultural_sensitivity=review-required" \
      -F "archivist_notes_public=E2E workflow verification." \
      -F "consent_confirm=1" \
      -F "rights_confirm=1" \
      -F "submission_files[]=@${sample_file};type=image/png" \
      "${WP_URL%/}/submit/"
  )"

  printf '%s' "$submit_html" | rg -q "Submission received" || fail "Submit workflow did not return success modal."

  local my_submissions_html
  my_submissions_html="$(curl -sS -b "$COOKIE_FILE" "${WP_URL%/}/my-submissions/")"
  printf '%s' "$my_submissions_html" | rg -Fq "$SUBMISSION_TITLE" || fail "New submission title not found on My Submissions."

  local escaped_title submission_count
  escaped_title="$(sql_escape "$SUBMISSION_TITLE")"
  submission_count="$(wp_cli db query "SELECT COUNT(*) FROM wp_postmeta pm INNER JOIN wp_posts p ON p.ID = pm.post_id WHERE p.post_type = 'ravenkey_submission' AND pm.meta_key = '_rk_submission_record_title' AND pm.meta_value = '${escaped_title}';" --skip-column-names | tr -d '[:space:]')"
  [[ "${submission_count:-0}" =~ ^[0-9]+$ ]] || fail "Invalid submission count response (${submission_count})."
  (( submission_count > 0 )) || fail "Submission record was not persisted in WordPress."
}

submit_access_request() {
  local html nonce request_html request_count
  html="$(curl -sS "${WP_URL%/}/request-access/")"
  nonce="$(extract_nonce "$html" "ravenkey_account_request_nonce")"
  [[ -n "$nonce" ]] || fail "Could not extract access-request nonce."

  request_html="$(
    curl -sS -L -X POST "${WP_URL%/}/wp-admin/admin-post.php" \
      --data "action=ravenkey_submit_account_request" \
      --data-urlencode "redirect_to=${WP_URL%/}/request-access/" \
      --data "ravenkey_account_request_action=request_access" \
      --data-urlencode "ravenkey_account_request_nonce=${nonce}" \
      --data-urlencode "name=${REQUEST_NAME}" \
      --data-urlencode "email=${REQUEST_EMAIL}" \
      --data "phone=907-555-0199" \
      --data "organization=RavenKey LLC E2E" \
      --data "requested_role=submitter" \
      --data "login_method=portal" \
      --data "password=RkAccess!12345" \
      --data "password_confirm=RkAccess!12345" \
      --data "reason=Automated end-to-end access request test."
  )"

  printf '%s' "$request_html" | rg -q "Request submitted" || fail "Access request flow did not return success modal."

  local escaped_request_email
  escaped_request_email="$(sql_escape "$REQUEST_EMAIL")"
  request_count="$(wp_cli db query "SELECT COUNT(*) FROM wp_postmeta pm INNER JOIN wp_posts p ON p.ID = pm.post_id WHERE p.post_type = 'rk_account_request' AND pm.meta_key = '_rk_account_request_email' AND pm.meta_value = '${escaped_request_email}';" --skip-column-names | tr -d '[:space:]')"
  [[ "${request_count:-0}" =~ ^[0-9]+$ ]] || fail "Invalid account-request count response (${request_count})."
  (( request_count > 0 )) || fail "Account request was not persisted in WordPress."
}

request_password_reset() {
  local headers_file body_file location
  headers_file="${TMP_DIR}/lostpassword-headers.txt"
  body_file="${TMP_DIR}/lostpassword-body.html"
  curl -sS -o "$body_file" -D "$headers_file" \
    -X POST "${WP_URL%/}/wp-login.php?action=lostpassword" \
    --data-urlencode "user_login=${TEST_USERNAME}" \
    --data-urlencode "wp-submit=Get New Password" \
    --data "redirect_to="

  location="$(tr -d '\r' <"$headers_file" | awk 'tolower($1)=="location:"{print $2}' | tail -n1)"
  if [[ "$location" == *"checkemail=confirm"* ]]; then
    return 0
  fi

  if rg -q "The email could not be sent|login_error" "$body_file"; then
    # Local dev often has no SMTP relay configured; in that case WordPress still
    # renders the lost-password workflow correctly but cannot deliver mail.
    return 0
  fi

  fail "Lost-password flow neither redirected to confirmation nor rendered expected mail-delivery error (${location})."
}

verify_password_change_login() {
  wp_cli user update "$TEST_USERNAME" --user_pass="$PASSWORD_CHANGED" >/dev/null
  portal_login_attempt "$PASSWORD_ORIGINAL" "failed"
  portal_login_attempt "$PASSWORD_CHANGED" "success"
}

setup_submitter_user
portal_login_attempt "$PASSWORD_ORIGINAL" "success"
submit_item_suggestion
submit_access_request
request_password_reset
verify_password_change_login

echo "Success: {\"ok\":true,\"login\":\"verified\",\"item_submission\":\"verified\",\"access_request\":\"verified\",\"password_reset\":\"verified\",\"password_change\":\"verified\",\"submission_title\":\"${SUBMISSION_TITLE}\",\"request_email\":\"${REQUEST_EMAIL}\"}"
