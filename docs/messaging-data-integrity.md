# Messaging data integrity

Conversation history is protected from accidental deletion. A property, guest, host, or message sender referenced by messaging records cannot be hard-deleted until the related history is handled explicitly. Deleting a conversation intentionally deletes its messages.

Future account-deletion and property-deletion features must define an explicit archive, retention, or conversation-deletion workflow before attempting a hard delete. Hiding or unpublishing a property is safe because it does not delete the property record or its conversation history.

Participant foreign keys must always be derived by application code. Request data must never be mass-assigned into `property_id`, `guest_id`, `host_id`, `conversation_id`, or `sender_id`.

Each guest and host pair has exactly one conversation, enforced by a database unique constraint on `guest_id` and `host_id`. The conversation's `property_id` records only the property from which the guest first contacted that host. Searching another published property owned by the same host opens the existing conversation instead of creating another one.

## Sender-only message changes

- `MessagePolicy` permits message updates/deletions only for the actual sender who is still an authorized conversation participant with the correct role. A recipient or administrator does not receive those rights by virtue of their role. Scoped route-model binding also checks that the message belongs to the URL's conversation.
- `UpdateMessageRequest` trims text, accepts 1–2,000 characters, and rejects changes to sender/conversation IDs, retry UUID and server-owned timestamps. PATCH and DELETE routes require CSRF and the existing messaging mutation throttle.
- `MessagingService` locks the conversation and then the message, reauthorizes, and saves inside a transaction. Edits change body and set `edited_at` only when text changes. Creation/read timestamps and conversation ordering remain unchanged.
- Deleting one message **does not delete its row**: body becomes empty and `deleted_at` is set. Both participants receive `This message was deleted.` instead of the text. Editing it again is prohibited; repeated sender deletion is harmless. Normal history queries intentionally retain these rows; the model does not use the `SoftDeletes` trait.
- `original_body_hash` stores a SHA-256 fingerprint of the original sent body. The migration backfills existing rows, and new messages create the fingerprint automatically. It is hidden from normal serialization. A delayed retry with the original UUID/body returns the current edited/deleted message without duplication or restoring removed text; conflicting reuse still fails. This fingerprint is not message encryption.
- Whole-conversation deletion remains distinct: it physically deletes the conversation and cascades to all its message rows for both participants.

## Read responses and synchronization

`MessagingQueryService::messagePayload()` is shared by initial history, send/start responses and edit/delete responses. It substitutes the deleted notice and supplies management URLs only for the sender's live messages. Inbox previews substitute the same notice.

An `after_id` cursor finds new messages but cannot find changes to older IDs. The browser therefore also supplies `sync_ids` in batches of at most 100 distinct IDs. History responses include an `updates` array, scoped to the authorized conversation. Previously loaded older pages are reconciled too. JavaScript pauses stale polling during local mutations, keeps failed edit drafts, and uses text-safe DOM updates. Sender-only button visibility supports the UI; policy checks enforce security.
