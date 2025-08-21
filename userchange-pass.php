<?php
session_start();
if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
   
}

// Connect to the database
$conn = mysqli_connect("localhost", "root", "", "project");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$user_id = $_SESSION['userId'];
$query1 = "SELECT password FROM account WHERE userId = $user_id";
$result1 = $conn->query($query1);
$row = $result1->fetch_assoc();
$current_password = $row['password'];

$error_message = "";
$success_message = "";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['change'])) {
    $new_password = $_POST['new-password'];
    $confirm_password = $_POST['confirm-password'];
    $oldpass = $_POST['oldpass'];
    $hashed_old_password = hash('sha256', $oldpass);
    $hashed_new_password = hash('sha256', $new_password);
    if($hashed_old_password == $current_password){
    if ($hashed_new_password === $current_password) {
        $error_message = "This is your current password. Please choose a new one.";
    } elseif (strlen($new_password) < 8) {
        $error_message = "The password should be at least 8 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Passwords don't match. Please try again!";
    } else {
      
        $update_query = "UPDATE account SET password = '$hashed_new_password' WHERE userId = $user_id";
        if ($conn->query($update_query)) {
            $success_message = " ✅ Password changed successfully!";
        } else {
            $error_message = "Error updating password.";
        }
    }
}else{$error_message="Unvalid old password";}
}

?>
 <!-- #region -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <link rel="stylesheet" href="css/userchange-pass.css">
</head>
<script>
        // Remove messages after 5 seconds
        
    </script>

<body >
<nav class="navbar">
    <div class="navbar-container">
        <button class="nav-button" onclick="window.location.href='home.php';" id="home">Home</button>
        <button class="nav-button" id="profile" onclick="window.location.href='user.php';">Profile</button>
        <button class="nav-button" onclick="window.location.href='userchange-pass.php'" id="passedit">Edit password</button>

    </div>
</nav>
<script>
    document.addEventListener("DOMContentLoaded", function () {
            const buttons = document.querySelectorAll(".nav-button");

            // Function to set the active button
            function setActiveButton(activeButton) {
                buttons.forEach(button => button.classList.remove("active"));
                activeButton.classList.add("active");
            }


            const initialActiveButton = document.getElementById("passedit");
            if (initialActiveButton) {
                setActiveButton(initialActiveButton);
            }

            // Add click event listener to each button
            buttons.forEach(button => {
                button.addEventListener("click", function () {
                    setActiveButton(this);  // Set the clicked button as active
                });
            });
        });
</script>
    <div class="login-container">
        <form class="login-form" method="post">
        <h2>Enter old Password</h2>
            <div class="input-group">
                <label for="oldpass">Old Password</label>
                <input type="password" id="oldpass" name="oldpass" placeholder="Enter Old Password" required>
            </div>
            <h2>Enter New Password</h2>
            <div class="input-group">
                <label for="new-password">New Password</label>
                <input type="password" id="new-password" name="new-password" placeholder="Enter New Password" required>
            </div>
            <div class="input-group">
                <label for="confirm-password">Confirm Password</label>
                <input type="password" id="confirm-password" name="confirm-password" placeholder="Confirm New Password" required>
            </div>
            <div id="password-error" style="color: red">
                <?php 
                if (!empty($error_message)) {
                    echo "<p>$error_message</p>";
                }
                if (!empty($success_message)) {
                    echo "<p style='color: green'>$success_message</p>";
                }
                ?>
            </div>
            <button type="submit" name="change">Change Password</button>
        </form>
    </div>

</body>
</html>
