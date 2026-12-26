# F11 final testing and demo data

## Start the local project

From the project directory:

```powershell
php artisan migrate
php artisan db:seed --class=VerificationDemoSeeder
php artisan serve --host=127.0.0.1 --port=8000
```

Open http://127.0.0.1:8000/login. Do not start a second server if this address is already running.

## Accounts and expected starting states

All initial passwords are `RoostDemo123!`. Rerunning the seeder does not reset passwords, uploads, progress, or review decisions. The following table describes the **first run**, not a reset command.

| Email | Role | Initial state | Access |
| --- | --- | --- | --- |
| f11.admin@example.test | Admin | Review account | Admin identity queue and amenity catalog |
| f11.email.guest@example.test | Guest | Email only; 1 of 3 | Locked; suitable for actual SMS testing |
| f11.email.host@example.test | Host | Email only; 1 of 3 | Locked |
| f11.ready@example.test | Guest | Email + phone; 2 of 3, no ID | Locked; ready for upload testing |
| f11.pending.guest@example.test | Guest | Pending passport review; 2 of 3 | Locked; leave for manual approval testing |
| f11.pending.host@example.test | Host | Pending NID review; 2 of 3 | Locked; leave for manual rejection testing |
| f11.rejected@example.test | Guest | Rejected passport; 2 of 3 | Locked; corrected upload permitted |
| f11.approved.guest@example.test | Guest | Approved; 3 of 3 | Guest features available |
| f11.approved.host@example.test | Host | Approved; 3 of 3 | Host features available |

These are synthetic local/testing fixtures. Seeded email/phone verification is **not evidence of real email or SMS delivery**. Images are labelled `DEMO ONLY - NOT A GOVERNMENT ID`. New demo accounts have no legacy exemption and are subject to the normal access middleware. The existing local exemptions stay unchanged. The seeder is refused outside local/testing and is not installed by the default DatabaseSeeder.

Reusable upload files are generated at:

```text
storage/app/private/identity-documents/demo-upload-samples/passport.png
storage/app/private/identity-documents/demo-upload-samples/national-id-front.png
storage/app/private/identity-documents/demo-upload-samples/national-id-back.png
```

Select these files from the upload picker for a demonstration. They are private generated data, not committed images. Uploading them does not approve an account automatically.

## 1. Email OTP before registration

1. Sign out and open `/register`; enter an unused email you control.
2. Request a verification code. The email contains a six-digit OTP, not a link.
3. Enter the code on the same Roost page in the same browser session. It expires after five minutes.
4. Successful verification opens `/register/details` with the verified email fixed. Finish registration within 30 minutes of verifying.
5. Check incorrect codes, five failed attempts, expired codes, replay, missing browser session, and the 60-second resend cooldown. A successfully sent replacement invalidates previous codes.
6. Only completing the full form creates an account. Account creation consumes the verified proof; email/role/verification metadata cannot be forged by the client.

Configure SMTP for real inbox delivery. The local `log` mailer is only for development. Do not expose OTPs or SMTP passwords in recordings or commit `.env`. Existing accounts must sign in; use an unused address for signup testing.

## 2. Real phone verification

1. Follow `f11-sms-setup.md` to start and configure the Android gateway. Use `f11.email.guest@example.test`.
2. Open `/verification/phone` and enter a phone number you control.
3. Request an SMS and enter its six-digit code. Expect 2 of 3 checks complete and no ID submission.
4. Try an incorrect code, five incorrect attempts, expiry after five minutes, and a resend after 60 seconds. Earlier codes must stop working after a successful resend.
5. Disconnect the gateway or use invalid credentials: an error must leave the account unverified. No fake-code fallback exists.

Live SMS receipt cannot be confirmed while the Android gateway is unavailable. Simulated gateway tests validate integration behavior but do not establish carrier delivery.

## 3. ID uploads and private previews

1. Use `f11.ready@example.test`; open `/verification/identity`.
2. Enter legal name `Demo Ready Guest`, select Passport, and upload the sample passport image. Expect Pending review and 2 of 3 checks complete.
3. Open the saved preview; it should load. Sign in as a different guest and try the same preview URL: access must be denied.
4. Use `f11.rejected@example.test` to check the rejection reason, corrected upload, and preserved submission history.
5. Check missing NID back image, unsupported files, an image over 5 MB, duplicate pending submissions, and attempts before phone verification. None should create an invalid submission.

## 4. Admin decisions

1. Sign in as `f11.admin@example.test`. Open `/admin/identity-requests`.
2. Search `f11.pending.guest@example.test`; inspect the private passport preview, confirm review, and approve.
3. As that guest, refresh `/verification`: expect 3 of 3, normal guest links, and no need for an extra manual activation.
4. Reject `f11.pending.host@example.test` with `Demo rejection: upload clearer front and back images.` Confirm that an empty reason is refused.
5. As that host, confirm the reason appears and resubmit both sample NID images. The old rejection should remain in history. Admin can approve the new request.
6. Try reviewing the old or already-decided request again. Its reviewer, time, and decision must not change.

## 5. Access and role checks

1. An email-only or pending user must be redirected from `/properties`, `/messages`, `/reviews`, `/discount-preview`, and `/wishlist` to verification. JSON requests should return 403 with `verification_required`.
2. `/dashboard`, `/verification`, `/account`, `/help`, own documents, and sign-out remain available.
3. Approved Guest can browse guest features but cannot create a host property or access admin review.
4. Approved Host can create/manage their own property but cannot review admin identity requests.
5. Check at desktop width and a narrow/mobile viewport: readable cards, navigation, upload inputs, private previews, and independent sidebar scrolling where needed.
6. Existing local exempt accounts should keep their F6/F10/F13/F15 workflows. Recheck chat access, review eligibility, cancellation confirmation, and discount previews with those existing fixtures.

## Verification method

F11 uses automatic email-OTP validation, SMS code verification, and **manual admin ID review followed by automatic role-based access**. It is not an automated government database/background check. Update the SRS's original automated-background-verification wording to match this agreed implementation. Host verification is also included in the agreed scope.

## Final automated validation

- Passed **202 tests with 1,747 assertions**: the existing regression suite plus nine temporary F11 checks. The concurrency group was excluded from this run.
- F11 checks covered email-first registration and fixed email, tampered/expired/reused links, phone codes and attempt limits, expiry/resend, gateway failure, private uploads, upload validation, duplicate prevention, admin rejection/resubmission/approval, access restrictions, and unlocking the same signed-in user after approval.
- Demo seeding was checked for safe reruns, preserved passwords and decisions, conflicting-role rollback with file cleanup, and refusal outside local/testing.
- Tests used the separate `roost_testing` database, simulated email/SMS clients, and temporary private storage. The temporary F11 test class and its images were removed afterward, as requested. Application verification rules were not bypassed.
- The local `roost` demo contains two pending requests, one rejected request, and two approved requests. The 21 existing local exemptions were preserved.
- Desktop/mobile manual testing was deferred at the user's request. Real inbox delivery and carrier SMS receipt remain unconfirmed until SMTP and the Android gateway are configured. No real government ID was used.

## Email OTP update

Email verification now uses a six-digit code entered on `/register`, not a signed link. Codes last five minutes, are stored as keyed hashes bound to the proof/email, allow five attempts, and cannot be replayed. A sent replacement invalidates previous proofs. After verification, the signup proof remains valid for 30 minutes. OTP input is excluded from flashed form data. The former GET link route is no longer available.

After this update, 197 tests passed with 1,515 assertions (concurrency group excluded), including four temporary OTP checks removed after execution. The permanent authentication tests were updated to use OTP confirmation. Chrome showed the OTP form and accepted a real SMTP code request; actual inbox receipt and the user's entered code still require confirmation.
