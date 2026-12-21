
// Create AngularJS application
var app = angular.module("eventSpiritApp", []);

// Create Events Controller
app.controller("EventsController", function ($scope, $http) {

    // Store events
    $scope.events = [];

    // Loading status
    $scope.loading = true;

    // Error message
    $scope.errorMessage = "";

    // Search text
    $scope.searchText = "";

    // Selected category
    $scope.selectedCategory = "";

    // Selected date
    $scope.selectedDate = "";

    // Selected price type
    $scope.selectedPriceType = "";

    // Sorting options
    $scope.sortField = "event_date";
    $scope.reverseSort = false;

    // Load events from PHP API
    $http.get("api/events.php")
        .then(function (response) {

            if (
                response.data &&
                response.data.success === true &&
                Array.isArray(response.data.events)
            ) {

                $scope.events = response.data.events;

            } else {

                $scope.events = [];

                $scope.errorMessage =
                    response.data.message ||
                    "Unable to load events.";

            }

            $scope.loading = false;

        })
        .catch(function (error) {

            $scope.events = [];

            $scope.errorMessage =
                "Something went wrong while loading events.";

            $scope.loading = false;

            console.error("Events API Error:", error);

        });

    // Filter events by category
    $scope.categoryFilter = function (event) {

        if ($scope.selectedCategory === "") {
            return true;
        }

        return event.category === $scope.selectedCategory;

    };

    // Filter events by date
    $scope.dateFilter = function (event) {

        if (!$scope.selectedDate) {
            return true;
        }

        if (!event.event_date) {
            return false;
        }

        // Convert selected date to YYYY-MM-DD
        var selectedDate = $scope.selectedDate;

        if (selectedDate instanceof Date) {

            var year = selectedDate.getUTCFullYear();

            var month = String(
                selectedDate.getUTCMonth() + 1
            ).padStart(2, "0");

            var day = String(
                selectedDate.getUTCDate()
            ).padStart(2, "0");

            selectedDate = year + "-" + month + "-" + day;
        }

        // Get event date from database
        var eventDate = String(event.event_date).substring(0, 10);

        return eventDate === selectedDate;

    };

    // Filter events by free or paid
    $scope.priceFilter = function (event) {

        if ($scope.selectedPriceType === "") {
            return true;
        }

        var price = Number(event.price);

        if (!Number.isFinite(price) || price < 0) {
            return false;
        }

        if ($scope.selectedPriceType === "free") {
            return price === 0;
        }

        if ($scope.selectedPriceType === "paid") {
            return price > 0;
        }

        return true;

    };

    // Sort events by date
    $scope.sortByDate = function () {

        $scope.sortField = "event_date";
        $scope.reverseSort = false;

    };

    // Sort events by price
    $scope.sortByPrice = function () {

        $scope.sortField = "price";
        $scope.reverseSort = false;

    };

});
