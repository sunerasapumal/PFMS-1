<?php
require_once 'check_auth.php'; // Check if user is logged in
require_once 'db.php';       // Get the $pdo database connection
// $user_id is now available from check_auth.php

// --- (A) C.R.U.D. OPERATIONS ---
try {
    // --- ADD BUDGET ---
    if (isset($_POST['add_budget'])) {
        $pdo->prepare("INSERT INTO BUDGETS_LOCAL (user_local_id, category_local_id, budget_amount, start_date, end_date) 
                       VALUES (?, ?, ?, ?, ?)")
            ->execute([$user_id, $_POST['category_local_id'], $_POST['budget_amount'], $_POST['start_date'], $_POST['end_date']]);
        
        header("Location: budget.php"); exit;
    }

    // --- EDIT BUDGET ---
    if (isset($_POST['edit_budget'])) {
        $pdo->prepare("UPDATE BUDGETS_LOCAL SET category_local_id = ?, budget_amount = ?, start_date = ?, end_date = ? 
                       WHERE local_budget_id = ? AND user_local_id = ?")
            ->execute([$_POST['category_local_id'], $_POST['budget_amount'], $_POST['start_date'], $_POST['end_date'], $_POST['local_budget_id'], $user_id]);
        
        header("Location: budget.php"); exit;
    }

    // --- DELETE BUDGET ---
    if (isset($_GET['delete_id'])) {
        $pdo->prepare("DELETE FROM BUDGETS_LOCAL WHERE local_budget_id = ? AND user_local_id = ?")
            ->execute([$_GET['delete_id'], $user_id]);
        
        header("Location: budget.php"); exit;
    }

} catch (PDOException $e) {
    die("CRUD Error: " . $e->getMessage());
}


// --- (B) READ DATA FOR PAGE DISPLAY ---
try {
    // 1. Get all EXPENSE categories for the dropdowns
    $stmt_cats = $pdo->prepare("SELECT local_category_id, category_name FROM CATEGORIES_LOCAL WHERE user_local_id = ? AND category_type = 'Expense'");
    $stmt_cats->execute([$user_id]);
    $expense_categories = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

    // 2. Get all budgets AND calculate the spent amount for each
    $stmt_budgets = $pdo->prepare("
        SELECT 
            B.local_budget_id,
            B.budget_amount,
            B.start_date,
            B.end_date,
            C.local_category_id,
            C.category_name,
            COALESCE(SUM(T.amount), 0) AS spent_amount
        FROM 
            BUDGETS_LOCAL B
        JOIN 
            CATEGORIES_LOCAL C ON B.category_local_id = C.local_category_id
        LEFT JOIN 
            TRANSACTIONS_LOCAL T ON B.category_local_id = T.category_local_id 
                                AND T.user_local_id = B.user_local_id
                                AND T.txn_type = 'EXPENSE'
                                AND T.txn_date BETWEEN B.start_date AND B.end_date
        WHERE 
            B.user_local_id = ?
        GROUP BY 
            B.local_budget_id, B.budget_amount, B.start_date, B.end_date, C.category_name
        ORDER BY 
            B.end_date DESC
    ");
    $stmt_budgets->execute([$user_id]);
    $budgets = $stmt_budgets->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database read failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PFMS - Budget</title>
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
    .modal-content { border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: none; }
    .modal-header { background: linear-gradient(90deg, #2575fc, #6a11cb); color: white; border-bottom: none; }

    /* Budget Card Styles */
    .budget-card { 
        background: rgba(255,255,255,0.5); 
        backdrop-filter: blur(10px); 
        border-radius: 15px; 
        box-shadow: 0 8px 25px rgba(0,0,0,0.1); 
        padding: 20px; 
        margin-bottom: 20px; 
    }
    .budget-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid rgba(0,0,0,0.1);
        padding-bottom: 10px;
        margin-bottom: 15px;
    }
    .budget-card-header h5 { font-weight: 600; margin: 0; }
    .budget-card-header .btn-group { float: right; }
    .progress-label {
        display: flex;
        justify-content: space-between;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 5px;
    }
    .progress { height: 20px; border-radius: 10px; }
  </style>
</head>
<body>

  <?php include 'sidebar.php'; ?>

  <div class="main-content">
    <div class="header">
      <h2>Budget Monitoring</h2>
      <button class="btn-add" data-bs-toggle="modal" data-bs-target="#addBudgetModal">
        <i class="bi bi-plus-circle"></i> Set New Budget
      </button>
    </div>

    <div class="budget-list">
      <?php if (empty($budgets)): ?>
          <p class="text-center text-muted">No budgets set. Click "Set New Budget" to get started.</p>
      <?php endif; ?>

      <?php foreach ($budgets as $budget): 
        // Calculate progress
        $remaining = $budget['budget_amount'] - $budget['spent_amount'];
        $progress = 0;
        if ($budget['budget_amount'] > 0) {
            $progress = ($budget['spent_amount'] / $budget['budget_amount']) * 100;
        }
        
        $barColor = "bg-success"; // Green
        if ($progress > 75) $barColor = "bg-warning"; // Yellow
        if ($progress >= 100) {
            $barColor = "bg-danger"; // Red
            $progress = 100; // Cap at 100%
        }
      ?>
        <div class="budget-card">
          <div class="budget-card-header">
            <div>
                <h5><?php echo htmlspecialchars($budget['category_name']); ?></h5>
                <small class="text-muted"><?php echo date("M j, Y", strtotime($budget['start_date'])); ?> to <?php echo date("M j, Y", strtotime($budget['end_date'])); ?></small>
            </div>
            <div class="btn-group">
            
              <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editBudgetModal"
                onclick="editBudget(<?php echo $budget['local_budget_id']; ?>, <?php echo $budget['local_category_id']; ?>, <?php echo $budget['budget_amount']; ?>, '<?php echo $budget['start_date']; ?>', '<?php echo $budget['end_date']; ?>')">
                <i class="bi bi-pencil"></i>
              </button>
              
              <a href="budget.php?delete_id=<?php echo $budget['local_budget_id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to delete this budget?')">
                <i class="bi bi-trash"></i>
              </a>
            </div>
          </div>
          
          <div class="progress-label">
            <span>Spent: <strong>$<?php echo number_format($budget['spent_amount'], 2); ?></strong></span>
            <span>Budget: <strong>$<?php echo number_format($budget['budget_amount'], 2); ?></strong></span>
          </div>
          <div class="progress mb-2">
            <div class="progress-bar <?php echo $barColor; ?>" role="progressbar" style="width: <?php echo $progress; ?>%" aria-valuenow="<?php echo $progress; ?>"></div>
          </div>
          <div class="text-end">
            <?php if ($remaining >= 0): ?>
              <small class="text-success fw-medium"><strong>$<?php echo number_format($remaining, 2); ?> Remaining</strong></small>
            <?php else: ?>
              <small class="text-danger fw-bold"><strong>$<?php echo number_format(abs($remaining), 2); ?> Over Budget</strong></small>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="modal fade" id="addBudgetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="addBudgetLabel">Set New Budget</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="addBudgetForm" method="post" action="budget.php">
            <div class="mb-3">
              <label class="form-label">Category (Expense Only)</label>
              <select class="form-select" name="category_local_id" required>
                <?php foreach($expense_categories as $cat): ?>
                    <option value="<?php echo $cat['local_category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Budget Amount ($)</label>
              <input type="number" step="0.01" class="form-control" name="budget_amount" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" class="form-control" name="start_date" value="<?php echo date('Y-m-01'); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">End Date</label>
                    <input type="date" class="form-control" name="end_date" value="<?php echo date('Y-m-t'); ?>" required>
                </div>
            </div>
            <button type="submit" name="add_budget" class="btn btn-primary w-100">Set Budget</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="editBudgetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="editBudgetLabel">Edit Budget</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="editBudgetForm" method="post" action="budget.php">
            <input type="hidden" id="editBudgetId" name="local_budget_id">
            <div class="mb-3">
              <label class="form-label">Category (Expense Only)</label>
              <select class="form-select" id="editBudgetCategory" name="category_local_id" required>
                <?php foreach($expense_categories as $cat): ?>
                    <option value="<?php echo $cat['local_category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                <?php endforeach; ?>
              </Sselect>
            </div>
            <div class="mb-3">
              <label class="form-label">Budget Amount ($)</label>
              <input type="number" step="0.01" class="form-control" id="editBudgetAmount" name="budget_amount" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="editStartDate" name="start_date" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">End Date</label>
                    <input type="date" class="form-control" id="editEndDate" name="end_date" required>
                </div>
            </div>
            <button type="submit" name="edit_budget" class="btn btn-success w-100">Save Changes</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // This JS pre-fills the Edit modal
    function editBudget(id, category_id, amount, start, end) {
      document.getElementById('editBudgetId').value = id;
      document.getElementById('editBudgetCategory').value = category_id;
      document.getElementById('editBudgetAmount').value = amount;
      document.getElementById('editStartDate').value = start;
      document.getElementById('editEndDate').value = end;
    }
  </script>
</body>
</html>