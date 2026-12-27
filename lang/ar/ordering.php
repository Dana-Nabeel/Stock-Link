<?php

// Stories 5 and 6: answers of the cart and order endpoints.
return [
    'CartLineAdded' => 'أُضيف المنتج إلى السلة.',
    'CartLineChanged' => 'حُدّثت الكمية.',
    'CartLineRemoved' => 'حُذف البند من السلة.',

    'OrdersSubmitted' => 'أُرسل طلبك.',

    // Field names in cart validation messages.
    'fields' => [
        'product_id' => 'المنتج',
        'quantity' => 'عدد الوحدات',
        'cart' => 'السلة',
    ],

    // Field names in submission validation messages.
    'order_fields' => [
        'idempotency_key' => 'مفتاح الطلب',
        'note' => 'الملاحظة',
    ],
];
