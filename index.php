
<!DOCTYPE html>
<html lang="en" ng-app="eventSpiritApp">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>EventSpirit - Campus Events</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background-color: #f4f7fb;
        }

        .hero {
            background: linear-gradient(135deg, #0f4c81, #1976d2);
            color: white;
            padding: 55px 20px;
            text-align: center;
        }

        .event-card {
            height: 100%;
            transition: 0.3s;
        }

        .event-card:hover {
            transform: translateY(-5px);
        }

        .event-price {
            color: #0d6efd;
            font-weight: bold;
        }
    </style>
</head>

<body ng-controller="EventsController">

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">

            <a class="navbar-brand" href="index.php">
                EventSpirit
            </a>

            <div>
                <a href="login.php" class="btn btn-outline-light btn-sm">
                    Login
                </a>

                <a href="register.php" class="btn btn-primary btn-sm">
                    Register
                </a>
            </div>

        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">

        <h1>Welcome to EventSpirit!</h1>

        <p class="lead">
            Discover and book exciting university events.
        </p>

    </section>

    <!-- Events Section -->
    <div class="container my-5">

        <h2 class="text-center mb-4">
            Upcoming Events
        </h2>

        <!-- Search -->
        <div class="row mb-3">

            <div class="col-md-6 mb-2">

                <input
                    type="text"
                    class="form-control"
                    placeholder="Search events by title, description or venue..."
                    ng-model="searchText">

            </div>

            <!-- Category Filter -->
            <div class="col-md-3 mb-2">

                <select class="form-select"
                        ng-model="selectedCategory">

                    <option value="">All Categories</option>
                    <option value="Workshop">Workshop</option>
                    <option value="Entertainment">Entertainment</option>
                    <option value="Seminar">Seminar</option>

                </select>

            </div>

            <!-- Sorting -->
            <div class="col-md-3 mb-2">

                <select class="form-select"
                        ng-model="sortField"
                        ng-change="reverseSort = false">

                    <option value="event_date">Sort by Date</option>
                    <option value="price">Sort by Price</option>

                </select>

            </div>

        </div>

        <!-- Loading Message -->
        <div ng-if="loading" class="text-center">
            <p>Loading events...</p>
        </div>

        <!-- Error Message -->
        <div ng-if="errorMessage"
             class="alert alert-danger">

            {{ errorMessage }}

        </div>

        <!-- Event Cards -->
        <div class="row g-4"
             ng-if="!loading && !errorMessage">

            <div class="col-md-4"
                 ng-repeat="event in events | filter:searchText | filter:categoryFilter | orderBy:sortField:reverseSort">

                <div class="card shadow-sm event-card">

                    <div class="card-body">

                        <span class="badge bg-primary">
                            {{ event.category }}
                        </span>

                        <h5 class="card-title mt-3">
                            {{ event.title }}
                        </h5>

                        <p class="text-muted">
                            {{ event.description }}
                        </p>

                        <p>
                            <strong>Venue:</strong>
                            {{ event.venue }}
                        </p>

                        <p>
                            <strong>Date:</strong>
                            {{ event.event_date | date:'medium' }}
                        </p>

                        <p class="event-price">
                            <span ng-if="event.price > 0">
                                Rs. {{ event.price }}
                            </span>

                            <span ng-if="event.price == 0">
                                Free
                            </span>
                        </p>

                        <p>
                            <strong>Seats Available:</strong>
                            {{ event.seats_left }}
                        </p>

                        <span ng-if="event.seats_left == 0"
                              class="badge bg-danger">
                            Sold Out
                        </span>

                        <span ng-if="event.seats_left > 0"
                              class="badge bg-success">
                            Available
                        </span>

                        <!-- View Details Button -->
                        <div class="mt-3">

                            <a ng-href="event-details.php?id={{ event.event_id }}"
                               class="btn btn-primary w-100">

                                View Details

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- No Events Message -->
        <div class="text-center mt-4"
             ng-if="!loading && !errorMessage &&
             (events | filter:searchText | filter:categoryFilter).length === 0">

            <p class="text-muted">
                No events found.
            </p>

        </div>

    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center p-3">

        <p class="mb-0">
            EventSpirit - Campus Event Booking System
        </p>

    </footer>

    <!-- AngularJS -->
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.8.2/angular.min.js"></script>

    <!-- EventSpirit JavaScript -->
    <script src="assets/js/events.js"></script>

</body>
</html>
