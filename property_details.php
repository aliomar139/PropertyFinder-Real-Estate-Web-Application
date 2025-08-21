<?php
session_start();
if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "project";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize report message
$report_message = "";

// Handle report submission
if ($_SESSION['role'] == 0 && isset($_POST['property_id'], $_POST['user_id'], $_POST['reason'])) {
    $property_details_id = $_GET['id'];
    $user_id = $_POST['user_id'];
    $reason = $_POST['reason'];
    $date_reported = date("Y-m-d H:i:s"); // Current date and time for the report

    // Check if the user has already reported this property
    $check_sql = "SELECT id FROM report WHERE property_id = ? AND user_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $property_details_id, $user_id); // Use property_details_id here
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // User already reported this property
        $report_message = "You have already reported this property.";
    } else {
        // Insert the report into the database (report table)
        $sql = "INSERT INTO report (property_id, user_id, date_reported, reason) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiss", $property_details_id, $user_id, $date_reported, $reason); // Use property_details_id here

        if ($stmt->execute()) {
            $report_message = "Report submitted successfully.";
        } else {
            $report_message = "There was an error submitting your report. Please try again.";
        }
    }

    $stmt->close();
}

if (isset($_GET['id'])) {
    $property_id = $_GET['id'];

    $sql = "SELECT property.*, pd.id AS property_details_id, pd.*, pi.image_path, property.owner_id 
            FROM property 
            JOIN property_details pd ON property.id = pd.property_id 
            LEFT JOIN property_images pi ON property.id = pi.property_id 
            WHERE property.id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $property_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $photos = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['image_path'])) {
                $photos[] = $row['image_path'];
            }
            if (!isset($property_details)) {
                $property_details = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'price' => $row['price'],
                    'status' => $row['status'],
                    'id' => $row['id'], // ID from the `property` table
                    'property_details_id' => $row['property_details_id'], // ID from the `property_details` table
                    'owner_id' => $row['owner_id'], 
                ];
            }
        }
    } else {
        echo "<p class='error'>Property not found!</p>";
        exit();
    }
}
$_SESSION['property-id']=$property_id;
$user_id = $_SESSION['userId'];
function isFavorite($user_id, $property_id) {
    $conn = new mysqli('localhost', 'root', '', 'project');
    $sql = "SELECT * FROM favorites WHERE userId = ? AND property_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $property_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0; // Returns true if the property is already in favorites
}
$is_favorite = isFavorite($user_id, $property_id);

// Handle the favorite toggle action when the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['toggle_favorite'])) {
    // Toggle the favorite status
    $conn = new mysqli('localhost', 'root', '', 'project');

    if ($is_favorite) {
        // If the property is already in the favorites, remove it
        $delete_sql = "DELETE FROM favorites WHERE userId = ? AND property_id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("ii", $user_id, $property_id);
        $stmt->execute();
    } else {
        // If the property is not in favorites, add it
        $insert_sql = "INSERT INTO favorites (userId, property_id) VALUES (?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("ii", $user_id, $property_id);
        $stmt->execute();
    }

    // Refresh the page to reflect the changes
    header("Location: property_details.php?id=" . $property_id);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Details</title>
    <link rel="stylesheet" href="css/property_details.css">
    <style>

    </style>
</head>
<body>
<nav class="navbar">
        <div class="navbar-container">
            <button class="nav-button"><a href="home.php" style="color:white; text-decoration:none;">Home</a></button>
        </div>
        <div class="logo">
            <h2>Property<span class="yellow">Finder</span></h2>
        </div>
    </nav>
    <div class="property-container">
        <div class="property-image">
            <div class="carousel">
                <div class="carousel-images">
                    <?php if (!empty($photos)): ?>
                        <?php foreach ($photos as $photo): ?>
                            <div class="carousel-image">
                                <img src="<?php echo $photo; ?>" alt="Property Image">
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No photos available for this property.</p>
                    <?php endif; ?>
                </div>
                <button class="prev-btn">&#10094;</button>
                <button class="next-btn">&#10095;</button>
            </div>
        </div>
        <div class="property-details">
        <?php if ($_SESSION['role'] == 0 && $_SESSION['userId'] != $property_details['owner_id']): ?>
    <form method="POST" action="">
        <button type="submit" name="toggle_favorite" class="favorite-btn">
            <span class="star <?= $is_favorite ? 'filled' : '' ?>">&#9733;</span>
            <span class="favorite-message">
                <?= $is_favorite ? 'Remove from favorites' : 'Add to favorites' ?>
            </span>
        </button>
    </form>
<?php endif; ?>

    
            <h3><?php echo $property_details['title']; ?></h3>
            <a href="user_details.php?id=<?php echo $property_details['owner_id']; ?>" class="user-details-btn"> Owner's Profile</a>

            <p><?php echo $property_details['description']; ?></p>
            <p class="price">$<?php echo number_format($property_details['price'], 2); ?></p>

            <?php if ($_SESSION['role'] == 0 && $_SESSION['userId'] != $property_details['owner_id']): // Show only for normal users ?>
                <form method="POST" action="">
                    <input type="hidden" name="property_id" value="<?php echo $property_details['property_details_id']; ?>">
                    <input type="hidden" name="user_id" value="<?php echo $_SESSION['userId']; ?>">
                    
                    <button type="button" class="report-btn" onclick="showReasonInput()">Report</button>
                    
                    <div id="reason-container" style="display: none;">
                        <textarea name="reason" placeholder="Please provide a reason for reporting this property." required></textarea>
                        <button type="submit" class="submit-report-btn">Submit Report</button>
                    </div>
                </form>

                <!-- Display report message -->
                <?php if (!empty($report_message)): ?>
                    <div class="report-message <?php echo strpos($report_message, 'success') !== false ? 'success' : 'error'; ?>">
                        <?php echo $report_message; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Delete Button (Only for Admin or Property Owner) -->
            <div class="buttons">
    <?php if ($_SESSION['userId'] == $property_details['owner_id']): ?>
        <button class="edit-btn" onclick="window.location.href='editproperty-details.php'">Edit Property</button>  
    <?php endif; ?>

    <?php if ($_SESSION['role'] == 1 || $_SESSION['userId'] == $property_details['owner_id']): ?>
        <form action="delete_property.php" method="post" onsubmit="return confirm('Are you sure you want to delete this property?');">
            <input type="hidden" name="property_id" value="<?php echo $_GET['id']; ?>">
            <button type="submit" class="delete-btn">Delete Property</button>
        </form>
    <?php endif; ?>
</div>

        </div>
    </div>

    <script>
    function showReasonInput() {
        document.getElementById('reason-container').style.display = 'block';
    }
    </script>

    <script>
        let currentPhotoIndex = 0;
        const photos = document.querySelectorAll('.carousel-image');

        function showPhoto(index) {
            photos.forEach(photo => (photo.style.display = 'none'));
            currentPhotoIndex = (index + photos.length) % photos.length;
            photos[currentPhotoIndex].style.display = 'block';
        }

        document.querySelector('.prev-btn').addEventListener('click', () => {
            showPhoto(currentPhotoIndex - 1);
        });

        document.querySelector('.next-btn').addEventListener('click', () => {
            showPhoto(currentPhotoIndex + 1);
        });

        showPhoto(currentPhotoIndex);
    </script>
</body>
</html>