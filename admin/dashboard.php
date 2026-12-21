
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

// Allow only logged-in administrators
requireAdmin();

try {

    // Get total number of students
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM users WHERE role = :role"
    );

    $stmt->execute([
        ":role" => "student"
    ]);

    $totalStudents = (int) $stmt->fetchColumn();

    // Get total number of events
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM events"
    );

    $totalEvents = (int) $stmt->fetchColumn();

    // Get total number of active events
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM events WHERE status = 'active'"
    );

    $activeEvents = (int) $stmt->fetchColumn();

    // Get total number of confirmed bookings
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM bookings
         WHERE status = 'confirmed'"
    );

    $totalBookings = (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log("Admin dashboard error: " . $e->getMessage());

    $totalStudents = 0;
    $totalEvents = 0;
    $activeEvents = 0;
    $totalBookings = 0;

    $dashboardError = "Unable to load dashboard information. Please try again.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

</head>

<body class="bg-light">

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">

        <div class="container">

            <a class="navbar-brand fw-bold" href="dashboard.php">
                EventSpirit Admin
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#adminNavbar"
                aria-controls="adminNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="adminNavbar">

                <ul class="navbar-nav ms-auto">

                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="events.php">
                            Manage Events
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="bookings.php">
                            Bookings
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php">
                            Users
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            Home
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

    <!-- Dashboard Content -->
    <div class="container py-5">

        <div class="mb-4">

            <h2 class="fw-bold">
                Administrator Dashboard
            </h2>

            <p class="text-muted mb-1">
                Welcome,
                <?php echo htmlspecialchars($_SESSION["name"] ?? "Administrator", ENT_QUOTES, "UTF-8"); ?>!
            </p>

            <p class="text-muted">
                Manage campus events, bookings and registered users.
            </p>

        </div>

        <?php if (isset($dashboardError)): ?>

            <div class="alert alert-danger">
                <?php echo htmlspecialchars($dashboardError, ENT_QUOTES, "UTF-8"); ?>
            </div>

        <?php endif; ?>

        <h4 class="mb-3">Dashboard Summary</h4>

        <div class="row g-4 mb-5">

            <!-- Students -->
            <div class="col-md-6 col-lg-3">

                <div class="card shadow-sm border-0 h-100">

                    <div class="card-body">

                        <h6 class="text-muted">
                            Total Students
                        </h6>

                        <h2 class="fw-bold text-primary">
                            <?php echo $totalStudents; ?>
                        </h2>

                    </div>

                </div>

            </div>

            <!-- Events -->
            <div class="col-md-6 col-lg-3">

                <div class="card shadow-sm border-0 h-100">

                    <div class="card-body">

                        <h6 class="text-muted">
                            Total Events
                        </h6>

                        <h2 class="fw-bold text-success">
                            <?php echo $totalEvents; ?>
                        </h2>

                    </div>

                </div>

            </div>

            <!-- Active Events -->
            <div class="col-md-6 col-lg-3">

                <div class="card shadow-sm border-0 h-100">

                    <div class="card-body">

                        <h6 class="text-muted">
                            Active Events
                        </h6>

                        <h2 class="fw-bold text-info">
                            <?php echo $activeEvents; ?>
                        </h2>

                    </div>

                </div>

            </div>

            <!-- Bookings -->
            <div class="col-md-6 col-lg-3">

                <div class="card shadow-sm border-0 h-100">

                    <div class="card-body">

                        <h6 class="text-muted">
                            Confirmed Bookings
                        </h6>

                        <h2 class="fw-bold text-warning">
                            <?php echo $totalBookings; ?>
                        </h2>

                    </div>

                </div>

            </div>

        </div>

        <!-- Admin Menu -->
        <h4 class="mb-3">Administration</h4>

        <div class="row g-3">

            <div class="col-md-4">

                <div class="card shadow-sm border-0 h-100">

                    <div class="card-body">

                        <h5 class="card-title">
                            Manage Events
                        </h5>

                        <p class="card-text text-muted">
                            Add, edit, cancel and manage campus events.
                        </p>

                        <a href="events.php" class="btn btn-primary">
                            Manage Events
                        </a>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card shadow-sm border-0 h-100">

                    <div class="card-body">

                        <h5 class="card-title">
                            View Bookings
                        </h5>

                        <p class="card-text text-muted">
                            View and filter student event bookings.
                        </p>

                        <a href="bookings.php" class="btn btn-success">
                            View Bookings
                        </a>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card shadow-sm border-0 h-100">

                    <div class="card-body">

                        <h5 class="card-title">
                            Manage Users
                        </h5>

                        <p class="card-text text-muted">
                            View registered students and administrators.
                        </p>

                        <a href="manage_users.php" class="btn btn-info text-white">
                            View Users
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>
