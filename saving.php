<?php
session_start();
// Example data (replace with DB query)
$goals = [
    ["id"=>1, "name"=>"New Laptop", "target_amount"=>1200, "current_amount"=>700],
    ["id"=>2, "name"=>"Vacation", "target_amount"=>2000, "current_amount"=>800],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PFMS - Savings Goals</title>
  <link rel="icon" href="logo.jpeg" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet" />
  <style>
    /* Using styles from your accounts.php */
    body { font-family: 'Poppins', sans-serif; display: flex; margin: 0; background: linear-gradient(135deg, #eef2f3, #dfe9f3); }
    .sidebar { width: 250px; background: linear-gradient(180deg, #6a11cb, #2575fc); color: white; height: 100vh; display: flex; flex-direction: column; align-items: center; padding-top: 30px; position: fixed; top: 0; left: 0; box-shadow: 4px 0 15px rgba(0,0,0,0.15); border-radius: 0 20px 20px 0; }
    .logo { display: flex; align-items: center; margin-bottom: 40px; }
    .logo img { width: 50px; height: 50px; border-radius: 50%; margin-right: 10px; border: 2px solid white; }
    .logo-text { font-size: 20px; font-weight: 600; }
    .nav-links { list-style: none; padding: 0; width: 100%; margin-top: 20px; }
    .nav-links li a { display: block; padding: 15px 30px; color: rgba(255,255,255,0.9); text-decoration: none; font-weight: 500; transition: 0.3s; border-left: 4px solid transparent; }
    .nav-links li a:hover, .nav-links li a.active { background: rgba(255,255,255,0.15); border-left: 4px solid #fff; color: #fff; backdrop-filter: blur(5px); }
    .main-content { margin-left: 270px; padding: 40px; width: 100%; }
    .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
    .header h2 { font-weight: 600; color: #2d3436; }
    .btn-add { background: linear-gradient(90deg, #00b894, #019fef); border: none; color: white; font-weight: 500; border-radius: 12px; padding: 10px 25px; transition: all 0.3s ease; }
    .btn-add:hover { transform: translateY(-2px); background: linear-gradient(90deg, #01a17d, #1280df); }
    
    /* Using styles from budget.php */
    .goal-card { background: rgba(255,255,255,0.5); backdrop-filter: blur(10px); border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); padding: 20px; margin-bottom: 20px; }
    .goal-card h5 { font-weight: 600; }
    .progress { height: 20px; border-radius: 10px; }
    .progress-bar { font-weight: 600; background-color: #00b894; }
  </style>
</head>
<body>

  <?php include 'sidebar.php'; ?>

  <div class="main-content">
    <div class="header">
      <h2>Savings Goals</h2>
      <button class="btn-add" data-bs-toggle="modal" data-bs-target="#addGoalModal">🎯 Create New Goal</button>
    </div>

    <div class="goal-list">
      <?php foreach ($goals as $goal): 
        $remaining = $goal['target_amount'] - $goal['current_amount'];
        $progress = ($goal['current_amount'] / $goal['target_amount']) * 100;
      ?>
        <div class="goal-card">
          <div class="d-flex justify-content-between mb-1">
            <h5><?= htmlspecialchars($goal['name']); ?></h5>
            <span class="fw-bold">$<?= number_format($goal['current_amount'], 2); ?> / $<?= number_format($goal['target_amount'], 2); ?></span>
          </div>
          <div class="progress mb-2">
            <div class="progress-bar" role="progressbar" style="width: <?= $progress; ?>%" aria-valuenow="<?= $progress; ?>" aria-valuemin="0" aria-valuemax="100"><?= round($progress); ?>%</div>
          </div>
          <div class="d-flex justify-content-between">
            <small class="text-success fw-medium">$<?= number_format($remaining, 2); ?> Left to save</small>
            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addSavingsModal">Add/Withdraw</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="modal fade" id="addGoalModal" tabindex="-1" aria-labelledby="addGoalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 id="addGoalLabel">Create New Savings Goal</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form>
            <div class="mb-3">
              <label class="form-label">Goal Name</label>
              <input type="text" class="form-control" placeholder="Ex: New Laptop" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Target Amount ($)</label>
              <input type="number" step="0.01" class="form-control" placeholder="1200" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Target Date (Optional)</label>
              <input type="date" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary w-100">Create Goal</button>
          </form>
        </div>
      </div>
    </div>
  </div>
  
  <div class="modal fade" id="addSavingsModal" tabindex="-1" aria-labelledby="addSavingsLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 id="addSavingsLabel">Add/Withdraw Savings</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form>
            <div class="mb-3">
              <label class="form-label">Amount ($)</label>
              <input type="number" step="0.01" class="form-control" required>
              <small>Use a negative number for withdrawals (e.g., -50)</small>
            </div>
            <div class="mb-3">
              <label class="form-label">Date</label>
              <input type="date" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-success w-100">Update Savings</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>