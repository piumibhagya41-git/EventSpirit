
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

// Allow only logged-in administrators
requireAdmin();

// Get total number of students
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM users WHERE role = :role"
);

$stmt->execute([
    ":role" => "student"
]);

$totalStudents = $stmt->fetchColumn();

// Get total number of events
$stmt = $pdo->query(
    "SELECT COUNT(*) FROM events"
);

$totalEvents = $stmt->fetchColumn();

// Get total number of bookings
$stmt = $pdo->query(
    "SELECT COUNT(*) FROM bookings
     WHERE status = 'confirmed'"
);

$totalBookings = $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - EventSpirit</title>
</head>

<body>

    <h1>Welcome to EventSpirit</h1>

    <h2>Administrator Dashboard</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["name"]); ?>!
    </p>

    <p>You are successfully logged in as an Administrator.</p>

    <h3>Dashboard Summary</h3>

    <ul>
        <li>
            Total Students:
            <?php echo $totalStudents; ?>
        </li>

        <li>
            Total Events:
            <?php echo $totalEvents; ?>
        </li>

        <li>
            Total Confirmed Bookings:
            <?php echo $totalBookings; ?>
        </li>
    </ul>

    <h3>Admin Menu</h3>

    <ul>
        <li><a href="manage_events.php">Manage Events</a></li>
        <li><a href="view_bookings.php">View All Bookings</a></li>
        <li><a href="manage_users.php">Manage Users</a></li>
        <li><a href="../index.php">Home</a></li>
        <li><a href="../logout.php">Logout</a></li>
    </ul>

</body>

</html>
