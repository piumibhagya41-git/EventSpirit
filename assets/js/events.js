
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

    // Sorting options
    $scope.sortField = "event_date";
    $scope.reverseSort = false;

    // Load events from PHP API
    $http.get("api/events.php")
        .then(function (response) {

            if (response.data.success) {

                $scope.events = response.data.events;

            } else {

                $scope.errorMessage = "Unable to load events.";

            }

            $scope.loading = false;

        })
        .catch(function (error) {

            $scope.errorMessage =
                "Something went wrong while loading events.";

            $scope.loading = false;

            console.error(error);

        });

    // Filter events by category
    $scope.categoryFilter = function (event) {

        if ($scope.selectedCategory === "") {
            return true;
        }

        return event.category === $scope.selectedCategory;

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
