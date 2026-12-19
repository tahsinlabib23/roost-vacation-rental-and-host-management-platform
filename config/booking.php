<?php

return [
    // A host has this long to answer a request before its dates are released.
    'request_expiry_hours' => 24,

    // Used until a host sets their own times in the check-in guide (application timezone).
    'check_in_time' => '14:00',
    'check_out_time' => '11:00',

    // Cleaning should end by this time when no guest arrives on the same day.
    'cleaning_end_time' => '18:00',

    // When each stay reminder becomes due, in hours before check-in or check-out.
    'reminders' => [
        'check_in_hours_before' => 24,
        'guidebook_hours_before' => 6,
        'departure_hours_before' => 18,
    ],

    // Matches the limit of the F2 calendar quote endpoint.
    'max_nights' => 60,
];
