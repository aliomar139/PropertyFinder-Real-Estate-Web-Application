<?php
session_start();
if (!isset($_SESSION['userId']) || $_SESSION['role'] != 1) {
    header("Location: home.php");
    exit();
}
$host = "localhost";
$username = "root";
$password = "";
$database = "project";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Check if unbanUserId is set in the POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['unbanUserId'])) {
    $userId = $_POST['unbanUserId'];
    
    // Update the user's status to 0 (unbanned)
    $unbanQuery = "UPDATE account SET status = 0 WHERE userId = ?";
    $stmt = mysqli_prepare($conn, $unbanQuery);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    $unbanSuccess = mysqli_stmt_execute($stmt);

    // Set session message based on success or failure
    if ($unbanSuccess) {
        $_SESSION['message'] = "User successfully unbanned!";
    } else {
        $_SESSION['message'] = "Failed to unban user!";
    }

    // Close statement
    mysqli_stmt_close($stmt);
}

// Redirect back to banned_users.php after processing
header("Location: banned_owners.php");
exit();
?>

<?php
mysqli_close($conn);
?>
