
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

$errors = [];
$bookings = [];
$events = [];

$eventFilter = trim($_GET["event"] ?? "");
$studentFilter = trim($_GET["student"] ?? "");
$statusFilter = trim($_GET["status"] ?? "");

// Escape output
function escapeAdminBooking($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

try {

    // Validate event filter
    if ($eventFilter !== "") {

        $eventIdValue = filter_var(
            $eventFilter,
            FILTER_VALIDATE_INT
        );

        if ($eventIdValue === false || $eventIdValue <= 0) {
            $errors[] = "Invalid event filter.";
            $eventFilter = "";
        } else {
            $eventFilter = (string)$eventIdValue;
        }
    }

    // Validate booking status
    if (
        $statusFilter !== "" &&
        !in_array($statusFilter, ["confirmed", "cancelled"], true)
    ) {
        $errors[] = "Invalid booking status filter.";
        $statusFilter = "";
    }

    // Get events for filter dropdown
    $eventStmt = $pdo->query("
        SELECT event_id, title
        FROM events
        ORDER BY title ASC
    ");

    $events = $eventStmt->fetchAll();

    // Build booking query
    $sql = "
        SELECT
            b.booking_id,
            b.booking_ref,
            b.seats,
            b.discount_percent,
            b.total_amount,
            b.status,
            b.booked_at,

            u.name AS student_name,
            u.email AS student_email,

            e.event_id,
            e.title AS event_title,
            e.event_date,
            e.capacity AS event_capacity,

            (
                SELECT COALESCE(SUM(b2.seats), 0)
                FROM bookings b2
                WHERE b2.event_id = e.event_id
                AND b2.status = 'confirmed'
            ) AS total_booked_seats

        FROM bookings b

        INNER JOIN users u
            ON b.user_id = u.user_id

        INNER JOIN events e
            ON b.event_id = e.event_id

        WHERE 1 = 1
    ";

    $params = [];

    // Event filter
    if ($eventFilter !== "") {

        $sql .= " AND e.event_id = :event_id";

        $params[":event_id"] = (int)$eventFilter;
    }

    // Student name or email filter
    if ($studentFilter !== "") {

        $sql .= "
            AND (
                u.name LIKE :student_name
                OR u.email LIKE :student_email
            )
        ";

        $params[":student_name"] = "%" . $studentFilter . "%";
        $params[":student_email"] = "%" . $studentFilter . "%";
    }

    // Booking status filter
    if ($statusFilter !== "") {

        $sql .= " AND b.status = :status";

        $params[":status"] = $statusFilter;
    }

    // Latest bookings first
    $sql .= " ORDER BY b.booked_at DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $bookings = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Admin bookings error: " . $e->getMessage());

    $errors[] = "Unable to load booking information. Please try again.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Bookings - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <h2>Manage Bookings</h2>

        <a href="dashboard.php" class="btn btn-secondary">
            Back to Dashboard
        </a>

    </div>

    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger">

            <ul class="mb-0">

                <?php foreach ($errors as $error): ?>

                    <li><?= escapeAdminBooking($error) ?></li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>

    <!-- Filter Section -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h5 class="mb-3">Filter Bookings</h5>

            <form method="GET" action="bookings.php">

                <div class="row g-3">

                    <!-- Event Filter -->
                    <div class="col-md-4">

                        <label class="form-label">
                            Select Event
                        </label>

                        <select name="event" class="form-select">

                            <option value="">
                                All Events
                            </option>

                            <?php foreach ($events as $event): ?>

                                <option
                                    value="<?= escapeAdminBooking($event["event_id"]) ?>"
                                    <?= $eventFilter == $event["event_id"] ? "selected" : "" ?>>

                                    <?= escapeAdminBooking($event["title"]) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Student Filter -->
                    <div class="col-md-4">

                        <label class="form-label">
                            Student Name or Email
                        </label>

                        <input
                            type="text"
                            name="student"
                            class="form-control"
                            placeholder="Enter student name or email"
                            value="<?= escapeAdminBooking($studentFilter) ?>">

                    </div>

                    <!-- Status Filter -->
                    <div class="col-md-4">

                        <label class="form-label">
                            Booking Status
                        </label>

                        <select name="status" class="form-select">

                            <option value="">
                                All Statuses
                            </option>

                            <option
                                value="confirmed"
                                <?= $statusFilter === "confirmed" ? "selected" : "" ?>>

                                Confirmed

                            </option>

                            <option
                                value="cancelled"
                                <?= $statusFilter === "cancelled" ? "selected" : "" ?>>

                                Cancelled

                            </option>

                        </select>

                    </div>

                    <div class="col-12">

                        <button type="submit" class="btn btn-primary">
                            Apply Filters
                        </button>

                        <a href="bookings.php" class="btn btn-secondary">
                            Clear Filters
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- Booking Details -->
    <div class="card shadow-sm">

        <div class="card-body">

            <h5 class="mb-3">All Student Bookings</h5>

            <p>
                Total Results:
                <strong><?= count($bookings) ?></strong>
            </p>

            <?php if (empty($bookings)): ?>

                <div class="alert alert-info">
                    No bookings found for the selected filters.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped align-middle">

                        <thead class="table-dark">

                            <tr>

                                <th>Booking ID</th>
                                <th>Booking Reference</th>
                                <th>Student Name</th>
                                <th>Student Email</th>
                                <th>Event</th>
                                <th>Event Date</th>
                                <th>Booked Seats</th>
                                <th>Event Capacity</th>
                                <th>Seats in This Booking</th>
                                <th>Discount</th>
                                <th>Total (LKR)</th>
                                <th>Booked Date</th>
                                <th>Status</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($bookings as $booking): ?>

                                <tr>

                                    <td>
                                        <?= escapeAdminBooking($booking["booking_id"]) ?>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["booking_ref"]) ?>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["student_name"]) ?>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["student_email"]) ?>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["event_title"]) ?>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["event_date"]) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= escapeAdminBooking($booking["total_booked_seats"]) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["event_capacity"]) ?>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["seats"]) ?>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["discount_percent"]) ?>%
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (float)$booking["total_amount"],
                                            2
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= escapeAdminBooking($booking["booked_at"]) ?>
                                    </td>

                                    <td>

                                        <?php if ($booking["status"] === "confirmed"): ?>

                                            <span class="badge bg-success">
                                                Confirmed
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Cancelled
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <p class="text-muted small mb-0">
                    Booked Seats shows the total seats from all confirmed
                    bookings for the selected event.
                    Seats in This Booking shows the seats in an individual booking.
                </p>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>
</html>
