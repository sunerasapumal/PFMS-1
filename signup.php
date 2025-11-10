<?php
session_start();
// If user is already logged in, redirect to home
if (isset($_SESSION["user_id"])) {
    header("Location: home.php");
    exit;
}

$error_message = ''; // To store any error messages

// Check if the form was submitted
if (isset($_POST['signup'])) {
    
    // Include the database connection
    require_once 'db.php';
    
    $fname = $_POST['fname'];
    $lname = $_POST['lname'];
    $email = $_POST['email'];
    $password = $_POST['password']; // The plain-text password

    // --- FORM VALIDATION ---
    if (empty($fname) || empty($lname) || empty($email) || empty($password)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } else {
        
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT 1 FROM USERS_LOCAL WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error_message = "An account with this email already exists.";
            } else {
                // Email is unique, proceed with registration
                
                // --- PASSWORD HASHING ---
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // --- INSERT USER INTO DB ---
                $sql = "INSERT INTO USERS_LOCAL (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$fname, $lname, $email, $password_hash]);
                
                // --- LOG THE USER IN ---
                // Get the ID of the user we just created
                $_SESSION["user_id"] = $pdo->lastInsertId();
                $_SESSION["user_first_name"] = $fname;
                
                // Redirect to the home page
                header("Location: home.php");
                exit;
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PFMS - Create Account</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Your existing CSS from signup.php */
        body { font-family: 'Poppins', sans-serif; background: url('images/finance-bg.jpg') no-repeat center center/cover; height: 100vh; display: flex; justify-content: center; align-items: center; }
        .signup-container { background: linear-gradient(135deg, #74b9ff, #a29bfe); padding: 40px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); max-width: 650px; width: 100%; color: #fff; backdrop-filter: blur(10px); }
        .title02 { text-align: center; font-weight: 600; font-size: 26px; margin-bottom: 20px; }
        label { font-weight: 500; margin-bottom: 5px; }
        input, select { border: none; border-radius: 10px; padding: 12px; font-size: 15px; transition: 0.3s; }
        input:focus, select:focus { outline: none; box-shadow: 0 0 8px rgba(255,255,255,0.8); }
        .btn-primary { background-color: #0984e3; border: none; font-weight: 600; border-radius: 10px; transition: 0.3s; }
        .btn-primary:hover { background-color: #74b9ff; transform: scale(1.05); }
        .btn-dark { background-color: #2d3436; border: none; font-weight: 500; border-radius: 10px; transition: 0.3s; }
        .btn-dark:hover { background-color: #636e72; transform: scale(1.05); }
        .alert { background-color: rgba(255, 0, 0, 0.8); color: #fff; border: none; border-radius: 8px; padding: 10px; }
        .form-control::placeholder { color: #b2bec3; }
        @media (max-width: 768px) { .signup-container { padding: 25px; margin: 20px; } }
    </style>
</head>
<body>
    <div class="signup-container">
        <form method="post"> 
            <div class="row g-3">
                <div class="col-12">
                    <p class="title02">Create New Account</p>
                </div>

                <?php if (!empty($error_message)): ?>
                <div class="col-12">
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error_message); ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="col-6">
                    <label class="form-label">First Name</label>
                    <input type="text" class="form-control" placeholder="Ex: John" name="fname" required>
                </div>
                <div class="col-6">
                    <label class="form-label">Last Name</label>
                    <input type="text" class="form-control" placeholder="Ex: Doe" name="lname" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" placeholder="Ex: john@gmail.com" name="email" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Password</label>
                    <input type="password" class="form-control" placeholder="*********" name="password" required>
                </div>
                <div class="col-12 col-lg-6 d-grid">
                    <button type="submit" name="signup" class="btn btn-primary">Sign Up</button>
                </div>
                <div class="col-12 col-lg-6 d-grid">
                    <a href="login.php" class="btn btn-dark">Already have an account? Sign In</a>
                </div>
            </div>
        </form>
    </div>
</body>
</html>