<?php
session_start();
$host = "localhost";
$username = "root";
$password = "";
$database = "project";

// Connect to the database
$conn = mysqli_connect($host, $username, $password, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Check if userId is set
if (isset($_POST['userId'])) {
    $userId = intval($_POST['userId']); // Sanitize input

    // 1. Update the account status to "banned" (status = 1)
    $updateQuery = "UPDATE account SET status = 1 WHERE userId = ?";
    $stmt = mysqli_prepare($conn, $updateQuery);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    $updateSuccess = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt); // Close statement after execution

    // 2. Delete all properties owned by the banned user
    $deleteQuery = "DELETE FROM property WHERE owner_id = ?";
    $stmt2 = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt2, "i", $userId);
    $deleteSuccess = mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);

    // Check if both queries were successful
    if ($updateSuccess && $deleteSuccess) {
        $_SESSION['message'] = "Ban successful.";
    } else {
        $_SESSION['message'] = "Error: " . mysqli_error($conn);
    }
} else {
    $_SESSION['message'] = "Invalid request.";
}

// Close connection
mysqli_close($conn);

// Redirect back to the management page
header("Location: user_management.php");
exit();
