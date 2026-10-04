# BlinkIT authentication and interface migration

## Authentication

The official installed Sanctum package is used for hashed personal access tokens. The API keeps `/api/v1/web` and `/api/v1/mobile`.

| Endpoint group | Required credentials | Token ability |
| --- | --- | --- |
| Protected web endpoints | Laravel session cookie **and** matching user's Bearer token | `channel:web` |
| Protected mobile endpoints | Bearer token only | `channel:mobile` |

`tokenCheck:web` checks the session independently of the persistent Sanctum token. `tokenCheck:mobile` never authenticates via the web guard. Channel abilities restrict where a token works; the existing role/menu permission middleware still decides business authorization. No token/user/permission cache can keep revoked access alive.

The `web` middleware group is applied only to the web API prefix. This provides session, encrypted cookies, and CSRF explicitly, without making mobile requests stateful based on Origin/Referer. Do not enable a global stateful API middleware without preserving this separation.

Web flow:

1. GET `/sanctum/csrf-cookie`.
2. POST `/api/v1/web/auth/login` with username/password, cookies and `X-XSRF-TOKEN`.
3. Send `Authorization: Bearer <data.token>` alongside cookies on protected requests; send CSRF on mutations.
4. POST `/api/v1/web/auth/logout` to revoke the active token and invalidate the session.

The browser stores the additional token in `sessionStorage` under `blinkit_token`, so reload works within a tab and the token is removed when the tab closes. A new independent tab may require login. The HttpOnly session cookie remains managed by Laravel. Script-accessible tokens still require preventing XSS. The old localStorage token is discarded, and tokens in custom headers/body/query strings cannot authenticate.

Mobile flow: POST `/api/v1/mobile/auth/login`; use the returned token for `/auth/login/check`, `/auth/logout`, and future routes inside the mobile token group. No CSRF request or session cookie is needed. Enable **Allow mobile access** in User Manager for authorized accounts. Newly added `allow_mobile` columns default to false; existing values are preserved. Web token lifetime follows `SESSION_LIFETIME`; mobile lifetime is `SANCTUM_MOBILE_EXPIRATION` minutes (default 43200). Up to five tokens per channel are retained. Logout revokes the active token; changing a password revokes all tokens.

## Reset password

Existing reset URLs now use Laravel's password broker, `password_reset_tokens`, and the official reset notification. Reset URLs include email and a single-use expiring token. The Vue screens retain the existing `confirm_password` contract. Minimum password length is eight characters. Password changes invalidate old session access via a saved password fingerprint, even if a new token is supplied to an old session. Requests are throttled and the forgot-password response is generic.

Configure working `MAIL_*` settings to deliver actual mail. The notification is synchronous; no queue worker is required for this flow. Tests use fake notifications; preview uses the log mailer. Delivery to an external mailbox has not been tested.

Use a unique email address for each account. User Manager prevents duplicate email creation/updates; existing duplicate addresses should be resolved before using email reset for those accounts.

## Database and deployment

The additive migration `2026_10_04_000001_add_sanctum_authentication` adds Sanctum tokens with string owner IDs, password reset tokens, and missing `allow_mobile` / `remember_token` columns. It does not delete business data or the historical `personal_tokens` table. Legacy tokens are no longer accepted; all users must sign in again. Rollback retains user columns that may have existed before this migration.

The migration was applied to the configured local database. For other environments:

```sh
composer install
php artisan migrate --force
npm ci
npm run build
php artisan optimize:clear
```

Configure `APP_NAME="BlinkIT Project"`, `APP_URL`, `SESSION_DOMAIN` (null for same-host local development), HTTPS with `SESSION_SECURE_COOKIE=true` in production, and exact `CORS_ALLOWED_ORIGINS` when needed. Keep frontend and API on the same site for cookie authentication. No wildcard credentialed CORS is configured. The existing local Vite hot file/server is preserved; production must not deploy `public/hot`. Restart long-lived PHP/Octane workers after deployment.

Sample environment credentials have been replaced with placeholders. Existing local mail/database credentials are unchanged; only local APP_NAME was rebranded.

## Frontend and cleanup

Both production Vite entrypoints load Bootstrap 5 and DataTables/Buttons Bootstrap 5 from npm. The old Bootstrap/Popper distributions and Bootstrap 4 adapters were removed. Active pages no longer load Rukada's old application scripts, theme CSS, datepicker, switch or notification runtime. Shared icon assets remain. Modals use the Bootstrap 5 API with cleanup on Vue page unmount; tables keep jQuery because DataTables uses it.

New theme: responsive forest-green/lime BlinkIT navigation, overview, forms, cards, tables, login and password reset. Navigation cards reflect assigned modules, without invented metrics. Frontend utilities are normalized to `resources/js/utils`; PHP retains PSR-4-compatible `app/Http/Utils`.

Removed Vue pages: exhibition, employee, stock taking/open, visitor registration/print. Removed their unreachable components: asset barcode/search/file modal, asset dashboard charts, exhibitor profile/admin panel, old landing navigation, announcements, barcode/QR print, rent order components and example component. Removed unused landing/admin/user Blade shells and the unused example JS entry. These files had no reachable imports from either Vite entrypoint and no corresponding registered Vue routes. The static route catalog, database menu seed, and a read-only query of the configured local database all contain the four retained management modules (menu_group, role, sub_menu, user_manager). A database menu entry cannot load an unregistered Vue component; navigation now filters unknown route names. No database menu records were deleted.

Historical exports, jobs, email templates, and business migrations remain because they may be used outside the active UI. Domain words such as visitor in business email content are not replaced with application branding. Package dependencies used only by deleted Vue components were removed. Obsolete token middleware/model were removed after all active references migrated.

## Verification

`php artisan test --compact` exercises real token hashing, channel separation, session/token mismatch, expiry/revocation, disabled accounts, mobile permission, role permission changes, login throttling, password reset, logout and CSRF (explicitly enabled in the relevant tests). Database tests override the legacy MySQL connection with isolated in-memory SQLite; they never migrate the configured business database.

`npm run build` and `php artisan route:list` validate the frontend compilation and route registrations. Browser smoke checks use a disposable SQLite database and verify login, dashboard, table loading, Bootstrap modal, User Manager form, and responsive mobile navigation. External mail delivery and real-device mobile clients require environment-specific verification.


## Final UI review

The frontend-app-builder skill became available after the redesign was implemented. Its final review was applied to small accessibility/consistency fixes inside the existing BlinkIT design system; no new Image Gen concept or separately user-approved concept was created. Browser screenshots of the implemented design served as the review baseline, so this is an implementation comparison, not a claim of fidelity to an external approved concept.

| Review point | Evidence and outcome |
| --- | --- |
| Visible copy | BlinkIT brand, navigation, headings and sign-in/reset actions retained; breadcrumb now uses the API's correct `menu_sub` field. |
| Layout | Desktop sidebar and split login layout retained; 390×844 mobile collapses navigation and keeps wide tables scrollable within their container. |
| Typography | Headings, labels, table text and buttons use the shared theme scale rather than browser defaults. |
| Palette | Forest green, lime accent, white cards and pale workspace background remain consistent across login and admin. |
| Components | Bootstrap 5 modal opens/closes; DataTables search, pagination, and data loading render with the Bootstrap 5 adapter. |
| Accessibility | Unique form IDs, select labels, named permission checkboxes, dialog headings and action-button labels replace ambiguous/duplicated labels. |
| Interaction | Browser checks cover login, reload, navigation, modal, User Manager form, mobile menu, logout and reset request using the log mailer. No browser warnings/errors were reported in the inspected session. |

Final automated result: 14 tests / 63 assertions passed, production Vite build passed. SMTP delivery and real mobile-device integration remain environment-specific checks. Temporary preview database/server and QA references are removed after review; the final admin screenshot is retained as a handoff artifact.
