<?php

// Story 12: answers of the category endpoints.
return [
    'CategoryCreated' => 'The category was added.',
    'CategoryRenamed' => 'The new category name was saved.',
    'CategoryDeactivated' => 'The category was deactivated; suppliers will no longer see it when adding products.',

    // Story 3: answers of the supplier product endpoints.
    'ProductCreated' => 'The product was added to your catalog.',
    'ProductUpdated' => 'The product changes were saved.',
    'ProductDeactivated' => 'The product was deactivated; stores will no longer see it or add it to a cart.',

    // Field names in product validation messages.
    'fields' => [
        'name' => 'product name',
        'category_id' => 'category',
        'unit' => 'unit',
        'price' => 'price',
        'stock_quantity' => 'stock quantity',
    ],
];
