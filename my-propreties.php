<?php
session_start();
if (!isset($_SESSION['userId'])) {
  header("Location: login.php");
  exit();
}
$currId = $_SESSION['userId'];

$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'project';

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['userId'];

$query = "SELECT p.id, p.title, p.description, p.type, p.location, 
                 GROUP_CONCAT(pi.image_path) AS image_paths,
                 pd.nbBedrooms, pd.nbBathrooms, pd.nbLivingrooms, pd.furnished,
                 pd.moreDetails, pd.area, pd.price
          FROM property p
          JOIN account a ON a.userId = p.owner_id
          JOIN property_details pd ON p.id = pd.property_id
          LEFT JOIN property_images pi ON p.id = pi.property_id
          WHERE userId=$currId";

// Apply filters
if (!empty($_GET['type'])) {
  $type = $_GET['type'];
  $query .= " AND p.type = '$type'";
}

if (!empty($_GET['governorate'])) {
  $governorate = $_GET['governorate'];
  $query .= " AND pd.governorate = '$governorate'";
}

if (!empty($_GET['city'])) {
  $city = $_GET['city'];
  $query .= " AND pd.city LIKE '%$city%'";
}

if (!empty($_GET['min_price'])) {
  $min_price = $_GET['min_price'];
  $query .= " AND pd.price >= $min_price";
}

if (!empty($_GET['max_price'])) {
  $max_price = $_GET['max_price'];
  $query .= " AND pd.price <= $max_price";
}

$query .= " GROUP BY p.id";
$result = $conn->query($query);
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm-logout'])) {
  $_SESSION['message'] = "Logout Successfully!";
  session_unset();
  session_destroy();
  header("Location: login.php");  // Redirect to login after logout
  exit();
}
;

$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Home - PropertyFinder</title>
  <link rel="stylesheet" href="css/home.css">
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const citiesByGovernorate = {
        "beirout": ["Ain El Mreisseh", "Hamra", "Ras Beirut", "Verdun"],
        "mount-lebanon": ["Baabda", "Jounieh", "Bikfaya", "Aley"],
        "north-lebanon": ["Tripoli", "Batroun", "Zgharta", "Mina"],
        "south-lebanon": ["Sidon", "Tyre", "Jezzine"],
        "bekaa": ["Zahle", "Chtaura", "Riyaq"],
        "nabatieh": ["Nabatieh", "Bint Jbeil", "Marjayoun"]
      };

      document.getElementById("governorate").addEventListener("change", function () {
        const governorate = this.value;
        const citySelect = document.getElementById("city");

        // Clear existing city options
        citySelect.innerHTML = '<option value="">Select a city</option>';

        if (citiesByGovernorate[governorate]) {
          citiesByGovernorate[governorate].forEach(city => {
            const option = document.createElement("option");
            option.value = city.toLowerCase().replace(/\s+/g, "-");
            option.textContent = city;
            citySelect.appendChild(option);
          });
        }
      });
    });



    function previewImage(input, previewId) {
      const file = input.files[0];
      const preview = document.getElementById(previewId);
      const uploadBox = input.parentElement;
      if (file) {
        const reader = new FileReader();
        reader.onload = function (e) {
          preview.src = e.target.result;
          preview.style.display = "block";
          uploadBox.style.display = "none";
        };
        reader.readAsDataURL(file);
      } else {
        preview.style.display = "none";
        uploadBox.style.display = "flex";
      }
    }

    window.onload = function () {
      if (performance.navigation.type === 1) { // Check if the page was refreshed
        window.location.href = window.location.href; // Force a full reload
      }
    };
  </script>
</head>

<body>
<nav class="navbar">
    <div class="navbar-container">
        <button class="nav-button" id="all">
            <a href="home.php" style="color:white; text-decoration:none;">Home</a>
        </button>
        <?php if ($role == 1): ?>
        <button class="nav-button">
            <a href="admin.php" style="color:white; text-decoration:none;">Admin</a>
        </button>
        <?php endif; ?>
        <button class="nav-button">
            <a href="user.php" style="color:white; text-decoration:none;">User</a>
        </button>
        <button class="nav-button">
            <a href="my-propreties.php" style="color:white; text-decoration:none;">My Properties</a>
        </button>
        <button class="nav-button"><a href="favorites.php" style="color:white; text-decoration:none;">Favorites</a></button>
 
    </div>
    <div class="logo">
        <h2>Property<span class="yellow">Finder</span></h2>
    </div>
</nav>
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
  <div class="content">



    <div class="scroll-container" id="scroll-container">
      <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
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
                <?php endwhile; ?>
      <?php else: ?>
        <p>No properties found.</p>
      <?php endif; ?>
    </div>

    <button id="see-more">See More</button>

    <!-- Button to open buypage.php -->
    <a href="listpage.php" class="add-property-btn">
      <span class="plus-icon">+</span>
    </a>

    <footer>
      <p>&copy; 2025 PropertyFinder | All Rights Reserved</p>
    </footer>
  </div>

  <form method="POST" id="logout-modal" class="modal">
    <div class="modal-content">
      <h3>Are you sure you want to log out?</h3>
      <button id="confirm-logout" name="confirm-logout">Yes</button>
      <button id="cancel-logout">No</button>
    </div>
  </form>


  <script>

    document.getElementById('logout').addEventListener('click', function (event) {
      event.preventDefault(); // Prevent default logout action
      document.getElementById('logout-modal').style.display = 'flex';
    });


    document.getElementById('cancel-logout').addEventListener('click', function () {
      document.getElementById('logout-modal').style.display = 'none'; // Close modal without logging out
    });


    let currentItems = 8;
    const seeMoreButton = document.getElementById('see-more');
    const scrollContainer = document.getElementById('scroll-container');

    seeMoreButton.addEventListener('click', () => {
      currentItems += 8;
      const items = document.querySelectorAll('.scroll-item');
      for (let i = 0; i < currentItems; i++) {
        if (items[i]) {
          items[i].style.display = 'block';
        }
      }
      if (currentItems >= items.length) {
        seeMoreButton.style.display = 'none';
      }
    });


  </script>

</body>

</html>

<?php
$conn->close();
?>

<a href="listpage.php" class="add-property-btn">
  <span class="plus-icon">+</span>
</a>