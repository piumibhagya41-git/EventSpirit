
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

// Allow only logged-in students
requireStudent();

$studentName = $_SESSION["name"] ?? "Student";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard - EventSpirit</title>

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
                        <a class="nav-link active" href="dashboard.php">
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            Browse Events
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="mybookings.php">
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

    <!-- Dashboard Content -->
    <div class="container py-5">

        <div class="row justify-content-center">

            <div class="col-lg-9">

                <div class="card shadow-sm border-0">

                    <div class="card-body p-4 p-md-5">

                        <h2 class="fw-bold mb-3">
                            Welcome to EventSpirit!
                        </h2>

                        <h4 class="text-primary mb-4">
                            Student Dashboard
                        </h4>

                        <p class="fs-5">
                            Welcome,
                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $studentName,
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                            </strong>!
                        </p>

                        <p class="text-muted">
                            You are successfully logged in as a Student.
                        </p>

                        <hr class="my-4">

                        <h5 class="fw-bold mb-3">
                            Student Services
                        </h5>

                        <div class="row g-3">

                            <!-- Browse Events -->
                            <div class="col-md-6">

                                <div class="card border h-100">

                                    <div class="card-body">

                                        <h5 class="card-title">
                                            Browse Events
                                        </h5>

                                        <p class="card-text text-muted">
                                            Discover upcoming campus events
                                            and find events you are interested in.
                                        </p>

                                        <a
                                            href="../index.php"
                                            class="btn btn-primary"
                                        >
                                            Explore Events
                                        </a>

                                    </div>

                                </div>

                            </div>

                            <!-- My Bookings -->
                            <div class="col-md-6">

                                <div class="card border h-100">

                                    <div class="card-body">

                                        <h5 class="card-title">
                                            My Bookings
                                        </h5>

                                        <p class="card-text text-muted">
                                            View your bookings, booking references
                                            and booking status.
                                        </p>

                                        <a
                                            href="mybookings.php"
                                            class="btn btn-success"
                                        >
                                            View My Bookings
                                        </a>

                                    </div>

                                </div>

                            </div>

                            <!-- My Profile -->
                            <div class="col-md-6">

                                <div class="card border h-100">

                                    <div class="card-body">

                                        <h5 class="card-title">
                                            My Profile
                                        </h5>

                                        <p class="card-text text-muted">
                                            View and update your personal profile details.
                                        </p>

                                        <a
                                            href="profile.php"
                                            class="btn btn-info"
                                        >
                                            View My Profile
                                        </a>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <div class="mt-4">

                            <a
                                href="../logout.php"
                                class="btn btn-outline-danger"
                            >
                                Logout
                            </a>

                        </div>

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
