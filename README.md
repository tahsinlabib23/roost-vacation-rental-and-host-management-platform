# Roost

Roost is a Laravel and MySQL vacation rental and host management project. It
includes account registration, host and guest dashboards, host property setup,
date-based availability and nightly pricing, photo galleries, and an
administrator-managed amenity and safety catalog.

## Stack

- PHP 8.3 or newer
- Laravel 13
- MySQL
- Blade views with server-rendered HTML and CSS

Laravel is the main application and backend. The app uses Laravel's session
authentication and Eloquent models, so there is no separate API server or
JavaScript frontend framework to maintain.

## Run locally

Install PHP 8.3+, Composer, and MySQL. In the project folder:

1. Install the PHP dependencies:

~~~powershell
   composer install
~~~

2. Create a local environment file and application key:

~~~powershell
   Copy-Item .env.example .env
   php artisan key:generate
~~~

3. Create the MySQL database and set DB_USERNAME and DB_PASSWORD in .env for
   your local MySQL account:

~~~sql
   CREATE DATABASE roost CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
~~~

4. Start MySQL in XAMPP (or your local MySQL service), then create the tables
and the initial amenity catalog:

~~~powershell
   php artisan migrate
   php artisan serve
~~~

5. Open http://127.0.0.1:8000/register and create a host or guest account.
   Hosts can choose **Add a place** from their dashboard to create a draft or
   publish a listing. Publishing requires a description, room and bed setup,
   and at least one photo.

Uploaded listing photos are stored under `public/uploads/properties`. The
upload directory is ignored by Git, and no storage symlink is needed.

## Amenity catalog administration

Public registration only permits host and guest roles. To grant catalog access
to a trusted administrator, first register that account, then change its role
in the local `roost` database. For example, in phpMyAdmin's SQL tab:

~~~sql
UPDATE users SET role = 'admin' WHERE email = 'your-admin-email@example.com';
~~~

Sign in as that account and open **Amenity catalog** in the navigation (or visit
`/admin/amenity-catalog`). Admins can add and edit categories and items, and
deactivate items without removing them from existing property records.

## MVC map

- Models: app/Models, including users, properties, rooms, photos, amenities,
  bookings, conversations, and promotions
- Views: resources/views/auth, resources/views/dashboard.blade.php, and
  resources/views/properties, resources/views/admin, and resources/views/layouts
- Controllers: app/Http/Controllers, including host property setup and the
  administrator amenity catalog
- Routes: routes/web.php
- Database: database/migrations

The sign-in and registration forms use Laravel validation, CSRF protection,
password hashing, session regeneration, and login throttling. Public
registration only permits host and guest roles. Staff and co-host permissions
are outside this login and dashboard starter.

The host setup wizard stores property details, room and bed layouts, amenities,
and an image gallery. Drafts can be edited before publishing. Hosts can manage
date-based availability and nightly price overrides from each property's
calendar. Pending requests and confirmed bookings stay unavailable in quotes.

Guests book from **Find a place**. Instant Book places confirm right away; other
places send the host a request that expires after 24 hours, or at check-in if
that is sooner. Expired requests release their dates immediately. Run
`php artisan schedule:work` (or `php artisan bookings:expire-requests`) to mark
them cancelled. Demo data: `php artisan db:seed --class=BookingDemoSeeder`.

Hosts answer requests from **Reservations**, where they can see the guest's
profile and past host reviews, approve, decline with a reason, or mark a stay
completed from its check-out date. Completing a stay is what lets both sides
review it. Demo data: `php artisan db:seed --class=ReservationDemoSeeder`.

Each place has a **Check-in guide** with its times, arrival steps, Wi-Fi, house
rules and departure steps. Confirming a stay issues a 6-digit access code that
works from check-in to check-out; hosts can replace or revoke it from the
reservation. No real lock is contacted. Codes and Wi-Fi passwords are encrypted
with `APP_KEY`, so changing that key makes existing ones unreadable. Demo data:
`php artisan db:seed --class=CheckInDemoSeeder`.

Confirming a stay also schedules a cleaning on its check-out date. Hosts assign
their own cleaner contacts and track the work from **Cleaning**. When the next
guest arrives the same day, the cleaning is flagged as a same-day turnover and
must end by check-in time; otherwise it ends by `cleaning_end_time` in
`config/booking.php`. Demo data: `php artisan db:seed --class=TurnoverDemoSeeder`.

Guests with a confirmed stay get three automatic reminders, in **Notifications**
and by email: check-in (24 hours before), house guidebook (6 hours before
check-in) and departure (18 hours before check-out). Change the hours in
`config/booking.php`. `php artisan schedule:work` sends them every 15 minutes, or
run `php artisan roost:send-stay-reminders`. Each is sent once per stay. With the
`log` mailer, emails, including access codes and Wi-Fi passwords, are written to
`storage/logs/laravel.log`. Demo data:
`php artisan db:seed --class=StayReminderDemoSeeder`.

## Class Diagram (Group 9)

```mermaid
classDiagram
    %% Identity & Roles
    class User {
        -int id
        -String email
        -String phone_number
        -AccountRole role
        -ProfileStatus profile_status
        -boolean is_suspended
        +updateProfile() void
        +authenticate() boolean
        +hasPropertyPermission(Property property, String permission) boolean
    }
    class ReservationService {
        <<F5 - Host Booking Approval & Reservations>>
        +listFor(Property property) array
        +guestProfile(Booking booking) User
        +approve(Booking booking) void
        +reject(Booking booking) void
        +complete(Booking booking) void
    }
    class IdentityVerification {
        <<F11 - Guest Identity Verification>>
        -int user_id
        -String legal_name
        -DocumentType document_type
        -String front_path
        -String back_path
        -VerificationStatus status
        -DateTime reviewed_at
        -int reviewing_admin_id
        +submit() void
        +review() void
    }
    class RegistrationEmailVerification {
        -String email
        -DateTime verified_at
        -String token_hash
    }
    class PhoneVerificationChallenge {
        -int user_id
        -String phone_number
        -DateTime verified_at
        -String challenge_hash
    }

    %% Property & Booking
    class Property {
        <<F1 - Host Property Listing>>
        -int id
        -int host_id
        -String title
        -Address location
        -String description
        -Money nightly_rate
        -int guest_capacity
        -int minimum_nights
        -boolean instant_book
        -JSON cancellation_policy
        -Decimal latitude
        -Decimal longitude
    }
    class PropertyRoomLayout {
        -String roomName
        -List~Bed~ bedConfigurations
        -Integer maxOccupancy
        +addBed() void
        +removeBed() void
        +addPhoto() void
    }
    class PropertyPhoto {
        -int property_id
        -String path
        -int sort_order
    }
    class PropertyRoom {
        -int property_id
        -String name
        -String room_type
        -int sort_order
    }
    class PropertyRoomBed {
        -int room_id
        -String bed_type
        -int quantity
    }
    class PropertyCalendarDay {
        -int property_id
        -Date date
        -boolean is_available
        -Money nightly_override
        -int minimum_nights
        -String block_reason
    }
    class Booking {
        <<F4 - Guest Booking & Instant Book>>
        -int id
        -int guest_id
        -int property_id
        -Date check_in
        -Date check_out
        -int guest_count
        -BookingStatus status
        -Money subtotal
        -Money discount
        -Money total
        -DateTime created_at
        -DateTime confirmed_at
        -DateTime expires_at
        -DateTime decided_at
        +book() Booking
    }
    class PropertyPricingService {
        <<F2 - Calendar Availability & Pricing>>
        -int property_id
        -DateRange date_range
        +quote() array
        +calendarForMonth() array
        +update() void
        +updateMinimumStay() void
    }

    %% Guest Experience
    class PropertySearchService {
        <<F3 - Advanced Search & Geo Filters>>
        +search(array filters, int perPage) array
    }
    class WishlistCollection {
        <<F18 - Guest Wishlist & Neighborhood Collections>>
        -int id
        -int guest_id
        -String name
        -String neighborhood
        -boolean is_public
        -String share_token
        +ensureShareToken() String
        +add() void
        +remove() void
        +updateItem() void
    }
    class WishlistItem {
        -String note
        -Integer priority
    }
    class Review {
        <<F10 - Two-Way Review & Rating>>
        -int booking_id
        -int property_id
        -int reviewer_id
        -int reviewee_id
        -UserRole reviewer_role
        -int host_rating
        -String host_review
        -int property_rating
        -String property_review
    }
    class ReviewService {
        -int edit_window_days
        +submit(Review review) void
        +update(Review review) void
        +delete(Review review) void
    }
    class PublishedReviewReader {
        +aggregateForProperty(Property property) array
    }
    class ReviewEligibility {
        +canEditOrDelete(Review review) boolean
    }
    class Conversation {
        <<F6 - Secure Guest-Host Messaging>>
        -int guest_id
        -int host_id
        -int property_id
        +startConversation() Conversation
    }
    class Message {
        -int conversation_id
        -int sender_id
        -String body
        -boolean is_read
        -DateTime edited_at
        -DateTime deleted_at
        -String original_body_hash
        +sendMessage() void
        +markRead() void
        +updateMessage() void
        +deleteMessage() void
    }

    %% Operations & Finance
    class HostLedgerEntry {
        <<F12 - Host Earnings & Payout Ledger>>
        -int host_id
        -int booking_id
        -int property_id
        -int payout_batch_id
        -Money amount
        -LedgerEntryType entry_type
        +recordBookingEarnings() void
        +recordDepositCapture() void
        +getSummaryForHost() array
        +requestPayout() PayoutBatch
    }
    class PayoutAccount {
        -PayoutMethod method
        -String accountLabel
        -String maskedIdentifier
        -boolean isDefault
    }
    class PayoutBatch {
        -String referenceCode
        -Money amount
        -PayoutStatus status
        -DateTime paidAt
    }
    class SecurityDeposit {
        <<F7 - Damage Deposit & Security Hold>>
        -int booking_id
        -Money hold_amount
        -Money claimed_amount
        -Money released_amount
        -HoldStatus status
        +placeHold() void
        +releaseFull() void
        +submitClaim() void
        +disputeClaim() void
        +resolveDeposit() void
    }
    class SecurityDepositEvent {
        -DepositAction action
        -Money amount
        -String notes
        -DateTime createdAt
    }
    class AccessCode {
        <<F8 - Digital Check-In & Access Codes>>
        -int booking_id
        -String code_hash
        -DateTime valid_from
        -DateTime valid_until
        -DateTime revoked_at
        -int issued_by
        +provisionForBooking() void
        +regenerateCode() void
        +revokeCode() void
        +endAccess() void
    }
    class PropertyCheckInGuide {
        -int property_id
        -String instructions
        +save() void
    }
    class CleaningTask {
        <<F9 - Cleaning & Turnover>>
        -int booking_id
        -Date scheduled_date
        -Time window_start
        -Time window_end
        -boolean has_custom_window
        -boolean is_same_day_turnover
        -int next_booking_id
        -TaskStatus status
        -DateTime started_at
        -DateTime completed_at
        +scheduleForBooking() void
        +cancelForBooking() void
        +refreshWindows() void
        +updateTask() void
    }
    class Cleaner {
        -String name
        -String contact
    }

    %% Trust & Communication
    class BookingCancellation {
        <<F13 - Flexible Cancellation Policy>>
        -int booking_id
        -int actor_id
        -String type
        -String reason
        -JSON policy_snapshot
        -Money original_amount
        -Decimal refund_percentage
        -Money refund_amount
        -Money retained_amount
        +preview() array
        +details() array
        +cancel() void
    }
    class Promotion {
        <<F15 - Promotional Coupons & Discounts>>
        -int host_id
        -int property_id
        -DiscountType discount_type
        -Decimal value
        -DateTime valid_from
        -DateTime valid_until
        -JSON minimum_conditions
        -PromotionStatus status
        +calculate() array
        +apply() void
    }
    class Dispute {
        <<F14 - Dispute Resolution & Mediation>>
        -int id
        -String reference_code
        -int booking_id
        -int property_id
        -int opener_id
        -int opposing_user_id
        -int deposit_id
        -int admin_id
        -String category
        -String priority
        -DisputeStatus status
        +openDispute() void
        +escalateToAdmin() void
        +assignMediator() void
        +resolveDispute() void
        +reopenDispute() void
    }
    class DisputeMessage {
        -int dispute_id
        -int sender_id
        -String entry_type
        -String body
        -String attachment_path
        -boolean is_internal
    }
    class StayReminder {
        <<F19 - Stay Reminders & Notifications>>
        -int booking_id
        -int recipient_id
        -String reminder_type
        -DateTime scheduled_for
        -DateTime sent_at
        -ReminderStatus status
        -String error_message
        +dispatchDueReminders() void
        +window() array
        +isDue() boolean
        +statusFor() ReminderStatus
    }

    %% Administration
    class PropertyCoHost {
        <<F16 - Co-Host Management & Permissions>>
        -int property_id
        -int owner_id
        -int co_host_id
        -String invited_email
        -boolean can_manage_listing
        -boolean can_manage_bookings
        -boolean can_manage_messages
        -boolean can_manage_promotions
        -boolean can_manage_deposits
        -boolean can_view_earnings
        -DateTime invited_at
        -DateTime accepted_at
        -DateTime revoked_at
        +invite() void
        +accept() void
        +decline() void
        +updatePermissions() void
        +revoke() void
        +destroy() void
    }
    class AmenityCategory {
        <<F17 - Amenity & Safety Taxonomy>>
        -String name
        -String slug
        -String description
        -int sort_order
        -boolean is_active
        +create() AmenityCategory
    }
    class Amenity {
        -int category_id
        -String name
        -String slug
        -String description
        -int sort_order
        -boolean is_active
    }
    class AdminAnalyticsService {
        <<F20 - Platform Oversight & Analytics>>
        +getPlatformMetrics() array
        +markPayoutPaid(PayoutBatch batch) void
        +toggleUserSuspension(User user) void
        +togglePropertyStatus(Property property) void
        +undoModerationAction() void
    }
    class ModerationAction {
        -int acting_admin_id
        -String target_type
        -int target_id
        -String action
        -String reason
        -DateTime created_at
    }

    %% Relationships
    User "1" --> "0..*" Property : hosts
    User "1" --> "0..*" Booking : books
    User "1" --> "0..*" IdentityVerification : submits
    User "1" --> "0..*" WishlistCollection : owns
    User "1" --> "0..*" PayoutAccount : owns
    User "1" --> "0..*" PayoutBatch : requests
    User "1" --> "0..*" HostLedgerEntry : earns
    User "1" --> "0..*" PropertyCoHost : delegates
    User "1" --> "0..*" ModerationAction : performs
    Property "1" *-- "0..*" PropertyPhoto : has
    Property "1" *-- "0..*" PropertyRoom : has
    PropertyRoom "1" *-- "0..*" PropertyRoomBed : has
    Property "1" *-- "0..*" PropertyCalendarDay : configures
    Property "1" --> "0..1" PropertyCheckInGuide : has
    Property "1" --> "0..*" PropertyCoHost : delegates
    Property "1" --> "0..*" Promotion : offers
    Property "1" --> "0..*" Booking : receives
    Property "0..*" --> "0..*" Amenity : includes
    AmenityCategory "1" *-- "0..*" Amenity : contains
    Booking "1" --> "0..1" SecurityDeposit : holds
    Booking "1" --> "0..1" AccessCode : provisions
    Booking "1" --> "0..*" CleaningTask : schedules
    Booking "1" --> "0..1" BookingCancellation : cancels
    Booking "1" --> "0..2" Review : enables
    Booking "1" --> "0..*" StayReminder : triggers
    Booking "1" --> "0..*" HostLedgerEntry : records
    SecurityDeposit "1" *-- "0..*" SecurityDepositEvent : logs
    SecurityDeposit "1" --> "0..*" Dispute : may open
    Dispute "1" *-- "0..*" DisputeMessage : contains
    Conversation "1" *-- "0..*" Message : contains
    WishlistCollection "1" *-- "0..*" WishlistItem : contains
    Property "1" --> "0..*" WishlistItem : saved_in
    PayoutAccount "1" --> "0..*" PayoutBatch : receives
    PayoutBatch "1" --> "0..*" HostLedgerEntry : settles
    Cleaner "0..1" --> "0..*" CleaningTask : assigned_to
    ReservationService ..> Booking : manages
    PropertyPricingService ..> PropertyCalendarDay : calculates
    PropertySearchService ..> Property : queries
    ReviewService ..> Review : manages
    PublishedReviewReader ..> Review : aggregates
    ReviewEligibility ..> Review : authorizes
    AdminAnalyticsService ..> ModerationAction : logs
```
