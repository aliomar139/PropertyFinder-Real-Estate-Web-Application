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

// Check if report_id is set
if (isset($_POST['report_id'])) {
    $report_id = intval($_POST['report_id']); // Sanitize input
    $report_Id = mysqli_real_escape_string($conn, $report_id);
   
    // Delete the report
    $deleteQuery = "DELETE FROM report WHERE id = $report_Id";
    $stmt = mysqli_prepare($conn, $deleteQuery);
 
    $deleteSuccess = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt); // Close statement after execution

    if ($deleteSuccess) {
        echo "Report deleted successfully.";
        // Optionally, redirect to another page after deletion
        header("Location: reports.php");
        exit();
    } else {
        echo "Error deleting report: " . mysqli_error($conn);
    }
}
?>
