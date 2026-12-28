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
    class UserAccount {
        -UUID id
        -String email
        -String phone
        -String profileStatus
        +updateProfile() void
        +authenticate() boolean
    }
    class Guest {
        -JSON preferences
        -Decimal trustScore
        +searchListings() List~Property~
        +createBooking() Booking
    }
    class HostBookingApproval {
        <<Feature 5>>
        -List~Booking~ pendingRequests
        -BookingStatus reservationStatus
        -Guest guestProfile
        +reviewRequest() void
        +approveBooking() void
        +declineBooking() void
    }
    class GuestIdentityVerification {
        <<Feature 11>>
        -UUID verificationId
        -File governmentIdDocument
        -boolean emailVerified
        -boolean phoneVerified
        +uploadGovernmentId() void
        +validateContactInfo() boolean
        +runBackgroundCheck() boolean
    }

    %% Property & Booking
    class HostPropertyListing {
        <<Feature 1>>
        -UUID propertyId
        -Address address
        -ListingStatus status
        -List~Photo~ photoGallery
        +configureRooms() void
        +configureBeds() void
        +publishListing() void
    }
    class PropertyRoomLayout {
        -String roomName
        -List~Bed~ bedConfigurations
        -Integer maxOccupancy
        +addBed() void
        +removeBed() void
        +addPhoto() void
    }
    class GuestBookingInstantBook {
        <<Feature 4>>
        -UUID bookingId
        -BookingMode bookingMode
        -BookingStatus status
        -DateTime requestedAt
        +submitRequest() void
        +instantBook() void
        +confirm() void
    }
    class CalendarAvailabilityPricing {
        <<Feature 2>>
        -DateRange dateRange
        -Money nightlyRate
        -Integer minimumStayNights
        -Set~Date~ blockedDates
        +setSeasonalRate() void
        +blockDates() void
        +calculateNightlyPrice() Money
    }

    %% Guest Experience
    class AdvancedSearchGeoFilters {
        <<Feature 3>>
        -GeoPoint location
        -Date checkIn
        -Date checkOut
        -Integer guestCount
        -Range~Money~ priceRange
        +searchByLocation() List~Property~
        +filterByCapacity() List~Property~
        +filterByAmenity() List~Property~
    }
    class GuestWishlistNeighborhoodCollections {
        <<Feature 18>>
        -UUID wishlistId
        -String name
        -List~Property~ savedProperties
        -Visibility visibility
        +saveProperty() void
        +organizeCollection() void
        +shareWishlist() void
    }
    class TwoWayReviewRating {
        <<Feature 10>>
        -UUID reviewId
        -User author
        -User subject
        -Integer score
        +submitGuestReview() void
        +submitHostReview() void
        +calculateRating() Decimal
    }
    class SecureGuestHostMessaging {
        <<Feature 6>>
        -UUID threadId
        -List~User~ participants
        -List~Message~ messages
        -boolean encrypted
        +sendSecureMessage() void
        +shareHouseRules() void
        +supportStay() void
    }

    %% Operations & Finance
    class HostEarningsPayoutLedger {
        <<Feature 12>>
        -Money grossEarnings
        -Money platformFee
        -Money netPayout
        -PayoutStatus payoutStatus
        +recordEarning() void
        +calculateNetPayout() Money
        +issueHostPayout() void
    }
    class DamageDepositSecurityHold {
        <<Feature 7>>
        -Money amount
        -UUID holdId
        -HoldStatus authorizationStatus
        +preAuthorize() void
        +releaseHold() void
        +submitDamageClaim() void
    }
    class DigitalCheckInAccessCodes {
        <<Feature 8>>
        -String accessCode
        -String smartLockId
        -String checkInInstructions
        +provisionAccessCode() void
        +deliverInstructions() void
        +revokeCode() void
    }
    class CleaningTurnoverScheduler {
        <<Feature 9>>
        -UUID taskId
        -DateTimeRange checkoutWindow
        -DateTimeRange checkinWindow
        -CleaningCrew crew
        +scheduleTurnover() void
        +assignCrew() void
        +markComplete() void
    }

    %% Trust & Communication
    class FlexibleCancellationPolicy {
        <<Feature 13>>
        -PolicyTier tier
        -Integer noticePeriodHours
        -JSON refundRules
        +calculateRefund() Money
        +enforcePolicy() void
        +updatePolicy() void
    }
    class PromotionalCouponDiscounts {
        <<Feature 15>>
        -String code
        -DiscountType discountType
        -Decimal value
        -DateRange validPeriod
        +createCoupon() void
        +validateCoupon() boolean
        +applyDiscount() Money
    }
    class DisputeResolutionMediation {
        <<Feature 14>>
        -UUID caseId
        -String reason
        -DisputeStatus status
        -String resolution
        +openCase() void
        +submitEvidence() void
        +mediate() void
        +closeCase() void
    }
    class StayRemindersNotificationEngine {
        <<Feature 19>>
        -UUID notificationId
        -NotificationChannel channel
        -DateTime triggerAt
        -String template
        +scheduleCheckInReminder() void
        +sendHouseGuidebook() void
        +sendDepartureGuidelines() void
    }

    %% Administration
    class CoHostPermissionsDelegation {
        <<Feature 16>>
        -HostRole role
        -Set~Permission~ permissions
        -DateTime effectiveFrom
        +grantAccess() void
        +updatePermissions() void
        +revokeAccess() void
    }
    class AmenitySafetyTaxonomy {
        <<Feature 17>>
        -AmenityCategory category
        -boolean safetyFlag
        -Set~String~ accessibilityTags
        +createCategory() void
        +classifyAmenity() void
        +listSafetyFeatures() List~String~
    }
    class PlatformAdminOversightAnalytics {
        <<Feature 20>>
        -Money grossMerchandiseValue
        -Integer activeInventory
        -Money commissionRevenue
        -DateRange reportPeriod
        +calculateGMV() Money
        +trackInventory() Integer
        +generateAnalyticsDashboard() Report
    }

    %% Relationships
    UserAccount "1" --> "1..*" HostPropertyListing : owns
    UserAccount "1" --> "0..*" GuestIdentityVerification : requires
    UserAccount "1" --> "0..*" CoHostPermissionsDelegation : delegates
    Guest "1" --> "0..*" GuestBookingInstantBook : creates
    Guest "1" --> "0..*" AdvancedSearchGeoFilters : searches
    Guest "1" --> "0..*" GuestWishlistNeighborhoodCollections : organizes
    HostBookingApproval "1" --> "0..*" GuestBookingInstantBook : receives
    HostPropertyListing "1" *-- "1..*" PropertyRoomLayout : contains
    HostPropertyListing "1" --> "1" CalendarAvailabilityPricing : priced by
    HostPropertyListing "1" --> "0..*" AmenitySafetyTaxonomy : uses
    HostPropertyListing "1" --> "0..*" PromotionalCouponDiscounts : offers
    GuestBookingInstantBook "1" --> "0..2" TwoWayReviewRating : enables
    GuestBookingInstantBook "1" --> "0..1" DamageDepositSecurityHold : holds
    GuestBookingInstantBook "1" --> "1" FlexibleCancellationPolicy : governed by
    GuestBookingInstantBook "1" --> "0..1" DigitalCheckInAccessCodes : triggers
    GuestBookingInstantBook "1" --> "0..*" StayRemindersNotificationEngine : triggers
    DamageDepositSecurityHold "1" --> "0..*" HostEarningsPayoutLedger : settles
    DamageDepositSecurityHold "1" --> "0..*" DisputeResolutionMediation : may open
    SecureGuestHostMessaging "1" --> "0..*" GuestBookingInstantBook : supports
    CleaningTurnoverScheduler "1" --> "0..*" GuestBookingInstantBook : supports
    PlatformAdminOversightAnalytics "1" --> "0..*" HostEarningsPayoutLedger : aggregates
    PlatformAdminOversightAnalytics "1" --> "0..*" HostPropertyListing : reports
```
