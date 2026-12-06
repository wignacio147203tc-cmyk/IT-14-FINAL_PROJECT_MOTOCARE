<?php

return [
    // Shop hours: one booking slot per hour. Each slot accepts as many
    // motorcycles as there are active mechanics on duty.
    'slots' => ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'],

    // How many days ahead a rider may book.
    'booking_days_ahead' => 30,

    // Send a PMS reminder this many days / km before the service is due.
    'reminder_days_before' => 7,
    'reminder_km_before' => 300,

    // CSV / Excel import limits (Section 8.3)
    'import_max_kb' => 5120,
    'import_max_rows' => 500,
];
