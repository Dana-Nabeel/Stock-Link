<?php

// Story 9: the text of each notification type, and the answer of marking one as read.
return [
    'NotificationRead' => 'The notification is marked as read.',

    // The same texts are in resources/js/lang for live alerts; a test keeps both equal.
    'texts' => [
        'order' => [
            'submitted' => 'You have a new order: :reference.',
            'status_changed' => [
                'confirmed' => 'The supplier confirmed your order :reference.',
                'ready' => 'Your order :reference is ready for pickup.',
                'completed' => 'Your order :reference is completed.',
                'rejected' => 'The supplier rejected your order :reference. Reason: :reason',
                'cancelled' => 'Order :reference was cancelled because it got no answer within 72 hours.',
            ],
        ],
        'registration' => [
            'submitted' => 'A new registration request is waiting for your review.',
        ],
        'other' => 'You have a new notification.',
    ],

    // An order cancelled because an account was deactivated: the text follows the notification's `reason_code`.
    'cancellations' => [
        'supplier_deactivated' => 'Your order :reference was cancelled because the supplier\'s account was deactivated.',
        'store_deactivated' => 'Order :reference was cancelled because the store\'s account was deactivated.',
    ],
];
