<?php

return [
    // The same answer for every valid registration, whatever happened to the email (domain invariant 3).
    'RegistrationReceived' => 'We received your request. An email is on its way to your address.',
    'EmailVerified' => 'Your email is confirmed. An administrator will review your request and reply by email.',
    'ReapplicationReceived' => 'Your updated request was sent to the administrator for review.',
    'RegistrationApproved' => 'The request was approved, and its owner was emailed.',
    'RegistrationRejected' => 'The request was rejected, and the reason was emailed to its owner.',
    'AccountDeactivated' => 'The account was deactivated and its open orders were cancelled.',
    'AccountReactivated' => 'The account was reactivated, and its owner can log in again.',
    'AccountNotApproved' => 'This registration is not approved, so its account cannot be changed.',

    'fields' => [
        'role' => 'account type',
        'name' => 'name',
        'email' => 'email',
        'password' => 'password',
        'business_name' => 'business name',
        'license_number' => 'license number',
        'phone' => 'phone number',
        'name_ar' => 'Arabic name',
        'name_en' => 'English name',
    ],

    'reasons' => [
        'blank' => 'Enter the :field.',
        'too_long' => 'The :field is longer than allowed.',
        'too_short' => 'The :field must have at least 8 characters.',
        'mismatch' => 'The password confirmation does not match.',
        'required' => 'Suppliers must enter a :field.',
        'invalid' => 'The :field is not valid.',
        'not_positive' => 'The :field must be more than zero.',
        'too_many_decimals' => 'The :field can have at most 2 decimal places.',
        'too_large' => 'The :field is larger than allowed.',
        'negative' => 'The :field cannot be negative.',
        'unavailable' => 'Choose an active :field.',
        'cart_full' => 'The :field already has 200 lines, the most allowed. Remove some lines first.',
    ],

    'mail' => [
        'verification' => [
            'subject' => 'Confirm your email for StockLink',
            'body' => 'A StockLink registration was made with this email. Confirm it so the request reaches an administrator for review. The link works once, for 24 hours.',
            'action' => 'Confirm email',
            'footer' => 'If you did not register, ignore this email.',
        ],
        'attempt' => [
            'subject' => 'Someone tried to register with your email on StockLink',
            'body' => 'Someone tried to create a new account with your email, and you already have one. Nothing in your account changed.',
            'action' => 'Go to sign in',
            'footer' => 'If it was you, sign in with your existing account.',
        ],
        'reapplication' => [
            'subject' => 'Submit your StockLink registration again',
            'body' => 'Your earlier request was rejected. You can correct your details and submit it again from the link below. The link works once, for 24 hours.',
            'action' => 'Correct and resubmit',
            'footer' => 'If you did not ask for this, ignore this email.',
        ],
        'approval' => [
            'subject' => 'Your StockLink account is approved',
            'body' => 'An administrator reviewed and approved your registration. You can now log in with the email and password you registered with.',
            'action' => 'Log in',
            'footer' => 'If you did not register on StockLink, ignore this email.',
        ],
        'rejection' => [
            'subject' => 'Your StockLink registration was not approved',
            'body' => 'An administrator reviewed your registration and did not approve it, for this reason:',
            'again' => 'You can correct your details and apply again: register again with the same email, and you will get an email with a link to resubmit.',
            'action' => 'Register again',
        ],
    ],
];
