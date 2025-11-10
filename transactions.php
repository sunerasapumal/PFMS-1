<?php
require_once 'check_auth.php'; // Check if user is logged in
require_once 'db.php';       // Get the $pdo database connection
// $user_id is now available from check_auth.php

// --- (A) C.R.U.D. OPERATIONS ---
try {
    // --- ADD TRANSACTION ---
    if (isset($_POST['add_transaction'])) {
        $pdo->prepare("INSERT INTO TRANSACTIONS_LOCAL 
            (client_txn_uuid, user_local_id, account_local_id, category_local_id, txn_type, amount, txn_date, note, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))")
            ->execute([
                uniqid('txn_', true), // client_txn_uuid
                $user_id,
                $_POST['account_local_id'],
                $_POST['category_local_id'],
                strtoupper($_POST['txn_type']), // <-- FIX: Convert to uppercase
                $_POST['amount'],
                $_POST['txn_date'],
                $_POST['note']
            ]);
        header("Location: transactions.php"); exit;
    }

    // --- EDIT TRANSACTION ---
    if (isset($_POST['edit_transaction'])) {
        $pdo->prepare("UPDATE TRANSACTIONS_LOCAL SET
            account_local_id = ?, category_local_id = ?, txn_type = ?, amount = ?, txn_date = ?, note = ?, updated_at = datetime('now')
            WHERE local_txn_id = ? AND user_local_id = ?")
            ->execute([
                $_POST['account_local_id'],
                $_POST['category_local_id'],
                strtoupper($_POST['txn_type']), // <-- FIX: Convert to uppercase
                $_POST['amount'],
                $_POST['txn_date'],
                $_POST['note'],
                $_POST['local_txn_id'],
                $user_id
            ]);
        header("Location: transactions.php"); exit;
    }

    // --- DELETE TRANSACTION ---
    if (isset($_GET['delete_id'])) {
        $pdo->prepare("DELETE FROM TRANSACTIONS_LOCAL WHERE local_txn_id = ? AND user_local_id = ?")
            ->execute([$_GET['delete_id'], $user_id]);
        header("Location: transactions.php"); exit;
    }

} catch (PDOException $e) {
    die("CRUD Error: " . $e->getMessage());
}


// --- (B) READ DATA FOR PAGE DISPLAY ---
try {
    // 1. Get Accounts for filter dropdown
    $stmt_accounts = $pdo->prepare("SELECT local_account_id, account_name FROM ACCOUNTS_LOCAL WHERE user_local_id = ?");
    $stmt_accounts->execute([$user_id]);
    $accounts = $stmt_accounts->fetchAll(PDO::FETCH_ASSOC);

    // 2. Get Categories for filter dropdown
    $stmt_categories = $pdo->prepare("SELECT local_category_id, category_name, category_type FROM CATEGORIES_LOCAL WHERE user_local_id = ?");
    $stmt_categories->execute([$user_id]);
    $categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

    
    // --- Filter Logic ---
    $sql_filter_base = " WHERE user_local_id = ? ";
    $params_base = [$user_id];
    
    $sql_filter_joins = " WHERE T.user_local_id = ? ";
    $params_joins = [$user_id];
    
    // Apply filters from URL
    if(!empty($_GET['type']) && in_array($_GET['type'], ['INCOME', 'EXPENSE'])){
        $sql_filter_base .= " AND txn_type = ? ";
        $params_base[] = $_GET['type'];
        
        $sql_filter_joins .= " AND T.txn_type = ? ";
        $params_joins[] = $_GET['type'];
    }
    
    // (Add more 'if' blocks here for account, category, date...)


    // 3. Get Summary Data
    $stmt_income = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM TRANSACTIONS_LOCAL $sql_filter_base AND txn_type = 'INCOME'");
    $stmt_income->execute($params_base);
    $filtered_income = $stmt_income->fetchColumn();

    $stmt_expense = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM TRANSACTIONS_LOCAL $sql_filter_base AND txn_type = 'EXPENSE'");
    $stmt_expense->execute($params_base);
    $filtered_expense = $stmt_expense->fetchColumn();

    $filtered_net = $filtered_income - $filtered_expense;

    // 4. Get all transactions for the main table
    $stmt_tx = $pdo->prepare("
        SELECT 
            T.local_txn_id, T.txn_date, T.txn_type, T.amount, T.note,
            T.account_local_id, T.category_local_id,
            A.account_name,
            C.category_name
        FROM TRANSACTIONS_LOCAL T
        JOIN 
            ACCOUNTS_LOCAL A ON T.account_local_id = A.local_account_id
        JOIN 
            CATEGORIES_LOCAL C ON T.category_local_id = C.local_category_id
        $sql_filter_joins
        ORDER BY 
            T.txn_date DESC
    ");
    $stmt_tx->execute($params_joins);
    $transactions = $stmt_tx->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database read failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PFMS - Transactions</title>
  <link rel="icon" href="logo.jpeg" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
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
    .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
    .header h2 { font-weight: 600; color: #2d3436; }
    .btn-add { background: linear-gradient(90deg, #00b894, #019fef); border: none; color: white; font-weight: 500; border-radius: 12px; padding: 10px 25px; transition: all 0.3s ease; }
    .btn-add:hover { transform: translateY(-2px); background: linear-gradient(90deg, #01a17d, #1280df); }
    .card { background: rgba(255,255,255,0.5); backdrop-filter: blur(10px); border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border: none; }
    .summary-box { text-align: center; }
    .summary-box h5 { font-size: 1rem; font-weight: 500; color: #555; }
    .summary-box p { font-size: 1.5rem; font-weight: 700; }
    .text-income { color: #00b894; }
    .text-expense { color: #d63031; }
    .text-net { color: #0984e3; }
    th { background: #2575fc; color: #fff; padding: 15px; font-weight: 600; }
    td { padding: 14px 15px; color: #333; font-weight: 500; vertical-align: middle; }
    tr:nth-child(even) { background-color: rgba(255,255,255,0.4); }
    tr:hover { background-color: rgba(37,117,252,0.1); }
    .table-responsive { border-radius: 15px; overflow: hidden; }
    .modal-content { border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: none; }
    .modal-header { background: linear-gradient(90deg, #2575fc, #6a11cb); color: white; border-bottom: none; }
  </style>
</head>
<body>

  <?php include 'sidebar.php'; ?>

  <div class="main-content">
    <div class="header">
      <h2>Transactions</h2>
      <button class="btn-add" data-bs-toggle="modal" data-bs-target="#addTxModal">
        <i class="bi bi-plus-circle"></i> Add Transaction
      </button>
    </div>

    <div class="card mb-4">
      <div class="card-body p-4">
        <form method="GET" action="transactions.php">
            <div class="row g-3 align-items-end">
                <div class="col-md-3"><label class="form-label">Date Range</label><select class="form-select" name="date_range"><option value="all">All Time</option></select></div>
                <div class="col-md-2"><label class="form-label">Type</label><select class="form-select" name="type">
                    <option value="">All</option>
                    <option value="INCOME">Income</option>
                    <option value="EXPENSE">Expense</option>
                </select></div>
                <div class="col-md-3"><label class="form-label">Account</label><select class="form-select" name="account"><option value="">All</option>
                    <?php foreach($accounts as $acc): ?>
                        <option value="<?= $acc['local_account_id'] ?>"><?= htmlspecialchars($acc['account_name']) ?></option>
                    <?php endforeach; ?>
                </select></div>
                <div class="col-md-3"><label class="form-label">Category</label><select class="form-select" name="category"><option value="">All</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['local_category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                    <?php endforeach; ?>
                </select></div>
                <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button></div>
            </div>
        </form>
        <hr>
        <div class="row text-center">
          <div class="col-md-4 summary-box"><h5 class="text-uppercase">Filtered Income</h5><p class="text-income">$<?= number_format($filtered_income, 2); ?></p></div>
          <div class="col-md-4 summary-box"><h5 class="text-uppercase">Filtered Expenses</h5><p class="text-expense">$<?= number_format($filtered_expense, 2); ?></p></div>
          <div class="col-md-4 summary-box"><h5 class="text-uppercase">Net Flow</h5><p class="text-net">$<?= number_format($filtered_net, 2); ?></p></div>
        </div>
      </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-borderless table-hover align-middle mb-0">
            <thead class="table-primary">
                <tr>
                <th>Date</th><th>Account</th><th>Category</th><th>Type</th><th>Notes</th>
                <th class="text-end">Amount</th><th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $tx): ?>
                <tr>
                    <td><?= htmlspecialchars($tx['txn_date']); ?></td>
                    <td><?= htmlspecialchars($tx['account_name']); ?></td>
                    <td><?= htmlspecialchars($tx['category_name']); ?></td>
                    <td>
                        <?php if ($tx['txn_type'] == 'INCOME'): ?>
                            <span class="badge bg-success-subtle text-success-emphasis rounded-pill">Income</span>
                        <?php else: ?>
                            <span class="badge bg-danger-subtle text-danger-emphasis rounded-pill">Expense</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($tx['note']); ?></td>
                    <td class="text-end <?= $tx['txn_type'] == 'INCOME' ? 'text-income' : 'text-expense'; ?>">
                        <?= $tx['txn_type'] == 'INCOME' ? '+' : '-' ?>$<?= number_format($tx['amount'], 2); ?>
                    </td>
                    <td class="text-center">
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editTxModal"
                            onclick="editTransaction(
                                <?= $tx['local_txn_id']; ?>, '<?= $tx['txn_type']; ?>', <?= $tx['amount']; ?>, '<?= $tx['txn_date']; ?>', 
                                <?= $tx['account_local_id']; ?>, <?= $tx['category_local_id']; ?>, '<?= htmlspecialchars(addslashes($tx['note'])); ?>'
                            )">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="transactions.php?delete_id=<?= $tx['local_txn_id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to delete this transaction?');">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="7" class="text-center py-4">No transactions found.</td></tr>
                <?php endif; ?>
            </tbody>
            </table>
        </div>
    </div>
  </div>

  <div class="modal fade" id="addTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="addTxLabel">Add New Transaction</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="addTxForm" method="post" action="transactions.php">
            <div class="mb-3">
              <label class="form-label">Type</label>
              <select class="form-select" name="txn_type" required>
                <option value="Expense">Expense</option>
                <option value="Income">Income</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Amount ($)</label>
              <input type="number" step="0.01" class="form-control" name="amount" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Date</label>
              <input type="date" class="form-control" name="txn_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Account</label>
              <select class="form-select" name="account_local_id" required>
                <?php foreach($accounts as $acc): ?>
                    <option value="<?= $acc['local_account_id'] ?>"><?= htmlspecialchars($acc['account_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Category</label>
              <select class="form-select" name="category_local_id" required>
                <?php foreach($categories as $cat): ?>
                    <option value="<?= $cat['local_category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?> (<?= $cat['category_type'] ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Notes</label>
              <textarea class="form-control" name="note"></textarea>
            </div>
            <button type="submit" name="add_transaction" class="btn btn-primary w-100">Add Transaction</button>
          </form>
        </div>
      </div>
    </div>
  </div>
  
  <div class="modal fade" id="editTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="editTxLabel">Edit Transaction</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="editTxForm" method="post" action="transactions.php">
            <input type="hidden" id="editTxId" name="local_txn_id">
            <div class="mb-3">
              <label class="form-label">Type</label>
              <select class="form-select" id="editTxType" name="txn_type" required>
                <option value="Expense">Expense</option>
                <option value="Income">Income</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Amount ($)</label>
              <input type="number" step="0.01" class="form-control" id="editTxAmount" name="amount" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Date</label>
              <input type="date" class="form-control" id="editTxDate" name="txn_date" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Account</label>
              <select class="form-select" id="editTxAccount" name="account_local_id" required>
                <?php foreach($accounts as $acc): ?>
                    <option value="<?= $acc['local_account_id'] ?>"><?= htmlspecialchars($acc['account_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Category</label>
              <select class="form-select" id="editTxCategory" name="category_local_id" required>
                <?php foreach($categories as $cat): ?>
                    <option value="<?= $cat['local_category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?> (<?= $cat['category_type'] ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Notes</label>
              <textarea class="form-control" id="editTxNotes" name="note"></textarea>
            </div>
            <button type="submit" name="edit_transaction" class="btn btn-success w-100">Save Changes</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // This JS pre-fills the Edit modal
    function editTransaction(id, type, amount, date, account_id, category_id, notes) {
      document.getElementById('editTxId').value = id;
      // This line below ensures the dropdown matches the DB value (e.g. 'INCOME' or 'EXPENSE')
      document.getElementById('editTxType').value = type.charAt(0).toUpperCase() + type.slice(1).toLowerCase();
      document.getElementById('editTxAmount').value = amount;
      document.getElementById('editTxDate').value = date;
      document.getElementById('editTxAccount').value = account_id;
      document.getElementById('editTxCategory').value = category_id;
      document.getElementById('editTxNotes').value = notes.replace(/\\'/g, "'").replace(/\\"/g, '"');
    }
  </script>
</body>
</html>