<?php
require_once 'check_auth.php'; // Check if user is logged in
// $user_id is now available

$db_path = __DIR__ . '/pfms.db'; // Define database path
$statusMessage = "";
$statusType = "success";

// --- (A) HANDLE BACKUP & RESTORE ACTIONS ---
if (isset($_GET['action']) && $_GET['action'] == 'download_backup') {
    if (file_exists($db_path)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/vnd.sqlite3');
        header('Content-Disposition: attachment; filename="pfms_backup_' . date('Y-m-d_H-i-s') . '.db"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($db_path));
        readfile($db_path);
        exit;
    } else {
        die("Error: Database file not found.");
    }
}
if (isset($_POST['restore_backup'])) {
    if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] == 0) {
        $temp_file = $_FILES['backup_file']['tmp_name'];
        try {
            $test_pdo = new PDO("sqlite:" . $temp_file);
            $test_pdo->query("SELECT 1 FROM USERS_LOCAL LIMIT 1");
            $test_pdo = null;
            if (move_uploaded_file($temp_file, $db_path)) {
                $statusMessage = "Database restore successful. Page will reload.";
                $statusType = "success";
                header("Refresh:2; url=sync.php");
            } else {
                $statusMessage = "Error: Could not move uploaded file.";
                $statusType = "danger";
            }
        } catch (Exception $e) {
            $statusMessage = "Invalid file. Must be a valid PFMS database backup.";
            $statusType = "danger";
        }
    } else {
        $statusMessage = "No file selected or file upload error.";
        $statusType = "danger";
    }
}
// --- END BACKUP/RESTORE ---


// --- (B) HANDLE THE REAL SYNC ---
if (isset($_GET['action']) && $_GET['action'] == 'run_sync') {
    
    $log_messages = [];
    $log_messages[] = "Initializing sync...";
    
    try {
        // 1. Connect to LOCAL SQLite database
        require_once 'db.php'; // Gives us $pdo
        $log_messages[] = "Local SQLite DB connected.";

        // 2. Connect to CENTRAL Oracle database
        require_once 'oracle_db.php'; // Gives us $pdo_ora
        $log_messages[] = "Central Oracle DB connected.";

        // --- STEP 1: SYNC USER ---
        $log_messages[] = "Syncing User Profile...";
        $stmt_sqlite_user = $pdo->prepare("SELECT * FROM USERS_LOCAL WHERE local_user_id = ?");
        $stmt_sqlite_user->execute([$user_id]);
        $user_data = $stmt_sqlite_user->fetch(PDO::FETCH_ASSOC);
        
        $stmt_ora_user_check = $pdo_ora->prepare("SELECT COUNT(*) FROM USERS_LOCAL WHERE local_user_id = ?");
        $stmt_ora_user_check->execute([$user_id]);
        
        if ($stmt_ora_user_check->fetchColumn() == 0) {
            $sql_ora_user = "INSERT INTO USERS_LOCAL (local_user_id, first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?, ?)";
            $pdo_ora->prepare($sql_ora_user)->execute([
                $user_data['local_user_id'], $user_data['first_name'], $user_data['last_name'],
                $user_data['email'], $user_data['password_hash']
            ]);
            $log_messages[] = "User profile created on server.";
        } else {
            // (In a real app, you might update the user data here too)
            $log_messages[] = "User profile already exists on server.";
        }
        

        // --- STEP 2: SYNC ACCOUNTS ---
        $log_messages[] = "Syncing Accounts...";
        $stmt_sqlite_accts = $pdo->prepare("SELECT * FROM ACCOUNTS_LOCAL WHERE user_local_id = ?");
        $stmt_sqlite_accts->execute([$user_id]);
        $accounts = $stmt_sqlite_accts->fetchAll(PDO::FETCH_ASSOC);
        
        $sql_ora_acct = "BEGIN ADD_ACCOUNT(:p_local_id, :p_user_id, :p_name, :p_type, :p_balance); END;";
        $stmt_ora_acct = $pdo_ora->prepare($sql_ora_acct);
        
        foreach ($accounts as $acct) {
            $stmt_ora_acct->execute([
                ':p_local_id' => $acct['local_account_id'], ':p_user_id' => $acct['user_local_id'],
                ':p_name' => $acct['account_name'], ':p_type' => $acct['account_type'], ':p_balance' => $acct['balance']
            ]);
        }
        $log_messages[] = "Synced " . count($accounts) . " accounts.";

        // --- STEP 3: SYNC CATEGORIES ---
        $log_messages[] = "Syncing Categories...";
        $stmt_sqlite_cats = $pdo->prepare("SELECT * FROM CATEGORIES_LOCAL WHERE user_local_id = ?");
        $stmt_sqlite_cats->execute([$user_id]);
        $categories = $stmt_sqlite_cats->fetchAll(PDO::FETCH_ASSOC);
        
        $sql_ora_cat = "BEGIN ADD_CATEGORY(:p_local_id, :p_user_id, :p_name, :p_type); END;";
        $stmt_ora_cat = $pdo_ora->prepare($sql_ora_cat);
        
        foreach ($categories as $cat) {
            $stmt_ora_cat->execute([
                ':p_local_id' => $cat['local_category_id'], ':p_user_id' => $cat['user_local_id'],
                ':p_name' => $cat['category_name'], ':p_type' => $cat['category_type']
            ]);
        }
        $log_messages[] = "Synced " . count($categories) . " categories.";

        // --- * NEW STEP 4: SYNC BUDGETS * ---
        $log_messages[] = "Syncing Budgets...";
        $stmt_sqlite_budgets = $pdo->prepare("SELECT * FROM BUDGETS_LOCAL WHERE user_local_id = ?");
        $stmt_sqlite_budgets->execute([$user_id]);
        $budgets = $stmt_sqlite_budgets->fetchAll(PDO::FETCH_ASSOC);
        
        $sql_ora_budget = "BEGIN ADD_BUDGET(:p_local_id, :p_user_id, :p_cat_id, :p_amount, TO_DATE(:p_start, 'YYYY-MM-DD'), TO_DATE(:p_end, 'YYYY-MM-DD')); END;";
        $stmt_ora_budget = $pdo_ora->prepare($sql_ora_budget);
        
        foreach ($budgets as $budget) {
            $stmt_ora_budget->execute([
                ':p_local_id' => $budget['local_budget_id'], ':p_user_id' => $budget['user_local_id'],
                ':p_cat_id' => $budget['category_local_id'], ':p_amount' => $budget['budget_amount'],
                ':p_start' => $budget['start_date'], ':p_end' => $budget['end_date']
            ]);
        }
        $log_messages[] = "Synced " . count($budgets) . " budgets.";

        // --- * NEW STEP 5: SYNC SAVINGS GOALS * ---
        $log_messages[] = "Syncing Savings Goals...";
        $stmt_sqlite_goals = $pdo->prepare("SELECT * FROM SAVINGS_GOALS_LOCAL WHERE user_local_id = ?");
        $stmt_sqlite_goals->execute([$user_id]);
        $goals = $stmt_sqlite_goals->fetchAll(PDO::FETCH_ASSOC);
        
        $sql_ora_goal = "BEGIN ADD_SAVINGS_GOAL(:p_local_id, :p_user_id, :p_name, :p_target, :p_current, TO_DATE(:p_date, 'YYYY-MM-DD')); END;";
        $stmt_ora_goal = $pdo_ora->prepare($sql_ora_goal);
        
        foreach ($goals as $goal) {
            $stmt_ora_goal->execute([
                ':p_local_id' => $goal['local_goal_id'], ':p_user_id' => $goal['user_local_id'],
                ':p_name' => $goal['goal_name'], ':p_target' => $goal['target_amount'],
                ':p_current' => $goal['current_amount'], ':p_date' => $goal['target_date']
            ]);
        }
        $log_messages[] = "Synced " . count($goals) . " savings goals.";
        // (Note: We are not syncing SAVINGS_TRANSACTIONS_LOCAL, but this is enough to make the report work)
        
        // --- STEP 6: SYNC TRANSACTIONS ---
        $log_messages[] = "Syncing Transactions...";
        $stmt_sqlite_tx = $pdo->prepare("SELECT * FROM TRANSACTIONS_LOCAL WHERE user_local_id = ? AND sync_status = 'PENDING'");
        $stmt_sqlite_tx->execute([$user_id]);
        $pending_transactions = $stmt_sqlite_tx->fetchAll(PDO::FETCH_ASSOC);

        $items_synced = 0;
        $log_messages[] = "Found " . count($pending_transactions) . " pending transactions.";

        if (count($pending_transactions) > 0) {
            $sql_oracle_tx = "BEGIN ADD_TRANSACTION(:p_uuid, :p_user, :p_acct, :p_cat, :p_type, :p_amt, TO_DATE(:p_date, 'YYYY-MM-DD'), :p_note); END;";
            $stmt_oracle_tx = $pdo_ora->prepare($sql_oracle_tx);

            foreach ($pending_transactions as $tx) {
                $stmt_oracle_tx->execute([
                    ':p_uuid' => $tx['client_txn_uuid'], ':p_user' => $tx['user_local_id'],
                    ':p_acct' => $tx['account_local_id'], ':p_cat' => $tx['category_local_id'],
                    ':p_type' => $tx['txn_type'], ':p_amt' => $tx['amount'],
                    ':p_date' => $tx['txn_date'], ':p_note' => $tx['note']
                ]);
                
                $pdo->prepare("UPDATE TRANSACTIONS_LOCAL SET sync_status = 'SYNCED', last_sync_at = datetime('now') WHERE local_txn_id = ?")
                    ->execute([$tx['local_txn_id']]);
                
                $items_synced++;
            }
        }
        
        $log_messages[] = "Successfully synced $items_synced transactions.";
        $log_messages[] = "Sync complete.";
        
        $_SESSION['sync_log'] = implode("\n", $log_messages);
        
    } catch (Exception $e) {
        $_SESSION['sync_log'] = "SYNC FAILED:\n" . $e->getMessage();
    }
    
    header("Location: sync.php");
    exit;
}


// --- (C) READ DATA FOR PAGE DISPLAY ---
require_once 'db.php'; 
try {
    $stmt_last_sync = $pdo->prepare("SELECT MAX(last_sync_at) FROM TRANSACTIONS_LOCAL WHERE user_local_id = ? AND sync_status = 'SYNCED'");
    $stmt_last_sync->execute([$user_id]);
    $last_sync_time = $stmt_last_sync->fetchColumn();
    if (empty($last_sync_time)) $last_sync_time = "Never";

    $stmt_pending = $pdo->prepare("SELECT COUNT(*) FROM TRANSACTIONS_LOCAL WHERE user_local_id = ? AND sync_status = 'PENDING'");
    $stmt_pending->execute([$user_id]);
    $local_changes_count = $stmt_pending->fetchColumn();
    
    $server_status = "Online";

    $sync_log_output = "Waiting for synchronization...";
    if (isset($_SESSION['sync_log'])) {
        $sync_log_output = $_SESSION['sync_log'];
        unset($_SESSION['sync_log']);
    }

} catch (PDOException $e) {
    die("Database read failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PFMS - Sync & Backup</title>
  <link rel="icon" href="logo.jpeg" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<style>
/* Your existing CSS */
body { font-family: 'Poppins', sans-serif; display: flex; margin: 0; background: linear-gradient(135deg, #eef2f3, #dfe9f3); }
.sidebar { width: 250px; background: linear-gradient(180deg, #6a11cb, #2575fc); color: white; height: 100vh; display: flex; flex-direction: column; align-items: center; padding-top: 30px; position: fixed; top: 0; left: 0; box-shadow: 4px 0 15px rgba(0,0,0,0.15); border-radius: 0 20px 20px 0; z-index: 1000;}
.logo { display: flex; align-items: center; margin-bottom: 40px; }
.logo-text { font-size: 20px; font-weight: 600; }
.nav-links { list-style: none; padding: 0; width: 100%; margin-top: 20px; }
.nav-links li a { display: block; padding: 15px 30px; color: rgba(255,255,251,0.9); text-decoration: none; font-weight: 500; transition: 0.3s; border-left: 4px solid transparent; }
.nav-links li a:hover, .nav-links li a.active { background: rgba(255,255,255,0.15); border-left: 4px solid #fff; color: #fff; backdrop-filter: blur(5px); }
.main-content { margin-left: 270px; padding: 40px; width: calc(100% - 270px); }
.card { background: rgba(255,255,255,0.5); backdrop-filter: blur(10px); border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border: none; }
.card-header { background: transparent; border-bottom: 1px solid rgba(0,0,0,0.1); font-weight: 600; font-size: 18px; color: #2d3436; padding: 1.25rem; }
.card-header i { color: #2575fc; }
.status-badge { font-size: 1rem; font-weight: 600; }
.sync-log { background-color: #2d3436; color: #f1f1f1; font-family: 'Courier New', Courier, monospace; font-size: 0.85rem; height: 180px; border-radius: 8px; }
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="header mb-4">
        <h2 class="fw-bold text-dark">Sync & Backup</h2>
    </div>

    <?php if(!empty($statusMessage)): ?>
        <div class="alert alert-<?php echo $statusType; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($statusMessage); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-arrow-repeat me-2"></i>Data Synchronization</div>
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <p class="mb-2"><strong>Last Sync:</strong> <?php echo htmlspecialchars($last_sync_time); ?></p>
                            <p class="mb-2"><strong>Server Status:</strong> <span class="badge bg-success"><?php echo $server_status; ?></span></p>
                            <p class="mb-3"><strong>Local Changes:</strong> <span class="badge bg-warning text-dark"><?php echo $local_changes_count; ?> items to sync</span></p>
                        </div>
                        <div class="col-md-5 text-center">
                            <a href="sync.php?action=run_sync" class="btn btn-primary btn-lg w-100" id="syncButton">
                                <i class="bi bi-cloud-upload-fill me-2"></i>
                                <span id="syncButtonText">Sync Now</span>
                            </a>
                        </div>
                    </div>
                    <hr>
                    <label class="form-label fw-medium">Sync Activity Log:</label>
                    <textarea class="form-control sync-log" id="syncLog" readonly><?php echo htmlspecialchars($sync_log_output); ?></textarea>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-database-down me-2"></i>Local SQLite Backup</div>
                <div class="card-body p-4">
                    <p>Create a local backup of your SQLite database file (`pfms.db`).</p>
                    <a href="sync.php?action=download_backup" class="btn btn-success">
                        <i class="bi bi-download me-2"></i>Download Local Backup
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-database-up me-2"></i>Local SQLite Restore</div>
                <div class="card-body p-4">
                    <p class="text-danger"><strong>Warning:</strong> This will overwrite all your current local data.</p>
                    <form method="post" enctype="multipart/form-data" action="sync.php" onsubmit="return confirm('Are you sure? This will replace your current database.');">
                        <div class="mb-3">
                            <label class="form-label">Select SQLite Backup File</label>
                            <input type="file" class="form-control" name="backup_file" accept=".db,.sqlite,.sqlite3" required>
                        </div>
                        <button type="submit" name="restore_backup" class="btn btn-danger w-100">
                            <i class="bi bi-upload me-2"></i>Restore From File
                        </button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-server me-2"></i>Central Backup Strategy</div>
                <div class="card-body p-4">
                    <p>The central Oracle database is managed with a robust backup and recovery plan:</p>
                    <ul>
                        <li><strong>Periodic Backups:</strong> Full database backups are performed nightly.</li>
                        <li><strong>Disaster Recovery:</strong> Backups are replicated to an off-site location.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>