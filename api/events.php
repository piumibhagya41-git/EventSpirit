
<?php

require_once "../includes/db.php";

// Return data in JSON format
header("Content-Type: application/json; charset=UTF-8");

try {

    // Get active upcoming events and calculate remaining seats
    $sql = "
        SELECT
            e.event_id,
            e.title,
            e.description,
            e.category,
            e.venue,
            e.event_date,
            e.price,
            e.capacity,

            (
                e.capacity - COALESCE(
                    SUM(
                        CASE
                            WHEN b.status = 'confirmed'
                            THEN b.seats
                            ELSE 0
                        END
                    ), 0
                )
            ) AS seats_left

        FROM events e

        LEFT JOIN bookings b
            ON e.event_id = b.event_id

        WHERE e.status = 'active'
          AND e.event_date >= NOW()

        GROUP BY
            e.event_id,
            e.title,
            e.description,
            e.category,
            e.venue,
            e.event_date,
            e.price,
            e.capacity

        ORDER BY e.event_date ASC
    ";

    $stmt = $pdo->query($sql);

    $events = $stmt->fetchAll();

    // Return events as JSON
    echo json_encode([
        "success" => true,
        "events" => $events
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load events."
    ]);
}

?>
