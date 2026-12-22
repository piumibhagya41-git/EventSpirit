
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

    <!-- Bootstrap 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f7fc;
            font-family: Arial, Helvetica, sans-serif;
            color: #1e293b;
        }

        /* Navigation Bar */

        .dashboard-navbar {
            background: #102a56;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.12);
        }

        .navbar-brand {
            font-size: 23px;
            letter-spacing: 0.3px;
        }

        .navbar-brand i {
            color: #60a5fa;
        }

        .navbar .nav-link {
            color: #dbeafe;
            font-weight: 500;
            margin-left: 10px;
            transition: 0.3s;
        }

        .navbar .nav-link:hover,
        .navbar .nav-link.active {
            color: #ffffff;
        }

        .navbar .logout-link {
            color: #fca5a5;
        }

        .navbar .logout-link:hover {
            color: #ffffff;
        }

        /* Main Dashboard */

        .dashboard-container {
            padding-top: 45px;
            padding-bottom: 55px;
        }

        /* Welcome Section */

        .welcome-section {
            background: linear-gradient(120deg, #102a56, #2563eb);
            color: white;
            border-radius: 22px;
            padding: 42px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.18);
        }

        .welcome-section::after {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
            right: -65px;
            top: -100px;
        }

        .welcome-label {
            display: inline-block;
            background: rgba(255, 255, 255, 0.15);
            padding: 7px 14px;
            border-radius: 30px;
            font-size: 13px;
            margin-bottom: 17px;
        }

        .welcome-section h1 {
            font-size: 34px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .welcome-section p {
            color: #dbeafe;
            font-size: 16px;
            margin-bottom: 0;
            line-height: 1.7;
        }

        .welcome-icon {
            font-size: 95px;
            color: rgba(255, 255, 255, 0.2);
            text-align: center;
        }

        .welcome-buttons {
            margin-top: 25px;
        }

        .welcome-buttons .btn {
            border-radius: 9px;
            padding: 11px 20px;
            font-weight: 600;
            margin-right: 8px;
        }

        /* Section Heading */

        .section-heading {
            font-size: 24px;
            font-weight: 700;
            color: #102a56;
        }

        .section-description {
            color: #64748b;
            font-size: 15px;
        }

        /* Service Cards */

        .service-card {
            background: #ffffff;
            border: 1px solid #e5eaf2;
            border-radius: 17px;
            padding: 27px;
            height: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }

        .service-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.10);
            border-color: #bfdbfe;
        }

        .service-icon {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            font-size: 26px;
            margin-bottom: 22px;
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
            background: #f3e8ff;
            color: #9333ea;
        }

        .service-card h5 {
            color: #102a56;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .service-card p {
            color: #64748b;
            line-height: 1.7;
            min-height: 70px;
            font-size: 14px;
        }

        .service-card .btn {
            border-radius: 8px;
            padding: 10px 16px;
            font-weight: 600;
        }

        /* Footer */

        .dashboard-footer {
            border-top: 1px solid #e2e8f0;
            padding: 22px 0;
            color: #64748b;
            font-size: 14px;
            text-align: center;
        }

        /* Mobile Responsive */

        @media (max-width: 768px) {

            .dashboard-container {
                padding-top: 25px;
            }

            .welcome-section {
                padding: 30px 23px;
            }

            .welcome-section h1 {
                font-size: 27px;
            }

            .welcome-icon {
                display: none;
            }

            .section-heading {
                font-size: 21px;
            }

            .service-card p {
                min-height: auto;
            }

        }

    </style>

</head>

<body>

    <!-- Navigation Bar -->

    <nav class="navbar navbar-expand-lg navbar-dark dashboard-navbar">

        <div class="container">

            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="bi bi-calendar-event me-2"></i>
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

                <ul class="navbar-nav ms-auto align-items-lg-center">

                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="bi bi-grid me-1"></i>
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            <i class="bi bi-calendar2-week me-1"></i>
                            Browse Events
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="mybookings.php">
                            <i class="bi bi-ticket-perforated me-1"></i>
                            My Bookings
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="bi bi-person-circle me-1"></i>
                            My Profile
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link logout-link" href="../logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i>
                            Logout
                        </a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>


    <!-- Main Dashboard Content -->

    <main class="container dashboard-container">

        <!-- Welcome Section -->

        <section class="welcome-section mb-5">

            <div class="row align-items-center">

                <div class="col-md-8">

                    <span class="welcome-label">
                        <i class="bi bi-stars me-1"></i>
                        Student Dashboard
                    </span>

                    <h1>
                        Welcome,
                        <?php
                        echo htmlspecialchars(
                            $studentName,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>!
                    </h1>

                    <p>
                        Welcome to your EventSpirit student space.
                        Explore exciting campus events, manage your bookings
                        and keep your profile updated.
                    </p>

                    <div class="welcome-buttons">

                        <a
                            href="../index.php"
                            class="btn btn-light text-primary"
                        >
                            <i class="bi bi-compass me-2"></i>
                            Explore Events
                        </a>

                        <a
                            href="mybookings.php"
                            class="btn btn-outline-light"
                        >
                            <i class="bi bi-ticket-perforated me-2"></i>
                            My Bookings
                        </a>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="welcome-icon">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>

                </div>

            </div>

        </section>


        <!-- Student Services Section -->

        <section class="student-services">

            <div class="mb-4">

                <h2 class="section-heading">
                    Your Student Services
                </h2>

                <p class="section-description">
                    Everything you need to manage your campus event experience.
                </p>

            </div>


            <div class="row g-4">

                <!-- Browse Events Card -->

                <div class="col-md-6 col-lg-4">

                    <div class="service-card">

                        <div class="service-icon icon-blue">
                            <i class="bi bi-calendar2-event"></i>
                        </div>

                        <h5>Browse Events</h5>

                        <p>
                            Discover upcoming campus events, explore event
                            details and find activities that interest you.
                        </p>

                        <a
                            href="../index.php"
                            class="btn btn-primary"
                        >
                            Explore Events
                            <i class="bi bi-arrow-right ms-2"></i>
                        </a>

                    </div>

                </div>


                <!-- My Bookings Card -->

                <div class="col-md-6 col-lg-4">

                    <div class="service-card">

                        <div class="service-icon icon-green">
                            <i class="bi bi-ticket-perforated"></i>
                        </div>

                        <h5>My Bookings</h5>

                        <p>
                            View your event bookings, check booking references
                            and manage your booking status.
                        </p>

                        <a
                            href="mybookings.php"
                            class="btn btn-success"
                        >
                            View Bookings
                            <i class="bi bi-arrow-right ms-2"></i>
                        </a>

                    </div>

                </div>


                <!-- My Profile Card -->

                <div class="col-md-6 col-lg-4">

                    <div class="service-card">

                        <div class="service-icon icon-purple">
                            <i class="bi bi-person-vcard"></i>
                        </div>

                        <h5>My Profile</h5>

                        <p>
                            View and update your personal information
                            and manage your student account details.
                        </p>

                        <a
                            href="profile.php"
                            class="btn btn-info text-white"
                        >
                            View Profile
                            <i class="bi bi-arrow-right ms-2"></i>
                        </a>

                    </div>

                </div>

            </div>

        </section>

    </main>


    <!-- Footer -->

    <footer class="dashboard-footer">

        <div class="container">

            <p class="mb-0">
                &copy; <?php echo date("Y"); ?> EventSpirit.
                All Rights Reserved.
            </p>

        </div>

    </footer>


    <!-- Bootstrap JavaScript -->

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>
