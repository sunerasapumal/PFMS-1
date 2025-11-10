<?php
require_once 'check_auth.php'; // Check if user is logged in
require_once 'db.php';       // Get the $pdo database connection

// --- (A) HANDLE FORM SUBMISSIONS (C.R.U.D.) ---

try {
    // --- ADD ACCOUNT ---
    if (isset($_POST['add_account'])) {
        $pdo->prepare("INSERT INTO ACCOUNTS_LOCAL (user_local_id, account_name, account_type, balance) VALUES (?, ?, ?, ?)")
            ->execute([$user_id, $_POST['accountName'], $_POST['accountType'], $_POST['accountBalance']]);
        
        header("Location: accounts.php"); exit;
    }

    // --- EDIT ACCOUNT ---
    if (isset($_POST['edit_account'])) {
        $pdo->prepare("UPDATE ACCOUNTS_LOCAL SET account_name = ?, account_type = ?, balance = ? WHERE local_account_id = ? AND user_local_id = ?")
            ->execute([$_POST['accountName'], $_POST['accountType'], $_POST['accountBalance'], $_POST['local_account_id'], $user_id]);
        
        header("Location: accounts.php"); exit;
    }

    // --- DELETE ACCOUNT ---
    if (isset($_GET['delete_id'])) {
        // We must also delete related transactions to avoid foreign key errors
        // Best practice is to let the database do this with "ON DELETE CASCADE" (which we added in the schema)
        
        $pdo->prepare("DELETE FROM ACCOUNTS_LOCAL WHERE local_account_id = ? AND user_local_id = ?")
            ->execute([$_GET['delete_id'], $user_id]);
        
        header("Location: accounts.php"); exit;
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}


// --- (B) READ DATA FOR PAGE DISPLAY ---

try {
    // Get all accounts for this user
    $stmt = $pdo->prepare("SELECT * FROM ACCOUNTS_LOCAL WHERE user_local_id = ? ORDER BY account_name");
    $stmt->execute([$user_id]);
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}


/**
 * Helper function to get a Bootstrap icon class for each account type.
 */
function getAccountIcon($type) {
    switch ($type) {
        case 'Bank': return 'bi-bank2';
        case 'Cash': return 'bi-wallet2';
        case 'Card': return 'bi-credit-card-2-front-fill';
        default: return 'bi-question-circle';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PFMS - Accounts</title>
  <link rel="icon" href="logo.jpeg" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    /* Your existing CSS from accounts.php */
    body { font-family: 'Poppins', sans-serif; display: flex; margin: 0; background: linear-gradient(135deg, #eef2f3, #dfe9f3); }
    .sidebar { width: 250px; background: linear-gradient(180deg, #6a11cb, #2575fc); color: white; height: 100vh; display: flex; flex-direction: column; align-items: center; padding-top: 30px; position: fixed; top: 0; left: 0; box-shadow: 4px 0 15px rgba(0,0,0,0.15); border-radius: 0 20px 20px 0; z-index: 1000;}
    .logo { display: flex; align-items: center; margin-bottom: 40px; }
    .logo img, .logo-img { width: 50px; height: 50px; border-radius: 50%; margin-right: 10px; border: 2px solid white; }
    .logo-text { font-size: 20px; font-weight: 600; }
    .nav-links { list-style: none; padding: 0; width: 100%; margin-top: 20px; }
    .nav-links li a { display: block; padding: 15px 30px; color: rgba(255,255,255,0.9); text-decoration: none; font-weight: 500; transition: 0.3s; border-left: 4px solid transparent; }
    .nav-links li a:hover, .nav-links li a.active { background: rgba(255,255,255,0.15); border-left: 4px solid #fff; color: #fff; backdrop-filter: blur(5px); }
    .main-content { margin-left: 270px; padding: 40px; width: calc(100% - 270px); }
    .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
    .header h2 { font-weight: 600; color: #2d3436; }
    .btn-add { background: linear-gradient(90deg, #00b894, #019fef); border: none; color: white; font-weight: 500; border-radius: 12px; padding: 10px 25px; transition: all 0.3s ease; }
    .btn-add:hover { transform: translateY(-2px); background: linear-gradient(90deg, #01a17d, #1280df); }
    .account-card { background: rgba(255,255,255,0.6); backdrop-filter: blur(10px); border: none; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); transition: transform 0.3s, box-shadow 0.3s; }
    .account-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.15); }
    .account-card-header { background: rgba(255,255,255,0.3); border-bottom: 1px solid rgba(0,0,0,0.1); font-size: 18px; font-weight: 600; color: #2d3436; padding: 1.25rem; }
    .account-card-body { padding: 1.5rem; }
    .account-balance { font-size: 2.25rem; font-weight: 700; color: #2d3436; }
    .account-balance.negative { color: #d63031; }
    .account-balance.positive { color: #00b894; }
    .account-type { font-size: 1rem; font-weight: 500; color: #555; margin-bottom: 10px; }
    .account-type i { margin-right: 8px; color: #2575fc; }
    .account-card-footer { background: transparent; border-top: none; padding: 0 1.5rem 1.5rem; gap: 10px; }
    .modal-content { border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: none; }
    .modal-header { background: linear-gradient(90deg, #2575fc, #6a11cb); color: white; border-bottom: none; }
  </style>
</head>
<body>

  <?php include 'sidebar.php'; ?>

  <div class="main-content">
    <div class="header">
      <h2>Manage Accounts</h2>
      <button class="btn-add" data-bs-toggle="modal" data-bs-target="#addAccountModal">
        <i class="bi bi-plus-circle"></i> Add New Account
      </button>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
      <?php foreach ($accounts as $acc): ?>
        <div class="col">
          <div class="account-card">
            <div class="account-card-header">
              <?= htmlspecialchars($acc['account_name']); ?>
            </div>
            <div class="account-card-body">
              <div class="account-type">
                <i class="<?= getAccountIcon($acc['account_type']); ?>"></i>
                <?= htmlspecialchars($acc['account_type']); ?>
              </div>
              <div class="account-balance <?= $acc['balance'] < 0 ? 'negative' : 'positive'; ?>">
                $<?= number_format($acc['balance'], 2); ?>
              </div>
            </div>
            <div class="account-card-footer d-flex">
              <button class="btn btn-outline-primary w-50" data-bs-toggle="modal" data-bs-target="#editAccountModal"
                onclick="editAccount(<?= $acc['local_account_id']; ?>, '<?= htmlspecialchars($acc['account_name']); ?>', '<?= $acc['account_type']; ?>', <?= $acc['balance']; ?>)">
                Edit
              </button>
              <a href="accounts.php?delete_id=<?= $acc['local_account_id']; ?>" class="btn btn-outline-danger w-50" onclick="return confirm('Are you sure you want to delete this account? This will also delete all its transactions.')">
                Delete
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (empty($accounts)): ?>
          <div class="col-12">
              <p class="text-center text-muted">No accounts found. Click "Add New Account" to get started.</p>
          </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="modal fade" id="addAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="addAccountLabel">Add New Account</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="addAccountForm" method="post" action="accounts.php">
            <div class="mb-3">
              <label class="form-label">Account Name</label>
              <input type="text" class="form-control" name="accountName" placeholder="Ex: My Savings" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Type</label>
              <select name="accountType" class="form-select" required>
                <option value="Bank">Bank</option>
                <option value="Cash">Cash</option>
                <option value="Card">Card</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Initial Balance ($)</label>
              <input type="number" step="0.01" class="form-control" name="accountBalance" value="0.00" required>
            </div>
            <button type="submit" name="add_account" class="btn btn-primary w-100">Add Account</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="editAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="editAccountLabel">Edit Account</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="editAccountForm" method="post" action="accounts.php">
            <input type="hidden" id="editAccountId" name="local_account_id">
            <div class="mb-3">
              <label class="form-label">Account Name</label>
              <input type="text" class="form-control" id="editAccountName" name="accountName" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Type</label>
              <select id="editAccountType" name="accountType" class="form-select" required>
                <option value="Bank">Bank</option>
                <option value="Cash">Cash</option>
                <option value="Card">Card</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Balance ($)</label>
              <input type="number" step="0.01" class="form-control" id="editAccountBalance" name="accountBalance" required>
            </div>
            <button type="submit" name="edit_account" class="btn btn-success w-100">Save Changes</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // This JS pre-fills the Edit modal
    function editAccount(id, name, type, balance) {
      document.getElementById('editAccountId').value = id;
      document.getElementById('editAccountName').value = name;
      document.getElementById('editAccountType').value = type;
      document.getElementById('editAccountBalance').value = balance;
    }
    
    // JS for form submissions is no longer needed,
    // the forms now submit to PHP.
  </script>
</body>
</html>