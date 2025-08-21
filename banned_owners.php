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

// Get the banned users (status = 1)
$getBannedUsers = "SELECT 
                        a.userId, 
                        a.firstname, 
                        a.lastname, 
                        a.email,
                        a.status, 
                        COUNT(p.id) AS p_count
                    FROM account a
                    LEFT JOIN property p ON a.userId = p.owner_id
                    WHERE a.status = 1
                    GROUP BY a.userId
                    ORDER BY a.userId";

$resultBannedUsers = mysqli_query($conn, $getBannedUsers);

if (!$resultBannedUsers) {
    die("Query failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banned Users</title>
    <link rel="stylesheet" href="css/banned_owners.css">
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
        <button class="nav-button"><a href="home.php">All</a></button>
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
                <th>User ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Property Count</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if(mysqli_num_rows($resultBannedUsers) > 0) {
            while ($row = mysqli_fetch_assoc($resultBannedUsers)) {
                echo '
                <tr>
                    <td>'.htmlspecialchars($row['userId']).'</td>
                    <td>
                        <div class="title">
                            <a href="user_details.php?id='.$row['userId'].'" class="view-details-link">
                                '.htmlspecialchars($row['firstname']).' '.htmlspecialchars($row['lastname']).'
                            </a>
                        </div>
                    </td>
                    <td>'.htmlspecialchars($row['email']).'</td>
                    <td>'.htmlspecialchars($row['p_count']).'</td>
                    <td>';

                // Show Unban button for banned users
                echo '<form method="POST" action="unban_user.php">
                        <input type="hidden" name="unbanUserId" value="'.htmlspecialchars($row['userId']).'">
                        <button type="submit" class="unban-btn">Unban</button>
                    </form>';
                
                echo '</td></tr>';
            }
        } else {
            echo '<tr><td colspan="5" style="text-align: center; padding: 40px 0; color: #666;">No banned users found</td></tr>';
        }
        ?>
        </tbody>
    </table>
</div>

</body>
</html>

<?php
mysqli_free_result($resultBannedUsers);
mysqli_close($conn);
?>
