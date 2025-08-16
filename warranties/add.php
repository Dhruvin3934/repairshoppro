<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Add Warranty';

// Get job ID if provided
$job_id = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;

// If job ID is provided, get job details
if ($job_id > 0) {
    $sql = "SELECT j.*, c.id as customer_id, c.name as customer_name, d.id as device_id, d.brand, d.model 
            FROM jobs j 
            JOIN customers c ON j.customer_id = c.id 
            JOIN devices d ON j.device_id = d.id 
            WHERE j.id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $job_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        $job = mysqli_fetch_assoc($result);
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = (int)$_POST['customer_id'];
    $device_id = (int)$_POST['device_id'];
    $job_id = (int)$_POST['job_id'];
    $duration = (int)$_POST['duration'];
    $expiry_date = sanitize_input($_POST['expiry_date']);
    $notes = sanitize_input($_POST['notes']);
    
    // Validate input
    $errors = [];
    
    if ($customer_id <= 0) {
        $errors[] = 'Invalid customer selected';
    }
    
    if ($device_id <= 0) {
        $errors[] = 'Invalid device selected';
    }
    
    if ($job_id <= 0) {
        $errors[] = 'Invalid job selected';
    }
    
    if ($duration <= 0) {
        $errors[] = 'Duration must be greater than 0';
    }
    
    if (empty($expiry_date)) {
        $errors[] = 'Expiry date is required';
    }
    
    if (empty($errors)) {
        // Insert warranty
        $sql = "INSERT INTO warranties (customer_id, device_id, job_id, duration, expiry_date, notes) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iiisss", $customer_id, $device_id, $job_id, $duration, $expiry_date, $notes);
        
        if (mysqli_stmt_execute($stmt)) {
            toast('Warranty added successfully', 'success');
            redirect('index.php');
        } else {
            toast('Error adding warranty: ' . mysqli_error($conn), 'error');
        }
    } else {
        foreach ($errors as $error) {
            toast($error, 'error');
        }
    }
}

// Get customers for dropdown
$sql = "SELECT id, name, mobile FROM customers ORDER BY name ASC";
$result = mysqli_query($conn, $sql);
$customers = [];
while ($row = mysqli_fetch_assoc($result)) {
    $customers[] = $row;
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Add Warranty</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Warranties
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Warranty Information</h5>
    </div>
    <div class="card-body">
        <form method="post" action="add.php">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                    <select class="form-select" id="customer_id" name="customer_id" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>" <?php echo isset($job) && $job['customer_id'] == $customer['id'] ? 'selected' : ''; ?>>
                                <?php echo $customer['name'] . ' - ' . $customer['mobile']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="job_id" class="form-label">Job <span class="text-danger">*</span></label>
                    <select class="form-select" id="job_id" name="job_id" required>
                        <option value="">Select Job</option>
                        <?php if (isset($job)): ?>
                            <option value="<?php echo $job['id']; ?>" selected>#<?php echo $job['id']; ?> - <?php echo $job['brand'] . ' ' . $job['model']; ?></option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            
            <input type="hidden" id="device_id" name="device_id" value="<?php echo isset($job) ? $job['device_id'] : ''; ?>">
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="duration" class="form-label">Duration (days) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="duration" name="duration" min="1" value="90" required>
                </div>
                <div class="col-md-6">
                    <label for="expiry_date" class="form-label">Expiry Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="expiry_date" name="expiry_date" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="notes" class="form-label">Notes</label>
                <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Add Warranty</button>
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
    
    // Load jobs when customer is selected
    $('#customer_id').on('change', function() {
        const customerId = $(this).val();
        
        if (customerId) {
            $.ajax({
                url: 'get_jobs.php',
                type: 'POST',
                data: { customer_id: customerId },
                dataType: 'json',
                success: function(response) {
                    $('#job_id').empty().append('<option value="">Select Job</option>');
                    
                    response.forEach(function(job) {
                        $('#job_id').append(`<option value="${job.id}">#${job.id} - ${job.brand} ${job.model}</option>`);
                    });
                    
                    // Auto-select if job was pre-selected
                    <?php if (isset($job)): ?>
                    $('#job_id').val(<?php echo $job['id']; ?>);
                    <?php endif; ?>
                }
            });
        } else {
            $('#job_id').empty().append('<option value="">Select Job</option>');
        }
    });
    
    // Load device info when job is selected
    $('#job_id').on('change', function() {
        const jobId = $(this).val();
        
        if (jobId) {
            $.ajax({
                url: 'get_device.php',
                type: 'POST',
                data: { job_id: jobId },
                dataType: 'json',
                success: function(response) {
                    $('#device_id').val(response.device_id);
                }
            });
        } else {
            $('#device_id').val('');
        }
    });
    
    // Event listeners
    $('#duration').on('input', calculateExpiryDate);
    
    // Initialize
    <?php if (isset($job)): ?>
    calculateExpiryDate();
    <?php endif; ?>
});
</script>

<?php include '../includes/footer.php'; ?>