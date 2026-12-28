<?php

// Stories 5 to 7: answers of the cart and order endpoints.
return [
    'CartLineAdded' => 'The product was added to the cart.',
    'CartLineChanged' => 'The quantity was updated.',
    'CartLineRemoved' => 'The line was removed from the cart.',

    'OrdersSubmitted' => 'Your order was sent.',

    'OrderConfirmed' => 'The order is confirmed and its quantities were taken from your stock.',
    'OrderReady' => 'The order is ready for pickup, and the store has been told.',
    'OrderCompleted' => 'The order is completed.',
    'OrderRejected' => 'The order was rejected, and the store got your reason.',

    // Field names in cart validation messages.
    'fields' => [
        'product_id' => 'product',
        'quantity' => 'quantity',
        'cart' => 'cart',
    ],

    // Field names in submission validation messages.
    'order_fields' => [
        'idempotency_key' => 'request key',
        'note' => 'note',
    ],

    // Field names in the messages of a status change.
    'status_fields' => [
        'reason' => 'reason',
    ],
];
