<?php
require_once 'check_auth.php'; // Check if user is logged in
require_once 'db.php';       // Get the $pdo database connection

// --- (A) HANDLE FORM SUBMISSIONS (C.R.U.D.) ---

try {
    // --- ADD CATEGORY ---
    if (isset($_POST['add_category'])) {
        $pdo->prepare("INSERT INTO CATEGORIES_LOCAL (user_local_id, category_name, category_type) VALUES (?, ?, ?)")
            ->execute([$user_id, $_POST['categoryName'], $_POST['categoryType']]);
        
        header("Location: categories.php"); exit;
    }

    // --- EDIT CATEGORY ---
    if (isset($_POST['edit_category'])) {
        $pdo->prepare("UPDATE CATEGORIES_LOCAL SET category_name = ?, category_type = ? WHERE local_category_id = ? AND user_local_id = ?")
            ->execute([$_POST['categoryName'], $_POST['categoryType'], $_POST['local_category_id'], $user_id]);
        
        header("Location: categories.php"); exit;
    }

    // --- DELETE CATEGORY ---
    if (isset($_GET['delete_id'])) {
        // "ON DELETE CASCADE" in the database schema will handle deleting related transactions.
        $pdo->prepare("DELETE FROM CATEGORIES_LOCAL WHERE local_category_id = ? AND user_local_id = ?")
            ->execute([$_GET['delete_id'], $user_id]);
        
        header("Location: categories.php"); exit;
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}


// --- (B) READ DATA FOR PAGE DISPLAY ---

try {
    // Get all categories for this user, split into two arrays
    $stmt = $pdo->prepare("SELECT * FROM CATEGORIES_LOCAL WHERE user_local_id = ? ORDER BY category_name");
    $stmt->execute([$user_id]);
    
    $income_categories = [];
    $expense_categories = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['category_type'] == 'Income') {
            $income_categories[] = $row;
        } else {
            $expense_categories[] = $row;
        }
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PFMS - Categories</title>
  <link rel="icon" href="logo.jpeg" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    /* Your existing CSS from categories.php */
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
    .category-card { background: rgba(255,255,255,0.6); backdrop-filter: blur(10px); border: none; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); height: 100%; }
    .category-card-header { background: rgba(255,255,255,0.3); border-bottom: 1px solid rgba(0,0,0,0.1); font-size: 1.2rem; font-weight: 600; padding: 1.25rem; }
    .header-income { color: #00b894; }
    .header-expense { color: #d63031; }
    .list-group-item { background: transparent; border-color: rgba(0,0,0,0.08); font-weight: 500; color: #333; padding: 1rem 1.25rem; }
    .list-group-item .btn { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
    .modal-content { border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: none; }
    .modal-header { background: linear-gradient(90deg, #2575fc, #6a11cb); color: white; border-bottom: none; }
  </style>
</head>
<body>

  <?php include 'sidebar.php'; ?>

  <div class="main-content">
    <div class="header">
      <h2>Manage Categories</h2>
      <button class="btn-add" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="bi bi-plus-circle"></i> Add New Category
      </button>
    </div>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="category-card">
          <div class="category-card-header header-income"><i class="bi bi-graph-up-arrow"></i> Income Categories</div>
          <ul class="list-group list-group-flush">
            <?php if (empty($income_categories)): ?>
                <li class="list-group-item text-muted">No income categories found.</li>
            <?php endif; ?>
            <?php foreach ($income_categories as $cat): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= htmlspecialchars($cat['category_name']); ?>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editCategoryModal"
                          onclick="editCategory(<?= $cat['local_category_id']; ?>, '<?= htmlspecialchars($cat['category_name']); ?>', '<?= $cat['category_type']; ?>')">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="categories.php?delete_id=<?= $cat['local_category_id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to delete this category?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="category-card">
          <div class="category-card-header header-expense"><i class="bi bi-graph-down-arrow"></i> Expense Categories</div>
          <ul class="list-group list-group-flush">
            <?php if (empty($expense_categories)): ?>
                <li class="list-group-item text-muted">No expense categories found.</li>
            <?php endif; ?>
            <?php foreach ($expense_categories as $cat): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= htmlspecialchars($cat['category_name']); ?>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editCategoryModal"
                          onclick="editCategory(<?= $cat['local_category_id']; ?>, '<?= htmlspecialchars($cat['category_name']); ?>', '<?= $cat['category_type']; ?>')">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="categories.php?delete_id=<?= $cat['local_category_id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to delete this category?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="addCategoryLabel">Add New Category</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="addCategoryForm" method="post" action="categories.php">
            <div class="mb-3">
              <label class="form-label">Category Name</label>
              <input type="text" class="form-control" name="categoryName" placeholder="Ex: Groceries" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Type</label>
              <select name="categoryType" class="form-select" required>
                <option value="Expense">Expense</option>
                <option value="Income">Income</option>
              </select>
            </div>
            <button type="submit" name="add_category" class="btn btn-primary w-100">Add Category</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header"><h5 id="editCategoryLabel">Edit Category</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <form id="editCategoryForm" method="post" action="categories.php">
            <input type="hidden" id="editCategoryId" name="local_category_id">
            <div class="mb-3">
              <label class="form-label">Category Name</label>
              <input type="text" class="form-control" id="editCategoryName" name="categoryName" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Type</label>
              <select id="editCategoryType" name="categoryType" class="form-select" required>
                <option value="Expense">Expense</option>
                <option value="Income">Income</option>
              </select>
            </div>
            <button type="submit" name="edit_category" class="btn btn-success w-100">Save Changes</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // This JS pre-fills the Edit modal
    function editCategory(id, name, type) {
      document.getElementById('editCategoryId').value = id;
      document.getElementById('editCategoryName').value = name;
      document.getElementById('editCategoryType').value = type;
    }
  </script>
</body>
</html>