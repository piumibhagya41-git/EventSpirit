
<?php

require_once "../includes/db.php";
require_once "../includes/auth.php";

// Allow only administrators
requireAdmin();

$users = [];
$errorMessage = "";
$successMessage = "";

// Escape output
function escapeManageUser($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Handle Activate / Deactivate request
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $userId = filter_input(
        INPUT_POST,
        "user_id",
        FILTER_VALIDATE_INT
    );

    $newStatus = $_POST["new_status"] ?? "";
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (!verifyCsrfToken($csrfToken)) {

        $_SESSION["user_message"] =
            "Invalid request. Please refresh the page and try again.";

    } elseif (!$userId || $userId <= 0) {

        $_SESSION["user_message"] = "Invalid user selected.";

    } elseif (!in_array($newStatus, ["active", "inactive"], true)) {

        $_SESSION["user_message"] = "Invalid account status.";

    } else {

        try {

            // Get selected user
            $stmt = $pdo->prepare("
                SELECT user_id, role, status
                FROM users
                WHERE user_id = :user_id
                LIMIT 1
            ");

            $stmt->execute([
                ":user_id" => $userId
            ]);

            $selectedUser = $stmt->fetch();

            if (!$selectedUser) {

                $_SESSION["user_message"] =
                    "Selected user was not found.";

            } elseif (
                $userId == $_SESSION["user_id"] &&
                $newStatus === "inactive"
            ) {

                // Prevent administrator from deactivating own account
                $_SESSION["user_message"] =
                    "You cannot deactivate your own account.";

            } elseif (
                $selectedUser["role"] === "admin" &&
                $selectedUser["status"] === "active" &&
                $newStatus === "inactive"
            ) {

                // Count active administrator accounts
                $adminStmt = $pdo->query("
                    SELECT COUNT(*)
                    FROM users
                    WHERE role = 'admin'
                    AND status = 'active'
                ");

                $activeAdminCount = (int)$adminStmt->fetchColumn();

                if ($activeAdminCount <= 1) {

                    $_SESSION["user_message"] =
                        "The last active administrator account cannot be deactivated.";

                } else {

                    $updateStmt = $pdo->prepare("
                        UPDATE users
                        SET status = :status
                        WHERE user_id = :user_id
                    ");

                    $updateStmt->execute([
                        ":status" => $newStatus,
                        ":user_id" => $userId
                    ]);

                    $_SESSION["user_message"] =
                        "User account deactivated successfully.";
                }

            } elseif ($selectedUser["status"] === $newStatus) {

                $_SESSION["user_message"] =
                    "The account already has this status.";

            } else {

                // Update account status
                $updateStmt = $pdo->prepare("
                    UPDATE users
                    SET status = :status
                    WHERE user_id = :user_id
                ");

                $updateStmt->execute([
                    ":status" => $newStatus,
                    ":user_id" => $userId
                ]);

                $_SESSION["user_message"] =
                    $newStatus === "active"
                    ? "User account activated successfully."
                    : "User account deactivated successfully.";
            }

        } catch (PDOException $e) {

            error_log("User status update error: " . $e->getMessage());

            $_SESSION["user_message"] =
                "Unable to update account status. Please try again.";
        }
    }

    // Prevent form resubmission
    header("Location: manage_users.php");
    exit;
}

// Get flash message
if (isset($_SESSION["user_message"])) {

    $successMessage = $_SESSION["user_message"];

    unset($_SESSION["user_message"]);
}

// Get all registered users
try {

    $stmt = $pdo->query("
        SELECT user_id, name, email, role, status
        FROM users
        ORDER BY user_id DESC
    ");

    $users = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Admin manage users error: " . $e->getMessage());

    $errorMessage =
        "Unable to load user information. Please try again.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Users - EventSpirit</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <h2>Manage Users</h2>

        <a href="dashboard.php" class="btn btn-secondary">
            Back to Dashboard
        </a>

    </div>

    <p>View and manage registered user accounts in EventSpirit.</p>

    <!-- Success / Information Message -->
    <?php if ($successMessage !== ""): ?>

        <div class="alert alert-info">
            <?= escapeManageUser($successMessage) ?>
        </div>

    <?php endif; ?>

    <!-- Error Message -->
    <?php if ($errorMessage !== ""): ?>

        <div class="alert alert-danger">
            <?= escapeManageUser($errorMessage) ?>
        </div>

    <?php else: ?>

        <!-- Total Users -->
        <div class="card shadow-sm mb-4">

            <div class="card-body">

                <h5 class="mb-0">
                    Total Registered Users:
                    <strong><?= count($users) ?></strong>
                </h5>

            </div>

        </div>

        <!-- User Details -->
        <div class="card shadow-sm">

            <div class="card-body">

                <h5 class="mb-3">Registered Users</h5>

                <?php if (empty($users)): ?>

                    <div class="alert alert-info">
                        No registered users found.
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped align-middle">

                            <thead class="table-dark">

                                <tr>

                                    <th>User ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Account Status</th>
                                    <th>Action</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($users as $user): ?>

                                    <tr>

                                        <td>
                                            <?= escapeManageUser($user["user_id"]) ?>
                                        </td>

                                        <td>
                                            <?= escapeManageUser($user["name"]) ?>
                                        </td>

                                        <td>
                                            <?= escapeManageUser($user["email"]) ?>
                                        </td>

                                        <td>

                                            <?php if ($user["role"] === "admin"): ?>

                                                <span class="badge bg-primary">
                                                    Admin
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-success">
                                                    Student
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <?php if ($user["status"] === "active"): ?>

                                                <span class="badge bg-success">
                                                    Active
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-danger">
                                                    Inactive
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <?php if (
                                                $user["user_id"] == $_SESSION["user_id"]
                                            ): ?>

                                                <span class="text-muted">
                                                    Current Account
                                                </span>

                                            <?php elseif ($user["status"] === "active"): ?>

                                                <form method="POST"
                                                      action="manage_users.php"
                                                      onsubmit="return confirm('Are you sure you want to deactivate this account?');">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= escapeManageUser($_SESSION["csrf_token"]) ?>">

                                                    <input
                                                        type="hidden"
                                                        name="user_id"
                                                        value="<?= escapeManageUser($user["user_id"]) ?>">

                                                    <input
                                                        type="hidden"
                                                        name="new_status"
                                                        value="inactive">

                                                    <button
                                                        type="submit"
                                                        class="btn btn-danger btn-sm">

                                                        Deactivate

                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <form method="POST"
                                                      action="manage_users.php"
                                                      onsubmit="return confirm('Are you sure you want to activate this account?');">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= escapeManageUser($_SESSION["csrf_token"]) ?>">

                                                    <input
                                                        type="hidden"
                                                        name="user_id"
                                                        value="<?= escapeManageUser($user["user_id"]) ?>">

                                                    <input
                                                        type="hidden"
                                                        name="new_status"
                                                        value="active">

                                                    <button
                                                        type="submit"
                                                        class="btn btn-success btn-sm">

                                                        Activate

                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
