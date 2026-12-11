
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

// Allow only logged-in students
requireStudent();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard - EventSpirit</title>
</head>

<body>

    <h1>Welcome to EventSpirit</h1>

    <h2>Student Dashboard</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["name"]); ?>!
    </p>

    <p>You are successfully logged in as a Student.</p>

    <h3>Student Menu</h3>

    <ul>
        <li><a href="../index.php">Browse Events</a></li>
        <li><a href="my_bookings.php">My Bookings</a></li>
        <li><a href="../logout.php">Logout</a></li>
    </ul>

</body>

</html>
