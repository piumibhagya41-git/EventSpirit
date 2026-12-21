
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

$errors = [];

$title = "";
$description = "";
$category = "";
$venue = "";
$eventDate = "";
$price = "";
$capacity = "";

// Display success message after redirect
$success = (
    isset($_GET["added"]) &&
    $_GET["added"] === "1"
);

// Process form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
        $errors[] = "Invalid security token. Please refresh the page.";
    }

    // Get form data
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $venue = trim($_POST["venue"] ?? "");
    $eventDate = trim($_POST["event_date"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $capacity = trim($_POST["capacity"] ?? "");

    // Validate title
    if ($title === "" || strlen($title) > 150) {
        $errors[] = "Enter an event title (maximum 150 characters).";
    }

    // Validate description
    if ($description === "") {
        $errors[] = "Enter an event description.";
    }

    // Validate category
    if ($category === "" || strlen($category) > 50) {
        $errors[] = "Enter a valid category (maximum 50 characters).";
    }

    // Validate venue
    if ($venue === "" || strlen($venue) > 100) {
        $errors[] = "Enter a valid venue (maximum 100 characters).";
    }

    // Validate event date and time
    $formattedDate = false;

    if ($eventDate === "") {

        $errors[] = "Select an event date and time.";

    } else {

        $dateObject = DateTime::createFromFormat(
            "Y-m-d\TH:i",
            $eventDate
        );

        $dateErrors = DateTime::getLastErrors();

        $validDate = (
            $dateObject !== false &&
            $dateObject->format("Y-m-d\TH:i") === $eventDate &&
            (
                $dateErrors === false ||
                (
                    $dateErrors["warning_count"] === 0 &&
                    $dateErrors["error_count"] === 0
                )
            )
        );

        if (!$validDate) {

            $errors[] = "Enter a valid event date and time.";

        } elseif ($dateObject <= new DateTime()) {

            $errors[] = "Event date must be in the future.";

        } else {

            $formattedDate = $dateObject->format("Y-m-d H:i:s");
        }
    }

    // Validate price
    if (
        $price === "" ||
        !preg_match('/^\d+(\.\d{1,2})?$/', $price) ||
        !is_finite((float) $price) ||
        (float) $price < 0 ||
        strlen($price) > 12
    ) {
        $errors[] = "Enter a valid price with up to 2 decimal places. Use 0 for a free event.";
    }

    // Validate capacity
    $capacityValue = filter_var(
        $capacity,
        FILTER_VALIDATE_INT
    );

    if (
        $capacityValue === false ||
        $capacityValue <= 0
    ) {
        $errors[] = "Capacity must be a positive whole number.";
    }

    // Insert event into database
    if (empty($errors)) {

        try {

            $sql = "
                INSERT INTO events
                (
                    title,
                    description,
                    category,
                    venue,
                    event_date,
                    price,
                    capacity,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $title,
                $description,
                $category,
                $venue,
                $formattedDate,
                $price,
                $capacityValue
            ]);

            // Redirect after successful insertion
            header("Location: addevent.php?added=1");
            exit;

        } catch (PDOException $e) {

            error_log(
                "Admin add event error: " . $e->getMessage()
            );

            $errors[] = "Unable to add the event. Please try again.";
        }
    }
}

// Escape output safely
function escapeEventForm($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Ensure CSRF token exists
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Event - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>

        body {
            background-color: #f4f7fb;
        }

        .event-card {
            max-width: 750px;
            margin: 30px auto;
            border: none;
            border-radius: 12px;
        }

        .event-header {
            background: #0f4c81;
            color: white;
            padding: 22px;
            border-radius: 12px 12px 0 0;
        }

        .event-body {
            padding: 30px;
        }

        .field-error {
            display: block;
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 5px;
        }

    </style>

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a class="navbar-brand" href="dashboard.php">
            EventSpirit Admin
        </a>

        <a href="events.php" class="btn btn-outline-light btn-sm">
            Manage Events
        </a>

    </div>

</nav>

<div class="container py-4">

    <div class="card shadow-sm event-card">

        <div class="event-header">

            <h2 class="mb-1">Add New Event</h2>

            <p class="mb-0">
                Enter the details of the new event
            </p>

        </div>

        <div class="card-body event-body">

            <a href="events.php"
               class="btn btn-secondary mb-4">

                Back to Events

            </a>

            <?php if ($success): ?>

                <div class="alert alert-success" role="alert">
                    New event added successfully!
                </div>

            <?php endif; ?>

            <?php if (!empty($errors)): ?>

                <div class="alert alert-danger" role="alert">

                    <strong>Please correct the following:</strong>

                    <ul class="mb-0 mt-2">

                        <?php foreach ($errors as $error): ?>

                            <li>
                                <?= escapeEventForm($error) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <form method="POST"
                  action="addevent.php"
                  id="addEventForm"
                  novalidate>

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapeEventForm($_SESSION["csrf_token"]) ?>">

                <!-- Event Title -->
                <div class="mb-3">

                    <label for="title" class="form-label fw-bold">
                        Event Title
                    </label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        maxlength="150"
                        value="<?= escapeEventForm($title) ?>"
                        required>

                    <small id="titleError" class="field-error"></small>

                </div>

                <!-- Description -->
                <div class="mb-3">

                    <label for="description" class="form-label fw-bold">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                        rows="4"
                        required><?= escapeEventForm($description) ?></textarea>

                    <small id="descriptionError" class="field-error"></small>

                </div>

                <!-- Category -->
                <div class="mb-3">

                    <label for="category" class="form-label fw-bold">
                        Category
                    </label>

                    <input
                        type="text"
                        id="category"
                        name="category"
                        class="form-control"
                        maxlength="50"
                        value="<?= escapeEventForm($category) ?>"
                        placeholder="Workshop, Seminar, Entertainment"
                        required>

                    <small id="categoryError" class="field-error"></small>

                </div>

                <!-- Venue -->
                <div class="mb-3">

                    <label for="venue" class="form-label fw-bold">
                        Venue
                    </label>

                    <input
                        type="text"
                        id="venue"
                        name="venue"
                        class="form-control"
                        maxlength="100"
                        value="<?= escapeEventForm($venue) ?>"
                        required>

                    <small id="venueError" class="field-error"></small>

                </div>

                <!-- Event Date -->
                <div class="mb-3">

                    <label for="event_date" class="form-label fw-bold">
                        Event Date and Time
                    </label>

                    <input
                        type="datetime-local"
                        name="event_date"
                        id="event_date"
                        class="form-control"
                        value="<?= escapeEventForm($eventDate) ?>"
                        required>

                    <small id="event_dateError" class="field-error"></small>

                </div>

                <!-- Price -->
                <div class="mb-3">

                    <label for="price" class="form-label fw-bold">
                        Ticket Price (LKR)
                    </label>

                    <input
                        type="number"
                        id="price"
                        name="price"
                        class="form-control"
                        min="0"
                        step="0.01"
                        value="<?= escapeEventForm($price) ?>"
                        required>

                    <small class="text-muted">
                        Enter 0 for a free event.
                    </small>

                    <small id="priceError" class="field-error"></small>

                </div>

                <!-- Capacity -->
                <div class="mb-4">

                    <label for="capacity" class="form-label fw-bold">
                        Total Seat Capacity
                    </label>

                    <input
                        type="number"
                        id="capacity"
                        name="capacity"
                        class="form-control"
                        min="1"
                        step="1"
                        value="<?= escapeEventForm($capacity) ?>"
                        required>

                    <small id="capacityError" class="field-error"></small>

                </div>

                <button
                    type="submit"
                    class="btn btn-primary w-100">

                    Add Event

                </button>

            </form>

        </div>

    </div>

</div>

<script>

// Get form
const addEventForm = document.getElementById("addEventForm");

// Get input fields
const titleInput = document.getElementById("title");
const descriptionInput = document.getElementById("description");
const categoryInput = document.getElementById("category");
const venueInput = document.getElementById("venue");
const dateInput = document.getElementById("event_date");
const priceInput = document.getElementById("price");
const capacityInput = document.getElementById("capacity");

// Set minimum event date to current local date and time
function updateMinimumDate() {

    const now = new Date();

    const localDate = new Date(
        now.getTime() - now.getTimezoneOffset() * 60000
    );

    dateInput.min = localDate.toISOString().slice(0, 16);
}

updateMinimumDate();

// Display field validation message
function showError(input, message) {

    const errorElement = document.getElementById(input.id + "Error");

    errorElement.textContent = message;

    input.classList.add("is-invalid");
    input.classList.remove("is-valid");
}

// Clear field validation message
function clearError(input) {

    const errorElement = document.getElementById(input.id + "Error");

    errorElement.textContent = "";

    input.classList.remove("is-invalid");
    input.classList.add("is-valid");
}

// Validate event title
function validateTitle() {

    const value = titleInput.value.trim();

    if (value === "") {
        showError(titleInput, "Event title is required.");
        return false;
    }

    if (value.length > 150) {
        showError(titleInput, "Title cannot exceed 150 characters.");
        return false;
    }

    clearError(titleInput);
    return true;
}

// Validate description
function validateDescription() {

    const value = descriptionInput.value.trim();

    if (value === "") {
        showError(descriptionInput, "Event description is required.");
        return false;
    }

    clearError(descriptionInput);
    return true;
}

// Validate category
function validateCategory() {

    const value = categoryInput.value.trim();

    if (value === "") {
        showError(categoryInput, "Category is required.");
        return false;
    }

    if (value.length > 50) {
        showError(categoryInput, "Category cannot exceed 50 characters.");
        return false;
    }

    clearError(categoryInput);
    return true;
}

// Validate venue
function validateVenue() {

    const value = venueInput.value.trim();

    if (value === "") {
        showError(venueInput, "Venue is required.");
        return false;
    }

    if (value.length > 100) {
        showError(venueInput, "Venue cannot exceed 100 characters.");
        return false;
    }

    clearError(venueInput);
    return true;
}

// Validate event date and time
function validateDate() {

    const value = dateInput.value;

    if (value === "") {
        showError(dateInput, "Please select an event date and time.");
        return false;
    }

    const selectedDate = new Date(value);

    if (isNaN(selectedDate.getTime())) {
        showError(dateInput, "Please enter a valid date and time.");
        return false;
    }

    if (selectedDate <= new Date()) {
        showError(dateInput, "Event date must be in the future.");
        return false;
    }

    clearError(dateInput);
    return true;
}

// Validate ticket price
function validatePrice() {

    const value = priceInput.value.trim();

    if (value === "") {
        showError(priceInput, "Ticket price is required.");
        return false;
    }

    if (!/^\d+(\.\d{1,2})?$/.test(value)) {
        showError(priceInput, "Enter a valid price with up to 2 decimal places.");
        return false;
    }

    if (!Number.isFinite(Number(value)) || Number(value) < 0) {
        showError(priceInput, "Price cannot be negative.");
        return false;
    }

    if (value.length > 12) {
        showError(priceInput, "Price value is too long.");
        return false;
    }

    clearError(priceInput);
    return true;
}

// Validate seat capacity
function validateCapacity() {

    const value = capacityInput.value.trim();

    if (value === "") {
        showError(capacityInput, "Seat capacity is required.");
        return false;
    }

    if (!/^\d+$/.test(value)) {
        showError(capacityInput, "Capacity must be a whole number.");
        return false;
    }

    const number = Number(value);

    if (!Number.isSafeInteger(number) || number <= 0) {
        showError(capacityInput, "Capacity must be a positive whole number.");
        return false;
    }

    clearError(capacityInput);
    return true;
}

// Live validation when user changes fields
titleInput.addEventListener("input", validateTitle);
descriptionInput.addEventListener("input", validateDescription);
categoryInput.addEventListener("input", validateCategory);
venueInput.addEventListener("input", validateVenue);
dateInput.addEventListener("change", validateDate);
priceInput.addEventListener("input", validatePrice);
capacityInput.addEventListener("input", validateCapacity);

// Validate all fields before submission
addEventForm.addEventListener("submit", function(event) {

    const isTitleValid = validateTitle();
    const isDescriptionValid = validateDescription();
    const isCategoryValid = validateCategory();
    const isVenueValid = validateVenue();
    const isDateValid = validateDate();
    const isPriceValid = validatePrice();
    const isCapacityValid = validateCapacity();

    const formIsValid = (
        isTitleValid &&
        isDescriptionValid &&
        isCategoryValid &&
        isVenueValid &&
        isDateValid &&
        isPriceValid &&
        isCapacityValid
    );

    if (!formIsValid) {

        event.preventDefault();

        const firstInvalidField = addEventForm.querySelector(".is-invalid");

        if (firstInvalidField) {
            firstInvalidField.focus();
        }
    }

});

</script>

</body>
</html>
