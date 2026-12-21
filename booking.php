
<?php

require_once "includes/db.php";
require_once "includes/auth.php";
require_once "includes/rules.php";

// Only logged-in students can access booking
requireStudent();

// Get event ID from GET or POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $eventId = filter_input(INPUT_POST, "event_id", FILTER_VALIDATE_INT);
} else {
    $eventId = filter_input(INPUT_GET, "event_id", FILTER_VALIDATE_INT);
}

if (!$eventId || $eventId <= 0) {
    header("Location: index.php");
    exit;
}

// Initialize booking details
$bookingError = "";
$bookingSuccess = false;
$bookingReference = "";
$discountPercent = 0;
$totalAmount = 0;
$bookedSeats = 0;
$eventTitle = "";

// Process booking form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {

        $bookingError = "Invalid request. Please refresh the page and try again.";

    } else {

        $seats = filter_input(INPUT_POST, "seats", FILTER_VALIDATE_INT);
        $userId = (int) $_SESSION["user_id"];

        // Server-side seat validation
        if (
            $seats === false ||
            $seats === null ||
            $seats < 1 ||
            $seats > MAX_BOOKING_SEATS
        ) {

            $bookingError = "Please select between 1 and "
                . MAX_BOOKING_SEATS . " seats.";

        } else {

            try {

                // Start database transaction
                $pdo->beginTransaction();

                // Lock event record during booking
                $stmt = $pdo->prepare("
                    SELECT
                        event_id,
                        title,
                        event_date,
                        price,
                        capacity,
                        status
                    FROM events
                    WHERE event_id = ?
                    FOR UPDATE
                ");

                $stmt->execute([$eventId]);
                $eventData = $stmt->fetch(PDO::FETCH_ASSOC);

                // Validate event availability
                if (
                    !$eventData ||
                    $eventData["status"] !== "active" ||
                    strtotime($eventData["event_date"]) <= time()
                ) {
                    throw new Exception(
                        "This event is not available for booking."
                    );
                }

                $eventTitle = $eventData["title"];

                // Check existing confirmed booking
                $stmt = $pdo->prepare("
                    SELECT booking_id
                    FROM bookings
                    WHERE user_id = ?
                      AND event_id = ?
                      AND status = 'confirmed'
                    LIMIT 1
                ");

                $stmt->execute([$userId, $eventId]);

                if ($stmt->fetch()) {
                    throw new Exception(
                        "You already have a confirmed booking for this event."
                    );
                }

                // Calculate already booked seats
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(seats), 0)
                    FROM bookings
                    WHERE event_id = ?
                      AND status = 'confirmed'
                ");

                $stmt->execute([$eventId]);

                $alreadyBooked = (int) $stmt->fetchColumn();

                $availableSeats =
                    (int) $eventData["capacity"] - $alreadyBooked;

                // Check seat availability
                if ($availableSeats <= 0) {
                    throw new Exception(
                        "Sorry, this event is sold out."
                    );
                }

                if ($seats > $availableSeats) {
                    throw new Exception(
                        "Only " . $availableSeats .
                        " seats are currently available."
                    );
                }

                // Calculate discount using centralized business rules
                $discountPercent = getDiscountPercent($seats);

                if ($discountPercent === null) {
                    throw new Exception(
                        "Invalid seat selection. Please try again."
                    );
                }

                // Calculate total amount on the server
                $price = (float) $eventData["price"];

                $totalAmount = round(
                    $price * $seats *
                    (1 - $discountPercent / 100),
                    2
                );

                // Generate unique booking reference
                do {

                    $bookingReference =
                        "EVS-" . date("ymd") . "-" .
                        random_int(10000, 99999);

                    $stmt = $pdo->prepare("
                        SELECT booking_id
                        FROM bookings
                        WHERE booking_ref = ?
                    ");

                    $stmt->execute([$bookingReference]);

                } while ($stmt->fetch());

                // Insert confirmed booking
                $stmt = $pdo->prepare("
                    INSERT INTO bookings (
                        booking_ref,
                        user_id,
                        event_id,
                        seats,
                        discount_percent,
                        total_amount,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, 'confirmed')
                ");

                $stmt->execute([
                    $bookingReference,
                    $userId,
                    $eventId,
                    $seats,
                    $discountPercent,
                    $totalAmount
                ]);

                // Commit transaction
                $pdo->commit();

                $bookingSuccess = true;
                $bookedSeats = $seats;

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log(
                    "Booking process error: " . $e->getMessage()
                );

                $bookingError =
                    "Unable to complete booking. Please try again.";

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $bookingError = $e->getMessage();
            }
        }
    }
}

// Load event details when booking has not succeeded
$event = null;
$seatsLeft = 0;

if (!$bookingSuccess) {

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
              AND e.event_date > NOW()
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
        $stmt->execute([
            ":event_id" => $eventId
        ]);

        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($event) {
            $seatsLeft = max(0, (int) $event["seats_left"]);
        }

    } catch (PDOException $e) {

        error_log(
            "Booking event details error: " . $e->getMessage()
        );

        $bookingError =
            "Unable to load event details. Please try again later.";
    }
}

// Escape output safely
function escapeBookingOutput($value) {
    return htmlspecialchars(
        (string) $value,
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

    <title>Book Event - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background-color: #f4f7fb;
        }

        .booking-card {
            max-width: 650px;
            margin: 50px auto;
            border: none;
            border-radius: 15px;
        }

        .booking-header {
            background: linear-gradient(
                135deg,
                #0f4c81,
                #1976d2
            );

            color: white;
            padding: 25px;
            border-radius: 15px 15px 0 0;
        }

        .booking-body {
            padding: 30px;
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a class="navbar-brand" href="index.php">
            EventSpirit
        </a>

        <a href="index.php" class="btn btn-outline-light btn-sm">
            Home
        </a>

    </div>

</nav>

<div class="container">

    <div class="card booking-card shadow">

        <div class="booking-header">

            <h2>Event Booking</h2>

            <p class="mb-0">
                Complete your booking details
            </p>

        </div>

        <div class="booking-body">

            <?php if ($bookingSuccess): ?>

                <div class="alert alert-success">

                    <h4>Booking Successful!</h4>

                    <p>Your booking has been confirmed.</p>

                    <hr>

                    <p>
                        <strong>Event:</strong>
                        <?php echo escapeBookingOutput($eventTitle); ?>
                    </p>

                    <p>
                        <strong>Booking Reference:</strong>
                        <?php echo escapeBookingOutput($bookingReference); ?>
                    </p>

                    <p>
                        <strong>Number of Seats:</strong>
                        <?php echo (int) $bookedSeats; ?>
                    </p>

                    <p>
                        <strong>Discount:</strong>
                        <?php echo (int) $discountPercent; ?>%
                    </p>

                    <p>
                        <strong>Total Amount:</strong>
                        LKR <?php echo number_format($totalAmount, 2); ?>
                    </p>

                </div>

                <a href="student/mybookings.php"
                   class="btn btn-primary w-100">
                    View My Bookings
                </a>

            <?php elseif (!$event): ?>

                <?php if ($bookingError !== ""): ?>

                    <div class="alert alert-danger">
                        <?php echo escapeBookingOutput($bookingError); ?>
                    </div>

                <?php else: ?>

                    <div class="alert alert-warning">
                        This event is no longer available for booking.
                    </div>

                <?php endif; ?>

                <a href="index.php" class="btn btn-primary w-100">
                    Back to Events
                </a>

            <?php else: ?>

                <?php if ($bookingError !== ""): ?>

                    <div class="alert alert-danger">
                        <?php echo escapeBookingOutput($bookingError); ?>
                    </div>

                <?php endif; ?>

                <h4>
                    <?php echo escapeBookingOutput($event["title"]); ?>
                </h4>

                <p class="text-muted">
                    <?php echo escapeBookingOutput($event["description"]); ?>
                </p>

                <hr>

                <p>
                    <strong>Category:</strong>
                    <?php echo escapeBookingOutput($event["category"]); ?>
                </p>

                <p>
                    <strong>Venue:</strong>
                    <?php echo escapeBookingOutput($event["venue"]); ?>
                </p>

                <p>
                    <strong>Date:</strong>

                    <?php
                    echo date(
                        "F j, Y - h:i A",
                        strtotime($event["event_date"])
                    );
                    ?>

                </p>

                <p>
                    <strong>Ticket Price:</strong>

                    <?php
                    echo ((float) $event["price"] == 0)
                        ? "Free"
                        : "LKR " . number_format(
                            (float) $event["price"],
                            2
                        );
                    ?>

                </p>

                <p>
                    <strong>Available Seats:</strong>

                    <?php if ($seatsLeft > 0): ?>

                        <span class="badge bg-success">
                            <?php echo $seatsLeft; ?>
                        </span>

                    <?php else: ?>

                        <span class="badge bg-danger">
                            Sold Out
                        </span>

                    <?php endif; ?>

                </p>

                <hr>

                <form
                    method="POST"
                    action="booking.php"
                    id="bookingForm"
                    novalidate
                >

                    <input
                        type="hidden"
                        name="event_id"
                        value="<?php echo (int) $event["event_id"]; ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo escapeBookingOutput($_SESSION["csrf_token"]); ?>"
                    >

                    <div class="mb-4">

                        <label
                            for="seats"
                            class="form-label fw-bold"
                        >
                            Number of Seats
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="seats"
                            name="seats"
                            min="1"
                            max="<?php echo min(
                                MAX_BOOKING_SEATS,
                                $seatsLeft
                            ); ?>"
                            step="1"
                            value="1"
                            required
                            aria-describedby="seatsHelp seatsError"
                            <?php echo ($seatsLeft <= 0) ? "disabled" : ""; ?>
                        >

                        <small id="seatsHelp" class="text-muted">
                            You can book between 1 and
                            <?php echo min(
                                MAX_BOOKING_SEATS,
                                $seatsLeft
                            ); ?> seats.
                        </small>

                        <div
                            id="seatsError"
                            class="invalid-feedback"
                            role="alert"
                        ></div>

                    </div>

                    <?php if ($seatsLeft > 0): ?>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Confirm Booking
                        </button>

                    <?php else: ?>

                        <button
                            type="button"
                            class="btn btn-secondary w-100"
                            disabled
                        >
                            Sold Out
                        </button>

                    <?php endif; ?>

                </form>

            <?php endif; ?>

        </div>

    </div>

</div>

<script>

// Get booking form elements
const bookingForm = document.getElementById("bookingForm");
const seatsInput = document.getElementById("seats");
const seatsError = document.getElementById("seatsError");

// Validate seat input
function validateSeats() {

    if (!bookingForm || !seatsInput || !seatsError) {
        return true;
    }

    const seatsValue = seatsInput.value.trim();
    const seats = Number(seatsValue);

    const minimumSeats = Number(seatsInput.min);
    const maximumSeats = Number(seatsInput.max);

    let errorMessage = "";

    // Check required field
    if (seatsValue === "") {

        errorMessage = "Please enter the number of seats.";

    // Check integer value
    } else if (!Number.isInteger(seats)) {

        errorMessage = "Please enter a valid whole number.";

    // Check minimum seats
    } else if (seats < minimumSeats) {

        errorMessage = "You must book at least 1 seat.";

    // Check maximum seats
    } else if (seats > maximumSeats) {

        errorMessage =
            "You can book a maximum of " +
            maximumSeats +
            " seats for this event.";
    }

    // Display validation message
    if (errorMessage !== "") {

        seatsInput.classList.add("is-invalid");
        seatsInput.classList.remove("is-valid");

        seatsInput.setAttribute("aria-invalid", "true");

        seatsError.textContent = errorMessage;

        return false;

    } else {

        seatsInput.classList.remove("is-invalid");
        seatsInput.classList.add("is-valid");

        seatsInput.setAttribute("aria-invalid", "false");

        seatsError.textContent = "";

        return true;
    }
}

// Validate when the student changes the seat count
if (seatsInput) {

    seatsInput.addEventListener("input", function () {
        validateSeats();
    });

}

// Validate before submitting the booking form
if (bookingForm) {

    bookingForm.addEventListener("submit", function (event) {

        if (!validateSeats()) {

            event.preventDefault();
            seatsInput.focus();

        }

    });

}

</script>

</body>
</html>
