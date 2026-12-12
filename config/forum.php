<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted members
    |--------------------------------------------------------------------------
    |
    | An admin approves each discussion until its author has this many approved
    | ones. After that their discussions are public right away. Set it to 0 to
    | have every discussion approved, whoever wrote it.
    |
    */

    'trusted_after' => env('FORUM_TRUSTED_AFTER', 5),

    // How many discussions a page of the list shows.
    'per_page' => 12,

];
