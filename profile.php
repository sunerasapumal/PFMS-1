<?php
require_once 'check_auth.php'; // Check if user is logged in
require_once 'db.php';       // Get the $pdo database connection
// $user_id is now available

$statusMessage = "";
$statusType = "success"; // 'success' or 'danger'


// --- (A) HANDLE ALL FORM SUBMISSIONS (C.R.U.D.) ---

try {
    // --- 1. HANDLE PROFILE UPDATE ---
    if (isset($_POST['update_profile'])) {
        // Split the full name into first and last
        $nameParts = explode(' ', $_POST['name'], 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? ''; // Use empty string if no last name

        $sql = "UPDATE USERS_LOCAL SET first_name = ?, last_name = ?, email = ?, mobile = ?, gender = ? WHERE local_user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$firstName, $lastName, $_POST['email'], $_POST['mobile'], $_POST['gender'], $user_id]);
        
        // Update session name
        $_SESSION['user_first_name'] = $firstName;
        
        $statusMessage = "Profile updated successfully!";
        $statusType = "success";
    }

    // --- 2. HANDLE PASSWORD CHANGE ---
    if (isset($_POST['update_password'])) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];

        if ($newPassword === $confirmPassword) {
            // Passwords match, now check current password
            $stmt = $pdo->prepare("SELECT password_hash FROM USERS_LOCAL WHERE local_user_id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($currentPassword, $user['password_hash'])) {
                // Current password is correct, update it
                $new_hash = password_hash($newPassword, PASSWORD_DEFAULT);
                
                $pdo->prepare("UPDATE USERS_LOCAL SET password_hash = ? WHERE local_user_id = ?")
                    ->execute([$new_hash, $user_id]);
                    
                $statusMessage = "Password updated successfully!";
                $statusType = "success";
            } else {
                // Current password was wrong
                $statusMessage = "Your 'Current Password' is not correct.";
                $statusType = "danger";
            }
        } else {
            $statusMessage = "New password and confirm password do not match!";
            $statusType = "danger";
        }
    }

    // --- 3. HANDLE PHOTO UPLOAD ---
    if (isset($_POST['update_photo'])) {
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
            
            $upload_dir = "uploads/";
            // Create a unique file name to prevent overwriting
            $new_filename = uniqid('user' . $user_id . '_') . '_' . basename($_FILES['profile_photo']['name']);
            $target_file = $upload_dir . $new_filename;

            // Move the file from temp location to your 'uploads' folder
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target_file)) {
                // Update the database with the new photo filename
                $pdo->prepare("UPDATE USERS_LOCAL SET photo = ? WHERE local_user_id = ?")
                    ->execute([$new_filename, $user_id]);
                
                $statusMessage = "Profile photo updated successfully!";
                $statusType = "success";
            } else {
                $statusMessage = "Sorry, there was an error uploading your file.";
                $statusType = "danger";
            }
        } else {
            $statusMessage = "No file selected or file is corrupt.";
            $statusType = "danger";
        }
    }

} catch (PDOException $e) {
    $statusMessage = "Database Error: " . $e->getMessage();
    $statusType = "danger";
}


// --- (B) READ CURRENT USER DATA FOR DISPLAY ---
// This runs *after* the updates, so it shows the new data
try {
    $stmt = $pdo->prepare("SELECT * FROM USERS_LOCAL WHERE local_user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Set variables for the form
    $userName = $user['first_name'] . ' ' . $user['last_name'];
    $userEmail = $user['email'];
    $userMobile = $user['mobile'] ?? ''; // Use ?? '' for null values
    $userGender = $user['gender'] ?? '';
    $userPhoto = $user['photo'] ?? 'default.png';

} catch (PDOException $e) {
    die("Database read failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PFMS - Profile</title>
  <link rel="icon" href="logo.jpeg" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

<style>
/* Your existing CSS styles */
body { font-family: 'Poppins', sans-serif; display: flex; margin: 0; background: linear-gradient(135deg, #eef2f3, #dfe9f3); }
.sidebar { width: 250px; background: linear-gradient(180deg, #6a11cb, #2575fc); color: white; height: 100vh; display: flex; flex-direction: column; align-items: center; padding-top: 30px; position: fixed; top: 0; left: 0; box-shadow: 4px 0 15px rgba(0,0,0,0.15); border-radius: 0 20px 20px 0; z-index: 1000;}
.logo { display: flex; align-items: center; margin-bottom: 40px; }
.logo-text { font-size: 20px; font-weight: 600; }
.nav-links { list-style: none; padding: 0; width: 100%; margin-top: 20px; }
.nav-links li a { display: block; padding: 15px 30px; color: rgba(255,255,255,0.9); text-decoration: none; font-weight: 500; transition: 0.3s; border-left: 4px solid transparent; }
.nav-links li a:hover, .nav-links li a.active { background: rgba(255,255,255,0.15); border-left: 4px solid #fff; color: #fff; backdrop-filter: blur(5px); }
.main-content { margin-left: 270px; padding: 40px; width: calc(100% - 270px); }
.card { background: rgba(255,255,255,0.5); backdrop-filter: blur(10px); border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border: none; height: 100%; }
.card-header { background: transparent; border-bottom: 1px solid rgba(0,0,0,0.1); font-weight: 600; font-size: 18px; color: #2d3436; padding: 1.25rem; }
.card-header i { color: #2575fc; }
.profile-pic { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; margin-bottom: 15px; border: 4px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
.profile-info p { font-size: 1.1rem; color: #333; margin-bottom: 10px; }
.profile-info p strong { color: #555; min-width: 80px; display: inline-block; }
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="header mb-4">
        <h2 class="fw-bold text-dark">My Profile</h2>
    </div>

    <?php if($statusMessage): ?>
        <div class="alert alert-<?php echo $statusType; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($statusMessage); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
    
        <div class="col-lg-4">
            <div class="card text-center">
                <div class="card-body p-4">
                    <img src="uploads/<?php echo htmlspecialchars($userPhoto); ?>" alt="Profile Picture" class="profile-pic">
                    <h4 class="fw-bold mb-3"><?php echo htmlspecialchars($userName); ?></h4>
                    
                    <div class="profile-info text-start">
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($userEmail); ?></p>
                        <p><strong>Mobile:</strong> <?php echo htmlspecialchars($userMobile); ?></p>
                        <p><strong>Gender:</strong> <?php echo ucfirst(htmlspecialchars($userGender)); ?></p>
                    </div>

                    <hr>
                    <form method="post" enctype="multipart/form-data">
                        <label class="form-label fw-medium">Change Profile Photo</label>
                        <div class="input-group">
                            <input type="file" name="profile_photo" class="form-control" required>
                            <button type="submit" name="update_photo" class="btn btn-outline-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-pencil-square me-2"></i>Edit Details
                </div>
                <div class="card-body p-4">
                    <form method="post">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($userName); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($userEmail); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile</label>
                                <input type="text" name="mobile" class="form-control" value="<?php echo htmlspecialchars($userMobile); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="">Select Gender</option>
                                    <option value="male" <?php echo ($userGender == "male") ? "selected" : ""; ?>>Male</option>
                                    <option value="female" <?php echo ($userGender == "female") ? "selected" : ""; ?>>Female</option>
                                </select>
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <i class="bi bi-key-fill me-2"></i>Change Password
                </div>
                <div class="card-body p-4">
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <div class="text-end">
                            <button type="submit" name="update_password" class="btn btn-primary">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>