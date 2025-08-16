<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Add Transaction';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = sanitize_input($_POST['type']);
    $category = sanitize_input($_POST['category']);
    $amount = (float)$_POST['amount'];
    $description = sanitize_input($_POST['description']);
    $date = sanitize_input($_POST['date']);
    $user_id = $_SESSION['user_id'];
    
    // Validate input
    $errors = [];
    
    if (!in_array($type, ['income', 'expense'])) {
        $errors[] = 'Invalid transaction type';
    }
    
    if (empty($category)) {
        $errors[] = 'Category is required';
    }
    
    if ($amount <= 0) {
        $errors[] = 'Amount must be greater than 0';
    }
    
    if (empty($date)) {
        $errors[] = 'Date is required';
    }
    
    if (empty($errors)) {
        // Insert transaction
        $sql = "INSERT INTO transactions (type, category, amount, description, date, user_id) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssdssi", $type, $category, $amount, $description, $date, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            toast('Transaction added successfully', 'success');
            redirect('index.php');
        } else {
            toast('Error adding transaction: ' . mysqli_error($conn), 'error');
        }
    } else {
        foreach ($errors as $error) {
            toast($error, 'error');
        }
    }
}

// Get unique categories for suggestions
$sql = "SELECT DISTINCT category FROM transactions ORDER BY category ASC";
$result = mysqli_query($conn, $sql);
$categories = [];
while ($row = mysqli_fetch_assoc($result)) {
    $categories[] = $row['category'];
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Add Transaction</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Cashbook
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Transaction Information</h5>
    </div>
    <div class="card-body">
        <form method="post" action="add.php">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="type" class="form-label">Type <span class="text-danger">*</span></label>
                    <select class="form-select" id="type" name="type" required>
                        <option value="">Select Type</option>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="category" name="category" list="categoryList" required>
                    <datalist id="categoryList">
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category; ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                        <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="2"></textarea>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Add Transaction</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>