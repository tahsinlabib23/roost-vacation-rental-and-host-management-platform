# F11 admin identity review

The local review account is created with:

```powershell
php artisan db:seed --class=IdentityReviewAdminSeeder
```

Initial local credentials: `f11.admin@example.test` / `RoostDemo123!`.
The seeder refuses production, preserves an existing admin's password, and never promotes an existing guest or host account with the same email.

1. As a guest or host, open **Verification → View identity verification** and submit sample document images. New accounts need verified email and phone first. Existing local-exempt accounts can test uploads without losing their exemption.
2. Sign out and sign in as the local admin. The dashboard opens **Identity requests** at `/admin/identity-requests`.
3. Search by applicant name, legal name, or email. The initial queue shows pending submissions. Use the status filter for approved, rejected, or all submissions.
4. Open a request. Check the private image previews, legal name, document type, and actual email/phone statuses. NIDs require both images; passports require the photo page.
5. Confirm that you reviewed the documents, then either approve or reject. Rejection requires a reason of up to 1,000 characters. Server time and the signed-in admin are recorded automatically.
6. Sign back in as the applicant. Rejection displays the reason and permits a new submission with new images. The previous record and documents stay in history. Approval marks the identity check complete; a normal account with verified email/phone reaches 3 of 3.

A saved decision cannot be edited. Duplicate or conflicting requests do not overwrite it. An older submission cannot be reviewed when a newer one exists. Missing required images or incomplete prerequisites prevent approval, but an admin can reject with instructions to fix the problem.

Local exemptions remain labelled as exemptions; they are not evidence of email, phone, or ID verification. F11 Step 7 enforces verification on normal feature routes. After approval, a fully verified applicant can use their role's features in the same session; refreshing updates the interface.

The admin can also reach the existing amenity catalog from the sidebar. This review area is separate from F20's planned general oversight dashboard.
