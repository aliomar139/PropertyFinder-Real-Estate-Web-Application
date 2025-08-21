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

// Corrected SQL query with proper joins
$getProperties = "SELECT 
                    r.id AS report_id,
                    r.user_id AS reporting_user_id,
                    r.property_id AS reported_property,
                    r.reason AS report_reason,
                    a1.firstname AS reporting_firstname,
                    a1.lastname AS reporting_lastname,
                    a2.firstname AS reported_firstname,
                    a2.lastname AS reported_lastname,
                    a2.userId AS reported_user_id
                
                  FROM report r
                  INNER JOIN property p ON r.property_id = p.id
                  INNER JOIN account a1 ON r.user_id = a1.userId
                  INNER JOIN account a2 ON p.owner_id = a2.userId
                  ORDER BY r.id";

$resultProperties = mysqli_query($conn, $getProperties);

if (!$resultProperties) {
    die("Query failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Management</title>
    <link rel="stylesheet" href="css/reports.css">
</head>
<body>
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
        <table class="property-table">
            <thead>
                <tr>
                    <th>Report Id</th>
                    <th>Reporting User</th>
                    <th>Reported User</th>
                    <th>Reported Property</th>
                    <th>Reason Message</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (mysqli_num_rows($resultProperties) > 0) {
                    while ($row = mysqli_fetch_assoc($resultProperties)) {
                        echo '
                        <tr>
                            <td>' . htmlspecialchars($row['report_id']) . '</td>
                            <td>
                                <a href="user_details.php?id=' . htmlspecialchars($row['reporting_user_id']) . '" class="view-details-link">
                                    ' . htmlspecialchars($row['reporting_firstname']) . ' ' . htmlspecialchars($row['reporting_lastname']) . '
                                </a>
                            </td>
                            <td>
                                <a href="user_details.php?id=' . htmlspecialchars($row['reported_user_id']) . '" class="view-details-link">
                                    ' . htmlspecialchars($row['reported_firstname']) . ' ' . htmlspecialchars($row['reported_lastname']) . '
                                </a>
                            </td>
                            <td>
                                <a href="property_details.php?id=' . htmlspecialchars($row['reported_property']) . '" class="view-details-link">
                                    View Details
                                </a>
                            </td>
                             <td>' . htmlspecialchars($row['report_reason']) . '</td>
                            <td>
                                  <form method="POST" action="ignore_report.php" onsubmit="return confirm(\'Are you sure you want to ignore this report? \');">
                  <input type="hidden" name="report_id" value="'.htmlspecialchars($row['report_id']).'">
                    <button type="submit" class="ban-btn">Ignore</button>
                </form>
                            </td>
                        </tr>';
                    }
                } else {
                    echo '<tr><td colspan="5" style="text-align: center; padding: 40px 0; color: #666;">No reports found</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>

<?php
mysqli_free_result($resultProperties);
mysqli_close($conn);
?>