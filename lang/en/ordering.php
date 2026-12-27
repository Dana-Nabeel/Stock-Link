<?php

// Stories 5 and 6: answers of the cart and order endpoints.
return [
    'CartLineAdded' => 'The product was added to the cart.',
    'CartLineChanged' => 'The quantity was updated.',
    'CartLineRemoved' => 'The line was removed from the cart.',

    'OrdersSubmitted' => 'Your order was sent.',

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
];
