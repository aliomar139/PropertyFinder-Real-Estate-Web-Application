<?php
session_start();
//get the email from othe page to get the reset code from the database
if (!isset($_SESSION['email'])) {
    echo "Session email is not set.";
    exit;
}
// connect to the database
$conn = mysqli_connect("localhost", "root", "", "project");
if (!$conn)
    die("Connection failed: " . mysqli_connect_error());

$email = $_SESSION['email'];
$error_message = '';
$password_error = '';
$show_password_fields = false;

// get the reset code
$sql = "SELECT reset_code FROM account WHERE email = '$email'";
$result = mysqli_query($conn, $sql);
if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $reset_code = $row['reset_code'];
} else {
    echo "No reset code found for this email.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // check if the code entered matches the one stored in the database
    if (isset($_POST['input-code'])) {
        $entered_code = $_POST['input-code'];
        if ($entered_code == $reset_code) {
            // code is correct, show password fields
            $show_password_fields = true;
            $_SESSION['code_validated'] = true;
        } else {
            //code is wrong 
            $error_message = 'The code you entered is incorrect.';
        }
    }


    if (isset($_POST['change']) && isset($_SESSION['code_validated']) && $_SESSION['code_validated']) {
        //check if both fields match
        if ($_POST['new-password'] !== $_POST['confirm-password']) {
            $show_password_fields = true; 
            $password_error = "Passwords do not match.";
        } else {
            //clear from sql injection
            $new_password = mysqli_real_escape_string($conn, $_POST['new-password']);
            $hashed_new_password = hash("sha256", $new_password);
            // change  pass
            $changeQuery = "UPDATE account SET password = '$hashed_new_password' WHERE email = '$email'";
            $result = mysqli_query($conn, $changeQuery);

            // After changing the password, reset the validation and redirect ( in case of retry)
            unset($_SESSION['code_validated']);
            $_SESSION['message'] = "Your password was changed successfully!";
            //clear failed tries count and lock
            $resetTries = "UPDATE account SET tries = 0, locked = 0 WHERE email = '$email'";
            mysqli_query($conn, $resetTries);
            header("Location: login.php");
            exit();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <link rel="stylesheet" href="css/login.css">
</head>

<body>
    <div class="login-container">
        <div class="logo">PropertyFinder</div>

        <?php if (!$show_password_fields): // same as if (!$show_password_fields) { ?>
            <form class="login-form" method="post">
                <h2>Enter Reset Code</h2>
                <div class="input-group">
                    <label for="code">Reset Code</label>
                    <input type="text" id="code" name="input-code" placeholder="Enter The Code" required>
                </div>
                <button type="submit">Submit Code</button>
                <?php if ($error_message): ?>
                    <div style="color: red;"><?= $error_message ?></div>
                <?php endif; ?>
            </form>
        <?php else: ?>
            <form class="login-form" method="post">
                <h2>Enter New Password</h2>
                <div class="input-group">
                    <label for="new-password">New Password</label>
                    <input type="password" id="new-password" name="new-password" placeholder="Enter New Password" required>
                </div>
                <div class="input-group">
                    <label for="confirm-password">Confirm Password</label>
                    <input type="password" id="confirm-password" name="confirm-password" placeholder="Confirm New Password"
                        required>
                </div>
                <button type="submit" name="change">Change Password</button>
                <?php if ($password_error): ?>
                    <div style="color: red;"><?= $password_error ?></div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>