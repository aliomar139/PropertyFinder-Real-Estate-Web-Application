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

// Get the pending verification requests (status = 0)
$getVerificationRequests = "SELECT 
                                v.userId, 
                                a.firstname, 
                                a.lastname, 
                                a.email,
                                v.id_document_path, 
                                v.status 
                            FROM verification_requests v
                            JOIN account a ON v.userId = a.userId
                            WHERE v.status = 0
                            ORDER BY v.id";

$resultVerificationRequests = mysqli_query($conn, $getVerificationRequests);

if (!$resultVerificationRequests) {
    die("Query failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Requests</title>
    <link rel="stylesheet" href="css/all_verify.css">
</head>
<body>
<?php

if (isset($_SESSION['message'])) {
    echo "<div style='    padding: 15px;
    background-color: #4caf50; /* Green */
    color: white;
    border-radius: 5px;
    text-align: center;
    margin-bottom: 20px;'>" . $_SESSION['message'] . "</div>";
    unset($_SESSION['message']);
}
?>

<nav class="navbar">
    <div class="navbar-container">
        <button class="nav-button"><a href="home.php">Home</a></button>
        <button class="nav-button"><a href="admin.php">Admin</a></button>

    </div>
    <div class="logo">
        <h2>Property<span class="yellow">Finder</span></h2>
    </div>
</nav>

<div class="content">
    <table class="verification-table">
        <thead>
            <tr>
                <th>Request ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Document</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if(mysqli_num_rows($resultVerificationRequests) > 0) {
            while ($row = mysqli_fetch_assoc($resultVerificationRequests)) {
                echo '
                <tr>
                    <td>'.htmlspecialchars($row['userId']).'</td>
                    <td>
                        <div class="title">
                            <a href="user_details.php?id='.htmlspecialchars($row['userId']).'" class="view-details-link">
                                '.htmlspecialchars($row['firstname']).' '.htmlspecialchars($row['lastname']).'
                            </a>
                        </div>
                    </td>
                    <td>'.htmlspecialchars($row['email']).'</td>
                    <td>
                        <a href="'.htmlspecialchars($row['id_document_path']).'" target="_blank" style="color:blue;">View Document</a>
                    </td>
                    <td>
                        <form method="POST" action="approve_verification.php">
                            <input type="hidden" name="verifyRequestId" value="'.htmlspecialchars($row['userId']).'">
                            <button type="submit" class="approve-btn" style=" background-color: #28a745;">Approve</button>
                        </form>
                        <form method="POST" action="reject_verification.php">
                            <input type="hidden" name="verifyRequestId" value="'.htmlspecialchars($row['userId']).'">
                            <button type="submit" class="reject-btn" style=" background-color: #e74c3c;">Reject   </button>
                        </form>
                    </td>
                </tr>';
            }
        } else {
            echo '<tr><td colspan="5" style="text-align: center; padding: 40px 0; color: #666;">No pending verification requests found</td></tr>';
        }
        ?>
        </tbody>
    </table>
</div>

</body>
</html>

<?php
mysqli_free_result($resultVerificationRequests);
mysqli_close($conn);
?>
