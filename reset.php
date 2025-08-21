<?php
session_start();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PropertyFinder - Reset Password</title>
    <link rel="stylesheet" href="css/login.css">
    <style>
        .success-message {
            background-color: #4CAF50;
            color: white;
            padding: 10px;
            margin-top: 20px;
            border-radius: 5px;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="logo">PropertyFinder</div>
        <form class="login-form" method="post">
            <h2>Reset Password</h2>
            <div class="input-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
            </div>
            <button type="submit" name="reset-button">Reset Password</button>
            <?php

            $servername = "localhost";
            $username = "root";
            $password = "";
            $dbname = "project";
            // Create connection
            $conn = new mysqli($servername, $username, $password, $dbname);

            //include php mailer files
            
            require 'C:/xampp/htdocs/I3302/PHPMailer/src/Exception.php';
            require 'C:/xampp/htdocs/I3302/PHPMailer/src/PHPMailer.php';
            require 'C:/xampp/htdocs/I3302/PHPMailer/src/SMTP.php';

            use PHPMailer\PHPMailer\PHPMailer;
            use PHPMailer\PHPMailer\SMTP;
            use PHPMailer\PHPMailer\Exception;

            //when clicking the reset button
            if (isset($_POST['reset-button'])) {
                //make sure the date is correct
                date_default_timezone_set('Asia/Beirut');
                //generate random security code
                $code = random_int(100000, 999999);

                // risks sql injection
                $email = $_POST["email"];
                $check = "SELECT email FROM account WHERE email = '$email'";
                if (mysqli_num_rows(mysqli_query($conn, $check)) == 0) {
                    echo "<div style='color:red;'>An Account With This Email Doesn't Exist!</div>";
                } else {
                    // la hta ntfeda sql injection we prepare a statment (ekhdina bl advanced databases)
                    $_SESSION['email'] = $email;

                    $sql = "UPDATE account 
                        Set reset_code= ?
                        Where email = ?
                                ";

                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ss", $code, $email);

                    $stmt->execute();

                    $recipient = $_POST["email"];
                    $getName = "Select firstname FROM account Where email = '$recipient' ";
                    $result = mysqli_query($conn, $getName);

                    if ($result && mysqli_num_rows($result) > 0) {
                        // store the result in an associative array and get the first name (can use fetch_row for an indexed array)
                        $row = mysqli_fetch_assoc($result);
                        $recipientName = $row['firstname'];
                    }
                    //create a php mail object using the phpmailer
                    $mail = new PHPMailer(true);

                    try {
                        //turn off debugging
                        $mail->SMTPDebug = SMTP::DEBUG_OFF;

                        // Set up SMTP
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';   // Gmail SMTP server
                        $mail->SMTPAuth = true;           // Enable SMTP authentication
                        $mail->Username = 'propertyfinder428@gmail.com'; // Your email
                        $mail->Password = 'rfzlkqrmftbxnfho'; // Your app password
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Use SSL encryption
                        $mail->Port = 465; // SSL port
            
                        // Sender and recipient
                        $mail->setFrom('propertyfinder428@gmail.com', 'CedarHomes');
                        $mail->addAddress($recipient, $recipientName);  // Change recipient
                        $mail->addReplyTo('no-reply@propertyfinder.com', 'No Reply');

                        // Email content
                        $mail->isHTML(true);
                        $mail->Subject = 'Reset Code';
                        $mail->Body = '<b>Your Password Reset Code: ' . $code . '.</b>';
                        $mail->AltBody = 'This is the plain text version for non-HTML mail clients';

                        // Send email
                        $mail->send();

                        // Display success message
                        echo '<div class="success-message">The Security Code Was Sent Successfully!</div>';
                        //redirect to the pass change page after 2 seconds
                        echo "<script>
                    setTimeout(function() {
                        window.location.href = 'change-pass.php'; // Redirect to password change page
                    }, 2000);
                  </script>";
                    } catch (Exception $e) {
                        // Handle any errors (optional)
                        echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
                    }
                }
            }
            ?>
        </form>
    </div>
</body>

</html>