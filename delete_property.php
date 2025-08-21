<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "project";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['property_id'])) {
    $property_id = (int)$_POST['property_id']; // Sanitize input

    // Fetch property details
    $stmt = $conn->prepare("SELECT owner_id FROM property WHERE id = ?");
    $stmt->bind_param("i", $property_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $property = $result->fetch_assoc();

    // Check if property exists
    if (!$property) {
        echo "Property not found.";
        exit();
    }

    // Check if user is owner or admin
    $is_admin = ($_SESSION['role'] ?? 0) == 1; // Use null coalescing to avoid undefined index
    $is_owner = ($_SESSION['userId'] ?? 0) == (int)$property['owner_id'];

    if ($is_admin || $is_owner) {
        // Use transaction to ensure data integrity
        $conn->begin_transaction();

        try {
            // Delete related records using prepared statements
            $tables = ['report', 'property_images', 'property_details'];
            foreach ($tables as $table) {
                $stmt = $conn->prepare("DELETE FROM $table WHERE property_id = ?");
                $stmt->bind_param("i", $property_id);
                $stmt->execute();
            }

            // Delete the property
            $stmt = $conn->prepare("DELETE FROM property WHERE id = ?");
            $stmt->bind_param("i", $property_id);
            $stmt->execute();

            $conn->commit();
            header("Location: home.php?message=Property deleted successfully");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            echo "Error deleting property: " . $e->getMessage();
            exit();
        }
    } else {
        echo "Unauthorized action.";
        exit();
    }
} else {
    echo "Invalid request.";
}
?>