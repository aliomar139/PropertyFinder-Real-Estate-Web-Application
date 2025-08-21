<?php
session_start();

if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}


if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
    echo "<div class='delete-success-popup' id='delete-popup'>$message</div>";
}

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
          JOIN property_details pd ON p.id = pd.property_id
          LEFT JOIN property_images pi ON p.id = pi.property_id
          WHERE 1=1";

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
if (!empty($_GET['lease_type'])) {
    $lease_type = $_GET['lease_type'];
    $query .= " AND p.status = '$lease_type'";
}
if (isset($_GET['furnished']) && $_GET['furnished'] !== '') {
    $furnished = intval($_GET['furnished']);  // Ensure it's an integer
    $query .= " AND pd.furnished = $furnished";
}


$query .= " GROUP BY p.id";
// Sorting logic
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : '';
$sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'asc';

// Validate sorting inputs
$allowed_sort_columns = ['price', 'area', 'date'];
$allowed_sort_orders = ['asc', 'desc'];

if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = ''; // Default, no sorting
}

if (!in_array($sort_order, $allowed_sort_orders)) {
    $sort_order = 'asc'; // Default order
}

// Append sorting to query
if ($sort_by === 'date') {
    $query .= " ORDER BY p.id $sort_order"; // Assuming `id` represents the posting order
} elseif ($sort_by) {
    $query .= " ORDER BY pd.$sort_by $sort_order";
}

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
            <button class="nav-button" id="all"><a href="home.php"
                    style="color:white; text-decoration:none;">Home</a></button>
          
            <?php if ($role == 1): ?>
                <button class="nav-button"><a href="admin.php" style="color:white; text-decoration:none;">Admin</a></button>
            <?php endif; ?>
            <?php if ($role == 0): ?>
            <button class="nav-button"><a href="user.php" style="color:white; text-decoration:none;">User</a></button>
            <button class="nav-button"><a href="my-propreties.php" style="color:white; text-decoration:none;">My
                    Propreties</a></button>
                    <button class="nav-button" id="favorites">
    <a href="favorites.php" style="color:white; text-decoration:none;">Favorites</a>
</button>
                    <?php endif; ?>
            <button class="nav-button" id="logout">Log Out</button>
        </div>
        <!-- site logo -->

        <div class="logo">
            <h2>Property<span class="yellow">Finder</span></h2>
        </div>


    </nav>
    <?php if (isset($_GET['message'])): ?>
        <!-- Pop-up HTML -->
        <div class='delete-success-popup' id='delete-popup'><?= htmlspecialchars($_GET['message']) ?></div>

        <!-- JavaScript for Pop-up -->
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const popup = document.getElementById('delete-popup');
                if (popup) {
                    setTimeout(() => {
                        popup.classList.add('fade-out');
                        setTimeout(() => popup.remove(), 2000);
                        // Clean URL without reloading
                        window.history.replaceState({}, document.title, window.location.pathname);
                    }, 2000);
                }
            });
        </script>
    <?php endif; ?>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const buttons = document.querySelectorAll(".nav-button");

            // Function to set the active button
            function setActiveButton(activeButton) {
                buttons.forEach(button => button.classList.remove("active"));
                activeButton.classList.add("active");
            }

            // Set the default active button (initially the "All" button)
            const initialActiveButton = document.getElementById("all");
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
    <div class="content">

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label for="type">Property Type:</label>
                    <select name="type" id="type">
                        <option value="">All</option>
                        <option value="House">House</option>
                        <option value="Apartment">Apartment</option>
                        <option value="Villa">Villa</option>
                        <option value="Cabin">Cabin</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="governorate">Governorate:</label>
                    <select name="governorate" id="governorate">
                        <option value="">All</option>

                        <option value="beirout">Beirout</option>
                        <option value="mount-lebanon">Mount Lebanon</option>
                        <option value="north-lebanon">North Lebanon</option>
                        <option value="south-lebanon">South Lebanon</option>
                        <option value="bekaa">Bekaa</option>
                        <option value="nabatieh">Nabatieh</option>

                    </select>
                </div>
                <div class="filter-group">
                    <label for="city">City:</label>
                    <select id="city" name="city">
                        <option value="">Select a city</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="min_price">Min Price ($):</label>
                    <input type="number" name="min_price" id="min_price" min="0" placeholder="No min">
                </div>

                <div class="filter-group">
                    <label for="max_price">Max Price ($):</label>
                    <input type="number" name="max_price" id="max_price" min="0" placeholder="No max">
                </div>

                       <div class="filter-group">
            <button type="submit" class="apply-filters-btn">Apply Filters</button>
        </div>
        
        <!-- New Grid View Section -->
        <div style="    display: flex;
    
    gap: 7%;
    align-items: flex-end;
    ">
     <div class="filter-group">
            <label for="furnished">Furnished</label>
            <select name="furnished" id="furnished">
                <option value="">All</option>
                <option value="1">Yes</option>
                <option value="0">No</option>
            </select>
        </div>
        <div class="filter-group">
            <label for="lease_type">Lease Type:</label>
            <select name="lease_type" id="lease_type">
                <option value="">All</option>
                <option value="sell">Sell</option>
                <option value="rent">Rent</option>
            </select>
        </div>
            <div class="filter-group">
                <label for="sort_by">Sort By:</label>
                <select name="sort_by" id="sort_by">
                    <option value="">Default</option>
                    <option value="price">Price</option>
                    <option value="area">Area</option>
                    <option value="date">Date Posted</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="sort_order">Order:</label>
                <select name="sort_order" id="sort_order">
                    <option value="asc">Low to High</option>
                    <option value="desc">High to Low</option>
                </select>
            </div>
           
            
</div>
                
<script>
document.addEventListener("DOMContentLoaded", function () {
    const sortBySelect = document.getElementById('sort_by');
    const sortOrderSelect = document.getElementById('sort_order');

    // Function to update the Order dropdown options
    function updateOrderOptions() {
        const sortBy = sortBySelect.value;

        // Clear existing options
        sortOrderSelect.innerHTML = '';

        if (!sortBy) {
            // If no sort option is selected, show "Select a filter"
            sortOrderSelect.innerHTML = `
                <option value="">Select a filter</option>
            `;
        } else if (sortBy === 'date') {
            // If "Date Posted" is selected, show date-specific options
            sortOrderSelect.innerHTML = `
                <option value="asc">Older First</option>
                <option value="desc">Newer First</option>
            `;
        } else {
            // For "Price" or "Area", show numeric-specific options
            sortOrderSelect.innerHTML = `
                <option value="asc">Low to High</option>
                <option value="desc">High to Low</option>
            `;
        }
    }

    // Initial update of the Order dropdown
    updateOrderOptions();

    // Update the Order dropdown whenever the Sort By dropdown changes
    sortBySelect.addEventListener('change', updateOrderOptions);
});
</script>
            </form>
        </div>


        <script>
            document.getElementById('min_price').addEventListener('input', function (event) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
            document.getElementById('max_price').addEventListener('input', function (event) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        </script>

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
        
   
   <?php 
if ($role == 0)
{
    echo "      <a href='listpage.php' class='add-property-btn'>
         <span class='plus-icon'>+</span>
     </a>";
}
   ?>
    

    <footer>
    <p>&copy; 2025 PropertyFinder | All Rights Reserved</p>
    <div class="contact-us" style="margin-top: 10px;">
        <p>Contact Us: <a href="mailto:contact@propertyfinder.com" style="color: white; text-decoration: underline;">propertyfinder428@gmail.com</a></p>
    </div>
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


        document.addEventListener("DOMContentLoaded", function() {
    const items = document.querySelectorAll('.scroll-item');
    let currentItems = 8;
    const seeMoreButton = document.getElementById('see-more');

    // Initially hide items beyond the first 8
    for (let i = currentItems; i < items.length; i++) {
        items[i].style.display = 'none';
    }

    // Hide "See More" button if there are 8 or fewer items
    if (items.length <= currentItems) {
        seeMoreButton.style.display = 'none';
    }

    seeMoreButton.addEventListener('click', () => {
        // Show next 8 items
        const nextItems = currentItems + 8;
        for (let i = currentItems; i < nextItems; i++) {
            if (items[i]) {
                items[i].style.display = 'block';
            }
        }
        currentItems = nextItems;

        // Hide button if no more items
        if (currentItems >= items.length) {
            seeMoreButton.style.display = 'none';
        }
    });
});


    </script>

</body>

</html>

<?php
$conn->close();

?>

