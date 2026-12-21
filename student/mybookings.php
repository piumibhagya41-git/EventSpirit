
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "../includes/rules.php";

// Allow only logged-in students
requireStudent();

$userId = (int) $_SESSION["user_id"];

$bookings = [];
$errorMessage = "";

// Ensure CSRF token exists
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Escape output safely
function escapeBooking($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Load student's bookings
try {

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
        WHERE b.user_id = :user_id
        ORDER BY b.booked_at DESC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":user_id" => $userId
    ]);

    $bookings = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("My bookings error: " . $e->getMessage());

    $errorMessage =
        "Unable to load your bookings. Please try again later.";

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
        rel="stylesheet"
    >

</head>

<body class="bg-light">

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">

        <div class="container">

            <a class="navbar-brand fw-bold" href="dashboard.php">
                EventSpirit
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#studentNavbar"
                aria-controls="studentNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="studentNavbar">

                <ul class="navbar-nav ms-auto">

                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            Browse Events
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link active" href="mybookings.php">
                            My Bookings
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            My Profile
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link text-warning" href="../logout.php">
                            Logout
                        </a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>

    <!-- Main Content -->
    <div class="container py-5">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold">
                    My Bookings
                </h2>

                <p class="text-muted mb-0">
                    View your event bookings and manage eligible cancellations.
                </p>

            </div>

            <a
                href="../index.php"
                class="btn btn-primary mt-3 mt-md-0"
            >
                Browse Events
            </a>

        </div>

        <!-- Error Message -->
        <?php if ($errorMessage !== ""): ?>

            <div class="alert alert-danger">
                <?php echo escapeBooking($errorMessage); ?>
            </div>

        <!-- No Bookings -->
        <?php elseif (empty($bookings)): ?>

            <div class="card shadow-sm border-0">

                <div class="card-body text-center py-5">

                    <h4 class="mb-3">
                        No Bookings Yet
                    </h4>

                    <p class="text-muted">
                        You have not booked any campus events yet.
                    </p>

                    <a
                        href="../index.php"
                        class="btn btn-primary"
                    >
                        Explore Events
                    </a>

                </div>

            </div>

        <!-- Booking Table -->
        <?php else: ?>

            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h5 class="fw-bold mb-0">
                            Booking History
                        </h5>

                        <span class="badge bg-primary">
                            Total: <?php echo count($bookings); ?>
                        </span>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle bg-white">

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

                                    <?php

                                    $canCancel = false;

                                    try {

                                        $eventDate = new DateTime(
                                            $booking["event_date"]
                                        );

                                        $minimumCancellationTime = new DateTime();

                                        $minimumCancellationTime->modify(
                                            "+" . CANCELLATION_HOURS . " hours"
                                        );

                                        $canCancel =
                                            $booking["status"] === "confirmed" &&
                                            $eventDate > $minimumCancellationTime;

                                    } catch (Exception $e) {

                                        $canCancel = false;

                                    }

                                    ?>

                                    <tr>

                                        <td>
                                            <strong>
                                                <?php echo escapeBooking($booking["booking_ref"]); ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?php echo escapeBooking($booking["title"]); ?>
                                        </td>

                                        <td>
                                            <?php

                                            echo escapeBooking(
                                                date(
                                                    "F j, Y - h:i A",
                                                    strtotime($booking["event_date"])
                                                )
                                            );

                                            ?>
                                        </td>

                                        <td>
                                            <?php echo escapeBooking($booking["venue"]); ?>
                                        </td>

                                        <td>
                                            <?php echo (int) $booking["seats"]; ?>
                                        </td>

                                        <td>
                                            <?php echo (int) $booking["discount_percent"]; ?>%
                                        </td>

                                        <td>
                                            <?php

                                            echo number_format(
                                                (float) $booking["total_amount"],
                                                2
                                            );

                                            ?>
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

                                            <?php if ($canCancel): ?>

                                                <form
                                                    method="POST"
                                                    action="cancelbooking.php"
                                                    onsubmit="return confirm('Are you sure you want to cancel this booking?');"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="booking_id"
                                                        value="<?php echo (int) $booking["booking_id"]; ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?php echo escapeBooking($_SESSION["csrf_token"]); ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn btn-danger btn-sm"
                                                    >
                                                        Cancel Booking
                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <span class="text-muted small">
                                                    Not Available
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        <?php endif; ?>

    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

</body>
</html>
