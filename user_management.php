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

// Corrected SQL query
$getProperties = "SELECT 
                    a.userId, 
                    a.firstname, 
                    a.lastname, 
                    a.email,
                    a.role,
                    a.status, 
                    COUNT(p.id) AS p_count
                  FROM account a 
                  LEFT JOIN property p ON a.userId = p.owner_id
                  GROUP BY a.userId
                  ORDER BY a.userId";

$resultProperties = mysqli_query($conn, $getProperties);

if (!$resultProperties) {
    die("Query failed: " . mysqli_error($conn));
}

$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <link rel="stylesheet" href="css/user_management.css">
</head>
<body>
<?php
if (isset($_SESSION['message'])) {
    echo "<div class='message'>" . $_SESSION['message'] . "</div>";
    unset($_SESSION['message']);
}
?>

<nav class="navbar">
    <div class="navbar-container">
        <button class="nav-button"><a href="home.php" style="color:white; text-decoration:none;">Home</a></button>
        <?php if ($role == 1): ?>
            <button class="nav-button"><a href="admin.php" style="color:white; text-decoration:none;">Admin</a></button>
        <?php endif; ?>
        
    </div>
    <div class="logo">
        <h2>Property<span class="yellow">Finder</span></h2>
    </div>
</nav>

<div class="content">
    <table class="property-table">
        <thead>
            <tr>
                <th>User ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Property Count</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
    <?php
    if(mysqli_num_rows($resultProperties) > 0) {
        while ($row = mysqli_fetch_assoc($resultProperties)) {
            echo '
            <tr>
                <td>'.htmlspecialchars($row['userId']).'</td>
                <td>
                    <div >
                        <a href="user_details.php?id='.$row['userId'].'" class="view-details-link">
                            '.htmlspecialchars($row['firstname']).' '.htmlspecialchars($row['lastname']).'
                        </a>
                    </div>
                </td>
                <td>'.htmlspecialchars($row['email']).'</td>
                <td>'.htmlspecialchars($row['p_count']).'</td>
                <td>';

            // Show Ban button only if the user is NOT an admin (role != 1)
            if (htmlspecialchars($row['status'])!= 0) {
                echo '<span class="admin-label">Banned</span>';
                
            } else if(htmlspecialchars($row['role'])!= 1){
              echo '  <form method="POST" action="ban_user.php" onsubmit="return confirm(\'Are you sure you want to ban this user? This will also delete all their properties!\');">
                    <input type="hidden" name="userId" value="'.htmlspecialchars($row['userId']).'">
                    <button type="submit" class="ban-btn">Ban</button>
                </form>';
            }else{
            echo '<span class="admin-label">Admin</span>';
            }
            echo '</td></tr>';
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
