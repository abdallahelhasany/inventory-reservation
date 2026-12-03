<?php

return [
    // Hold length used when the buyer does not choose one.
    'default_ttl_seconds' => (int) env('INVENTORY_TTL_SECONDS', 300),

    // Hold lengths offered in the checkout form.
    'ttl_options' => [30, 120, 300, 900],

    // Longest hold the API accepts.
    'max_ttl_seconds' => 3600,

    'max_quantity_per_reservation' => 20,
];
