# Ravenkey Dev End-User Test Checklist

Use this checklist in **dev** while logged in as a **staff** user.

## 1. Staff Menu Visibility

- Log in with a staff account.
- Confirm the top menu shows `Staff` dropdown (not generic `Logins`).
- Confirm these links exist and open:
  - `Staff Console`
  - `Create Collection`
  - `Create Item`
  - `Archive Review`
  - `Review Submissions`
  - `Review Access Requests`
  - `Manage Users`
  - `Logout`
- Click `Logout` and confirm menu reverts to guest `Logins`.

## 2. Staff Console Routing

- Open `/staff-console/`.
- Confirm all cards/buttons route to **portal pages** (no `wp-admin` URLs):
  - create collection/item
  - archive review
  - submission review
  - access request review
  - manage users

## 3. Submission Queue Behavior

- Open `/staff-review-submissions/`.
- Confirm default view shows only active queue:
  - `pending_review`
  - `needs_followup`
- Change one item to `approved` and click `Save`.
- Confirm item drops from active queue on reload.
- Click `Show Resolved`; confirm approved item appears there.
- Confirm status pill colors change by status.

## 4. Access Request Queue Behavior

- Open `/staff-review-access-requests/`.
- Confirm active queue default view behavior.
- Change one request to `approved` or `rejected`.
- Confirm it drops from active queue after save/reload.
- Use `Show Resolved` to confirm resolved entries appear.
- Confirm status pill colors reflect status.

## 5. Manage Users

- Open `/staff-manage-users/`.
- Change one test user role (non-critical account).
- Click `Update Role`.
- Confirm success message and persisted role after refresh.

## 6. Create Collection (Phase 1)

- Open `/staff-create-item-set/`.
- Confirm fields render:
  - title
  - community
  - description
  - publish checkbox
  - resource template dropdown
- Create a test collection (unpublished preferred first).
- Confirm success feedback appears.
- Open created collection link from feedback.
- Confirm collection renders in portal detail view.

## 7. Create Item (Phase 1)

- Open `/staff-create-item/`.
- Confirm fields render:
  - title
  - collection select
  - resource template select
  - resource class select
  - type/community/date/creator/contributor/description
  - publish checkbox
- Create a test item (prefer linked to test collection).
- Confirm success feedback appears.
- Open created item link from feedback.
- Confirm item renders in portal detail view.

## 8. Template/Class Loading

- On create pages, confirm dropdowns load real options:
  - template dropdown not only “No template”
  - class dropdown not only “No class”
- Create at least one item with template/class selected.
- Confirm create succeeds.

## 9. Archive Review Workflow

- Open `/staff-archive-review/`.
- Confirm unpublished item queue loads.
- Approve one unpublished test item.
- Confirm item disappears from pending queue on reload.

## 10. Portal-Only Navigation

- During all workflows, confirm no routine action redirects to:
  - Omeka admin UI
  - WordPress admin UI
- Spot-check archive browse/detail:
  - `/archive-items/`
  - `/archive-item-sets/`
  - `/archive-item/?id=...`
  - `/archive-item-set/?id=...`
- Confirm flows stay portal-native.

## 11. Guest/Non-Staff Guardrails

- In incognito/logged out, open:
  - `/staff-console/`
  - `/staff-create-item/`
  - `/staff-create-item-set/`
  - `/staff-review-submissions/`
  - `/staff-review-access-requests/`
  - `/staff-manage-users/`
- Confirm access-required guard messaging appears.
- Confirm staff API endpoints are blocked for guests (`401` expected).

---

## Suggested Result Format

Record each section with:

- `PASS` or `FAIL`
- notes
- screenshots or URLs if anything looks off
