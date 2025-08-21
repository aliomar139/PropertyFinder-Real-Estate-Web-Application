<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PropertyFinder - Login</title>
  <link rel="stylesheet" href="css/login.css">


</head>

<body>
  <div class="login-container">
    <div class="logo">PropertyFinder</div>
    <form name="loginpage" class="login-form" method="post">
      <h2>Login</h2>
      <?php

      // alter table table_name auto_increment=1; <- to reset the id to 1
      
      if (isset($_SESSION['message'])) {
        echo "<div class='success-message'>" . $_SESSION['message'] . "</div>";
        unset($_SESSION['message']);
      }

      ?>
      <div class="input-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Enter your email" required value="
          <?php
          //to keep the value of the email in case the there is an error with the submit or page reload , 
          
          echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '';
          //use htmlspecialchars to ensure that the email is safely rendered as plain text.
          ?>">

      </div>
      <div class="input-group">
        <label for="password">Password</label>
        <div class="password-wrapper">
          <input type="password" id="password" name="password" placeholder="Enter your password" required>
          <img src="pictures/show-pass.png" id="toggleIcon" alt="Show Password">
          <!-- added javascript function to switch between images -->
          <script>
            document.getElementById("toggleIcon").addEventListener("click", function () {
              var passwordInput = document.getElementById("password");
              var icon = this;

              if (passwordInput.type === "password") {
                passwordInput.type = "text";
                icon.src = "pictures/hide-pass.png";
              } else {
                passwordInput.type = "password";
                icon.src = "pictures/show-pass.png";
              }
            });
          </script>
        </div>
      </div>
      <button type="submit" name="login">Login</button>
      <?php
      $hostname = "localhost";
      $username = "root";
      $password = "";
      $database = "project";

      $conn = mysqli_connect($hostname, $username, $password, $database);
      if (!$conn) {

        die("Connection failed: " . mysqli_connect_error());
      } else {
        if (isset($_POST['login'])) {
          if (
            isset($_POST["email"]) && !empty($_POST["email"]) &&

            isset($_POST["password"]) && !empty($_POST["password"])
          ) {
            // used mysqli_real_escape_string to clean the inputs form possible sql injections like OR 1=1
      
            $email = mysqli_real_escape_string($conn, $_POST["email"]);
            $pass = mysqli_real_escape_string($conn, $_POST["password"]);

            $passHash = hash("sha256", $pass);


            $emailExist = "SELECT email FROM account WHERE email = '$email'";
            $result = mysqli_query($conn, $emailExist);

            if (mysqli_num_rows($result) == 0) {
              //check for email existence
              echo "<div style='color:red;'>An Account With This Email Doesn't Exist!</div>";
            } else {

              // check if account is locked
              $statusQuery = "SELECT locked, status FROM account WHERE email = '$email'";
              $statusResult = mysqli_query($conn, $statusQuery);
              $statusRow = mysqli_fetch_row($statusResult);

            if ($statusRow[1] == 1) {
            // If user is banned
              echo "<div style='color:red;'>Your account is banned. Please contact support for more information.</div>";
              return;  // Stop further processing if the account is banned
            } elseif ($statusRow[0] == 1) {
            // If account is locked
              echo "<div style='color:red;'>Account locked. Reset your password and try again!.</div>";
              return;
              } else {
                //if not locked check for matching records
                $detailsFound = "SELECT email,password FROM account WHERE email = '$email' AND password = '$passHash'";
                $result1 = mysqli_query($conn, $detailsFound);

                // if email/pass match redirect to home page
                if (mysqli_num_rows($result1) > 0) {

                 
                  $resetTries = "UPDATE account SET tries = 0,locked = 0 WHERE email = '$email'";

                  $getId = "SELECT userId FROM account WHERE email = '$email'";
                  $queryResult = mysqli_query($conn, $getId);
                  $id = mysqli_fetch_row($queryResult);
                  $_SESSION['userId'] = $id[0];

                  $roleQuery = "SELECT role FROM account WHERE email = '$email'";
                  $roleResult = mysqli_query($conn, $roleQuery);
                  $roleRow = mysqli_fetch_row($roleResult);
                  $_SESSION['role'] = $roleRow[0];  // Store role in session

                  mysqli_query($conn, $resetTries);
                  header("Location: home.php");
                  exit();
                } else {
                  //if email exists but wrong credentials increase the nb of tries (max 5)
      
                  echo "<div style='color:red;'>Invalid Login Details!</div>";

                  $incTries = "UPDATE account SET tries = tries + 1 WHERE email = '$email';";
                  mysqli_query($conn, $incTries);

                  $triesQuery = "SELECT tries FROM account WHERE email = '$email'";
                  $tries = mysqli_fetch_row(mysqli_query($conn, $triesQuery));
                  //when failed tries reach 5 or more , lock the account
                  if ($tries[0] >= 5) {
                    $lockQuery = "UPDATE account SET locked = 1 WHERE email = '$email'";
                    mysqli_query($conn, $lockQuery);
                    echo "<div style='color:red;'>Account locked due to too many failed attempts.</div>";
                  }
                }
              }

            }
          }
        }
      }

      ?>

    </form>
    <p class="signup-link">Don't have an account? <a href="signup.php">Sign Up</a></p>
    <p class="reset-link"><a href="reset.php">Forgotten Password?</a> </p>

  </div>

</body>

</html>