<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Edit Warranty';

// Get warranty ID
$warranty_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($warranty_id <= 0) {
    toast('Invalid warranty ID', 'error');
    redirect('index.php');
}

// Get warranty details
$sql = "SELECT w.*, c.name as customer_name, d.brand, d.model, j.id as job_id 
        FROM warranties w 
        JOIN customers c ON w.customer_id = c.id 
        JOIN devices d ON w.device_id = d.id 
        JOIN jobs j ON w.job_id = j.id 
        WHERE w.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $warranty_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Warranty not found', 'error');
    redirect('index.php');
}

$warranty = mysqli_fetch_assoc($result);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $duration = (int)$_POST['duration'];
    $expiry_date = sanitize_input($_POST['expiry_date']);
    $notes = sanitize_input($_POST['notes']);
    $status = sanitize_input($_POST['status']);
    
    // Validate input
    $errors = [];
    
    if ($duration <= 0) {
        $errors[] = 'Duration must be greater than 0';
    }
    
    if (empty($expiry_date)) {
        $errors[] = 'Expiry date is required';
    }
    
    if (!in_array($status, ['active', 'expired', 'claimed'])) {
        $errors[] = 'Invalid status';
    }
    
    if (empty($errors)) {
        // Update warranty
        $sql = "UPDATE warranties SET duration = ?, expiry_date = ?, notes = ?, status = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isssi", $duration, $expiry_date, $notes, $status, $warranty_id);
        
        if (mysqli_stmt_execute($stmt)) {
            toast('Warranty updated successfully', 'success');
            redirect('view.php?id=' . $warranty_id);
        } else {
            toast('Error updating warranty: ' . mysqli_error($conn), 'error');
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
        <h1 class="h3">Edit Warranty</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="view.php?id=<?php echo $warranty_id; ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Warranty
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Warranty Information</h5>
    </div>
    <div class="card-body">
        <form method="post" action="edit.php?id=<?php echo $warranty_id; ?>">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Customer</label>
                    <input type="text" class="form-control" value="<?php echo $warranty['customer_name']; ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Device</label>
                    <input type="text" class="form-control" value="<?php echo $warranty['brand'] . ' ' . $warranty['model']; ?>" readonly>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="duration" class="form-label">Duration (days) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="duration" name="duration" min="1" value="<?php echo $warranty['duration']; ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="expiry_date" class="form-label">Expiry Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="expiry_date" name="expiry_date" value="<?php echo $warranty['expiry_date']; ?>" required>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="active" <?php echo $warranty['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="expired" <?php echo $warranty['status'] == 'expired' ? 'selected' : ''; ?>>Expired</option>
                        <option value="claimed" <?php echo $warranty['status'] == 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="notes" class="form-label">Notes</label>
                <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo $warranty['notes']; ?></textarea>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Update Warranty</button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Calculate expiry date based on duration
    function calculateExpiryDate() {
        const duration = parseInt($('#duration').val()) || 0;
        if (duration > 0) {
            const today = new Date();
            const expiryDate = new Date(today);
            expiryDate.setDate(today.getDate() + duration);
            
            const year = expiryDate.getFullYear();
            const month = String(expiryDate.getMonth() + 1).padStart(2, '0');
            const day = String(expiryDate.getDate()).padStart(2, '0');
            
            $('#expiry_date').val(`${year}-${month}-${day}`);
        }
    }
    
    // Event listeners
    $('#duration').on('input', calculateExpiryDate);
});
</script>

<?php include '../includes/footer.php'; ?>