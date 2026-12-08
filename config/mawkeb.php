<?php

/*
| MAWKEB platform settings. Secrets never belong here; only read them from env.
*/

return [

    /*
    | Staging-only account verification helper.
    |
    | Real outgoing email is not configured yet, so new merchants cannot receive
    | their verification link. When ALL of the following are true, the
    | verification page shows the signed link to the logged-in account owner:
    |   - MAWKEB_STAGING_VERIFY_LINK=true is set explicitly
    |   - Railway reports the environment name "staging"
    |   - no real mail transport is configured (mailer is "array" or "log")
    | It can never activate in a Railway production environment because the
    | environment-name check fails there, even if the flag is copied over.
    */
    'staging_verify_link' => filter_var(env('MAWKEB_STAGING_VERIFY_LINK', false), FILTER_VALIDATE_BOOLEAN)
        && env('RAILWAY_ENVIRONMENT_NAME') === 'staging',

    /*
    | Shipment integration. "none" until official carrier documentation and
    | credentials are provided; "mock" is for isolated tests only.
    */
    'carrier' => [
        'driver' => env('MAWKEB_CARRIER_DRIVER', 'none'),
        'max_attempts' => (int) env('MAWKEB_CARRIER_MAX_ATTEMPTS', 8),
    ],

];
