<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome</title>
    <link rel="stylesheet" href="css/welcome.css">
</head>
<body>

<!-- Background with the door -->
<div id="backgroundContainer">
    <img src="pictures/door.jpeg" class="background-door" id="bgDoor">
    <img src="pictures/only-door.jpeg" class="overlay-door" id="overlayDoor">
    
    <!-- Welcome Text -->
    <div id="welcomeText">
    <h1>Welcome to <span class="logo">Property<span class="yellow">Finder</span></span></h1>
        <p>A place where you can Discover your dream home with ease.</p>
        <h2 class="yellow"><b>Knock on the door ;)</b></h2>
    </div>

</div>

<script>
document.getElementById("overlayDoor").addEventListener("click", function() {
    // Hide the door with a fade effect
    document.getElementById("bgDoor").classList.add("fade-out");
    document.getElementById("overlayDoor").classList.add("fade-out");
    document.getElementById("welcomeText").classList.add("fade-out"); // Fade out text
    // Display the login screenshot after fade-out
    setTimeout(() => {
        document.getElementById("loginScreenshot").style.opacity = "1";
    }, 500); // Slight delay to match fade-out duration

    // Redirect to login.php after the transition completes
    setTimeout(() => {
        window.location.href = "login.php";
    },200); // Wait for the full transition before redirecting
});
</script>

</body>
</html>
