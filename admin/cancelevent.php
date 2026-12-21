
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

$message = "";
$messageType = "danger";

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: events.php");
    exit;
}

// Escape output
function escapeCancelMessage($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );

}

// Verify CSRF token
if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {

    $message = "Invalid security token. Please try again.";

} else {

    // Validate event ID
    $eventId = filter_input(
        INPUT_POST,
        "event_id",
        FILTER_VALIDATE_INT
    );

    if (!$eventId || $eventId <= 0) {

        $message = "Invalid event ID.";

    } else {

        try {

            // Start transaction
            $pdo->beginTransaction();

            // Lock the event row
            $stmt = $pdo->prepare("
                SELECT event_id, status
                FROM events
                WHERE event_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$eventId]);

            $event = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$event) {

                throw new Exception("Event not found.");

            }

            // Check event status
            if ($event["status"] !== "active") {

                throw new Exception(
                    "This event is already cancelled or inactive."
                );

            }

            // Cancel all confirmed bookings
            $bookingStmt = $pdo->prepare("
                UPDATE bookings
                SET status = 'cancelled'
                WHERE event_id = ?
                  AND status = 'confirmed'
            ");

            $bookingStmt->execute([$eventId]);

            // Cancel the event
            $eventStmt = $pdo->prepare("
                UPDATE events
                SET status = 'cancelled'
                WHERE event_id = ?
                  AND status = 'active'
            ");

            $eventStmt->execute([$eventId]);

            // Confirm event was updated
            if ($eventStmt->rowCount() !== 1) {

                throw new Exception(
                    "Unable to cancel this event. Please try again."
                );

            }

            // Commit transaction
            $pdo->commit();

            $message =
                "Event and all its confirmed bookings were cancelled successfully!";

            $messageType = "success";

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                "Admin cancel event error: " . $e->getMessage()
            );

            $message =
                "Unable to cancel the event. Please try again.";

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Cancel Event - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>

        body {
            background-color: #f4f7fb;
        }

        .cancel-card {
            max-width: 600px;
            margin: auto;
            border: none;
            border-radius: 12px;
        }

    </style>

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a class="navbar-brand" href="dashboard.php">
            EventSpirit Admin
        </a>

        <a href="events.php"
           class="btn btn-outline-light btn-sm">

            Manage Events

        </a>

    </div>

</nav>

<div class="container py-5">

    <div class="card shadow-sm cancel-card">

        <div class="card-body p-4 text-center">

            <h2 class="mb-4">
                Event Cancellation
            </h2>

            <div class="alert alert-<?= escapeCancelMessage($messageType) ?>"
                 role="alert">

                <?= escapeCancelMessage($message) ?>

            </div>

            <a href="events.php"
               class="btn btn-primary">

                Back to Manage Events

            </a>

        </div>

    </div>

</div>

</body>
</html>
