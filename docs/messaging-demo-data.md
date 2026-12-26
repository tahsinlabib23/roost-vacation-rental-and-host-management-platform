# F6 messaging demo data

The messaging demo seeder is an explicit local/testing fixture. It is intentionally not called by `DatabaseSeeder` and refuses to run in other environments.

Run it with:

```powershell
php artisan db:seed --class=MessagingDemoSeeder
```

All demo users use the local-only password `RoostDemo123!`:

- `f6.guest1@example.test` and `f6.host1@example.test` have a conversation with more than 50 messages for inbox, unread-state, and history-pagination checks.
- `f6.guest2@example.test` and `f6.host2@example.test` have no conversation, so they demonstrate the first-contact flow.
- Published and draft properties are included so guest search can verify that drafts never appear.

Messaging uses one conversation per guest-host pair. Searching another property owned by a host opens the pair's existing conversation; the stored property remains the context from which that conversation originally started.

The seeder updates reserved `f6.*@example.test` accounts/passwords, stable demo properties and the main sample conversation. Rerunning does not multiply its stable-UUID messages, but it deliberately deletes the second guest–Nadia conversation to restore a first-contact example. Do not rerun it merely to test message actions or expect it to reset an edited/deleted seeded message. These credentials and records must never be used as production data. F11 access still requires approved verification or an existing local exemption; this seeder alone does not grant verification.

## Test message editing and deletion

1. Start the server with `php artisan serve` and open `/messages`. Use Chrome normal/Incognito windows for the two actors, or sign out/in sequentially. Hard-refresh after CSS/JS changes.
2. Guest: `f6.guest1@example.test`; host Maya Rahman: `f6.host1@example.test`. Both initial passwords are `RoostDemo123!`.
3. Open their existing conversation, or search Maya Rahman / Maya Garden Cottage if first contact is needed. Send a fresh disposable message: `QA arrival: 2 PM.`
4. On the sender's message, open ⋯ → Edit message → change to `QA arrival: 3 PM.` → Save changes. Both users should see the changed text and Edited label, including after reloading. Cancel should preserve the saved text.
5. Open ⋯ → Delete message. Cancel once, then confirm. Both users should see `This message was deleted.`; its original text is cleared and the row remains. There are no edit/delete controls on the notice or on incoming messages.
6. Repeat with Maya sending her own reply. Both roles can manage their own messages, but neither can change the other's messages. Check older-loaded messages and mobile layout too.

The separate **Delete conversation** button removes the entire thread for both users. Test it last on a disposable conversation.
