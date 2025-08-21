<?php
session_start();
if (!isset($_SESSION['userId'])) {
  header("Location: login.php");
  exit();
}
if (isset($_POST["submit"])) {
  if (
    !empty($_POST["governorate"]) &&
    !empty($_POST["city"]) &&
    !empty($_POST["locationDetails"]) &&
    !empty($_POST["type"]) &&
    !empty($_POST["area"]) &&
    !empty($_POST["status"]) &&
    !empty($_POST["price"]) &&
    !empty($_POST["bedrooms"]) &&
    !empty($_POST["bathrooms"]) &&
    !empty($_POST["livingrooms"]) &&
    !empty($_POST["furnished"])

  ) {
    $host = "localhost";
    $username = "root";
    $password = "";
    $database = "project";


    $conn = new mysqli($host, $username, $password, $database);

    if ($conn->connect_error) {
      die("Connection failed: " . $conn->connect_error);
    }

    $governorate = $_POST["governorate"];
    $city = $_POST["city"];
    $location_details = $_POST["locationDetails"];
    $type = $_POST['type'];
    $area = $_POST['area'];
    $status = $_POST["status"];
    $price = $_POST["price"];
    $bedrooms = $_POST["bedrooms"];
    $bathrooms = $_POST["bathrooms"];
    $livingrooms = $_POST["livingrooms"];
    $furnished = $_POST["furnished"] == 'yes' ? 1 : 0;
    $moreDetails = $_POST["more-details"];

    $upload_dir = "uploads/";
    if (!file_exists($upload_dir)) {
      mkdir($upload_dir, 0777, true);
    }

    for ($i = 0; $i < 6; $i++) {
      if (!empty($_FILES["photo" . ($i + 1)]["name"])) {
        $file_name = time() . "_" . basename($_FILES["photo" . ($i + 1)]["name"]);
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES["photo" . ($i + 1)]["tmp_name"], $target_path)) {
          $photos[$i] = $target_path;
        } else {
          $photos[$i] = "";
        }
      } else {
        $photos[$i] = "";
      }
    }

    $owner_id = $_SESSION['userId'];
    $title = $area . " (m²) " . $type;
    $location = $city . ", " . $governorate . " at " . $location_details;


    $description = "A " . $title . " located in " . $location . ". Has " . $bedrooms . " bedrooms, " . $livingrooms . " living rooms, and " . $bathrooms . " bathrooms.";


    $description .= " It is " . ($furnished ? "furnished" : "not furnished") . ".";

    if (isset($_POST['more-details'])) {
      $moreDetails = $_POST['more-details'];
      $description .= " and also has " . $moreDetails . ".\n";
    }


    if ($status === "rent") {
      $description .= " This " . $type . " is for rent at " . $price . " USD per month.";
    } else {
      $description .= " This " . $type . " is for sale at " . $price . " USD.";
    }

    $query1 = "INSERT INTO 
      property(
      owner_id, title, description,type,location,status) 
      VALUES ('$owner_id','$title','$description','$type','$location','$status')";


    if (mysqli_query($conn, $query1)) {

      $last_id = $conn->insert_id;
      $query2 = "INSERT INTO property_details
        (property_id,nbBathrooms,nbLivingrooms,nbBedrooms,furnished,
        moreDetails,governorate,city,exact_location,area,price)
        VALUES('$last_id', '$bathrooms', '$livingrooms', '$bedrooms','$furnished',
        '$moreDetails','$governorate','$city','$location_details','$area','$price')";

      if (mysqli_query($conn, $query2)) {

        foreach ($photos as $photo) {
          if (!empty($photo)) {
            $query3 = "INSERT INTO property_images (property_id, image_path) VALUES ('$last_id', '$photo')";
            if (!mysqli_query($conn, $query3)) {
              echo "Error inserting image: " . $conn->error;
            }
          }
        }
        echo '<div class="form-group2"> ✅Property details added successfully !</div>';
        header("Location: home.php");
      } else {
        echo "Error: " . $query2 . "<br>" . $conn->error;
      }
    } else {
      echo "Error: " . $query1 . "<br>" . $conn->error;
    }

    // Close the connection
    $conn->close();
  }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>buy-page</title>
  <link rel="stylesheet" href="css/listPage.css">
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
            <option value="beirout">Beirout</option>
            <option value="mount-lebanon">Mount Lebanon</option>
            <option value="north-lebanon">North Lebanon</option>
            <option value="south-lebanon">South Lebanon</option>
            <option value="bekaa">Bekaa</option>
            <option value="nabatieh">Nabatieh</option>
          </select>
        </div>
        <div>
          <label for="city">City:</label>
          <select id="city" name="city" required>
            <option value="">Select a city</option>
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
        <!-- Add the delete button in the image upload section -->
<div class="grid-container">
  <!-- Photo 1 -->
  <div class="image-upload">
    <label class="custom-file-upload">
      +
      <input type="file" id="photo1" name="photo1" accept="image/*" onchange="previewImage(this, 'preview1')">
    </label>
    <img id="preview1" class="preview">
    <button type="button" class="delete-btn" onclick="deleteImage('photo1', 'preview1')">Clear</button>
  </div>

  <!-- Photo 2 -->
  <div class="image-upload">
    <label class="custom-file-upload">
      +
      <input type="file" id="photo2" name="photo2" accept="image/*" onchange="previewImage(this, 'preview2')">
    </label>
    <img id="preview2" class="preview">
    <button type="button" class="delete-btn" onclick="deleteImage('photo2', 'preview2')">Clear</button>
  </div>

  <!-- Photo 3 -->
  <div class="image-upload">
    <label class="custom-file-upload">
      +
      <input type="file" id="photo3" name="photo3" accept="image/*" onchange="previewImage(this, 'preview3')">
    </label>
    <img id="preview3" class="preview">
    <button type="button" class="delete-btn" onclick="deleteImage('photo3', 'preview3')">Clear</button>
  </div>

  <!-- Photo 4 -->
  <div class="image-upload">
    <label class="custom-file-upload">
      +
      <input type="file" id="photo4" name="photo4" accept="image/*" onchange="previewImage(this, 'preview4')">
    </label>
    <img id="preview4" class="preview">
    <button type="button" class="delete-btn" onclick="deleteImage('photo4', 'preview4')">Clear</button>
  </div>

  <!-- Photo 5 -->
  <div class="image-upload">
    <label class="custom-file-upload">
      +
      <input type="file" id="photo5" name="photo5" accept="image/*" onchange="previewImage(this, 'preview5')">
    </label>
    <img id="preview5" class="preview">
    <button type="button" class="delete-btn" onclick="deleteImage('photo5', 'preview5')">Clear</button>
  </div>

  <!-- Photo 6 -->
  <div class="image-upload">
    <label class="custom-file-upload">
      +
      <input type="file" id="photo6" name="photo6" accept="image/*" onchange="previewImage(this, 'preview6')">
    </label>
    <img id="preview6" class="preview">
    <button type="button" class="delete-btn" onclick="deleteImage('photo6', 'preview6')">Clear</button>
  </div>
</div>



      </div>


      <div class="form-group2">
        <button type="submit" name="submit">Submit</button>
      </div>
  </form>




  <script>
    function deleteImage(inputId, previewId) {
  // Clear the file input
  document.getElementById(inputId).value = "";
  
  // Hide the preview image
  document.getElementById(previewId).style.display = "none";
  
  // Show the file input again
  document.getElementById(inputId).parentElement.style.display = "flex";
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