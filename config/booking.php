<?php

return [
    // A host has this long to answer a request before its dates are released.
    'request_expiry_hours' => 24,

    // "Check-in" for expiry purposes, in the application timezone.
    'check_in_time' => '14:00',

    // Matches the limit of the F2 calendar quote endpoint.
    'max_nights' => 60,
];
