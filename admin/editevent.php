
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

requireAdmin();

$errors = [];

$success = (
    isset($_GET["updated"]) &&
    $_GET["updated"] === "1"
);

// Get event ID
$eventId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$eventId || $eventId <= 0) {
    header("Location: events.php");
    exit;
}

// Initialize values
$event = null;

$title = "";
$description = "";
$category = "";
$venue = "";
$eventDate = "";
$price = "";
$capacity = "";

// Escape output
function escapeEditEvent($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Load existing event
try {

    $stmt = $pdo->prepare("
        SELECT *
        FROM events
        WHERE event_id = ?
        LIMIT 1
    ");

    $stmt->execute([$eventId]);

    $event = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log("Admin edit event loading error: " . $e->getMessage());

    $errors[] = "Unable to load event details. Please try again.";

}

if (!$event && empty($errors)) {
    header("Location: events.php");
    exit;
}

// Load existing event values
if ($event) {

    $title = $event["title"];
    $description = $event["description"];
    $category = $event["category"];
    $venue = $event["venue"];

    $eventDate = date(
        "Y-m-d\TH:i",
        strtotime($event["event_date"])
    );

    $price = $event["price"];
    $capacity = $event["capacity"];

}

// Process submitted form
if ($_SERVER["REQUEST_METHOD"] === "POST" && $event) {

    // Verify CSRF token
    if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {
        $errors[] = "Invalid security token. Please refresh the page.";
    }

    // Get submitted values
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $venue = trim($_POST["venue"] ?? "");
    $eventDate = trim($_POST["event_date"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $capacity = trim($_POST["capacity"] ?? "");

    // Validate title
    if ($title === "" || strlen($title) > 150) {
        $errors[] = "Enter a valid event title (maximum 150 characters).";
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

    // Validate ticket price
    if (
        $price === "" ||
        !preg_match('/^\d+(\.\d{1,2})?$/', $price) ||
        !is_finite((float) $price) ||
        (float) $price < 0 ||
        strlen($price) > 12
    ) {
        $errors[] =
            "Enter a valid price with up to 2 decimal places. Use 0 for a free event.";
    }

    // Validate seat capacity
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

    // Update event only if validation passes
    if (empty($errors)) {

        try {

            // Start transaction
            $pdo->beginTransaction();

            // Lock event row
            $lockStmt = $pdo->prepare("
                SELECT event_id
                FROM events
                WHERE event_id = ?
                FOR UPDATE
            ");

            $lockStmt->execute([$eventId]);

            if (!$lockStmt->fetch()) {
                throw new Exception("Event not found.");
            }

            // Calculate confirmed booked seats
            $bookingStmt = $pdo->prepare("
                SELECT COALESCE(SUM(seats), 0)
                FROM bookings
                WHERE event_id = ?
                  AND status = 'confirmed'
            ");

            $bookingStmt->execute([$eventId]);

            $bookedSeats = (int) $bookingStmt->fetchColumn();

            // Capacity cannot be less than booked seats
            if ($capacityValue < $bookedSeats) {

                throw new Exception(
                    "Capacity cannot be less than the already booked seats (" .
                    $bookedSeats . ")."
                );

            }

            // Update event details
            $updateSql = "
                UPDATE events
                SET
                    title = ?,
                    description = ?,
                    category = ?,
                    venue = ?,
                    event_date = ?,
                    price = ?,
                    capacity = ?
                WHERE event_id = ?
            ";

            $updateStmt = $pdo->prepare($updateSql);

            $updateStmt->execute([
                $title,
                $description,
                $category,
                $venue,
                $formattedDate,
                $price,
                $capacityValue,
                $eventId
            ]);

            // Commit transaction
            $pdo->commit();

            // Correct redirect to actual filename
            header(
                "Location: editevent.php?id=" .
                $eventId . "&updated=1"
            );

            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Admin update event error: " . $e->getMessage());

            $errors[] = "Unable to update event. Please try again.";

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Event - EventSpirit</title>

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

        <a href="events.php"
           class="btn btn-outline-light btn-sm">
            Manage Events
        </a>

    </div>

</nav>

<div class="container py-4">

    <div class="card shadow-sm event-card">

        <div class="event-header">

            <h2 class="mb-1">Edit Event</h2>

            <p class="mb-0">
                Update the event information
            </p>

        </div>

        <div class="card-body event-body">

            <a href="events.php"
               class="btn btn-secondary mb-4">
                Back to Events
            </a>

            <?php if ($success): ?>

                <div class="alert alert-success" role="alert">
                    Event updated successfully!
                </div>

            <?php endif; ?>

            <?php if (!empty($errors)): ?>

                <div class="alert alert-danger" role="alert">

                    <strong>Please correct the following:</strong>

                    <ul class="mb-0 mt-2">

                        <?php foreach ($errors as $error): ?>

                            <li>
                                <?= escapeEditEvent($error) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <?php if ($event): ?>

                <form
                    method="POST"
                    action="editevent.php?id=<?= (int) $eventId ?>"
                    id="editEventForm"
                    novalidate>

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escapeEditEvent($_SESSION["csrf_token"] ?? "") ?>">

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
                            value="<?= escapeEditEvent($title) ?>"
                            required>

                        <small id="titleError" class="field-error"></small>

                    </div>

                    <div class="mb-3">

                        <label for="description" class="form-label fw-bold">
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            class="form-control"
                            rows="4"
                            required><?= escapeEditEvent($description) ?></textarea>

                        <small id="descriptionError" class="field-error"></small>

                    </div>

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
                            value="<?= escapeEditEvent($category) ?>"
                            required>

                        <small id="categoryError" class="field-error"></small>

                    </div>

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
                            value="<?= escapeEditEvent($venue) ?>"
                            required>

                        <small id="venueError" class="field-error"></small>

                    </div>

                    <div class="mb-3">

                        <label for="event_date" class="form-label fw-bold">
                            Event Date and Time
                        </label>

                        <input
                            type="datetime-local"
                            name="event_date"
                            id="event_date"
                            class="form-control"
                            value="<?= escapeEditEvent($eventDate) ?>"
                            required>

                        <small id="event_dateError" class="field-error"></small>

                    </div>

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
                            value="<?= escapeEditEvent($price) ?>"
                            required>

                        <small class="text-muted">
                            Enter 0 for a free event.
                        </small>

                        <small id="priceError" class="field-error"></small>

                    </div>

                    <div class="mb-4">

                        <label for="capacity" class="form-label fw-bold">
                            Seat Capacity
                        </label>

                        <input
                            type="number"
                            id="capacity"
                            name="capacity"
                            class="form-control"
                            min="1"
                            step="1"
                            value="<?= escapeEditEvent($capacity) ?>"
                            required>

                        <small class="text-muted">
                            Capacity cannot be lower than the number of confirmed booked seats.
                        </small>

                        <small id="capacityError" class="field-error"></small>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary w-100">
                        Update Event
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </div>

</div>

<script>

const editEventForm = document.getElementById("editEventForm");

// Run validation only when the form exists
if (editEventForm) {

    const titleInput = document.getElementById("title");
    const descriptionInput = document.getElementById("description");
    const categoryInput = document.getElementById("category");
    const venueInput = document.getElementById("venue");
    const dateInput = document.getElementById("event_date");
    const priceInput = document.getElementById("price");
    const capacityInput = document.getElementById("capacity");

    // Get current local date and time
    function getCurrentLocalDateTime() {

        const now = new Date();

        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, "0");
        const day = String(now.getDate()).padStart(2, "0");
        const hours = String(now.getHours()).padStart(2, "0");
        const minutes = String(now.getMinutes()).padStart(2, "0");

        return `${year}-${month}-${day}T${hours}:${minutes}`;

    }

    dateInput.min = getCurrentLocalDateTime();

    // Display validation error
    function showError(input, message) {

        const errorElement = document.getElementById(input.id + "Error");

        errorElement.textContent = message;

        input.classList.add("is-invalid");
        input.classList.remove("is-valid");

    }

    // Clear validation error
    function clearError(input) {

        const errorElement = document.getElementById(input.id + "Error");

        errorElement.textContent = "";

        input.classList.remove("is-invalid");
        input.classList.add("is-valid");

    }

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

    function validateDescription() {

        if (descriptionInput.value.trim() === "") {
            showError(descriptionInput, "Event description is required.");
            return false;
        }

        clearError(descriptionInput);
        return true;

    }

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

    // Live validation
    titleInput.addEventListener("input", validateTitle);
    descriptionInput.addEventListener("input", validateDescription);
    categoryInput.addEventListener("input", validateCategory);
    venueInput.addEventListener("input", validateVenue);
    dateInput.addEventListener("change", validateDate);
    priceInput.addEventListener("input", validatePrice);
    capacityInput.addEventListener("input", validateCapacity);

    // Validate before form submission
    editEventForm.addEventListener("submit", function(event) {

        const formIsValid = (
            validateTitle() &&
            validateDescription() &&
            validateCategory() &&
            validateVenue() &&
            validateDate() &&
            validatePrice() &&
            validateCapacity()
        );

        if (!formIsValid) {

            event.preventDefault();

            const firstInvalidField =
                editEventForm.querySelector(".is-invalid");

            if (firstInvalidField) {
                firstInvalidField.focus();
            }

        }

    });

}

</script>

</body>
</html>
