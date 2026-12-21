
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: events.php");
    exit;

}

// Verify CSRF token
if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {

    $_SESSION["event_message"] = [
        "type" => "danger",
        "text" => "Invalid security token. Please try again."
    ];

    header("Location: events.php");
    exit;

}

// Validate event ID
$eventId = filter_input(
    INPUT_POST,
    "event_id",
    FILTER_VALIDATE_INT
);

if (!$eventId || $eventId <= 0) {

    $_SESSION["event_message"] = [
        "type" => "danger",
        "text" => "Invalid event ID."
    ];

    header("Location: events.php");
    exit;

}

try {

    // Start database transaction
    $pdo->beginTransaction();

    // Lock event row to prevent concurrent booking/deletion
    $stmt = $pdo->prepare("
        SELECT event_id
        FROM events
        WHERE event_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$eventId]);

    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {

        throw new Exception("Event not found.");

    }

    // Check whether event has any booking history
    $bookingStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM bookings
        WHERE event_id = ?
    ");

    $bookingStmt->execute([$eventId]);

    $bookingCount = (int) $bookingStmt->fetchColumn();

    // Do not permanently delete events with booking history
    if ($bookingCount > 0) {

        throw new Exception(
            "This event has booking history and cannot be permanently deleted. Please cancel or archive it instead."
        );

    }

    // Permanently delete event
    $deleteStmt = $pdo->prepare("
        DELETE FROM events
        WHERE event_id = ?
    ");

    $deleteStmt->execute([$eventId]);

    if ($deleteStmt->rowCount() !== 1) {

        throw new Exception(
            "Unable to delete the event. Please try again."
        );

    }

    // Commit transaction
    $pdo->commit();

    $_SESSION["event_message"] = [
        "type" => "success",
        "text" => "Event permanently deleted successfully."
    ];

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Admin delete event error: " . $e->getMessage()
    );

    $_SESSION["event_message"] = [
        "type" => "danger",
        "text" => "Unable to delete the event. Please try again."
    ];

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION["event_message"] = [
        "type" => "danger",
        "text" => $e->getMessage()
    ];

}

// Redirect back to manage events
header("Location: events.php");
exit;

?>
