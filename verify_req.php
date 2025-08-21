<?php
session_start();
$hostname = "localhost";
$username = "root";
$password = "";
$database = "project";

$conn = mysqli_connect($hostname, $username, $password, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$userId = $_SESSION['userId']; // Assuming user is logged in

// Check if the user already has a pending request
$query = "SELECT * FROM verification_requests WHERE userId = '$userId' AND status = 0";
$result = mysqli_query($conn, $query);
if (mysqli_num_rows($result) > 0) {
    $_SESSION['message'] = "You already have a pending verification request!";
    header("Location: user.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_FILES["id_document"])) {
        // Define the file path for the ID document
        $idDocPath = "uploads/id_docs/" . basename($_FILES["id_document"]["name"]);

        // Try to move the uploaded file to the destination folder
        if (move_uploaded_file($_FILES["id_document"]["tmp_name"], $idDocPath)) {
            // Prepare the query to insert the verification request
            $insertQuery = "INSERT INTO verification_requests (userId, id_document_path, status) 
                            VALUES ('$userId', '$idDocPath', 0)";
            
            // Execute the query and check for success
            if (mysqli_query($conn, $insertQuery)) {
                // Success, redirect with a success message
                $_SESSION['message'] = "Your verification request has been submitted!";
                header("Location: user.php");
                exit();
            } else {
                // Error in database insert
                $error_message = "Error submitting request. Please try again.";
            }
        } else {
            // Error uploading the file
            $error_message = "Error uploading file.";
        }
    } else {
        // No file uploaded
        $error_message = "Please upload a document.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Account</title>
    <link rel="stylesheet" href="css/verify_req.css">
</head>

<body>
    <div class="verify-container">
        <div class="logo">PropertyFinder</div>
        <form class="verify-form" method="post" enctype="multipart/form-data">
            <h2>Verify Your Account</h2>
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <div class="input-group">
                <label for="id_document">Upload ID Document</label>
                <input type="file" id="id_document" name="id_document" required>
            </div>
            <button type="submit">Submit Verification</button>
        </form>
    </div>
</body>

</html>
