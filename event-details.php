
<?php
require_once "includes/db.php";
require_once "includes/auth.php";

$eventId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$eventId || $eventId <= 0) {
    header("Location: index.php");
    exit;
}

function escapeOutput($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

try {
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
        WHERE e.event_id = :event_id
          AND e.status = 'active'
        GROUP BY
            e.event_id,
            e.title,
            e.description,
            e.category,
            e.venue,
            e.event_date,
            e.price,
            e.capacity
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([":event_id" => $eventId]);
    $event = $stmt->fetch();

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Unable to load event details. Please try again later.");
}

if (!$event) {
    header("Location: index.php");
    exit;
}

$seatsLeft = max(0, (int)$event["seats_left"]);
$isFutureEvent = strtotime($event["event_date"]) > time();
$isAvailable = $seatsLeft > 0 && $isFutureEvent;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo escapeOutput($event["title"]); ?> - EventSpirit</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background-color: #f4f7fb;
        }

        .event-card {
            max-width: 850px;
            margin: 50px auto;
            border: none;
            border-radius: 15px;
        }

        .event-header {
            background: linear-gradient(135deg, #0f4c81, #1976d2);
            color: white;
            padding: 35px;
            border-radius: 15px 15px 0 0;
        }

        .event-info {
            padding: 30px;
        }

        .info-item {
            margin-bottom: 18px;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="index.php">EventSpirit</a>
        <a href="index.php" class="btn btn-light btn-sm">Home</a>
    </div>
</nav>

<div class="container">

    <div class="card event-card shadow">

        <div class="event-header">

            <span class="badge bg-light text-primary mb-3">
                <?php echo escapeOutput($event["category"]); ?>
            </span>

            <h1 class="fw-bold">
                <?php echo escapeOutput($event["title"]); ?>
            </h1>

            <p class="mb-0">
                <?php echo escapeOutput($event["venue"]); ?>
            </p>

        </div>

        <div class="event-info">

            <h4 class="mb-3">About This Event</h4>

            <p>
                <?php echo nl2br(escapeOutput($event["description"])); ?>
            </p>

            <hr>

            <div class="info-item">
                <strong>Event Date & Time:</strong><br>

                <?php
                echo date(
                    "F j, Y - h:i A",
                    strtotime($event["event_date"])
                );
                ?>
            </div>

            <div class="info-item">
                <strong>Venue:</strong><br>
                <?php echo escapeOutput($event["venue"]); ?>
            </div>

            <div class="info-item">
                <strong>Ticket Price:</strong><br>

                <?php
                echo ((float)$event["price"] == 0)
                    ? "Free"
                    : "LKR " . number_format((float)$event["price"], 2);
                ?>
            </div>

            <div class="info-item">
                <strong>Available Seats:</strong><br>

                <?php echo $seatsLeft; ?>

                <?php if ($seatsLeft === 0): ?>
                    <span class="badge bg-danger ms-2">
                        Sold Out
                    </span>
                <?php endif; ?>

            </div>

            <hr>

            <?php if (isStudent()): ?>

                <?php if ($isAvailable): ?>

                    <a href="booking.php?event_id=<?php echo (int)$event["event_id"]; ?>"
                       class="btn btn-primary btn-lg">
                        Book Now
                    </a>

                <?php else: ?>

                    <button class="btn btn-secondary btn-lg" disabled>
                        Booking Unavailable
                    </button>

                <?php endif; ?>

            <?php elseif (!isLoggedIn()): ?>

                <a href="login.php" class="btn btn-primary btn-lg">
                    Login to Book
                </a>

                <a href="register.php" class="btn btn-outline-primary btn-lg">
                    Register
                </a>

            <?php else: ?>

                <p class="text-muted">
                    Only registered students can book events.
                </p>

            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
