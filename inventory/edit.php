<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Edit Inventory Item';

// Get item ID
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($item_id <= 0) {
    toast('Invalid item ID', 'error');
    redirect('index.php');
}

// Get item details
$sql = "SELECT * FROM inventory WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $item_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Inventory item not found', 'error');
    redirect('index.php');
}

$item = mysqli_fetch_assoc($result);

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
        // Update inventory item
        $sql = "UPDATE inventory SET part_name = ?, part_number = ?, quantity = ?, price = ?, threshold = ?, supplier = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssidisi", $part_name, $part_number, $quantity, $price, $threshold, $supplier, $item_id);
        
        if (mysqli_stmt_execute($stmt)) {
            toast('Inventory item updated successfully', 'success');
            redirect('index.php');
        } else {
            toast('Error updating inventory item: ' . mysqli_error($conn), 'error');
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
        <h1 class="h3">Edit Inventory Item</h1>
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
        <form method="post" action="edit.php?id=<?php echo $item_id; ?>">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="part_name" class="form-label">Part Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="part_name" name="part_name" value="<?php echo $item['part_name']; ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="part_number" class="form-label">Part Number</label>
                    <input type="text" class="form-control" id="part_number" name="part_number" value="<?php echo $item['part_number']; ?>">
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="quantity" name="quantity" min="0" value="<?php echo $item['quantity']; ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                        <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" value="<?php echo $item['price']; ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="threshold" class="form-label">Low Stock Threshold <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="threshold" name="threshold" min="0" value="<?php echo $item['threshold']; ?>" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="supplier" class="form-label">Supplier</label>
                <input type="text" class="form-control" id="supplier" name="supplier" value="<?php echo $item['supplier']; ?>">
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Update Item</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>