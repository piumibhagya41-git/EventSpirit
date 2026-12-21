
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get flash message
$eventMessage = $_SESSION["event_message"] ?? null;
unset($_SESSION["event_message"]);

// Get all events and their booking details
$events = [];
$databaseError = false;

$sql = "
    SELECT
        e.event_id,
        e.title,
        e.category,
        e.venue,
        e.event_date,
        e.price,
        e.capacity,
        e.status,
        COALESCE(
            SUM(
                CASE
                    WHEN b.status = 'confirmed'
                    THEN b.seats
                    ELSE 0
                END
            ), 0
        ) AS booked_seats,
        COUNT(b.booking_id) AS booking_history
    FROM events e
    LEFT JOIN bookings b
        ON e.event_id = b.event_id
    GROUP BY
        e.event_id,
        e.title,
        e.category,
        e.venue,
        e.event_date,
        e.price,
        e.capacity,
        e.status
    ORDER BY e.event_date DESC
";

try {
    $stmt = $pdo->query($sql);
    $events = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Admin events error: " . $e->getMessage());
    $databaseError = true;
}

// Escape output
function escapeAdminEvent($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Events - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Page Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <h2>Manage Events</h2>

        <div class="d-flex flex-wrap gap-2">

            <a href="addevent.php" class="btn btn-success">
                Add New Event
            </a>

            <a href="dashboard.php" class="btn btn-secondary">
                Back to Dashboard
            </a>

        </div>

    </div>

    <!-- Success / Error Message -->
    <?php if ($eventMessage): ?>

        <?php
        $allowedTypes = ["success", "danger", "warning", "info"];

        $messageType = in_array(
            $eventMessage["type"] ?? "",
            $allowedTypes,
            true
        ) ? $eventMessage["type"] : "info";
        ?>

        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">

            <?= escapeAdminEvent($eventMessage["text"] ?? "") ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>

    <!-- Database Error -->
    <?php if ($databaseError): ?>

        <div class="alert alert-danger">
            Unable to load events at the moment.
            Please try again later.
        </div>

    <?php else: ?>

        <div class="card shadow-sm">

            <div class="card-body">

                <h5 class="mb-3">All Events</h5>

                <?php if (empty($events)): ?>

                    <div class="alert alert-info">
                        No events found.
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped align-middle">

                            <thead class="table-dark">

                                <tr>
                                    <th>ID</th>
                                    <th>Event</th>
                                    <th>Category</th>
                                    <th>Venue</th>
                                    <th>Date</th>
                                    <th>Price (LKR)</th>
                                    <th>Capacity</th>
                                    <th>Booked</th>
                                    <th>Available</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($events as $event): ?>

                                    <?php

                                    $availableSeats = max(
                                        0,
                                        (int)$event["capacity"] -
                                        (int)$event["booked_seats"]
                                    );

                                    ?>

                                    <tr>

                                        <td>
                                            <?= (int)$event["event_id"] ?>
                                        </td>

                                        <td>
                                            <?= escapeAdminEvent($event["title"]) ?>
                                        </td>

                                        <td>
                                            <?= escapeAdminEvent($event["category"]) ?>
                                        </td>

                                        <td>
                                            <?= escapeAdminEvent($event["venue"]) ?>
                                        </td>

                                        <td>
                                            <?= escapeAdminEvent($event["event_date"]) ?>
                                        </td>

                                        <td>
                                            <?= number_format((float)$event["price"], 2) ?>
                                        </td>

                                        <td>
                                            <?= (int)$event["capacity"] ?>
                                        </td>

                                        <td>
                                            <?= (int)$event["booked_seats"] ?>
                                        </td>

                                        <td>
                                            <?= $availableSeats ?>
                                        </td>

                                        <td>

                                            <?php if ($event["status"] === "active"): ?>

                                                <span class="badge bg-success">
                                                    Active
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-danger">
                                                    Cancelled
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <div class="d-flex flex-wrap gap-2">

                                                <?php if ($event["status"] === "active"): ?>

                                                    <!-- Edit Button -->
                                                    <a
                                                        href="editevent.php?id=<?= (int)$event["event_id"] ?>"
                                                        class="btn btn-primary btn-sm">

                                                        Edit

                                                    </a>

                                                    <!-- Cancel Event -->
                                                    <form
                                                        method="POST"
                                                        action="cancelevent.php"
                                                        onsubmit="return confirm('Are you sure you want to cancel this event and all its confirmed bookings?');">

                                                        <input
                                                            type="hidden"
                                                            name="event_id"
                                                            value="<?= (int)$event["event_id"] ?>">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= escapeAdminEvent($_SESSION["csrf_token"]) ?>">

                                                        <button
                                                            type="submit"
                                                            class="btn btn-warning btn-sm">

                                                            Cancel

                                                        </button>

                                                    </form>

                                                <?php endif; ?>

                                                <!-- Delete Event -->
                                                <?php if ((int)$event["booking_history"] === 0): ?>

                                                    <form
                                                        method="POST"
                                                        action="deleteevent.php"
                                                        onsubmit="return confirm('Are you sure you want to permanently delete this event? This action cannot be undone.');">

                                                        <input
                                                            type="hidden"
                                                            name="event_id"
                                                            value="<?= (int)$event["event_id"] ?>">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= escapeAdminEvent($_SESSION["csrf_token"]) ?>">

                                                        <button
                                                            type="submit"
                                                            class="btn btn-danger btn-sm">

                                                            Delete

                                                        </button>

                                                    </form>

                                                <?php else: ?>

                                                    <span class="text-muted small">
                                                        Has Booking History
                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>

</div>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
