<?php
//php code at the top to fix the header
session_start();
// connect to the database
$hostname = "Localhost";
$username = "root";
$password = "";
$database = "project";

$conn = mysqli_connect($hostname, $username, $password, $database); // 

if (!$conn) {

  die("Connection failed: " . mysqli_connect_error());
} else {

  // when submitting check if the fields are inputted
  if (isset($_POST['signup'])) {
    if (
      isset($_POST["firstname"]) && !empty($_POST["firstname"]) &&

      isset($_POST["lastname"]) && !empty($_POST["lastname"]) &&

      isset($_POST["phone-number"]) && !empty($_POST["phone-number"]) &&

      isset($_POST["email"]) && !empty($_POST["email"]) &&

      isset($_POST["password"]) && !empty($_POST["password"]) &&

      isset($_POST["confirm-password"]) && !empty($_POST["confirm-password"])

    ) {
      // clear from sql injection
      $fname = mysqli_real_escape_string($conn, $_POST["firstname"]);
      $lname = mysqli_real_escape_string($conn, $_POST["lastname"]);
      $numb = mysqli_real_escape_string($conn, $_POST["phone-number"]);
      $email = mysqli_real_escape_string($conn, $_POST["email"]);
      $pass = mysqli_real_escape_string($conn, $_POST["password"]);
      // hash the password for security
      $passHash = hash("sha256", $pass);
      //first query to check if account with this email exists
      $sql = "SELECT * FROM account WHERE email = '$email'";
      $result = mysqli_query($conn, $sql);
      //second query to check if account with this number exists
      $numCheck = "SELECT * FROM account WHERE number = '$numb'";
      $resultNum = mysqli_query($conn, $numCheck);
      //testing now 
      if (mysqli_num_rows($result) > 0) {
        $error_message="An account with this email already exists!";
      } else if (mysqli_num_rows($resultNum) > 0) {
        $error_message="An account with this number already exists!";
      } else {
        //if the email and the number are unique check for any empty input then insert values
        if (!empty($fname) && !empty($lname) && !empty($numb) && !empty($email) && !empty($pass)) {
          $sql = "INSERT INTO account (firstname, lastname, number, email, password) 
               VALUES ('$fname', '$lname', '$numb', '$email', '$passHash')";
        }
        mysqli_query($conn, $sql);
        //save message in the session to display in login page
        $_SESSION['message'] = "Your account has been created. Please log in to continue.";
        header("Location: login.php");
        exit();
      }
    }
  }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PropertyFinder - Sign Up</title>
  <link rel="stylesheet" href="css/signup.css">
  <script>
    //validate form fields
    function pass_match(event) {
      var pass = document.getElementById("password").value;
      var confirm = document.getElementById("confirm-password").value;
      var valid = true;

      if (pass.length < 8) {
        document.getElementById("password-error").innerHTML = "Password should be at least 8 characters.";
        valid = false;
      } else if (pass !== confirm) {
        document.getElementById("password-error").innerHTML = "Passwords don't match. Please try again!";
        valid = false;
      } else {
        document.getElementById("password-error").innerHTML = "";
      }

      return valid;
    }

    function validate_number(event) {
      var number = document.getElementById("phone-number").value;
      var valid = true;

      if (number.toString().length != 8) {
        document.getElementById("number-error").innerHTML = "Phone number should be exactly 8 digits.";
        valid = false;
      } else {
        document.getElementById("number-error").innerHTML = "";
      }

      return valid;
    }

    function validateForm(event) {

      var passValid = pass_match(event);

      var phoneValid = validate_number(event);

      if (!passValid || !phoneValid) {
        event.preventDefault();
      }
    }
    // the event param is used to signal that the form is submitted (on submit click)
  </script>

</head>

<body>
  <div class="signup-container">
    <div class="logo">PropertyFinder</div>
    <form class="signup-form" method="post" onsubmit="validateForm(event)">
      <h2>Sign Up</h2>
      <?php if(!empty($error_message)): ?>
    <div style="color:red"  class="error-message">
        <?php echo $error_message; ?>
    </div>
<?php endif; ?>
      <div class="form-row">
        <div class="input-group">
          <label for="firstname">First Name</label>
          <input type="text" id="firstname" name="firstname" placeholder="Enter your first name"
            value="<?php echo isset($_POST['firstname']) ? htmlspecialchars($_POST['firstname']) : ''; ?>" required>

        </div>
        <div class="input-group">
          <label for="lastname">Last Name</label>
          <input type="text" id="lastname" name="lastname" placeholder="Enter your last name"
            value="<?php echo isset($_POST['lastname']) ? htmlspecialchars($_POST['lastname']) : ''; ?>" required>
        </div>
      </div>

      <div class="input-group">
        <label for="phone">Phone Number</label>
        <div class="phone-wrapper">
          <input type="text" id="country-code" name="country-code" value="+961" disabled>
          <input type="tel" id="phone-number" name="phone-number" placeholder="Enter your phone number" required
            value="<?php echo isset($_POST['phone-number']) ? htmlspecialchars($_POST['phone-number']) : ''; ?>">
          <script>
            document.getElementById('phone-number').addEventListener('input', function (event) {
              this.value = this.value.replace(/[^0-9]/g, '');
            });
            //add a listener on the input fields that directly replaces the characters with spaces
          </script>
          <!-- each  echo isset($_POST['phone-number']) ? htmlspecialchars($_POST['phone-number']) : '';" keeps the field filled in case the submit failed( doesnt clear the form) -->
        </div>
        <div id="number-error" style="color: red"></div>
      </div>
      <div class="input-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Enter your email" required
          value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        <div id="email-error" style="color: red"></div>
      </div>
      <div class="form-row">
        <div class="input-group">
          <label for="password">Password</label>
          <div class="password-wrapper">
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
            <i class="fas fa-eye" id="togglePassword"></i>
          </div>
        </div>
        <div class="input-group">
          <label for="confirm-password">Confirm Password</label>
          <div class="password-wrapper">
            <input type="password" id="confirm-password" name="confirm-password" placeholder="Confirm your password"
              required>

          </div>
        </div>
      </div>
      <div id="password-error" style="color: red"></div>
      <button type="submit" name="signup">Sign Up</button>
      <?php



      ?>
    </form>
    <p class="login-link">Already have an account? <a href="login.php">Login</a></p>
  </div>
</body>

</html>