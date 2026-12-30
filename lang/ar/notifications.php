<?php

// Story 9: the text of each notification type, and the answer of marking one as read.
return [
    'NotificationRead' => 'عُلّم الإشعار كمقروء.',

    // The same texts are in resources/js/lang for live alerts; a test keeps both equal.
    'texts' => [
        'order' => [
            'submitted' => 'وصلك طلب جديد: :reference.',
            'status_changed' => [
                'confirmed' => 'أكّد المورّد طلبك :reference.',
                'ready' => 'طلبك :reference جاهز للاستلام.',
                'completed' => 'اكتمل طلبك :reference.',
                'rejected' => 'رفض المورّد طلبك :reference. السبب: :reason',
                'cancelled' => 'أُلغي الطلب :reference لأنه لم يُردّ عليه خلال 72 ساعة.',
            ],
        ],
        'registration' => [
            'submitted' => 'وصل طلب تسجيل جديد بانتظار مراجعتك.',
        ],
        'other' => 'لديك إشعار جديد.',
    ],

    // An order cancelled because an account was deactivated: the text follows the notification's `reason_code`.
    'cancellations' => [
        'supplier_deactivated' => 'أُلغي طلبك :reference لأن حساب المورّد أُوقف.',
        'store_deactivated' => 'أُلغي الطلب :reference لأن حساب المتجر أُوقف.',
    ],
];
