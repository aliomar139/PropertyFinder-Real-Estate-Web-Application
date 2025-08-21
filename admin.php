<?php
session_start();

// Check if user is an admin
if (!isset($_SESSION['userId']) || $_SESSION['role'] != 1) {
    header("Location: home.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="css/admin.css">
 
</head>

<body>
    <nav class="navbar">
        <div class="navbar-container">
            <button class="nav-button"><a href="home.php" style="color:white; text-decoration:none;">Home</a></button>
         
            <button class="nav-button"><a href="admin.php" style="color:white; text-decoration:none;">Admin</a></button>
        </div>
        <div class="logo">
            <h2>Property<span class="yellow">Finder</span></h2>
        </div>
    </nav>

    <div class="content">
        <h2>Admin Dashboard</h2>
        <div class="admin-options">
 
            <a href="user_management.php" class="admin-button">User Management</a>
            <a href="property_management.php" class="admin-button">Property Management</a>
            <a href="all_verify.php" class="admin-button">Verify Requests</a>
            <a href="reports.php" class="admin-button">Check Reports</a>
            <a href="banned_owners.php" class="admin-button">Check Banned Owners</a>
   
           
        


            
        </div>
    </div>

    <!-- Your existing JavaScript -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const buttons = document.querySelectorAll(".nav-button");
            const currentPage = window.location.pathname.split('/').pop().toLowerCase();

            // Set initial active state
            buttons.forEach(button => {
                const link = button.querySelector('a');
                if (link) {
                    const buttonPage = link.getAttribute('href').toLowerCase();
                    if (buttonPage === currentPage) {
                        button.classList.add('active');
                    }
                }
                // Special case for Admin button
                if (button.querySelector('a[href="admin.php"]') && currentPage === 'admin.php') {
                    button.classList.add('active');
                }
            });

            // Add click handlers
            buttons.forEach(button => {
                button.addEventListener('click', function (e) {
                    // Remove active class from all buttons
                    buttons.forEach(b => b.classList.remove('active'));

                    // Add active class to clicked button
                    this.classList.add('active');

                    // If it's a link button, follow the href
                    const link = this.querySelector('a');
                    if (link) {
                        window.location.href = link.href;
                    }
                });
            });
        });
    </script>
</body>

</html>