
<?php

require_once "../includes/db.php";

// Set JSON response header
header("Content-Type: application/json; charset=UTF-8");

try {

    // Get active upcoming events
    // Calculate remaining seats using confirmed bookings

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

            GREATEST(
                0,
                e.capacity - COALESCE(
                    SUM(
                        CASE
                            WHEN b.status = 'confirmed'
                            THEN b.seats
                            ELSE 0
                        END
                    ),
                    0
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

    // Return successful JSON response
    $response = [
        "success" => true,
        "events" => $events
    ];

    echo json_encode(
        $response,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

} catch (PDOException $e) {

    // Log database error
    error_log("Events API database error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load events. Please try again later.",
        "events" => []
    ]);

} catch (Throwable $e) {

    // Log unexpected error
    error_log("Events API error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "An unexpected error occurred.",
        "events" => []
    ]);

}

?>
