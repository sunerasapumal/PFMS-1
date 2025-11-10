<?php
require_once 'check_auth.php'; // Check if user is logged in
require_once 'db.php';       // Get the $pdo database connection
// $user_id and $user_first_name are now available

// --- (B) READ DATA FOR PAGE DISPLAY ---
try {
    // 1. Quick Stats (This Month)
    $start_of_month = date('Y-m-01');
    $end_of_month = date('Y-m-t');

    $stmt_income = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM TRANSACTIONS_LOCAL WHERE user_local_id = ? AND txn_type = 'INCOME' AND txn_date BETWEEN ? AND ?");
    $stmt_income->execute([$user_id, $start_of_month, $end_of_month]);
    $monthly_income = $stmt_income->fetchColumn();

    $stmt_expense = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM TRANSACTIONS_LOCAL WHERE user_local_id = ? AND txn_type = 'EXPENSE' AND txn_date BETWEEN ? AND ?");
    $stmt_expense->execute([$user_id, $start_of_month, $end_of_month]);
    $monthly_expenses = $stmt_expense->fetchColumn();

    // 2. Quick Budgets (Get top 3 active budgets)
    $stmt_budgets = $pdo->prepare("
        SELECT C.category_name, B.budget_amount, COALESCE(SUM(T.amount), 0) AS spent_amount
        FROM BUDGETS_LOCAL B
        JOIN CATEGORIES_LOCAL C ON B.category_local_id = C.local_category_id
        LEFT JOIN TRANSACTIONS_LOCAL T ON B.category_local_id = T.category_local_id 
                                    AND T.user_local_id = B.user_local_id
                                    AND T.txn_type = 'EXPENSE'
                                    AND T.txn_date BETWEEN B.start_date AND B.end_date
        WHERE B.user_local_id = ? AND B.end_date >= date('now')
        GROUP BY B.local_budget_id, C.category_name, B.budget_amount
        ORDER BY B.end_date ASC
        LIMIT 3
    ");
    $stmt_budgets->execute([$user_id]);
    $quick_budgets = $stmt_budgets->fetchAll(PDO::FETCH_ASSOC);

    // 3. Quick Savings (Get top 3 goals)
    $stmt_goals = $pdo->prepare("SELECT goal_name, target_amount, current_amount FROM SAVINGS_GOALS_LOCAL WHERE user_local_id = ? ORDER BY current_amount DESC LIMIT 3");
    $stmt_goals->execute([$user_id]);
    $quick_goals = $stmt_goals->fetchAll(PDO::FETCH_ASSOC);

    // 4. Recent Transactions (Get last 5)
    $stmt_tx = $pdo->prepare("
        SELECT T.txn_date, T.txn_type, T.amount, C.category_name
        FROM TRANSACTIONS_LOCAL T
        JOIN CATEGORIES_LOCAL C ON T.category_local_id = C.local_category_id
        WHERE T.user_local_id = ?
        ORDER BY T.txn_date DESC, T.local_txn_id DESC
        LIMIT 5
    ");
    $stmt_tx->execute([$user_id]);
    $recent_transactions = $stmt_tx->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database read failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PFMS - Home</title>
  <link rel="icon" href="logo.jpeg" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

  <style>
    body {
      font-family: 'Poppins', sans-serif;
      display: flex;
      margin: 0;
      background: linear-gradient(135deg, #eef2f3, #dfe9f3);
    }

    /* Sidebar */
    .sidebar {
      width: 250px;
      background: linear-gradient(180deg, #6a11cb, #2575fc);
      color: white;
      height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding-top: 30px;
      position: fixed;
      top: 0;
      left: 0;
      box-shadow: 4px 0 15px rgba(0,0,0,0.15);
      border-radius: 0 20px 20px 0;
      z-index: 1000;
    }
    .logo { display: flex; align-items: center; margin-bottom: 40px; }
    .logo-text { font-size: 20px; font-weight: 600; }
    .nav-links { list-style: none; padding: 0; width: 100%; margin-top: 20px; }
    .nav-links li a { display: block; padding: 15px 30px; color: rgba(255,255,255,0.9); text-decoration: none; font-weight: 500; transition: 0.3s; border-left: 4px solid transparent; }
    .nav-links li a:hover,
    .nav-links li a.active { background: rgba(255,255,255,0.15); border-left: 4px solid #fff; color: #fff; backdrop-filter: blur(5px); }

    /* Main Content */
    .main-content {
      margin-left: 270px;
      padding: 40px;
      width: calc(100% - 270px);
    }
    
    .header-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    .welcome { font-size: 28px; font-weight: 600; color: #2d3436; margin: 0; }
    .subtext { font-size: 16px; color: #666; margin-bottom: 30px; }

    .card {
      background: rgba(255,255,255,0.5);
      backdrop-filter: blur(10px);
      border-radius: 15px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.1);
      border: none;
      height: 100%;
    }
    
    .card-header {
        background: transparent;
        border-bottom: 1px solid rgba(0,0,0,0.1);
        font-weight: 600;
        font-size: 18px;
        color: #2d3436;
    }

    /* Quick Actions */
    .btn-action {
        font-size: 16px;
        font-weight: 600;
        padding: 12px 25px;
        border-radius: 12px;
        transition: all 0.3s ease;
    }
    .btn-action i { margin-right: 8px; }

    /* Stat Cards */
    .stat-card {
        background: rgba(255,255,255,0.8);
        border-radius: 12px;
        padding: 15px;
        text-align: center;
        margin-bottom: 15px;
    }
    .stat-card-label { font-size: 14px; font-weight: 500; color: #555; }
    .stat-card-value { font-size: 22px; font-weight: 700; }
    .stat-card-value.income { color: #00b894; }
    .stat-card-value.expense { color: #d63031; }
    
    /* Progress Bar */
    .progress-label {
        display: flex;
        justify-content: space-between;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 5px;
    }
    .progress { height: 12px; border-radius: 6px; }

    /* Recent Transactions Table */
    .table {
        margin-bottom: 0;
        font-weight: 500;
    }
    .table th {
        font-weight: 600;
        color: #555;
    }
    .table td {
        vertical-align: middle;
    }
    .text-expense { color: #d63031; font-weight: 600; }
    .text-income { color: #00b894; font-weight: 600; }


    @media (max-width: 768px) {
      .main-content { margin-left: 0; }
      .sidebar { position: relative; width: 100%; height: auto; border-radius: 0; }
    }
  </style>
</head>
<body>

  <?php include 'sidebar.php'; ?>

  <div class="main-content">
  
    <div class="header-row">
        <h2 class="welcome">Welcome back, <?php echo htmlspecialchars($user_first_name); ?>!</h2>
        <a href="logout.php" class="btn btn-outline-danger">
            <i class="bi bi-box-arrow-right me-2"></i>Logout
        </a>
    </div>
    
    <p class="subtext">Here's a quick look at your financial hub.</p>

    <div class="row mb-4 g-3">
        <div class="col-md-auto">
            <a href="transactions.php" class="btn btn-primary btn-action w-100">
                <i class="bi bi-plus-circle-fill"></i>Add Expense
            </a>
        </div>
        <div class="col-md-auto">
            <a href="transactions.php" class="btn btn-success btn-action w-100">
                <i class="bi bi-graph-up-arrow"></i>Add Income
            </a>
        </div>
        <div class="col-md-auto ms-md-auto">
             <a href="reports.php" class="btn btn-outline-secondary btn-action w-100">
                <i class="bi bi-bar-chart-fill"></i>View Full Report
            </a>
        </div>
    </div>

    <div class="row g-4">
    
        <div class="col-lg-8">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header"><i class="bi bi-clipboard-data-fill me-2"></i>Budget Watch</div>
                        <div class="card-body">
                            <?php if (empty($quick_budgets)): ?>
                                <p class="text-muted text-center">No active budgets found.</p>
                            <?php endif; ?>
                            <?php foreach ($quick_budgets as $budget): 
                                $progress = 0;
                                if ($budget['budget_amount'] > 0) {
                                    $progress = ($budget['spent_amount'] / $budget['budget_amount']) * 100;
                                }
                                $barColor = $progress >= 100 ? "bg-danger" : ($progress > 75 ? "bg-warning" : "bg-primary");
                            ?>
                                <div class="mb-3">
                                    <div class="progress-label">
                                        <span><?php echo htmlspecialchars($budget['category_name']); ?></span>
                                        <span>$<?php echo number_format($budget['spent_amount'], 2); ?> / $<?php echo number_format($budget['budget_amount'], 2); ?></span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar <?php echo $barColor; ?>" role="progressbar" style="width: <?php echo min($progress, 100); ?>%" aria-valuenow="<?php echo $progress; ?>"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header"><i class="bi bi-piggy-bank-fill me-2"></i>Savings Goals</div>
                        <div class="card-body">
                            <?php if (empty($quick_goals)): ?>
                                <p class="text-muted text-center">No savings goals found.</p>
                            <?php endif; ?>
                            <?php foreach ($quick_goals as $goal): 
                                $progress = 0;
                                if ($goal['target_amount'] > 0) {
                                    $progress = ($goal['current_amount'] / $goal['target_amount']) * 100;
                                }
                            ?>
                                <div class="mb-3">
                                    <div class="progress-label">
                                        <span><?php echo htmlspecialchars($goal['goal_name']); ?></span>
                                        <span><?php echo round($progress); ?>%</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $progress; ?>%" aria-valuenow="<?php echo $progress; ?>"></div>
                                    </div>
                                    <div class="text-end text-muted small">
                                        $<?php echo number_format($goal['current_amount'], 2); ?> of $<?php echo number_format($goal['target_amount'], 2); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><i class="bi bi-calendar-month-fill me-2"></i>This Month's Summary</div>
                <div class="card-body">
                    <div class="stat-card">
                        <div class="stat-card-label">Income</div>
                        <div class="stat-card-value income">$<?php echo number_format($monthly_income, 2); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-label">Expenses</div>
                        <div class="stat-card-value expense">$<?php echo number_format($monthly_expenses, 2); ?></div>
                    </div>
                     <div class="stat-card bg-primary text-white">
                        <div class="stat-card-label text-white-75">Net</div>
                        <div class="stat-card-value text-white">$<?php echo number_format($monthly_income - $monthly_expenses, 2); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <h4 class="mt-5 mb-3 fw-semibold text-secondary">Recent Activity</h4>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_transactions)): ?>
                        <tr><td colspan="4" class="text-center text-muted">No transactions found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recent_transactions as $tx): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tx['txn_date']); ?></td>
                            <td><?php echo htmlspecialchars($tx['category_name']); ?></td>
                            <td>
                                <?php if ($tx['txn_type'] == 'Income'): ?>
                                    <span class="badge bg-success-subtle text-success-emphasis rounded-pill">Income</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis rounded-pill">Expense</span>
                                <?php endif; ?>
                            </td>
                            <td class="<?php echo $tx['txn_type'] == 'Income' ? 'text-income' : 'text-expense'; ?>">
                                <?php echo $tx['txn_type'] == 'Income' ? '+' : '-' ?>$<?php echo number_format($tx['amount'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>