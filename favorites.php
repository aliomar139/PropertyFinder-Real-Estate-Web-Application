<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'project';

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$userId = $_SESSION['userId']; // Logged-in user ID

$query = "SELECT p.id, p.title, p.description, p.type, p.location, 
                 GROUP_CONCAT(pi.image_path) AS image_paths,
                 pd.nbBedrooms, pd.nbBathrooms, pd.nbLivingrooms, pd.furnished,
                 pd.moreDetails, pd.area, pd.price
          FROM property p
          JOIN property_details pd ON p.id = pd.property_id
          LEFT JOIN property_images pi ON p.id = pi.property_id
          JOIN favorites f ON p.id = f.property_id AND f.userId = ?
          GROUP BY p.id";


$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

// Logout logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm-logout'])) {
    $_SESSION['message'] = "Logout Successfully!";
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorite Propreties</title>
    <link rel="stylesheet" href="css/home.css"> <!-- Using home.css for the same styling -->
</head>

<body>
    <nav class="navbar">
        <div class="navbar-container">
            <button class="nav-button" id="all"><a href="home.php"
                    style="color:white; text-decoration:none;">Home</a></button>

            <?php if ($role == 1): ?>
                <button class="nav-button"><a href="admin.php" style="color:white; text-decoration:none;">Admin</a></button>
            <?php endif; ?>
            <?php if ($role == 0): ?>
                <button class="nav-button"><a href="user.php" style="color:white; text-decoration:none;">User</a></button>
                <button class="nav-button"><a href="my-propreties.php" style="color:white; text-decoration:none;">My Propreties</a></button>
                <button class="nav-button" style="" id="favorites"><a href="favorites.php" style="color:white; text-decoration:none;" id="favorites">Favorites</a></button>
            <?php endif; ?>
   
        </div>
        <!-- site logo -->

        <div class="logo">
            <h2>Property<span class="yellow">Finder</span></h2>
        </div>


    </nav>

    <div class="content">
        <h2>My Favorite Properties</h2>
        <div class="scroll-container">
            <?php while ($row = $result->fetch_assoc()) { ?>
                <div class="scroll-item">
                    <a href="property_details.php?id=<?= $row['id'] ?>" class="property-link">
                        <img src="<?= explode(',', $row['image_paths'])[0] ?>" alt="Property Image"
                            style="width: 100%; border-radius: 8px;">
                        <div class="details">
                            <h3><?= htmlspecialchars($row['title']) ?></h3>
                            <p>Location: <?= htmlspecialchars($row['location']) ?></p>
                            <p>Price: $<?= number_format($row['price'], 2) ?></p>
                        </div>
                    </a>
                </div>
            <?php } ?>
        </div>
        <script>
   document.addEventListener("DOMContentLoaded", function () {
    const buttons = document.querySelectorAll(".nav-button");
    const currentPage = window.location.pathname.split('/').pop();

    // Function to set the active button
    function setActiveButton() {
        buttons.forEach(button => {
            const link = button.querySelector('a');
            if (link) {
                const buttonPage = link.getAttribute('href').split('/').pop();
                if (buttonPage === currentPage) {
                    button.classList.add("active");
                    return;
                }
            }
            // Special case for "All" button on home page
            if (button.id === "all" && currentPage === "home.php") {
                button.classList.add("active");
            }
        });
    }

    // Set initial active state
    setActiveButton();

    // Add click event listeners
    buttons.forEach(button => {
        button.addEventListener("click", function () {
            buttons.forEach(b => b.classList.remove("active"));
            this.classList.add("active");
        });
    });
});


  </script>
    </div>
</body>

</html>