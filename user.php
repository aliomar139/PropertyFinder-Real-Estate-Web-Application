<?php
session_start();
if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "project";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['userId'];

// Fetch user information
$sql_user = "SELECT firstname, lastname, email, number, profile,verify FROM account WHERE userId = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();

// Use the correct column to get the profile image or set a default if not available
$profile_image = !empty($user['profile']) ? 'pictures/' . $user['profile'] : 'pictures/account.png';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Page</title>
    <link rel="stylesheet" href="css/user.css">
</head>
<body>

<nav class="navbar">
    <div class="navbar-container">
        <button class="nav-button" onclick="window.location.href='home.php';" id="home">Home</button>
        <button class="nav-button" id="profile">Profile</button>
        <button class="nav-button" onclick="window.location.href='userchange-pass.php'" id="passedit">Edit password</button>
       
    </div>
</nav>

<form method="POST" enctype="multipart/form-data" onsubmit="validateForm(event)">
    <div class="profile-container">
        <img id="profile-pic" src="<?php echo $profile_image; ?>" alt="Profile Picture" class="profile-pic" onclick="triggerFileInput()">
        <input type="file" id="file-input" class="custom-file-upload" name="profile_picture" accept="image/*" onchange="previewImage(event)" style="display: none;"/>

        <h2><?php echo $user['firstname'] . " " . $user['lastname']; ?></h2>

        <div class="profile-info">
            <p><strong>First Name:</strong> 
                <input id="firstname" class="editable" name="firstname" value="<?php echo $user['firstname']; ?>" required />
            </p>
            <p><strong>Last Name:</strong> 
                <input id="lastname" class="editable" name="lastname" value="<?php echo $user['lastname']; ?>" required />
            </p>
            <p><strong>Email:</strong> 
                <input id="email" class="editable" name="email" value="<?php echo $user['email']; ?>" />
            </p>
            <p><strong>Phone:</strong> 
                <input id="phone" class="editable" name="phone" value="<?php echo $user['number']; ?>" />
                
            </p>
            <span id="number-error"></span>
        </div>

        <div>
            <p id="number-error" style="color: red;"></p>
            <button type="submit" name="submit">Confirm</button>
            
            <?php
            if (isset($_POST['submit'])) {
                $newfname = $conn->real_escape_string($_POST['firstname']);
                $newlname = $conn->real_escape_string($_POST['lastname']);
                $newemail = $conn->real_escape_string($_POST['email']);
                $newphone = $conn->real_escape_string($_POST['phone']);
                
                // Initialize $resultim for image update
                $resultim = false;
                $updated_image = $profile_image;  // Default to current profile image

                if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                    // Get file details
                    $file_name = $_FILES['profile_picture']['name'];
                    $file_tmp = $_FILES['profile_picture']['tmp_name'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    
                    $allowed_types = array("jpg", "jpeg", "png", "gif");
                    if (in_array($file_ext, $allowed_types)) {
                        $new_file_name = "profile_" . $user_id . "." . $file_ext;
                        $upload_dir = "pictures/";

                        if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
                            // Update the image in the database
                            $update_image_query = "UPDATE account SET profile = '$new_file_name' WHERE userId = $user_id";
                            $resultim = $conn->query($update_image_query);
                            $updated_image = 'pictures/' . $new_file_name;  // Set the new image path
                        }
                    } else {
                        echo "Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.";
                    }
                }

                // Update other profile details in the database
                $query5 = "UPDATE account SET firstname='$newfname', lastname='$newlname', email='$newemail', number='$newphone' WHERE userId='$user_id'";
                $result2 = $conn->query($query5);

                if ($result2) {
                    echo '<div>✅ Profile updated successfully!</div>';
                    
                } else {
                    echo "Error updating profile: " . $conn->error;
                }

                if ($resultim) {
                    echo "<script>updateProfileImage('$updated_image');</script>";
                }
            }
            ?>
           <?php if($user['verify'] == 0):?>
            <button type="button" onclick="window.location.href='verify_req.php';">Verify Me</button>
            <?php endif; ?>
        </div>
    </div>
</form>


<script>
// Function to trigger file input when clicking on the profile image
function triggerFileInput() {
    document.getElementById('file-input').click(); // Simulate a click on the hidden file input
}

// Function to preview image immediately after selection
function previewImage(event) {
    const file = event.target.files[0]; // Get the selected file
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profile-pic').src = e.target.result; // Set image source to selected file
        }
        reader.readAsDataURL(file); // Read the file as data URL
    }
}
// Function to validate phone number length
function validatePhoneNumber() {
    const phoneInput = document.getElementById("phone");
    const phoneError = document.getElementById("number-error");

    // Remove any non-digit characters
    const phoneNumber = phoneInput.value.replace(/\D/g, "");

    if (phoneNumber.length !== 8) {
        phoneError.textContent = "Phone number must be exactly 8 digits.";
        phoneError.style.color = "red";
        return false;
    } else {
        phoneError.textContent = ""; // Clear error message if valid
        return true;
    }
}

// Attach validation on input change
document.getElementById("phone").addEventListener("input", validatePhoneNumber);

// Restrict non-numeric input
document.getElementById('phone').addEventListener('input', function (event) {
    this.value = this.value.replace(/[^0-9]/g, '');
});

// Prevent form submission if validation fails
function validateForm(event) {
    if (!validatePhoneNumber()) {
        event.preventDefault(); // Stop form submission
    }
}


// Function to update the profile image after form submission
function updateProfileImage(imagePath) {
    document.getElementById('profile-pic').src = imagePath;
}
document.addEventListener("DOMContentLoaded", function () {
            const buttons = document.querySelectorAll(".nav-button");

            // Function to set the active button
            function setActiveButton(activeButton) {
                buttons.forEach(button => button.classList.remove("active"));
                activeButton.classList.add("active");
            }


            const initialActiveButton = document.getElementById("profile");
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

</body>
</html>

<?php
$stmt_user->close();
$conn->close();
?>
