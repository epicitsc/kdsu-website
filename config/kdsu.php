<?php

return [
    /*
    | URL path of the admin dashboard. Changing it (e.g. ADMIN_PATH=kds-admin)
    | reduces noise from automated scanners; it is NOT a replacement for the
    | other security controls.
    */
    'admin_path' => env('ADMIN_PATH', 'admin'),

    /* Admin sessions end after this many minutes of inactivity. */
    'admin_idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 60),

    /* Require 2FA (authenticator app) for the Admin role. */
    'require_admin_2fa' => (bool) env('REQUIRE_ADMIN_2FA', true),

    /* Delete "suspicious" interest registrations older than this many days (0 = never). */
    'purge_suspicious_after_days' => (int) env('PURGE_SUSPICIOUS_AFTER_DAYS', 90),

    /* The test-suite skips live DNS lookups unless this is enabled. */
    'dns_checks_in_tests' => false,
];
