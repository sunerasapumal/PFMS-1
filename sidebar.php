<div class="sidebar">
    <div class="logo">
      <span class="logo-text">PFMS</span>
    </div>

    <ul class="nav-links">
      
      <li><a href="home.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'home.php') ? 'active' : ''; ?>">Home</a></li>
      <li><a href="accounts.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'accounts.php') ? 'active' : ''; ?>">Accounts</a></li>
      <li><a href="categories.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>">Categories</a></li>
      <li><a href="transactions.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'transactions.php') ? 'active' : ''; ?>">Transactions</a></li>
      
      <li><a href="budget.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'budget.php') ? 'active' : ''; ?>">Budget</a></li>
      <li><a href="savingsgoal.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'savingsgoal.php') ? 'active' : ''; ?>">Savings Goals</a></li>

      <li><a href="reports.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'reports.php') ? 'active' : ''; ?>">Reports</a></li>
      <li><a href="sync.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'sync.php') ? 'active' : ''; ?>">Backup/Sync</a></li>
      <li><a href="profile.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>">Profile</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
</div>