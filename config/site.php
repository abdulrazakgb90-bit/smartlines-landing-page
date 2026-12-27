<?php

return [
    /*
    | The clock the team works in. Publish and schedule times typed in the admin are read
    | in this zone, whatever APP_TIMEZONE is, and shown back in it.
    */
    'timezone' => 'Asia/Riyadh',

    /*
    | Everyone who opens /admin must have confirmed two-factor authentication (PRD section 2).
    | Only switch off for local development (ADMIN_REQUIRE_2FA=false).
    */
    'require_two_factor' => (bool) env('ADMIN_REQUIRE_2FA', true),
];
