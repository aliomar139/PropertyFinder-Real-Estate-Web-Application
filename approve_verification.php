<?php
session_start();

$host = "localhost";
$username = "root";
$password = "";
$database = "project";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verifyRequestId'])) {
    $userId = intval($_POST['verifyRequestId']);

    // Update verification status in verification_requests table
    $updateVerification = "UPDATE verification_requests SET status = 1 WHERE userId = ?";
    $stmt1 = mysqli_prepare($conn, $updateVerification);
    mysqli_stmt_bind_param($stmt1, "i", $userId);
    $success1 = mysqli_stmt_execute($stmt1);
    mysqli_stmt_close($stmt1);

    // Update account table to set verify = 1
    $updateAccount = "UPDATE account SET verify = 1 WHERE userId = ?";
    $stmt2 = mysqli_prepare($conn, $updateAccount);
    mysqli_stmt_bind_param($stmt2, "i", $userId);
    $success2 = mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);

    if ($success1 && $success2) {
        $_SESSION['message'] = "User verification approved successfully.";
    } else {
        $_SESSION['message'] = "Error updating verification status.";
    }
}

mysqli_close($conn);
header("Location: all_verify.php");
exit();
