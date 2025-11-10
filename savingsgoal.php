<?php
require_once 'check_auth.php'; // Check if user is logged in
require_once 'db.php';       // Get the $pdo database connection
// $user_id is now available from check_auth.php

// --- (A) C.R.U.D. OPERATIONS ---
try {
    // --- ADD GOAL ---
    if (isset($_POST['add_goal'])) {
        $target_date = empty($_POST['targetDate']) ? null : $_POST['targetDate'];
        
        $pdo->prepare("INSERT INTO SAVINGS_GOALS_LOCAL (user_local_id, goal_name, target_amount, target_date) VALUES (?, ?, ?, ?)")
            ->execute([$user_id, $_POST['goalName'], $_POST['targetAmount'], $target_date]);
        
        header("Location: savingsgoal.php"); exit;
    }

    // --- EDIT GOAL ---
    if (isset($_POST['edit_goal'])) {
        $target_date = empty($_POST['targetDate']) ? null : $_POST['targetDate'];

        $pdo->prepare("UPDATE SAVINGS_GOALS_LOCAL SET goal_name = ?, target_amount = ?, target_date = ? WHERE local_goal_id = ? AND user_local_id = ?")
            ->execute([$_POST['goalName'], $_POST['targetAmount'], $target_date, $_POST['local_goal_id'], $user_id]);
        
        header("Location: savingsgoal.php"); exit;
    }

    // --- DELETE GOAL ---
    if (isset($_GET['delete_id'])) {
        // "ON DELETE CASCADE" in your schema will automatically delete related savings_transactions
        $pdo->prepare("DELETE FROM SAVINGS_GOALS_LOCAL WHERE local_goal_id = ? AND user_local_id = ?")
            ->execute([$_GET['delete_id'], $user_id]);
        
        header("Location: savingsgoal.php"); exit;
    }

    // --- ADD/WITHDRAW SAVINGS (Multi-step) ---
    if (isset($_POST['add_saving_tx'])) {
        $goal_id = $_POST['local_goal_id'];
        $amount = $_POST['amount'];
        $date = $_POST['date'];
        
        // 1. Insert the transaction record
        $pdo->prepare("INSERT INTO SAVINGS_TRANSACTIONS_LOCAL (goal_local_id, user_local_id, amount, transaction_date) VALUES (?, ?, ?, ?)")
            ->execute([$goal_id, $user_id, $amount, $date]);
        
        // 2. Update the goal's current_amount
        // Using "current_amount + ?" automatically handles negative numbers (withdrawals)
        $pdo->prepare("UPDATE SAVINGS_GOALS_LOCAL SET current_amount = current_amount + ? WHERE local_goal_id = ? AND user_local_id = ?")
            ->execute([$amount, $goal_id, $user_id]);
            
        header("Location: savingsgoal.php"); exit;
    }

} catch (PDOException $e) {
    die("CRUD Error: " . $e->getMessage());
}


// --- (B) READ DATA FOR PAGE DISPLAY ---
try {
    // Get all savings goals for this user
    $stmt = $pdo->prepare("SELECT * FROM SAVINGS_GOALS_LOCAL WHERE user_local_id = ? ORDER BY target_date ASC");
    $stmt->execute([$user_id]);
    $goals = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database read failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PFMS - Savings Goals</title>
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
    .goal-card { background: rgba(255,255,255,0.6); backdrop-filter: blur(10px); border: none; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); transition: transform 0.3s, box-shadow 0.3s; display: flex; flex-direction: column; height: 100%; }
    .goal-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.15); }
    .goal-card-header { background: rgba(255,255,255,0.3); border-bottom: 1px solid rgba(0,0,0,0.1); padding: 1.25rem; }
    .goal-card-header h5 { font-weight: 600; color: #2d3436; margin-bottom: 0; }
    .goal-card-body { padding: 1.5rem; flex-grow: 1; }
    .progress-label { display: flex; justify-content: space-between; font-size: 14px; font-weight: 500; margin-bottom: 8px; }
    .progress-label-amount { font-weight: 600; }
    .progress-label-percent { font-weight: 600; color: #2575fc; }
    .progress { height: 16px; border-radius: 8px; }
    .progress-bar { background: linear-gradient(90deg, #2575fc, #6a11cb); }
    .goal-details { font-size: 14px; color: #555; margin-top: 15px; }
    .goal-card-footer { background: transparent; border-top: 1px solid rgba(0,0,0,0.05); padding: 1rem 1.5rem; display: flex; gap: 10px; }
    .modal-content { border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: none; }
    .modal-header { background: linear-gradient(90deg, #2575fc, #6a11cb); color: white; border-bottom: none; }
  </style>
</head>
<body>

  <?php include 'sidebar.php'; ?>

  <div class="main-content">
    <div class="header">
      <h2>Savings Goals</h2>
      <button class="btn-add" data-bs-toggle="modal" data-bs-target="#addGoalModal">
        <i class="bi bi-plus-circle"></i> Create New Goal
      </button>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
      <?php foreach ($goals as $goal): 
        // Calculate progress
        $progress = 0;
        if ($goal['target_amount'] > 0) {
            $progress = ($goal['current_amount'] / $goal['target_amount']) * 100;
        }
        $remaining = $goal['target_amount'] - $goal['current_amount'];
      ?>
        <div class="col">
          <div class="goal-card">
            <div class="goal-card-header">
              <h5><?php echo htmlspecialchars($goal['goal_name']); ?></h5>
            </div>
            <div class="goal-card-body">
              <div class="progress-label">
                <span class="progress-label-amount">
                  $<?php echo number_format($goal['current_amount'], 2); ?> / $<?php echo number_format($goal['target_amount'], 2); ?>
                </span>
                <span class="progress-label-percent"><?php echo round($progress); ?>%</span>
              </div>
              <div class="progress">
                <div class="progress-bar" role="progressbar" style="width: <?php echo $progress; ?>%" aria-valuenow="<?php echo $progress; ?>"></div>
              </div>
              
              <div class="goal-details">
                <strong><i class="bi bi-cash-coin text-success"></i> Remaining:</strong> $<?php echo number_format($remaining, 2); ?>
                <?php if ($goal['target_date']): ?>
                    <br><strong><i class="bi bi-calendar-check text-primary"></i> Target:</strong> <?php echo date("M j, Y", strtotime($goal['target_date'])); ?>
                <?php endif; ?>
              </div>
            </div>

            <div class="goal-card-footer">
              <button class="btn btn-success flex-grow-1" onclick="openSavingsTxModal(<?php echo $goal['local_goal_id']; ?>)">
                <i class="bi bi-arrow-down-up"></i> Deposit/Withdraw
              </button>
              <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editGoalModal" 
                onclick="editGoal(<?php echo $goal['local_goal_id']; ?>, '<?php echo htmlspecialchars(addslashes($goal['goal_name'])); ?>', <?php echo $goal['target_amount']; ?>, '<?php echo $goal['target_date']; ?>')">
                <i class="bi bi-pencil"></i>
              </button>
              <a href="savingsgoal.php?delete_id=<?php echo $goal['local_goal_id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to delete this goal?')">
                <i class="bi bi-trash"></i>
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      
      <?php if (empty($goals)): ?>
          <div class="col-12">
              <p class="text-center text-muted">No savings goals found. Click "Create New Goal" to get started.</p>
          </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="modal fade" id="addGoalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="addGoalLabel">Create New Savings Goal</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="addGoalForm" method="post" action="savingsgoal.php">
            <div class="mb-3">
              <label class="form-label">Goal Name</label>
              <input type="text" class="form-control" name="goalName" placeholder="Ex: New Laptop" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Target Amount ($)</label>
              <input type="number" step="0.01" class="form-control" name="targetAmount" placeholder="1200" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Target Date (Optional)</label>
              <input type="date" class="form-control" name="targetDate">
            </div>
            <button type="submit" name="add_goal" class="btn btn-primary w-100">Create Goal</button>
          </form>
        </div>
      </div>
    </div>
  </div>
  
  <div class="modal fade" id="editGoalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="editGoalLabel">Edit Savings Goal</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="editGoalForm" method="post" action="savingsgoal.php">
            <input type="hidden" id="editGoalId" name="local_goal_id">
            <div class="mb-3">
              <label class="form-label">Goal Name</label>
              <input type="text" class="form-control" id="editGoalName" name="goalName" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Target Amount ($)</label>
              <input type="number" step="0.01" class="form-control" id="editTargetAmount" name="targetAmount" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Target Date (Optional)</label>
              <input type="date" class="form-control" id="editTargetDate" name="targetDate">
            </div>
            <button type="submit" name="edit_goal" class="btn btn-success w-100">Save Changes</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="savingsTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="savingsTxLabel">Deposit/Withdraw Savings</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body p-4"> 
          <form id="savingsTxForm" method="post" action="savingsgoal.php">
            <input type="hidden" id="txGoalId" name="local_goal_id">
            <div class="mb-3">
              <label class="form-label">Amount ($)</label>
              <input type="number" step="0.01" class="form-control" name="amount" required>
              <div class="form-text">Enter a positive number to deposit (e.g., 50) or a negative number to withdraw (e.g., -20).</div>
            </div>
            <div class="mb-3">
              <label class="form-label">Date</label>
              <input type="date" class="form-control" name="date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <button type="submit" name="add_saving_tx" class="btn btn-success w-100">Update Savings</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function openSavingsTxModal(goalId) {
      // Set the hidden goal ID in the modal
      document.getElementById('txGoalId').value = goalId;
      // Show the modal
      var myModal = new bootstrap.Modal(document.getElementById('savingsTxModal'));
      myModal.show();
    }

    function editGoal(id, name, targetAmount, targetDate) {
      // Pre-fill the edit modal
      document.getElementById('editGoalId').value = id;
      document.getElementById('editGoalName').value = name.replace(/\\'/g, "'").replace(/\\"/g, '"');
      document.getElementById('editTargetAmount').value = targetAmount;
      document.getElementById('editTargetDate').value = targetDate;
    }

    // All form submission simulations are removed
    // as the forms now post to PHP.
  </script>
</body>
</html>