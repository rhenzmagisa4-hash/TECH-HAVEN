<?php
session_start();
if (isset($_SESSION["user"])) {
   header("Location: product.php");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Haven - Register</title>
    <link rel="icon" href="photos/logo.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <link rel="stylesheet" href="styles/base.css">
    <link rel="stylesheet" href="styles/login_register.css">

    <link rel="stylesheet" href="styles/index.css">
</head>
<body>

    <header class="site-header">
        <nav class="container site-nav">
            <a href="index.php" class="logo-brand">
                <img src="photos/logo2.png" 
                     alt="Tech Haven Logo"
                     onerror="this.src='https://placehold.co/40x40/E53935/FFFFFF?text=TH'; this.onerror=null;">
                <span>TECH HAVEN</span>
            </a>
            
            <input type="checkbox" id="menu-toggle" class="menu-toggle">
            
            <div class="nav-links">
                <a href="index.php#home">Home</a>
                <a href="index.php#services">Services</a>
                <a href="index.php#about">About</a>
                <a href="index.php#contact">Contact</a>
                <a href="login.php" class="nav-link-secondary">Log In</a>
                <a href="register.php" class="nav-link-primary btn">Sign Up</a>
            </div>
            
            <div class="mobile-menu-btn">
                <label for="menu-toggle" aria-label="Open menu">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                </label>
            </div>
        </nav>
    </header>
    <main>
        <section id="register" class="auth-section">
            <div class="auth-container">
                <div class="auth-layout-grid">
                    
                    <div class="auth-info-left">
                        <img src="photos/logo2.png" 
                             alt="Tech Haven Logo"
                             onerror="this.src='https://placehold.co/160x160/E53935/FFFFFF?text=TECH+HAVEN'; this.onerror=null;">
                        <h2>TECH HAVEN</h2>
                        <p>A Safe Place for your Computers.</p>
                    </div>

                    <div class="contain">
                        <form action="register.php" method="post">
                            <h2 class="form-title">Register</h2>
                             <?php
if (isset($_POST["submit"])) {
    $fullName = $_POST["fullname"];
    $email = $_POST["email"];
    $password = $_POST["password"];
    $passwordRepeat = $_POST["repeat_password"];

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $errors = array();

    if (empty($fullName) || empty($email) || empty($password) || empty($passwordRepeat)) {
        array_push($errors, "All fields are required");
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        array_push($errors, "Email is not valid");
    }
    if (strlen($password) < 8) {
        array_push($errors, "Password must be at least 8 characters long");
    }
    if ($password !== $passwordRepeat) {
        array_push($errors, "Passwords do not match");
    }

    // --- THIS IS THE FIXED DATABASE CODE ---

    // 1. Require the database connection ($pdo)
    require_once "db.php";

    // 2. Check for existing email using PDO
    try {
        $sql_check = "SELECT * FROM users WHERE email = :email";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute(['email' => $email]);
        
        if ($stmt_check->rowCount() > 0) {
            array_push($errors, "Email already exists!");
        }
    } catch (PDOException $e) {
        array_push($errors, "Database error: " . $e->getMessage());
    }

    // 3. Check for errors and insert new user
    if (count($errors) > 0) {
        foreach ($errors as $error) {
            echo "<div class='alert alert-danger'>$error</div>";
        }
    } else {
        // 4. Insert the new user using PDO
        $sql_insert = "INSERT INTO users (full_name, email, password) VALUES (:full_name, :email, :password)";
        $stmt_insert = $pdo->prepare($sql_insert);
        
        try {
            $stmt_insert->execute([
                'full_name' => $fullName,
                'email' => $email,
                'password' => $passwordHash
            ]);
            echo "<div class='alert alert-success'>Registration successful!</div>";
        } catch (PDOException $e) {
            echo "<div class='alert alert-danger'>Something went wrong: " . $e->getMessage() . "</div>";
        }
    }
    // --- END OF FIXED CODE ---
}
?>
                        
                            <div class="form-group">
                                <i class="fas fa-user"></i>
                                <input type="text" name="fullname" placeholder="Full Name ">
                            </div>
                            <div class="form-group">
                                <i class="fas fa-envelope"></i>
                                <input type="email" name="email" placeholder="Email ">
                            </div>
                            <div class="form-group">
                                <i class="fas fa-lock"></i>
                                <input type="password" name="password" placeholder="Password ">
                            </div>
                            <div class="form-group">
                                <i class="fas fa-lock"></i>
                                <input type="password" name="repeat_password" placeholder="Repeat Password ">
                            </div>
                            <div class="form-btn">
                                <input type="submit" class="btn" name="submit" value="Sign Up">
                            </div>
                        </form>
                        <div class="link">
                            <p> Already have an account? </p><a href="login.php">Sign In</a>
                        </div>
                    </div>

                </div></div></section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; 2025 Tech Haven. All Rights Reserved.</p>
        </div>
    </footer>

</body>
</html>