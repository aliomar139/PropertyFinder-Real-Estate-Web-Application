<?php
session_start();

// Database connection
$servername = "localhost"; 
$username = "root";        
$password = "";            
$dbname = "project"; 

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_POST['image_id'])) {
    $imageId = (int)$_POST['image_id'];

    // Fetch the image path from the database
    $query = "SELECT image_path FROM property_images WHERE id = $imageId";
    $result = $conn->query($query);
    if ($result && $row = $result->fetch_assoc()) {
        $imagePath = $row['image_path'];

        // Delete the image file from the file system
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }

        // Delete the image record from the database
        $deleteQuery = "DELETE FROM property_images WHERE id = $imageId";
        if ($conn->query($deleteQuery)) {
            // Redirect back to the form page after deletion
            header("Location: editproperty-details.php");
            exit();
        } else {
            echo "Error deleting image: " . $conn->error;
        }
    } else {
        echo "Image not found.";
    }
}
?>
