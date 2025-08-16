<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Edit Job';

// Get job ID
$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($job_id <= 0) {
    toast('Invalid job ID', 'error');
    redirect('index.php');
}

// Get job details
$sql = "SELECT j.* FROM jobs j WHERE j.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Job not found', 'error');
    redirect('index.php');
}

$job = mysqli_fetch_assoc($result);

// Get customer details
$sql = "SELECT * FROM customers WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job['customer_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$customer = mysqli_fetch_assoc($result);

// Get device details
$sql = "SELECT * FROM devices WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job['device_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$device = mysqli_fetch_assoc($result);

// Get technicians for dropdown
$sql = "SELECT id, name FROM users WHERE role = 'technician' ORDER BY name ASC";
$result = mysqli_query($conn, $sql);
$technicians = [];
while ($row = mysqli_fetch_assoc($result)) {
    $technicians[] = $row;
}

// Get job parts
$sql = "SELECT jp.*, i.part_name, i.part_number FROM job_parts jp 
        JOIN inventory i ON jp.inventory_id = i.id 
        WHERE jp.job_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$job_parts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $job_parts[] = $row;
}

// Get inventory items
$sql = "SELECT id, part_name, part_number, price, quantity FROM inventory WHERE quantity > 0 ORDER BY part_name ASC";
$result = mysqli_query($conn, $sql);
$inventory_items = [];
while ($row = mysqli_fetch_assoc($result)) {
    $inventory_items[] = $row;
}

// Calculate parts total
$parts_total = 0;
foreach ($job_parts as $part) {
    $parts_total += ($part['quantity'] * $part['price']);
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $assigned_to = (int)$_POST['assigned_to'];
    $status = sanitize_input($_POST['status']);
    $estimated_cost = (float)$_POST['estimated_cost'];
    $actual_cost = (float)$_POST['actual_cost'];
    $advance_payment = (float)$_POST['advance_payment'];
    $notes = sanitize_input($_POST['notes']);
    $lock_code = sanitize_input($_POST['lock_code']);
    $service_charge = (float)$_POST['service_charge'];
    
    $parts = isset($_POST['parts']) ? $_POST['parts'] : [];
    
    // Validate input
    $errors = [];
    
    if (!in_array($status, ['pending', 'in_progress', 'ready', 'completed', 'cancelled'])) {
        $errors[] = 'Invalid status';
    }
    
    if ($service_charge < 0) {
        $errors[] = 'Service charge must be greater than or equal to 0';
    }
    
    // Validate parts
    if (!empty($parts)) {
        foreach ($parts as $part) {
            $part_id = (int)$part['id'];
            $quantity = (int)$part['quantity'];
            
            if ($part_id <= 0 || $quantity <= 0) {
                $errors[] = 'Invalid part selection';
                break;
            }
            
            // Check if part exists and has sufficient quantity
            $sql = "SELECT quantity FROM inventory WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $part_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if (mysqli_num_rows($result) == 0) {
                $errors[] = 'Invalid part selected';
                break;
            }
            
            $part_data = mysqli_fetch_assoc($result);
            
            // Check if this part is already in the job
            $existing_quantity = 0;
            foreach ($job_parts as $job_part) {
                if ($job_part['inventory_id'] == $part_id) {
                    $existing_quantity = $job_part['quantity'];
                    break;
                }
            }
            
            if ($part_data['quantity'] + $existing_quantity < $quantity) {
                $errors[] = 'Insufficient quantity for one or more parts';
                break;
            }
        }
    }
    
    if (empty($errors)) {
        // Begin transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Calculate total cost
            $new_parts_total = 0;
            foreach ($parts as $part) {
                $part_id = (int)$part['id'];
                $quantity = (int)$part['quantity'];
                
                // Get part price
                $sql = "SELECT price FROM inventory WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $part_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $part_data = mysqli_fetch_assoc($result);
                $new_parts_total += ($quantity * $part_data['price']);
            }
            
            $total_cost = $new_parts_total + $service_charge;
            
            // Update job
            $sql = "UPDATE jobs SET assigned_to = ?, status = ?, estimated_cost = ?, actual_cost = ?, advance_payment = ?, notes = ?, lock_code = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "isddsssi", $assigned_to, $status, $estimated_cost, $total_cost, $advance_payment, $notes, $lock_code, $job_id);
            mysqli_stmt_execute($stmt);
            
            // Update device
            $sql = "UPDATE devices SET brand = ?, model = ?, imei = ?, issue = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssssi", $device['brand'], $device['model'], $device['imei'], $device['issue'], $job['device_id']);
            mysqli_stmt_execute($stmt);
            
            // Process parts
            // Get existing parts
            $existing_parts = [];
            foreach ($job_parts as $part) {
                $existing_parts[$part['inventory_id']] = $part['quantity'];
            }
            
            // Process new parts
            foreach ($parts as $part) {
                $part_id = (int)$part['id'];
                $quantity = (int)$part['quantity'];
                
                // Get part price
                $sql = "SELECT price FROM inventory WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $part_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $part_data = mysqli_fetch_assoc($result);
                $price = $part_data['price'];
                
                // Check if part already exists in job
                if (isset($existing_parts[$part_id])) {
                    // Update existing part
                    $old_quantity = $existing_parts[$part_id];
                    $quantity_diff = $quantity - $old_quantity;
                    
                    // Update job_parts
                    $sql = "UPDATE job_parts SET quantity = ? WHERE job_id = ? AND inventory_id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "iii", $quantity, $job_id, $part_id);
                    mysqli_stmt_execute($stmt);
                    
                    // Update inventory quantity
                    $sql = "UPDATE inventory SET quantity = quantity - ? WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "ii", $quantity_diff, $part_id);
                    mysqli_stmt_execute($stmt);
                    
                    // Remove from existing parts
                    unset($existing_parts[$part_id]);
                } else {
                    // Add new part
                    $sql = "INSERT INTO job_parts (job_id, inventory_id, quantity, price) VALUES (?, ?, ?, ?)";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "iiid", $job_id, $part_id, $quantity, $price);
                    mysqli_stmt_execute($stmt);
                    
                    // Update inventory quantity
                    $sql = "UPDATE inventory SET quantity = quantity - ? WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "ii", $quantity, $part_id);
                    mysqli_stmt_execute($stmt);
                }
            }
            
            // Remove parts that are no longer needed
            foreach ($existing_parts as $part_id => $quantity) {
                // Remove from job_parts
                $sql = "DELETE FROM job_parts WHERE job_id = ? AND inventory_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ii", $job_id, $part_id);
                mysqli_stmt_execute($stmt);
                
                // Return to inventory
                $sql = "UPDATE inventory SET quantity = quantity + ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ii", $quantity, $part_id);
                mysqli_stmt_execute($stmt);
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            toast('Job updated successfully', 'success');
            redirect('view.php?id=' . $job_id);
        } catch (Exception $e) {
            // Rollback transaction
            mysqli_rollback($conn);
            toast('Error updating job: ' . $e->getMessage(), 'error');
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
        <h1 class="h3">Edit Job</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="view.php?id=<?php echo $job_id; ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Job
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Job Information</h5>
    </div>
    <div class="card-body">
        <form method="post" action="edit.php?id=<?php echo $job_id; ?>" id="jobForm">
            <!-- Customer Information -->
            <div class="mb-4">
                <h5>Customer Information</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" value="<?php echo $customer['name']; ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mobile</label>
                        <input type="text" class="form-control" value="<?php echo $customer['mobile']; ?>" readonly>
                    </div>
                </div>
            </div>
            
            <!-- Device Information -->
            <div class="mb-4">
                <h5>Device Information</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="device_brand" class="form-label">Brand</label>
                        <input type="text" class="form-control" id="device_brand" name="device_brand" value="<?php echo $device['brand']; ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label for="device_model" class="form-label">Model</label>
                        <input type="text" class="form-control" id="device_model" name="device_model" value="<?php echo $device['model']; ?>" readonly>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="device_imei" class="form-label">IMEI/Sr No</label>
                        <input type="text" class="form-control" id="device_imei" name="device_imei" value="<?php echo $device['imei']; ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label for="lock_code" class="form-label">Lock Code/Pattern</label>
                        <input type="text" class="form-control" id="lock_code" name="lock_code" value="<?php echo $job['lock_code']; ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="device_issue" class="form-label">Issue Description</label>
                    <textarea class="form-control" id="device_issue" name="device_issue" rows="2" readonly><?php echo $device['issue']; ?></textarea>
                </div>
            </div>
            
            <!-- Job Details -->
            <div class="mb-4">
                <h5>Job Details</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="assigned_to" class="form-label">Assigned To</label>
                        <select class="form-select" id="assigned_to" name="assigned_to">
                            <option value="">Select Technician</option>
                            <?php foreach ($technicians as $tech): ?>
                                <option value="<?php echo $tech['id']; ?>" <?php echo $job['assigned_to'] == $tech['id'] ? 'selected' : ''; ?>>
                                    <?php echo $tech['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="pending" <?php echo $job['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="in_progress" <?php echo $job['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="ready" <?php echo $job['status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                            <option value="completed" <?php echo $job['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $job['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="estimated_cost" class="form-label">Estimated Cost</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                            <input type="number" class="form-control" id="estimated_cost" name="estimated_cost" step="0.01" min="0" value="<?php echo $job['estimated_cost']; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="advance_payment" class="form-label">Advance Payment</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                            <input type="number" class="form-control" id="advance_payment" name="advance_payment" step="0.01" min="0" value="<?php echo $job['advance_payment']; ?>">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2"><?php echo $job['notes']; ?></textarea>
                </div>
            </div>
            
            <!-- Service Charge -->
            <div class="mb-4">
                <h5>Service Charge</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="service_charge" class="form-label">Service/Labor Charges</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                            <input type="number" class="form-control" id="service_charge" name="service_charge" step="0.01" min="0" value="<?php echo $job['actual_cost'] - $parts_total; ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Parts -->
            <div class="mb-4">
                <h5>Parts Used</h5>
                <div class="table-responsive">
                    <table class="table table-bordered" id="partsTable">
                        <thead>
                            <tr>
                                <th>Part</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($job_parts)): ?>
                                <tr>
                                    <td colspan="5" class="text-center">No parts added yet</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($job_parts as $part): ?>
                                    <tr>
                                        <td>
                                            <select class="form-select part-select">
                                                <option value="">Select Part</option>
                                                <?php foreach ($inventory_items as $item): ?>
                                                    <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['price']; ?>" data-quantity="<?php echo $item['quantity']; ?>" <?php echo $part['inventory_id'] == $item['id'] ? 'selected' : ''; ?>>
                                                        <?php echo $item['part_name'] . ' (' . $item['part_number'] . ') - ' . $item['quantity'] . ' in stock'; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control part-quantity" min="1" value="<?php echo $part['quantity']; ?>">
                                        </td>
                                        <td>
                                            <div class="input-group">
                                                <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                                                <input type="text" class="form-control part-price" readonly value="<?php echo $part['price']; ?>">
                                            </div>
                                        </td>
                                        <td>
                                            <div class="input-group">
                                                <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                                                <input type="text" class="form-control part-total" readonly value="<?php echo ($part['quantity'] * $part['price']); ?>">
                                            </div>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-danger remove-part">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end"><strong>Parts Total:</strong></td>
                                <td>
                                    <div class="input-group">
                                        <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                                        <input type="text" class="form-control" id="partsTotal" readonly value="<?php echo number_format($parts_total, 2); ?>">
                                    </div>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-success" id="addPartBtn">
                                        <i class="fas fa-plus"></i> Add Part
                                    </button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <!-- Total Calculation -->
            <div class="mb-4">
                <h5>Total Calculation</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tr>
                                    <td>Service Charge:</td>
                                    <td class="text-end"><?php echo get_setting('currency'); ?><span id="serviceChargeDisplay"><?php echo number_format($job['actual_cost'] - $parts_total, 2); ?></span></td>
                                </tr>
                                <tr>
                                    <td>Parts Total:</td>
                                    <td class="text-end"><?php echo get_setting('currency'); ?><span id="partsTotalDisplay"><?php echo number_format($parts_total, 2); ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Total Cost:</strong></td>
                                    <td class="text-end"><strong><?php echo get_setting('currency'); ?><span id="totalCostDisplay"><?php echo number_format($job['actual_cost'], 2); ?></span></strong></td>
                                </tr>
                                <tr>
                                    <td>Advance Payment:</td>
                                    <td class="text-end"><?php echo get_setting('currency'); ?><span id="advancePaymentDisplay"><?php echo number_format($job['advance_payment'], 2); ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Balance Due:</strong></td>
                                    <td class="text-end"><strong><?php echo get_setting('currency'); ?><span id="balanceDueDisplay"><?php echo number_format($job['actual_cost'] - $job['advance_payment'], 2); ?></span></strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Update Job</button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Parts functionality
    $(document).on('change', '.part-select', function() {
        const row = $(this).closest('tr');
        const selectedOption = $(this).find('option:selected');
        const price = selectedOption.data('price') || 0;
        const maxQuantity = selectedOption.data('quantity') || 0;
        
        row.find('.part-price').val(price.toFixed(2));
        row.find('.part-quantity').attr('max', maxQuantity);
        updatePartTotal(row);
        updatePartsTotal();
        updateTotalCalculation();
    });
    
    $(document).on('input', '.part-quantity', function() {
        updatePartTotal($(this).closest('tr'));
        updatePartsTotal();
        updateTotalCalculation();
    });
    
    $('#service_charge').on('input', function() {
        updateTotalCalculation();
    });
    
    $('#advance_payment').on('input', function() {
        updateTotalCalculation();
    });
    
    function updatePartTotal(row) {
        const quantity = parseFloat(row.find('.part-quantity').val()) || 0;
        const price = parseFloat(row.find('.part-price').val()) || 0;
        const total = quantity * price;
        
        row.find('.part-total').val(total.toFixed(2));
    }
    
    function updatePartsTotal() {
        let total = 0;
        $('.part-total').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        
        $('#partsTotal').val(total.toFixed(2));
        $('#partsTotalDisplay').text(total.toFixed(2));
    }
    
    function updateTotalCalculation() {
        const serviceCharge = parseFloat($('#service_charge').val()) || 0;
        const partsTotal = parseFloat($('#partsTotal').val()) || 0;
        const advancePayment = parseFloat($('#advance_payment').val()) || 0;
        
        const totalCost = serviceCharge + partsTotal;
        const balanceDue = totalCost - advancePayment;
        
        $('#serviceChargeDisplay').text(serviceCharge.toFixed(2));
        $('#partsTotalDisplay').text(partsTotal.toFixed(2));
        $('#totalCostDisplay').text(totalCost.toFixed(2));
        $('#advancePaymentDisplay').text(advancePayment.toFixed(2));
        $('#balanceDueDisplay').text(balanceDue.toFixed(2));
    }
    
    // Add new part row
    $('#addPartBtn').on('click', function() {
        const newRow = `
            <tr>
                <td>
                    <select class="form-select part-select">
                        <option value="">Select Part</option>
                        <?php foreach ($inventory_items as $item): ?>
                            <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['price']; ?>" data-quantity="<?php echo $item['quantity']; ?>">
                                <?php echo $item['part_name'] . ' (' . $item['part_number'] . ') - ' . $item['quantity'] . ' in stock'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control part-quantity" min="1" value="1">
                </td>
                <td>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                        <input type="text" class="form-control part-price" readonly>
                    </div>
                </td>
                <td>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                        <input type="text" class="form-control part-total" readonly>
                    </div>
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger remove-part">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        
        $('#partsTable tbody').append(newRow);
    });
    
    // Remove part row
    $(document).on('click', '.remove-part', function() {
        $(this).closest('tr').remove();
        updatePartsTotal();
        updateTotalCalculation();
    });
    
    // Form submission
    $('#jobForm').on('submit', function(e) {
        // Collect parts data
        const partsData = [];
        $('#partsTable tbody tr').each(function() {
            const partId = $(this).find('.part-select').val();
            const quantity = $(this).find('.part-quantity').val();
            
            if (partId && quantity) {
                partsData.push({
                    id: partId,
                    quantity: quantity
                });
            }
        });
        
        // Add parts data to form
        let partsInput = '';
        partsData.forEach((part, index) => {
            partsInput += `<input type="hidden" name="parts[${index}][id]" value="${part.id}">`;
            partsInput += `<input type="hidden" name="parts[${index}][quantity]" value="${part.quantity}">`;
        });
        
        $(this).append(partsInput);
        
        return true;
    });
    
    // Initialize calculations
    updateTotalCalculation();
});
</script>

<?php include '../includes/footer.php'; ?>