<?php

// Story 12: answers of the category endpoints.
return [
    'CategoryCreated' => 'أُضيفت الفئة.',
    'CategoryRenamed' => 'حُفظ اسم الفئة الجديد.',
    'CategoryDeactivated' => 'أُوقفت الفئة، ولن تظهر للموردين عند إضافة المنتجات.',

    // Story 3: answers of the supplier product endpoints.
    'ProductCreated' => 'أُضيف المنتج إلى كتالوجك.',
    'ProductUpdated' => 'حُفظت تعديلات المنتج.',
    'ProductDeactivated' => 'أُوقف المنتج، ولن يظهر للمتاجر ولن يُضاف إلى سلة.',

    // Field names in product validation messages.
    'fields' => [
        'name' => 'اسم المنتج',
        'category_id' => 'الفئة',
        'unit' => 'الوحدة',
        'price' => 'السعر',
        'stock_quantity' => 'الكمية المتوفرة',
    ],
];
