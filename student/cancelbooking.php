
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "../includes/rules.php";

requireStudent();

$message = "";
$messageType = "danger";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Invalid request method.");
}

// Check CSRF token
if (
    !isset($_POST["csrf_token"]) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    exit("Invalid security token. Please return to My Bookings and try again.");
}

$bookingId = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);

if (!$bookingId) {
    exit("Invalid booking ID.");
}

try {

    $pdo->beginTransaction();

    // Find and lock the student's booking
    $sql = "
        SELECT
            b.booking_id,
            b.status,
            e.event_date
        FROM bookings b
        INNER JOIN events e
            ON b.event_id = e.event_id
        WHERE b.booking_id = ?
          AND b.user_id = ?
        FOR UPDATE
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $bookingId,
        $_SESSION["user_id"]
    ]);

    $booking = $stmt->fetch();

    if (!$booking) {
        throw new Exception("Booking not found.");
    }

    if ($booking["status"] !== "confirmed") {
        throw new Exception("This booking is already cancelled.");
    }

    // Check the 24-hour cancellation rule
    $eventDate = new DateTime($booking["event_date"]);
    $currentDate = new DateTime();

    $minimumCancellationTime = clone $currentDate;
    $minimumCancellationTime->modify(
        "+" . CANCELLATION_HOURS . " hours"
    );

    if ($eventDate <= $minimumCancellationTime) {
        throw new Exception(
            "Cancellation is allowed only at least 24 hours before the event."
        );
    }

    // Cancel the booking
    $updateSql = "
        UPDATE bookings
        SET status = 'cancelled'
        WHERE booking_id = ?
          AND user_id = ?
          AND status = 'confirmed'
    ";

    $updateStmt = $pdo->prepare($updateSql);

    $updateStmt->execute([
        $bookingId,
        $_SESSION["user_id"]
    ]);

    $pdo->commit();

    $message = "Your booking has been cancelled successfully.";
    $messageType = "success";

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $message = $e->getMessage();

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $message = "Something went wrong. Please try again.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Cancellation - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="card shadow-sm mx-auto" style="max-width: 600px;">

        <div class="card-body text-center p-4">

            <div class="alert alert-<?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

            <a href="mybookings.php" class="btn btn-primary">
                Back to My Bookings
            </a>

        </div>

    </div>

</div>

</body>
</html>
