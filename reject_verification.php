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
    $updateVerification = "UPDATE verification_requests SET status = 2 WHERE userId = ?";
    $stmt = mysqli_prepare($conn, $updateVerification);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if ($success) {
        $_SESSION['message'] = "User verification rejected.";
    } else {
        $_SESSION['message'] = "Error rejecting verification request.";
    }
}

mysqli_close($conn);
header("Location: all_verify.php");
exit();
