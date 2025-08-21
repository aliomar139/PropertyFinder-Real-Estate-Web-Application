<?php 
session_start();

if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    echo "User ID is missing.";
    exit();
}

$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'project';
$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = intval($_GET['id']);

// Fetch user details
$user_query = "SELECT firstname, lastname, email, number, verify FROM account WHERE userId = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    echo "User not found.";
    exit();
}
$count_query = "SELECT COUNT(*) as property_count FROM property WHERE owner_id = $user_id";
$count_result = $conn->query($count_query);
$count_data = $count_result->fetch_assoc();
$property_count = $count_data['property_count'];

// Fetch properties uploaded by the user
$query = "SELECT p.id, p.title, p.description, p.type, p.location, 
                 GROUP_CONCAT(pi.image_path) AS image_paths,
                 pd.nbBedrooms, pd.nbBathrooms, pd.nbLivingrooms, pd.furnished,
                 pd.moreDetails, pd.area, pd.price, COUNT(p.id) AS p_count
          FROM property p
          JOIN property_details pd ON p.id = pd.property_id
          LEFT JOIN property_images pi ON p.id = pi.property_id
          WHERE p.owner_id = ?
          GROUP BY p.id";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details</title>
    <link rel="stylesheet" href="css/user_details.css">
</head>
<body>
<nav class="navbar">
        <div class="navbar-container">
            <button class="nav-button" id="all"><a href="home.php" style="color:white; text-decoration:none;">Home</a></button>
            <!-- Admin Buttons - Only visible to admins (role = 1) -->
            <?php if ($role == 1): ?>
                <button class="nav-button"><a href="admin.php" style="color:white; text-decoration:none;">Admin</a></button>
            <?php endif; ?>
        </div>
            <!-- site logo -->

        <div class="logo">
            <h2>Property<span class="yellow">Finder</span></h2>
        </div>


    </nav>

    <div class="content">
    <div class="top-section"> 
    <div class="user-details">
        <h2>User Details</h2>
        <p><strong>Name:</strong> <?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?>
        <?php if ($user['verify'] == 1): ?>
                <span class="verified-badge"><img src="pictures/icons8-verified-badge-96.png" style="width: 20px; height: 20px;vertical-align: middle; "></span>
            <?php endif; ?>
    </p>
        <p><strong>Properties Count:</strong> <?= $property_count ?></p>
    </div>

    <div class="contact-info">
        <h2>Contact Info</h2>
        <p><strong>Email:</strong><?= htmlspecialchars($user['email']) ?></p>
        <p><strong>Phone:</strong><?= htmlspecialchars($user['number']) ?></p>
    </div>
</div>

        <h2>Apartments Uploaded</h2>
        <div class="scroll-container">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="scroll-item">
                    <a href="property_details.php?id=<?= $row['id'] ?>" class="property-link">
                        <img src="<?= explode(',', $row['image_paths'])[0] ?>" alt="Property Image" style="width: 100%; border-radius: 8px;">
                        <div class="details">
                            <h3><?= htmlspecialchars($row['title']) ?></h3>
                            <p>Location: <?= htmlspecialchars($row['location']) ?></p>
                            <p>Price: $<?= number_format($row['price'], 2) ?></p>
                        </div>
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
