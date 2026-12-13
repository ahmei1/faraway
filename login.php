
<?php
include("connection.php");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Login | Far Away</title>
</head>

<body class="inner-page">

    <nav aria-label="Main navigation">
        <ul>
            <li class="site-name">🔹Far Away 🔹</li>
            <li><a href="index.html">Home</a></li>
            <li><a href="about.html">About</a></li>
            <li><a href="login.php" aria-current="page">Login</a></li>
        </ul>
    </nav>

    <main class="page-panel">
        <div class="page-copy">
            <h1>Login</h1>

            <form class="login-form" action="loginprocess.php" method="POST">

                <label for="username">Username</label>
                <input id="username" name="username" type="text" required>

                <label for="password">Password</label>
                <input id="password" name="password" type="password" required>

                <button type="submit">Log in</button>

            </form>
        </div>

        <img class="page-photo"
             src="items/denise-jans-i7CK4x3WbqU-unsplash.jpg"
             alt="A passport and camera resting on a map">

    </main>

</body>
</html>
