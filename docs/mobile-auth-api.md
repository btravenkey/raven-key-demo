<!--
Copyright (c) 2026 RavenKey LLC. All rights reserved.
Use of this source code is governed by the Business Source License 1.1
included in the LICENSE file at the root of this repository.
Author: RavenKey LLC
-->
# RavenKey LLC Mobile Auth API

The RavenKey LLC WordPress bridge now exposes mobile endpoints under:

- `POST /wp-json/ravenkey/v1/mobile-login`
- `GET /wp-json/ravenkey/v1/mobile-session`
- `POST /wp-json/ravenkey/v1/mobile-request-access`
- `POST /wp-json/ravenkey/v1/mobile-publish`
- `GET /wp-json/ravenkey/v1/mobile-review-items`
- `POST /wp-json/ravenkey/v1/mobile-review-items/<id>/approve`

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
    "can_publish_archive": true,
    "can_review_archive": true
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
    "can_publish_archive": true,
    "can_review_archive": true
  }
}
```

## Account request email

Request:

```json
{
  "name": "New User",
  "email": "new.user@example.org",
  "organization": "RavenKey LLC",
  "note": "Please create a mobile archive account."
}
```

The plugin sends the email to the configured `mobile_request_email` setting. Default:

- `support@example.org`

## Admin settings

The bridge settings page now also includes:

- `Mobile Request Email`
- `Mobile Token TTL (seconds)`

## Mobile publish

Request:

- `Authorization: Bearer <token>`
- multipart form data
- `draft`: JSON string
- `file[0]`, `file[1]`, ...: uploaded media

The portal validates the bearer token, checks the user permission model, and then performs the archive write using the server-side archive API credentials already configured in the plugin settings.

By default, the mobile app can stage uploads as private and surface them in a small review queue for staff approval.

## Mobile review queue

Reviewer-capable accounts can request pending private mobile uploads:

- `GET /wp-json/ravenkey/v1/mobile-review-items`

And approve a private item to make it public:

- `POST /wp-json/ravenkey/v1/mobile-review-items/<id>/approve`

Recommended production setup:

- keep the bridge read API key for normal archive reads and shortcode content
- configure a separate mobile publish API key for `mobile-publish` writes
- use an Omeka user or service account that is explicitly allowed to create items, media, and item sets

## Android status

The Android app now uses these endpoints for:

1. sign in
2. session restore
3. account requests
4. archive publishing
