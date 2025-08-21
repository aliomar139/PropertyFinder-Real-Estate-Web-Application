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

// Corrected SQL query (fix typos and ensure valid JOINs)
$getProperties = "SELECT 
                    p.*,
                    pd.*,
                    a.* 
                  FROM property p 
                  INNER JOIN property_details pd ON p.id = pd.property_id
                  INNER JOIN account a ON p.owner_id = a.userId
                  ORDER BY p.id";

// Execute the query and assign to $resultProperties
$resultProperties = mysqli_query($conn, $getProperties);

// Check if the query failed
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
    <link rel="stylesheet" href="css/property_management.css">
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
            <thead >
                <tr>
                    <th>Property ID</th>
                    <th>Title</th>
                    <th>Submitted By</th>
                    <th>Submitter ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if(mysqli_num_rows($resultProperties) > 0) {
                    while ($row = mysqli_fetch_assoc($resultProperties)) {
                        echo '
                        <tr>
                            <td>'.htmlspecialchars($row['property_id']).'</td>
                            <td>
                                <div class="title">'.htmlspecialchars($row['title']).'</div>
                                
                            </td>
                            <td> <a href="user_details.php?id='.$row['userId'].'" class="view-details-link">
                            '.htmlspecialchars($row['firstname']).' '.htmlspecialchars($row['lastname']).'
                        </a></td>
                            <td>'.htmlspecialchars($row['userId']).'</td>
                            <td>
                                <a href="property_details.php?id='.$row['property_id'].'" class="view-details-link">
                                    View Details
                                </a>
                            </td>
                        </tr>';
                    }
                } else {
                    echo '<tr><td colspan="5" style="text-align: center; padding: 40px 0; color: #666;">No properties found</td></tr>';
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