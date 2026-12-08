<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Household Invitations
    |--------------------------------------------------------------------------
    |
    | Invitation links are single-use and expire after the configured number
    | of days. The raw token is emailed to the invitee and only a hash of
    | the token is stored in the database.
    |
    */

    'invitation_expiry_days' => (int) env('INVITATION_EXPIRY_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Timezone Fallback
    |--------------------------------------------------------------------------
    |
    | Household timezones are detected from the creating user's browser and
    | validated server-side. When detection fails or the supplied identifier
    | is invalid this IANA timezone is used instead.
    |
    */

    'fallback_timezone' => env('HOUSEHOLD_FALLBACK_TIMEZONE', 'UTC'),

];
