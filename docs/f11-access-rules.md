# F11 access rules

The authenticated route group uses `EnsureVerifiedAccount`. The middleware reads the current user from the database on every request and checks `User::isFullyVerified()`. It does not trust a session or request parameter claiming that verification is complete.

| Account state | Available access |
| --- | --- |
| New / pending / rejected guest or host | Locked overview, verification steps and own private documents, account details, help, and sign-out |
| Verified email + verified phone + latest ID approved | Existing features permitted by the account's guest/host role |
| Existing local account with recorded exemption | Existing role's features in the local environment; individual verification flags are not fabricated |
| Administrator | Admin review/catalog, account details, help, and sign-out; verification does not grant guest/host actions or create admin roles |

All other authenticated feature routes require verification, including messaging, reviews, stays, booking quotes and creation, cancellation, property setup/calendar, reservations, cleaning, discounts, notifications, and wishlist. HTML requests redirect to Verification; JSON requests return HTTP 403 with `code: verification_required`. Blocked writes do not run the feature controller.

Signup and login direct incomplete users to Verification. The overview remains accessible and displays a locked role-specific card. The sidebar hides main feature links while incomplete and keeps basic navigation available. After an admin approves the latest submission, the same logged-in user can immediately request their normal feature routes; refreshing reveals the unlocked links and buttons. No re-login or separate manual activation is needed.

The existing local exemptions still apply only when `APP_ENV=local`. They are never inferred from account age, email domains, or client-supplied values. New accounts do not receive them.

The wishlist routes are now inside the authenticated, verification-protected group and use a controller rather than route closures. Existing role-specific policies still apply after verification; an approved guest cannot create host listings or open admin pages.

Live SMS delivery still requires the Android gateway configuration described in `f11-sms-setup.md`. Final demo data and end-to-end checks are covered in Step 8.
