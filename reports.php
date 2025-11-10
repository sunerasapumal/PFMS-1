<?php
require_once 'check_auth.php'; // Check if user is logged in
// $user_id is now available

// --- (B) READ DATA FROM ORACLE (using oci8 functions) ---
$totalIncome = 0;
$totalExpenses = 0;
$netBalance = 0;
$month_labels = []; $monthly_income_data = []; $monthly_expense_data = [];
$category_labels = []; $category_data = [];
$budgets = [];
$goals = [];
$forecast_labels = []; $forecast_data = [];

try {
    // 1. Manually connect using oci8 functions
    $ora_username = "system";
    $ora_password = "1234";
    $ora_connection_string = "localhost:1521/XE";
    
    $conn = oci_connect($ora_username, $ora_password, $ora_connection_string);
    
    if (!$conn) {
        $e = oci_error();
        throw new Exception("Oracle Connection Failed: " . $e['message']);
    }

    // 2. Prepare the PL/SQL procedure call
    $sql = "BEGIN GET_PFMS_REPORTS(:p_user_id, :p_summary_cursor, :p_monthly_cursor, :p_category_cursor, :p_budget_cursor, :p_savings_cursor, :p_forecast_cursor); END;";
    
    // 3. Parse the statement
    $stmt = oci_parse($conn, $sql);
    
    // 4. Bind the IN parameter (user_id)
    oci_bind_by_name($stmt, ':p_user_id', $user_id, -1, SQLT_INT);

    // 5. Bind all 6 OUT cursors
    $summary_cursor = oci_new_cursor($conn);
    $monthly_cursor = oci_new_cursor($conn);
    $category_cursor = oci_new_cursor($conn);
    $budget_cursor = oci_new_cursor($conn);
    $savings_cursor = oci_new_cursor($conn);
    $forecast_cursor = oci_new_cursor($conn);

    oci_bind_by_name($stmt, ':p_summary_cursor', $summary_cursor, -1, OCI_B_CURSOR);
    oci_bind_by_name($stmt, ':p_monthly_cursor', $monthly_cursor, -1, OCI_B_CURSOR);
    oci_bind_by_name($stmt, ':p_category_cursor', $category_cursor, -1, OCI_B_CURSOR);
    oci_bind_by_name($stmt, ':p_budget_cursor', $budget_cursor, -1, OCI_B_CURSOR);
    oci_bind_by_name($stmt, ':p_savings_cursor', $savings_cursor, -1, OCI_B_CURSOR);
    oci_bind_by_name($stmt, ':p_forecast_cursor', $forecast_cursor, -1, OCI_B_CURSOR);

    // 6. Execute the main statement
    oci_execute($stmt);

    // --- Now, execute and fetch data from each cursor ---

    // Report 1: Summary Cards
    oci_execute($summary_cursor);
    if ($summary = oci_fetch_assoc($summary_cursor)) {
        $totalIncome = $summary['TOTALINCOME'];
        $totalExpenses = $summary['TOTALEXPENSES'];
        $netBalance = $summary['NETBALANCE'];
    }

    // Report 2: Monthly Chart
    oci_execute($monthly_cursor);
    while ($row = oci_fetch_assoc($monthly_cursor)) {
        $month_labels[] = date('M', strtotime($row['MONTH'] . '-01'));
        $monthly_income_data[] = $row['MONTHLY_INCOME'];
        $monthly_expense_data[] = $row['MONTHLY_EXPENSE'];
    }

    // Report 3: Category Pie Chart
    oci_execute($category_cursor);
    while ($row = oci_fetch_assoc($category_cursor)) {
        $category_labels[] = $row['CATEGORY_NAME'];
        $category_data[] = $row['TOTAL'];
    }

    // Report 4: Budgets
    oci_execute($budget_cursor);
    while ($row = oci_fetch_assoc($budget_cursor)) {
        $budgets[] = $row;
    }

    // Report 5: Savings Goals
    oci_execute($savings_cursor);
    while ($row = oci_fetch_assoc($savings_cursor)) {
        $goals[] = $row;
    }
    
    // Report 6: Forecast
    oci_execute($forecast_cursor);
    while ($row = oci_fetch_assoc($forecast_cursor)) {
        $forecast_labels[] = $row['FORECAST_MONTH'];
        $forecast_data[] = $row['PROJECTED_SAVINGS'];
    }

    // 7. Free all resources
    oci_free_statement($summary_cursor);
    oci_free_statement($monthly_cursor);
    oci_free_statement($category_cursor);
    oci_free_statement($budget_cursor);
    oci_free_statement($savings_cursor);
    oci_free_statement($forecast_cursor);
    oci_free_statement($stmt);
    oci_close($conn);

} catch (Exception $e) {
    die("Database read failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PFMS - Reports</title>
  <link rel="icon" href="logo.jpeg" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
.summary-card { text-align: center; padding: 25px; }
.summary-card h3 { font-size: 18px; margin-bottom: 10px; color: #2d3436; font-weight: 500; }
.summary-card p { font-size: 26px; font-weight: 700; }
.card-income p { color: #00b894; }
.card-expense p { color: #d63031; }
.card-balance p { color: #0984e3; }
.progress-label { display: flex; justify-content: space-between; font-size: 14px; font-weight: 500; margin-bottom: 5px; }
.progress { height: 12px; border-radius: 6px; }
@media print {
    body { background: #fff; display: block; }
    .sidebar, #downloadPdfBtn { display: none; }
    .main-content { margin: 0; padding: 0; width: 100%; }
    .card { background: #fff !important; box-shadow: none; border: 1px solid #ddd; page-break-inside: avoid; }
    .card-body, .card-body canvas { max-height: 100% !important; width: 100% !important; }
}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark">Financial Reports (from Oracle)</h2>
        <button id="downloadPdfBtn" class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-download me-2"></i>Download as PDF
        </button>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card summary-card card-income">
                <h3>Total Income</h3>
                <p>$<?php echo number_format($totalIncome, 2); ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card summary-card card-expense">
                <h3>Total Expenses</h3>
                <p>$<?php echo number_format($totalExpenses, 2); ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card summary-card card-balance">
                <h3>Net Balance</h3>
                <p>$<?php echo number_format($netBalance, 2); ?></p>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><i class="bi bi-bar-chart-line-fill me-2"></i>Monthly Expenditure Analysis</div>
                <div class="card-body">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><i class="bi bi-pie-chart-fill me-2"></i>Expense Distribution</div>
                <div class="card-body" style="max-height: 400px; display: flex; justify-content: center; align-items: center;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-clipboard-data-fill me-2"></i>Active Budget Adherence</div>
                <div class="card-body">
                    <?php if (empty($budgets)): ?>
                        <p class="text-center text-muted">No active budgets found.</p>
                    <?php endif; ?>
                    <?php foreach ($budgets as $budget): 
                        $progress = 0;
                        if ($budget['BUDGET_AMOUNT'] > 0) { $progress = ($budget['SPENT_AMOUNT'] / $budget['BUDGET_AMOUNT']) * 100; }
                        $barColor = $progress >= 100 ? "bg-danger" : ($progress > 75 ? "bg-warning" : "bg-success");
                    ?>
                        <div class="mb-3">
                            <div class="progress-label">
                                <span><?php echo htmlspecialchars($budget['CATEGORY_NAME']); ?></span>
                                <span>$<?php echo number_format($budget['SPENT_AMOUNT'], 2); ?> / $<?php echo number_format($budget['BUDGET_AMOUNT'], 2); ?></span>
                            </div>
                            <div class="progress"><div class="progress-bar <?php echo $barColor; ?>" style="width: <?php echo min($progress, 100); ?>%"></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-piggy-bank-fill me-2"></i>Savings Goal Progress</div>
                <div class="card-body">
                    <?php if (empty($goals)): ?>
                        <p class="text-center text-muted">No savings goals found.</p>
                    <?php endif; ?>
                    <?php foreach ($goals as $goal): 
                        $progress = 0;
                        if ($goal['TARGET_AMOUNT'] > 0) { $progress = ($goal['CURRENT_AMOUNT'] / $goal['TARGET_AMOUNT']) * 100; }
                    ?>
                        <div class="mb-3">
                            <div class="progress-label">
                                <span><?php echo htmlspecialchars($goal['GOAL_NAME']); ?></span>
                                <span>$<?php echo number_format($goal['CURRENT_AMOUNT'], 2); ?> / $<?php echo number_format($goal['TARGET_AMOUNT'], 2); ?></span>
                            </div>
                            <div class="progress"><div class="progress-bar bg-primary" style="width: <?php echo $progress; ?>%"></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4 mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header"><i class="bi bi-graph-up-arrow me-2"></i>Forecasted Savings Trends (Next 6 Months)</div>
                <div class="card-body">
                    <canvas id="forecastChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Monthly Expenditure Chart (Bar)
    new Chart(document.getElementById('monthlyChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($month_labels); ?>,
            datasets: [
                { label: 'Income', data: <?php echo json_encode($monthly_income_data); ?>, backgroundColor: 'rgba(0, 184, 148, 0.6)' },
                { label: 'Expenses', data: <?php echo json_encode($monthly_expense_data); ?>, backgroundColor: 'rgba(214, 48, 49, 0.6)' }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true, ticks: { callback: (value) => '$' + value } } } }
    });

    // 2. Category Distribution Chart (Pie)
    new Chart(document.getElementById('categoryChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($category_labels); ?>,
            datasets: [{
                label: 'Expenses',
                data: <?php echo json_encode($category_data); ?>,
                backgroundColor: ['rgba(255, 99, 132, 0.8)', 'rgba(54, 162, 235, 0.8)', 'rgba(255, 206, 86, 0.8)', 'rgba(75, 192, 192, 0.8)', 'rgba(153, 102, 255, 0.8)', 'rgba(255, 159, 64, 0.8)'],
                hoverOffset: 4
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { padding: 15, boxWidth: 12 } } } }
    });

    // 3. Forecast Chart (Line) - NEW
    new Chart(document.getElementById('forecastChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($forecast_labels); ?>,
            datasets: [{
                label: 'Projected Savings',
                data: <?php echo json_encode($forecast_data); ?>,
                backgroundColor: 'rgba(37, 117, 252, 0.1)',
                borderColor: 'rgba(37, 117, 252, 1)',
                borderWidth: 3,
                fill: true,
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: false, ticks: { callback: (value) => '$' + value } }
            }
        }
    });
});
</script>

</body>
</html>