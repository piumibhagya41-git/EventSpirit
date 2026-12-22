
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

$adminName = $_SESSION["name"] ?? "Administrator";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - EventSpirit</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        body {
            background-color: #f4f7fc;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        /* Navigation */

        .admin-navbar {
            background: #0b1f3a;
            padding: 14px 0;
        }

        .navbar-brand {
            font-size: 23px;
            letter-spacing: 0.3px;
        }

        .navbar-nav .nav-link {
            color: #dbeafe;
            font-weight: 500;
            margin-left: 12px;
            transition: 0.3s;
        }

        .navbar-nav .nav-link:hover,
        .navbar-nav .nav-link.active {
            color: #60a5fa;
        }

        /* Main Container */

        .dashboard-container {
            padding-top: 40px;
            padding-bottom: 60px;
        }

        /* Welcome Banner */

        .welcome-banner {
            background: linear-gradient(135deg, #0b1f3a, #1d4ed8);
            color: white;
            border-radius: 18px;
            padding: 35px;
            margin-bottom: 35px;
            box-shadow: 0 8px 25px rgba(15, 23, 42, 0.12);
        }

        .welcome-banner h2 {
            font-weight: 700;
            margin-bottom: 10px;
        }

        .welcome-banner p {
            color: #dbeafe;
            margin-bottom: 0;
        }

        .welcome-icon {
            font-size: 65px;
            opacity: 0.9;
        }

        /* Section Titles */

        .section-title {
            font-weight: 700;
            color: #0b1f3a;
            margin-bottom: 22px;
        }

        /* Statistics Cards */

        .stat-card {
            background: white;
            border: none;
            border-radius: 16px;
            padding: 12px;
            height: 100%;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.05);
            transition: 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.10);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            margin-bottom: 18px;
        }

        .icon-blue {
            background: #dbeafe;
            color: #2563eb;
        }

        .icon-green {
            background: #dcfce7;
            color: #16a34a;
        }

        .icon-purple {
            background: #ede9fe;
            color: #7c3aed;
        }

        .icon-orange {
            background: #ffedd5;
            color: #ea580c;
        }

        .stat-card h6 {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
        }

        .stat-card h2 {
            color: #0b1f3a;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 0;
        }

        /* Administration Cards */

        .admin-card {
            background: white;
            border: none;
            border-radius: 16px;
            height: 100%;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.05);
            transition: 0.3s ease;
        }

        .admin-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.10);
        }

        .admin-icon {
            width: 55px;
            height: 55px;
            background: #eaf1ff;
            color: #1d4ed8;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin-bottom: 20px;
        }

        .admin-card h5 {
            color: #0b1f3a;
            font-weight: 700;
        }

        .admin-card p {
            color: #64748b;
            min-height: 48px;
            line-height: 1.6;
        }

        .admin-btn {
            background: #1d4ed8;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 18px;
            font-weight: 600;
        }

        .admin-btn:hover {
            background: #1e40af;
            color: white;
        }

        /* Footer */

        .dashboard-footer {
            text-align: center;
            color: #94a3b8;
            padding: 25px 0;
            font-size: 14px;
        }

        @media (max-width: 768px) {

            .welcome-banner {
                padding: 25px;
            }

            .welcome-icon {
                display: none;
            }

            .dashboard-container {
                padding-top: 25px;
            }

        }

    </style>

</head>

<body>

    <!-- Navigation Bar -->

    <nav class="navbar navbar-expand-lg navbar-dark admin-navbar">

        <div class="container">

            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="bi bi-calendar-event me-2"></i>
                EventSpirit <span class="text-info">Admin</span>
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
                            <i class="bi bi-grid me-1"></i>
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="events.php">
                            <i class="bi bi-calendar2-event me-1"></i>
                            Manage Events
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="bookings.php">
                            <i class="bi bi-ticket-perforated me-1"></i>
                            Bookings
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php">
                            <i class="bi bi-people me-1"></i>
                            Users
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            <i class="bi bi-house me-1"></i>
                            Home
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link text-warning" href="../logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i>
                            Logout
                        </a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>


    <!-- Dashboard Content -->

    <main class="container dashboard-container">

        <!-- Welcome Banner -->

        <section class="welcome-banner">

            <div class="row align-items-center">

                <div class="col-md-9">

                    <h2>
                        Welcome Back,
                        <?php echo htmlspecialchars($adminName, ENT_QUOTES, "UTF-8"); ?>!
                    </h2>

                    <p>
                        Manage campus events, student bookings and registered users
                        from your administration dashboard.
                    </p>

                </div>

                <div class="col-md-3 text-center">

                    <i class="bi bi-person-workspace welcome-icon"></i>

                </div>

            </div>

        </section>


        <!-- Error Message -->

        <?php if (isset($dashboardError)): ?>

            <div class="alert alert-danger" role="alert">

                <i class="bi bi-exclamation-triangle me-2"></i>

                <?php echo htmlspecialchars($dashboardError, ENT_QUOTES, "UTF-8"); ?>

            </div>

        <?php endif; ?>


        <!-- Dashboard Statistics -->

        <section class="mb-5">

            <h4 class="section-title">
                <i class="bi bi-bar-chart-line me-2"></i>
                Dashboard Overview
            </h4>

            <div class="row g-4">

                <!-- Total Students -->

                <div class="col-sm-6 col-lg-3">

                    <div class="stat-card">

                        <div class="card-body">

                            <div class="stat-icon icon-blue">
                                <i class="bi bi-people-fill"></i>
                            </div>

                            <h6>Total Students</h6>

                            <h2>
                                <?php echo $totalStudents; ?>
                            </h2>

                        </div>

                    </div>

                </div>


                <!-- Total Events -->

                <div class="col-sm-6 col-lg-3">

                    <div class="stat-card">

                        <div class="card-body">

                            <div class="stat-icon icon-green">
                                <i class="bi bi-calendar-event-fill"></i>
                            </div>

                            <h6>Total Events</h6>

                            <h2>
                                <?php echo $totalEvents; ?>
                            </h2>

                        </div>

                    </div>

                </div>


                <!-- Active Events -->

                <div class="col-sm-6 col-lg-3">

                    <div class="stat-card">

                        <div class="card-body">

                            <div class="stat-icon icon-purple">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>

                            <h6>Active Events</h6>

                            <h2>
                                <?php echo $activeEvents; ?>
                            </h2>

                        </div>

                    </div>

                </div>


                <!-- Confirmed Bookings -->

                <div class="col-sm-6 col-lg-3">

                    <div class="stat-card">

                        <div class="card-body">

                            <div class="stat-icon icon-orange">
                                <i class="bi bi-ticket-perforated-fill"></i>
                            </div>

                            <h6>Confirmed Bookings</h6>

                            <h2>
                                <?php echo $totalBookings; ?>
                            </h2>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- Administration Section -->

        <section>

            <h4 class="section-title">
                <i class="bi bi-gear me-2"></i>
                Administration
            </h4>

            <div class="row g-4">

                <!-- Manage Events -->

                <div class="col-md-4">

                    <div class="admin-card">

                        <div class="admin-icon">
                            <i class="bi bi-calendar2-plus"></i>
                        </div>

                        <h5>Manage Events</h5>

                        <p>
                            Add, edit, cancel and manage all campus events.
                        </p>

                        <a href="events.php" class="btn admin-btn">
                            Manage Events
                            <i class="bi bi-arrow-right ms-1"></i>
                        </a>

                    </div>

                </div>


                <!-- View Bookings -->

                <div class="col-md-4">

                    <div class="admin-card">

                        <div class="admin-icon">
                            <i class="bi bi-ticket-detailed"></i>
                        </div>

                        <h5>View Bookings</h5>

                        <p>
                            View and manage student event bookings and reservations.
                        </p>

                        <a href="bookings.php" class="btn admin-btn">
                            View Bookings
                            <i class="bi bi-arrow-right ms-1"></i>
                        </a>

                    </div>

                </div>


                <!-- Manage Users -->

                <div class="col-md-4">

                    <div class="admin-card">

                        <div class="admin-icon">
                            <i class="bi bi-person-gear"></i>
                        </div>

                        <h5>Manage Users</h5>

                        <p>
                            View registered students and administrators.
                        </p>

                        <a href="manage_users.php" class="btn admin-btn">
                            Manage Users
                            <i class="bi bi-arrow-right ms-1"></i>
                        </a>

                    </div>

                </div>

            </div>

        </section>


        <!-- Footer -->

        <footer class="dashboard-footer">

            <p class="mb-0">
                &copy; <?php echo date("Y"); ?> EventSpirit.
                Campus Event Booking System.
            </p>

        </footer>

    </main>


    <!-- Bootstrap JavaScript -->

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>
