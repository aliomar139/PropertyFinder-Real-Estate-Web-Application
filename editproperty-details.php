<?php 
session_start();

// Database connection
$servername = "localhost"; // Replace with your database server if needed
$username = "root";        // Replace with your database username
$password = "";            // Replace with your database password
$dbname = "project"; // Replace with your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

    $user_id = $_SESSION['userId'];
    $property_Id = $_SESSION['property-id'];
    
    // Corrected SQL query
    $query = "SELECT property_id, nbBathrooms, nbLivingrooms, nbBedrooms, furnished, moreDetails, governorate, city, exact_location, area, price
    FROM property_details
    WHERE property_id = $property_Id";

    
    $result = $conn->query($query);
    
    // Check if there are any results
    if ($result->num_rows > 0) {
        // Fetch the row as an associative array
        $property = $result->fetch_assoc();
        
        // Now you can access the values like this:
        $property_id = $property['property_id'];
        $nbBathrooms = $property['nbBathrooms'];
        $nbLivingrooms = $property['nbLivingrooms'];
        $nbBedrooms = $property['nbBedrooms'];
        $furnished = $property['furnished'];
        $moreDetails = $property['moreDetails'];
        $governorate = $property['governorate'];
        $city = $property['city'];
        $exact_location = $property['exact_location'];
        $area = $property['area'];
        $price = $property['price'];
        
        // Optionally store it in an array
        $property_array = [
            'property_id' => $property_id,
            'nbBathrooms' => $nbBathrooms,
            'nbLivingrooms' => $nbLivingrooms,
            'nbBedrooms' => $nbBedrooms,
            'furnished' => $furnished,
            'moreDetails' => $moreDetails,
            'governorate' => $governorate,
            'city' => $city,
            'exact_location' => $exact_location,
            'area' => $area,
            'price' => $price
        ];
    } else {
        echo "No property found.";
    }
    $city = $property['city']; // Get the city from the database

    $query2 = "SELECT type ,status from property where id= $property_Id";
    $result2 = $conn->query($query2);

if ($result2->num_rows > 0) {
    // Fetch the result as an associative array
    $property_details = $result2->fetch_assoc();
    
    // Now you can access the values
    $type = $property_details['type'];
    $status = $property_details['status'];
} else {
    echo "No property found.";
}

// Fetch existing images
// Modify the query and data storage
$query3 = "SELECT id, image_path 
          FROM property_images 
          WHERE property_id = $property_Id 
          ORDER BY id 
          LIMIT 6";
$result3 = $conn->query($query3);
$images = [];
if ($result3->num_rows > 0) {
    while ($row = $result3->fetch_assoc()) {
        $images[] = [
            'id' => $row['id'],
            'path' => $row['image_path']
        ];
    }
}

if (isset($_POST['submit'])) {
  // Escape user inputs
  $governorate = $conn->real_escape_string($_POST['governorate']);
  $city = $conn->real_escape_string($_POST['city']);
  $location_details = $conn->real_escape_string($_POST['locationDetails']);
  $type = $conn->real_escape_string($_POST['type']);
  $area = $conn->real_escape_string($_POST['area']);
  $price = $conn->real_escape_string($_POST['price']);
  $status = $conn->real_escape_string($_POST['status']);

$furnished = ($_POST['furnished'] === 'yes') ? 1 : 0;

  $bedrooms = $conn->real_escape_string($_POST['bedrooms']);
  $bathrooms = $conn->real_escape_string($_POST['bathrooms']);
  $livingrooms = $conn->real_escape_string($_POST['livingrooms']);
  $moreDetails = $conn->real_escape_string($_POST['more-details']);
// Get property ID

  // Generate title and description
  $title = $area . " (m²) " . $type;
  $location = $city . ", " . $governorate . " at " . $location_details;
  $description = "A " . $title . " located in " . $location . ". Has " . 
                 $bedrooms . " bedrooms, " . $livingrooms . " living rooms, and " . 
                 $bathrooms . " bathrooms.";
  $description .= " It is " . ($furnished ? "furnished" : "not furnished") . ".";

  if (!empty($moreDetails)) {
      $description .= " and also has " . $moreDetails . ".";
  }

  if ($status === "rent") {
      $description .= " This " . $type . " is for rent at " . $price . " USD per month.";
  } else {
      $description .= " This " . $type . " is for sale at " . $price . " USD.";
  }

  // *Update property_details*
  $query5 = "UPDATE property_details 
             SET nbBathrooms = '$bathrooms',
                 nbLivingrooms = '$livingrooms',
                 nbBedrooms = '$bedrooms',
                 furnished = '$furnished',
                 moreDetails = '$moreDetails',
                 governorate = '$governorate',
                 city = '$city',
                 exact_location = '$location_details',
                 area = '$area',
                 price = '$price'
             WHERE property_id = '$property_Id'";

  if (mysqli_query($conn, $query5)) {
      // *Update property*
      $query6 = "UPDATE property 
                 SET title = '$title', 
                     description = '$description', 
                     type = '$type', 
                     location = '$location', 
                     status = '$status' 
                 WHERE id = '$property_Id'";

      if (mysqli_query($conn, $query6)) {
          echo "✅property  updated successfully";
          header("Location: property_details.php?id=" . $property_Id);
      } else {
          echo "Error updating property: " . mysqli_error($conn);
      }
  } else {
      echo "Error updating property details: " . mysqli_error($conn);
  }
}
// ADD THIS IMAGE HANDLING CODE
for ($i = 1; $i <= 6; $i++) {
  $fileInputName = 'photo' . $i;
  $imageIndex = $i - 1;

  if (!empty($_FILES[$fileInputName]['name'])) {
      $targetDir = "uploads/";
      $targetFile = $targetDir . basename($_FILES[$fileInputName]['name']);
      
      if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $targetFile)) {
          $imagePath = $conn->real_escape_string($targetFile);
          
          // Check if there's an existing image ID for this slot
          if (!empty($_POST['existing_image'][$imageIndex])) {
              $imageId = (int)$_POST['existing_image'][$imageIndex];

              // Fetch and delete the old image file
              $oldImageQuery = "SELECT image_path FROM property_images WHERE id = $imageId";
              $oldImageResult = $conn->query($oldImageQuery);
              if ($oldImageResult && $oldImage = $oldImageResult->fetch_assoc()) {
                  $oldImagePath = $oldImage['image_path'];
                  if (file_exists($oldImagePath)) {
                      unlink($oldImagePath);
                  }
              }

              // Update the existing image record
              $conn->query("UPDATE property_images 
                            SET image_path = '$imagePath' 
                            WHERE id = $imageId");
          } else {
              // Insert a new image record
              $conn->query("INSERT INTO property_images (property_id, image_path)
                            VALUES ('$property_Id', '$imagePath')");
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
  <title>Edit page</title>
  <link rel="stylesheet" href="css/editPage.css">
  <script>
document.addEventListener("DOMContentLoaded", function () {
  document.getElementById("locationDetails").value = "<?php echo $exact_location; ?>";
    document.getElementById("type").value = "<?php echo $type; ?>";
    document.getElementById("area").value="<?php echo $area ?>";
    document.getElementById("recommendedprice").value="<?php echo $price ?>";
    var status = "<?php echo $status; ?>"; 

    if (status === "sell") {
        document.getElementById("status-sell").checked = true;
    } else if (status === "rent") {
        document.getElementById("status-rent").checked = true;
    }
    var furnished ="<?php echo $furnished ?>";
    if (furnished == 1) {
        document.getElementById("furnished-yes").checked = true;
    } else if (furnished == 0) {
        document.getElementById("furnished-no").checked = true;
    }
    document.getElementById("bedrooms").value = "<?php echo $nbBedrooms; ?>";
    document.getElementById("bathrooms").value = "<?php echo $nbBathrooms; ?>";
    document.getElementById("livingroom").value = "<?php echo $nbLivingrooms; ?>";
    document.getElementById("more-details").value = "<?php echo $moreDetails; ?>";
  
    const citiesByGovernorate = {
        "beirout": ["Ain El Mreisseh", "Hamra", "Ras Beirut", "Verdun"],
        "mount-lebanon": ["Baabda", "Jounieh", "Bikfaya", "Aley"],
        "north-lebanon": ["Tripoli", "Batroun", "Zgharta", "Mina"],
        "south-lebanon": ["Sidon", "Tyre", "Jezzine"],
        "bekaa": ["Zahle", "Chtaura", "Riyaq"],
        "nabatieh": ["Nabatieh", "Bint Jbeil", "Marjayoun"]
    };

    const governorateSelect = document.getElementById("governorate");
    const citySelect = document.getElementById("city");

    const initialGovernorate = "<?php echo $governorate; ?>";
    if (initialGovernorate) {
        governorateSelect.value = initialGovernorate;
    }

    function populateCities(selectedGovernorate) {
        citySelect.innerHTML = '<option value="<?php echo $city ?>"><?php echo $city ?></option>';

        if (citiesByGovernorate[selectedGovernorate]) {
            citiesByGovernorate[selectedGovernorate].forEach(function(city) {
                const option = document.createElement("option");
                option.value = city;
                option.textContent = city;
                citySelect.appendChild(option);
            });
        }

        // Only pre-select the saved city if the governorate hasn't changed
        if (selectedGovernorate === initialGovernorate) {
            const savedCity = "<?php echo $city; ?>";
            if (savedCity) {
                citySelect.value = savedCity;
            }
        }
    }

    // When the governorate changes, update the city dropdown
    governorateSelect.addEventListener("change", function () {
        populateCities(governorateSelect.value);
    });

    // Initialize cities when the page loads
    populateCities(initialGovernorate);
});
</script>

</head>

<body>
  <div class="divcenter">
    <h2>fill your property details !</h2>
  </div>
  <form id="uploadForm" method="POST" enctype="multipart/form-data">
    <div class="center">
      <!-- Governorate/City/Location Row -->
      <div class="form-group">
        <div>
          <label for="governorate">Governorate:</label>
          <select id="governorate" name="governorate" required>
  <option value="">Select a governorate</option>
  <option value="beirout" <?php if ($governorate == 'beirout') echo 'selected'; ?>>Beirout</option>
  <option value="mount-lebanon" <?php if ($governorate == 'mount-lebanon') echo 'selected'; ?>>Mount Lebanon</option>
  <option value="north-lebanon" <?php if ($governorate == 'north-lebanon') echo 'selected'; ?>>North Lebanon</option>
  <option value="south-lebanon" <?php if ($governorate == 'south-lebanon') echo 'selected'; ?>>South Lebanon</option>
  <option value="bekaa" <?php if ($governorate == 'bekaa') echo 'selected'; ?>>Bekaa</option>
  <option value="nabatieh" <?php if ($governorate == 'nabatieh') echo 'selected'; ?>>Nabatieh</option>
</select>

        </div>
        <div>
          <label for="city">City:</label>
          <select id="city" name="city" required>
          <option value="<?php echo $city ?>"><?php echo $city ?>
          </select>
        </div>
        <div>
          <label for="locationDetails">Exact Location:</label>
          <input type="text" id="locationDetails" name="locationDetails" placeholder="Enter exact location" required>
        </div>
      </div>

      <!-- Compact Type/Area/Price Row -->
      <div class="compact-group">
        <div>
          <label for="type">Type</label>
          <select id="type" name="type" required>
            <option value="">Select type</option>
            <option value="house">House</option>
            <option value="apartment">Apartment</option>
            <option value="villa">Villa</option>
            <option value="cabin">Cabin</option>
          </select>
        </div>
        <div>
          <label for="area">Area (m²)</label>
          <input id="area" name="area" required>
        </div>
        <div>
          <label for="price">Price (USD)</label>
          <input name="price" id="recommendedprice" type="number" min="1" required>
        </div>
      </div>

      <!-- Radio Button Row -->
      <div class="radio-row">
        <div class="radio-group">
          <label>STATUS:</label>
          <div>
            <input type="radio" name="status" id="status-sell" value="sell" required>
            <label for="status-sell">SELL</label>
            <input type="radio" name="status" id="status-rent" value="rent" required>
            <label for="status-rent">RENT</label>
          </div>
        </div>

        <div class="radio-group">
          <label>Furnished:</label>
          <div>
            <input type="radio" id="furnished-yes" name="furnished" value="yes" required>
            <label for="furnished-yes">Yes</label>
            <input type="radio" id="furnished-no" name="furnished" value="no" required>
            <label for="furnished-no">No</label>
          </div>
        </div>
      </div>

      <!-- Bed/Bath/Living Rooms -->
      <div class="form-group">
        <div>
          <label for="bedrooms">Bedrooms</label>
          <input type="number" id="bedrooms" name="bedrooms" min="1" required>
        </div>
        <div>
          <label for="bathrooms">Bathrooms</label>
          <input type="number" id="bathrooms" name="bathrooms" min="1" required>
        </div>
        <div>
          <label for="livingrooms">Living Rooms</label>
          <input type="number" id="livingroom" name="livingrooms" min="1" required>
        </div>
      </div>

      <div class="centerdiv">
        <div><label for="description">More details</label>
          <textarea type="text" id="more-details" name="more-details" placeholder="More details if you like"></textarea>
        </div>
        <div>
          <label>Upload Photos (Max 6):</label>
          <div class="grid-container">
  <!-- Inside the image upload loop -->
<?php for ($i = 1; $i <= 6; $i++): 
    $imageIndex = $i - 1;
    $hasImage = isset($images[$imageIndex]);
    $imageData = $hasImage ? $images[$imageIndex] : null;
    $previewId = 'preview' . $i;
?>
    <div class="image-upload">
        <input type="file" 
               id="photo<?= $i ?>" 
               name="photo<?= $i ?>" 
               accept="image/*" 
               onchange="previewImage(this, '<?= $previewId ?>')" 
               style="display: none">
        <!-- Hidden input for existing image ID -->
        <input type="hidden" 
               name="existing_image[<?= $imageIndex ?>]" 
               value="<?= $hasImage ? $imageData['id'] : '' ?>">
        <label for="photo<?= $i ?>" class="preview-container">
            <?php if ($hasImage): ?>
                <img src="<?= $imageData['path'] ?>" 
                     id="<?= $previewId ?>" 
                     class="preview-image"
                     alt="Property photo">
            <?php else: ?>
                <div class="upload-placeholder">+</div>
            <?php endif; ?>
        </label>
        
        
        <form action="clear_image.php" method="POST">
                    <input type="hidden" name="image_id" value="<?= $imageData['id'] ?>">
                    <button type="submit" class="clear-button"
                    style="  background-color: #ff4d4d; /* Red background for delete button */
  color: var(--secondary-color); /* White text */
  padding: 0.3rem 0.6rem; /* Smaller padding for a more compact button */
  border: none;
  border-radius: 8px; /* Slightly smaller border-radius for a tighter look */
  font-size: 0.9rem; /* Smaller text size */
  cursor: pointer;
  transition: all 0.3s ease;
  width: auto; /* Let the button width adjust to the content */
  min-width: 70px; /* Set a minimum width to prevent it from becoming too small */
  margin: 1rem auto;
  display: block;
  text-align: center; /* Center the text */">Clear</button>
                </form>
     
    </div>
<?php endfor; ?>
</div>
        </div>


      </div>


      <div class="form-group2">
        <button type="submit" name="submit" class="submit-btn">Submit</button>
      </div>
  </form>




  <script>
     function deleteImage(inputId, previewId) {
  // Clear file input
  const fileInput = document.getElementById(inputId);
  fileInput.value = '';
  
  // Remove preview image and show placeholder
  const label = document.querySelector(`label[for="${inputId}"]`);
  label.innerHTML = '<div class="upload-placeholder">+</div>';
  
  // Clear existing image ID from hidden input
  const imageIndex = parseInt(inputId.replace('photo', '')) - 1;
  const existingImageInput = document.querySelector(`input[name="existing_image[${imageIndex}]"]`);
  if (existingImageInput) existingImageInput.value = '';
}

function previewImage(input, previewId) {
  const container = input.closest('.image-upload');
  const label = container.querySelector('.preview-container');
  
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      label.innerHTML = `<img src="${e.target.result}" id="${previewId}" class="preview-image">`;
    };
    reader.readAsDataURL(input.files[0]);
  }
}
    document.getElementById('bedrooms').addEventListener('input', function (event) {
      this.value = this.value.replace(/[^0-9]/g, '');
    });
    document.getElementById('bathrooms').addEventListener('input', function (event) {
      this.value = this.value.replace(/[^0-9]/g, '');
    });
    document.getElementById('livingroom').addEventListener('input', function (event) {
      this.value = this.value.replace(/[^0-9]/g, '');
    });
    document.getElementById('recommendedprice').addEventListener('input', function (event) {
      this.value = this.value.replace(/[^0-9]/g, '');
    });
    document.getElementById('area').addEventListener('input', function (event) {
      this.value = this.value.replace(/[^0-9]/g, '');
    });
  </script>





  </div>
</body>

</html>