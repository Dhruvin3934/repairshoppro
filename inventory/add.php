<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Add Inventory Item';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $part_name = sanitize_input($_POST['part_name']);
    $part_number = sanitize_input($_POST['part_number']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    $threshold = (int)$_POST['threshold'];
    $supplier = sanitize_input($_POST['supplier']);
    
    // Validate input
    $errors = [];
    
    if (empty($part_name)) {
        $errors[] = 'Part name is required';
    }
    
    if ($quantity < 0) {
        $errors[] = 'Quantity must be a positive number';
    }
    
    if ($price < 0) {
        $errors[] = 'Price must be a positive number';
    }
    
    if ($threshold < 0) {
        $errors[] = 'Threshold must be a positive number';
    }
    
    if (empty($errors)) {
        // Insert inventory item
        $sql = "INSERT INTO inventory (part_name, part_number, quantity, price, threshold, supplier) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssidis", $part_name, $part_number, $quantity, $price, $threshold, $supplier);
        
        if (mysqli_stmt_execute($stmt)) {
            toast('Inventory item added successfully', 'success');
            redirect('index.php');
        } else {
            toast('Error adding inventory item: ' . mysqli_error($conn), 'error');
        }
    } else {
        foreach ($errors as $error) {
            toast($error, 'error');
        }
    }
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Add Inventory Item</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Inventory
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Item Information</h5>
    </div>
    <div class="card-body">
        <form method="post" action="add.php">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="part_name" class="form-label">Part Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="part_name" name="part_name" required>
                </div>
                <div class="col-md-6">
                    <label for="part_number" class="form-label">Part Number</label>
                    <input type="text" class="form-control" id="part_number" name="part_number">
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="quantity" name="quantity" min="0" required>
                </div>
                <div class="col-md-4">
                    <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                        <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="threshold" class="form-label">Low Stock Threshold <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="threshold" name="threshold" min="0" value="5" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="supplier" class="form-label">Supplier</label>
                <input type="text" class="form-control" id="supplier" name="supplier">
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Save Item</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>