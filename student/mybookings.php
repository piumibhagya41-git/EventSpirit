
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "../includes/rules.php";

requireStudent();

$userId = $_SESSION["user_id"];

// Create CSRF security token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$sql = "
    SELECT
        b.booking_id,
        b.booking_ref,
        b.seats,
        b.discount_percent,
        b.total_amount,
        b.status,
        b.booked_at,
        e.title,
        e.venue,
        e.event_date
    FROM bookings b
    INNER JOIN events e
        ON b.event_id = e.event_id
    WHERE b.user_id = ?
    ORDER BY b.booked_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);

$bookings = $stmt->fetchAll();

function escapeBooking($value) {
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Bookings - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2 class="mb-4">My Bookings</h2>

    <a href="../index.php" class="btn btn-secondary mb-4">
        Back to Events
    </a>

    <?php if (empty($bookings)): ?>

        <div class="alert alert-info">
            You have no bookings yet.
        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-bordered table-striped bg-white">

                <thead class="table-dark">
                    <tr>
                        <th>Booking Reference</th>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Venue</th>
                        <th>Seats</th>
                        <th>Discount</th>
                        <th>Total (LKR)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($bookings as $booking): ?>

                        <tr>

                            <td>
                                <?= escapeBooking($booking["booking_ref"]) ?>
                            </td>

                            <td>
                                <?= escapeBooking($booking["title"]) ?>
                            </td>

                            <td>
                                <?= escapeBooking($booking["event_date"]) ?>
                            </td>

                            <td>
                                <?= escapeBooking($booking["venue"]) ?>
                            </td>

                            <td>
                                <?= escapeBooking($booking["seats"]) ?>
                            </td>

                            <td>
                                <?= escapeBooking($booking["discount_percent"]) ?>%
                            </td>

                            <td>
                                <?= number_format((float)$booking["total_amount"], 2) ?>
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

                            <td>

                                <?php
                                $eventDate = new DateTime($booking["event_date"]);
                                $minimumCancellationTime = new DateTime();
                                $minimumCancellationTime->modify(
                                    "+" . CANCELLATION_HOURS . " hours"
                                );

                                $canCancel =
                                    $booking["status"] === "confirmed" &&
                                    $eventDate > $minimumCancellationTime;
                                ?>

                                <?php if ($canCancel): ?>

                                    <form
                                        method="POST"
                                        action="cancelbooking.php"
                                        onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                                        <input
                                            type="hidden"
                                            name="booking_id"
                                            value="<?= escapeBooking($booking["booking_id"]) ?>">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= escapeBooking($_SESSION["csrf_token"]) ?>">

                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-sm">
                                            Cancel Booking
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="text-muted">
                                        Not Available
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
