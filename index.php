
<?php
require_once "includes/auth.php";
?>

<!DOCTYPE html>
<html lang="en" ng-app="eventSpiritApp">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>EventSpirit - Campus Events</title>

    <!-- Bootstrap 5 CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- EventSpirit Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body ng-controller="EventsController">

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">

        <div class="container">

            <a class="navbar-brand" href="index.php">
                <i class="bi bi-calendar-event"></i>
                Event<span>Spirit</span>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

                <span class="navbar-toggler-icon"></span>

            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">

                <ul class="navbar-nav me-auto ms-lg-4">

                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            Home
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#events">
                            Events
                        </a>
                    </li>

                </ul>

                <div class="d-flex flex-wrap gap-2">

                    <?php if (isLoggedIn() && isAdmin()): ?>

                        <a href="admin/dashboard.php"
                           class="btn btn-outline-light btn-sm">

                            <i class="bi bi-speedometer2"></i>
                            Admin Dashboard

                        </a>

                        <a href="logout.php"
                           class="btn btn-danger btn-sm">

                            <i class="bi bi-box-arrow-right"></i>
                            Logout

                        </a>

                    <?php elseif (isLoggedIn() && isStudent()): ?>

                        <a href="student/dashboard.php"
                           class="btn btn-outline-light btn-sm">

                            Dashboard

                        </a>

                        <a href="student/mybookings.php"
                           class="btn btn-success btn-sm">

                            My Bookings

                        </a>

                        <a href="student/profile.php"
                           class="btn btn-info btn-sm">

                            My Profile

                        </a>

                        <a href="logout.php"
                           class="btn btn-danger btn-sm">

                            Logout

                        </a>

                    <?php else: ?>

                        <a href="login.php"
                           class="btn btn-outline-light btn-sm">

                            Login

                        </a>

                        <a href="register.php"
                           class="btn btn-primary btn-sm">

                            Register

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </nav>


    <!-- Hero Section -->
    <section class="hero">

        <div class="container">

            <div class="hero-content">

                <span class="hero-label">
                    <i class="bi bi-stars"></i>
                    Discover Campus Experiences
                </span>

                <h1>
                    Welcome to <br>
                    EventSpirit!
                </h1>

                <p>
                    Discover exciting university events,
                    connect with your campus community
                    and create unforgettable memories.
                </p>

                <a href="#events" class="btn">

                    Explore Events
                    <i class="bi bi-arrow-right ms-2"></i>

                </a>

            </div>

        </div>

    </section>


    <!-- Events Section -->
    <section id="events">

        <div class="container">

            <!-- Section Heading -->
            <div class="text-center mb-4">

                <span class="section-label">
                    EXPLORE AND DISCOVER
                </span>

                <h2>
                    Upcoming Events
                </h2>

                <p class="text-muted">
                    Find the perfect event and be part of something exciting.
                </p>

            </div>


            <!-- Search and Filters -->
            <div class="filter-panel">

                <div class="row g-3">

                    <!-- Search -->
                    <div class="col-lg-4 col-md-6">

                        <label class="form-label">
                            <i class="bi bi-search"></i>
                            Search Events
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            placeholder="Search by title, description or venue..."
                            ng-model="searchText">

                    </div>


                    <!-- Category -->
                    <div class="col-lg-2 col-md-6">

                        <label class="form-label">
                            Category
                        </label>

                        <select
                            class="form-select"
                            ng-model="selectedCategory">

                            <option value="">All Categories</option>
                            <option value="Workshop">Workshop</option>
                            <option value="Entertainment">Entertainment</option>
                            <option value="Seminar">Seminar</option>

                        </select>

                    </div>


                    <!-- Date -->
                    <div class="col-lg-2 col-md-6">

                        <label class="form-label">
                            Date
                        </label>

                        <input
                            type="date"
                            class="form-control"
                            ng-model="selectedDate"
                            ng-model-options="{ timezone: 'UTC' }">

                    </div>


                    <!-- Price -->
                    <div class="col-lg-2 col-md-6">

                        <label class="form-label">
                            Price
                        </label>

                        <select
                            class="form-select"
                            ng-model="selectedPriceType">

                            <option value="">All Prices</option>
                            <option value="free">Free Events</option>
                            <option value="paid">Paid Events</option>

                        </select>

                    </div>


                    <!-- Sorting -->
                    <div class="col-lg-2 col-md-6">

                        <label class="form-label">
                            Sort By
                        </label>

                        <select
                            class="form-select"
                            ng-model="sortField"
                            ng-change="reverseSort = false">

                            <option value="event_date">Date</option>
                            <option value="price">Price</option>

                        </select>

                    </div>

                </div>

            </div>


            <!-- Loading Message -->
            <div ng-if="loading" class="text-center py-5">

                <div class="spinner-border text-primary"
                     role="status">

                    <span class="visually-hidden">
                        Loading...
                    </span>

                </div>

                <p class="mt-3 text-muted">
                    Loading upcoming events...
                </p>

            </div>


            <!-- Error Message -->
            <div ng-if="errorMessage"
                 class="alert alert-danger mt-4">

                <i class="bi bi-exclamation-triangle"></i>
                {{ errorMessage }}

            </div>


            <!-- Event Cards -->
            <div
                class="row g-4 mt-2"
                ng-if="!loading && !errorMessage">

                <div
                    class="col-lg-4 col-md-6"
                    ng-repeat="event in events
                    | filter:searchText
                    | filter:categoryFilter
                    | filter:dateFilter
                    | filter:priceFilter
                    | orderBy:sortField:reverseSort">

                    <div class="card event-card">

                        <!-- Event Image -->
                        <img
                            ng-src="{{ event.category === 'Workshop'
                                ? 'assets/images/workshop.jpg'
                                : (event.category === 'Entertainment'
                                    ? 'assets/images/music-festival.jpg'
                                    : 'assets/images/seminar.jpg') }}"
                            class="event-image"
                            alt="{{ event.category }} event"
                            loading="lazy"
                        >

                        <div class="card-body">

                            <!-- Category and Availability -->
                            <div class="d-flex justify-content-between align-items-center mb-3">

                                <span class="badge bg-primary">
                                    {{ event.category }}
                                </span>

                                <span
                                    ng-if="event.seats_left == 0"
                                    class="badge bg-danger">

                                    Sold Out

                                </span>

                                <span
                                    ng-if="event.seats_left > 0"
                                    class="badge bg-success">

                                    Available

                                </span>

                            </div>


                            <!-- Event Title -->
                            <h5 class="card-title">
                                {{ event.title }}
                            </h5>


                            <!-- Description -->
                            <p class="card-text">

                                {{ event.description }}

                            </p>


                            <!-- Event Details -->
                            <div class="event-details">

                                <p>
                                    <i class="bi bi-geo-alt"></i>

                                    <strong>Venue:</strong>
                                    {{ event.venue }}
                                </p>

                                <p>
                                    <i class="bi bi-calendar3"></i>

                                    <strong>Date:</strong>
                                    {{ event.event_date | date:'medium' }}
                                </p>

                                <p>
                                    <i class="bi bi-people"></i>

                                    <strong>Seats Available:</strong>
                                    {{ event.seats_left }}
                                </p>

                            </div>


                            <!-- Price and View Details -->
                            <div class="event-card-bottom">

                                <div class="event-price">

                                    <span ng-if="event.price > 0">
                                        Rs. {{ event.price }}
                                    </span>

                                    <span ng-if="event.price == 0">
                                        Free
                                    </span>

                                </div>


                                <!-- View Details Button -->
                                <a
                                    ng-href="event-details.php?id={{ event.event_id }}"
                                    class="btn btn-primary view-event-btn">

                                    View Details
                                    <i class="bi bi-arrow-right"></i>

                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- No Events Message -->
            <div
                class="text-center mt-5"
                ng-if="!loading && !errorMessage &&
                (events
                | filter:searchText
                | filter:categoryFilter
                | filter:dateFilter
                | filter:priceFilter).length === 0">

                <i class="bi bi-calendar-x display-4 text-muted"></i>

                <h5 class="mt-3">
                    No Events Found
                </h5>

                <p class="text-muted">
                    Try changing your search or filter options.
                </p>

            </div>

        </div>

    </section>


    <!-- Footer -->
    <footer>

        <div class="container">

            <h4>
                <i class="bi bi-calendar-event"></i>
                EventSpirit
            </h4>

            <p>
                Campus Event Booking System
            </p>

            <p class="footer-copy">
                &copy; <?php echo date("Y"); ?>
                EventSpirit. All Rights Reserved.
            </p>

        </div>

    </footer>


    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- AngularJS -->
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.8.2/angular.min.js"></script>

    <!-- EventSpirit JavaScript -->
    <script src="assets/js/events.js"></script>

</body>
</html>
