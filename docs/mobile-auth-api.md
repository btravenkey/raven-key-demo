# RavenKey Mobile Auth API

The RavenKey WordPress bridge now exposes mobile endpoints under:

- `POST /wp-json/ravenkey/v1/mobile-login`
- `GET /wp-json/ravenkey/v1/mobile-session`
- `POST /wp-json/ravenkey/v1/mobile-request-access`

These endpoints live in:

- `wordpress/plugins/ravenkey-archive-bridge/ravenkey-archive-bridge.php`

## Mobile login

Request:

```json
{
  "login": "user@example.org",
  "password": "secret"
}
```

Accepted login fields:

- `login`
- `email`
- `username`

Response:

```json
{
  "token_type": "Bearer",
  "access_token": "signed-token",
  "expires_at": "2026-04-03T00:00:00+00:00",
  "user": {
    "id": 12,
    "username": "mobileuser",
    "email": "user@example.org",
    "display_name": "Mobile User",
    "roles": ["editor"]
  },
  "permissions": {
    "can_publish_archive": true
  }
}
```

The token is signed with `RAVENKEY_MOBILE_TOKEN_SECRET` when defined, otherwise the plugin falls back to `wp_salt('auth')`.

## Session validation

Request header:

```text
Authorization: Bearer <token>
```

Response:

```json
{
  "authenticated": true,
  "user": {
    "id": 12,
    "username": "mobileuser",
    "email": "user@example.org",
    "display_name": "Mobile User",
    "roles": ["editor"]
  },
  "permissions": {
    "can_publish_archive": true
  }
}
```

## Account request email

Request:

```json
{
  "name": "New User",
  "email": "new.user@example.org",
  "organization": "RavenKey",
  "note": "Please create a mobile archive account."
}
```

The plugin sends the email to the configured `mobile_request_email` setting. Default:

- `info@ravenkey.org`

## Admin settings

The bridge settings page now also includes:

- `Mobile Request Email`
- `Mobile Token TTL (seconds)`

## Next mobile step

Update the Android app to:

1. call `POST /wp-json/ravenkey/v1/mobile-login`
2. store the returned bearer token instead of raw archive credentials
3. call `GET /wp-json/ravenkey/v1/mobile-session` on app start
4. replace the current mail intent with `POST /wp-json/ravenkey/v1/mobile-request-access`

Archive publishing still needs a follow-up backend step if you want uploads to run entirely through the new bearer-token system instead of direct archive credentials.
