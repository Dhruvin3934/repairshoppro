<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Edit Transaction';

// Get transaction ID
$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($transaction_id <= 0) {
    toast('Invalid transaction ID', 'error');
    redirect('index.php');
}

// Get transaction details
$sql = "SELECT * FROM transactions WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $transaction_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Transaction not found', 'error');
    redirect('index.php');
}

$transaction = mysqli_fetch_assoc($result);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = sanitize_input($_POST['type']);
    $category = sanitize_input($_POST['category']);
    $amount = (float)$_POST['amount'];
    $description = sanitize_input($_POST['description']);
    $date = sanitize_input($_POST['date']);
    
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
        // Update transaction
        $sql = "UPDATE transactions SET type = ?, category = ?, amount = ?, description = ?, date = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssdssi", $type, $category, $amount, $description, $date, $transaction_id);
        
        if (mysqli_stmt_execute($stmt)) {
            toast('Transaction updated successfully', 'success');
            redirect('index.php');
        } else {
            toast('Error updating transaction: ' . mysqli_error($conn), 'error');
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
        <h1 class="h3">Edit Transaction</h1>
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
        <form method="post" action="edit.php?id=<?php echo $transaction_id; ?>">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="type" class="form-label">Type <span class="text-danger">*</span></label>
                    <select class="form-select" id="type" name="type" required>
                        <option value="">Select Type</option>
                        <option value="income" <?php echo $transaction['type'] == 'income' ? 'selected' : ''; ?>>Income</option>
                        <option value="expense" <?php echo $transaction['type'] == 'expense' ? 'selected' : ''; ?>>Expense</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="category" name="category" value="<?php echo $transaction['category']; ?>" list="categoryList" required>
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
                        <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" value="<?php echo $transaction['amount']; ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="date" name="date" value="<?php echo $transaction['date']; ?>" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="2"><?php echo $transaction['description']; ?></textarea>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Update Transaction</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>