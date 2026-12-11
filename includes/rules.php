
<?php

// Maximum booking seats
define("MAX_BOOKING_SEATS", 6);

// Cancellation period
define("CANCELLATION_HOURS", 24);

// Discount tiers
define("DISCOUNT_TIERS", [
    [
        "min_seats" => 1,
        "max_seats" => 2,
        "discount" => 0
    ],
    [
        "min_seats" => 3,
        "max_seats" => 4,
        "discount" => 10
    ],
    [
        "min_seats" => 5,
        "max_seats" => 6,
        "discount" => 15
    ]
]);

// Calculate discount percentage
function getDiscountPercent($seats) {

    foreach (DISCOUNT_TIERS as $tier) {

        if (
            $seats >= $tier["min_seats"] &&
            $seats <= $tier["max_seats"]
        ) {
            return $tier["discount"];
        }
    }

    return 0;
}
