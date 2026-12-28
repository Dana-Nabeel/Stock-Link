<?php

// Stories 5 to 7: answers of the cart and order endpoints.
return [
    'CartLineAdded' => 'أُضيف المنتج إلى السلة.',
    'CartLineChanged' => 'حُدّثت الكمية.',
    'CartLineRemoved' => 'حُذف البند من السلة.',

    'OrdersSubmitted' => 'أُرسل طلبك.',

    'OrderConfirmed' => 'أُكّد الطلب وخُصمت كمياته من المخزون.',
    'OrderReady' => 'الطلب جاهز للاستلام، وأُبلغ المتجر بذلك.',
    'OrderCompleted' => 'اكتمل الطلب.',
    'OrderRejected' => 'رُفض الطلب، وأُرسل السبب إلى المتجر.',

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

    // Field names in the messages of a status change.
    'status_fields' => [
        'reason' => 'سبب الرفض',
    ],
];
