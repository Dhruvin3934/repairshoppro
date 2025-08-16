<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Create Invoice';

// Get job ID
$job_id = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;

if ($job_id <= 0) {
    toast('Invalid job ID', 'error');
    redirect('index.php');
}

// Get job details
$sql = "SELECT j.*, c.name as customer_name, c.mobile as customer_mobile, c.email as customer_email, 
               c.address, d.brand, d.model, d.imei 
        FROM jobs j 
        JOIN customers c ON j.customer_id = c.id 
        JOIN devices d ON j.device_id = d.id 
        WHERE j.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Job not found', 'error');
    redirect('index.php');
}

$job = mysqli_fetch_assoc($result);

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

// Calculate parts total
$parts_total = 0;
foreach ($job_parts as $part) {
    $parts_total += ($part['quantity'] * $part['price']);
}

// Check if invoice already exists for this job
$sql = "SELECT id FROM invoices WHERE job_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    toast('Invoice already exists for this job', 'error');
    redirect('view.php?id=' . mysqli_fetch_assoc($result)['id']);
}

// Get settings
$gst_enabled = get_setting('gst_enabled') == '1';
$gst_rate = (float)get_setting('gst_rate');
$discount_enabled = get_setting('discount_enabled') == '1';
$default_discount_type = get_setting('default_discount_type');
$max_discount_percentage = (float)get_setting('max_discount_percentage');
$max_discount_flat = (float)get_setting('max_discount_flat');

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = (float)$_POST['amount'];
    $discount_type = sanitize_input($_POST['discount_type']);
    $discount_value = (float)$_POST['discount_value'];
    $gst_amount = 0;
    $total_amount = 0;
    
    // Validate input
    $errors = [];
    
    if ($amount <= 0) {
        $errors[] = 'Amount must be greater than 0';
    }
    
    // Validate discount
    if ($discount_enabled && $discount_value > 0) {
        if ($discount_type == 'percentage' && $discount_value > $max_discount_percentage) {
            $errors[] = "Discount percentage cannot exceed {$max_discount_percentage}%";
        } elseif ($discount_type == 'flat' && $discount_value > $max_discount_flat) {
            $errors[] = "Flat discount cannot exceed " . format_currency($max_discount_flat);
        }
    }
    
    if (empty($errors)) {
        // Calculate discount
        $discount_amount = 0;
        if ($discount_enabled && $discount_value > 0) {
            if ($discount_type == 'percentage') {
                $discount_amount = ($amount * $discount_value) / 100;
            } else {
                $discount_amount = $discount_value;
            }
        }
        
        // Calculate subtotal
        $subtotal = $amount - $discount_amount;
        
        // Calculate GST
        if ($gst_enabled) {
            $gst_amount = ($subtotal * $gst_rate) / 100;
        }
        
        // Calculate total
        $total_amount = $subtotal + $gst_amount;
        
        // Generate invoice number
        $invoice_number = generate_invoice_number();
        
        // Create invoice
        $sql = "INSERT INTO invoices (job_id, invoice_number, amount, discount_type, discount_value, gst_amount, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'unpaid')";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isdsddd", $job_id, $invoice_number, $amount, $discount_type, $discount_value, $gst_amount, $total_amount);
        
        if (mysqli_stmt_execute($stmt)) {
            $invoice_id = mysqli_insert_id($conn);
            toast('Invoice created successfully', 'success');
            redirect('view.php?id=' . $invoice_id);
        } else {
            toast('Error creating invoice: ' . mysqli_error($conn), 'error');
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
        <h1 class="h3">Create Invoice</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="../jobs/view.php?id=<?php echo $job_id; ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Job
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Invoice Information</h5>
    </div>
    <div class="card-body">
        <form method="post" action="add.php?job_id=<?php echo $job_id; ?>">
            <!-- Customer Information -->
            <div class="mb-4">
                <h5>Customer Information</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" value="<?php echo $job['customer_name']; ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mobile</label>
                        <input type="text" class="form-control" value="<?php echo $job['customer_mobile']; ?>" readonly>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="text" class="form-control" value="<?php echo $job['customer_email'] ?: 'Not provided'; ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Address</label>
                        <input type="text" class="form-control" value="<?php echo $job['address'] ?: 'Not provided'; ?>" readonly>
                    </div>
                </div>
            </div>
            
            <!-- Job Information -->
            <div class="mb-4">
                <h5>Job Information</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Job ID</label>
                        <input type="text" class="form-control" value="#<?php echo $job_id; ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Device</label>
                        <input type="text" class="form-control" value="<?php echo $job['brand'] . ' ' . $job['model']; ?>" readonly>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Parts Used</label>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Part Name</th>
                                    <th>Part Number</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($job_parts as $part): ?>
                                    <tr>
                                        <td><?php echo $part['part_name']; ?></td>
                                        <td><?php echo $part['part_number']; ?></td>
                                        <td><?php echo $part['quantity']; ?></td>
                                        <td><?php echo format_currency($part['price']); ?></td>
                                        <td><?php echo format_currency($part['quantity'] * $part['price']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-end"><strong>Total:</strong></td>
                                    <td><strong><?php echo format_currency($parts_total); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Invoice Details -->
            <div class="mb-4">
                <h5>Invoice Details</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                            <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" value="<?php echo $job['actual_cost'] ?: $job['estimated_cost'] ?: $parts_total; ?>" required>
                        </div>
                    </div>
                </div>
                
                <?php if ($discount_enabled): ?>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="discount_type" class="form-label">Discount Type</label>
                        <select class="form-select" id="discount_type" name="discount_type">
                            <option value="percentage" <?php echo $default_discount_type == 'percentage' ? 'selected' : ''; ?>>Percentage</option>
                            <option value="flat" <?php echo $default_discount_type == 'flat' ? 'selected' : ''; ?>>Flat Amount</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="discount_value" class="form-label">Discount Value</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="discount_value" name="discount_value" step="0.01" min="0" value="0">
                            <span class="input-group-text discount-type-text">%</span>
                        </div>
                        <small class="form-text text-muted">
                            Maximum: <?php echo $default_discount_type == 'percentage' ? $max_discount_percentage . '%' : format_currency($max_discount_flat); ?>
                        </small>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($gst_enabled): ?>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">GST Rate</label>
                        <div class="input-group">
                            <input type="text" class="form-control" value="<?php echo $gst_rate; ?>" readonly>
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">GST Amount</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                            <input type="text" class="form-control" id="gst_amount" readonly value="0.00">
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Total Amount</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                            <input type="text" class="form-control" id="total_amount" readonly value="0.00">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Create Invoice</button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Update discount type text
    function updateDiscountTypeText() {
        const discountType = $('#discount_type').val();
        $('.discount-type-text').text(discountType === 'percentage' ? '%' : get_setting('currency'));
    }
    
    // Calculate totals
    function calculateTotals() {
        const amount = parseFloat($('#amount').val()) || 0;
        const discountType = $('#discount_type').val();
        const discountValue = parseFloat($('#discount_value').val()) || 0;
        
        // Calculate discount
        let discountAmount = 0;
        if (discountValue > 0) {
            if (discountType === 'percentage') {
                discountAmount = (amount * discountValue) / 100;
            } else {
                discountAmount = discountValue;
            }
        }
        
        // Calculate subtotal
        const subtotal = amount - discountAmount;
        
        // Calculate GST
        let gstAmount = 0;
        <?php if ($gst_enabled): ?>
        const gstRate = <?php echo $gst_rate; ?>;
        gstAmount = (subtotal * gstRate) / 100;
        $('#gst_amount').val(gstAmount.toFixed(2));
        <?php endif; ?>
        
        // Calculate total
        const totalAmount = subtotal + gstAmount;
        $('#total_amount').val(totalAmount.toFixed(2));
    }
    
    // Event listeners
    $('#discount_type').on('change', function() {
        updateDiscountTypeText();
        calculateTotals();
    });
    
    $('#amount, #discount_value').on('input', function() {
        calculateTotals();
    });
    
    // Initialize
    updateDiscountTypeText();
    calculateTotals();
});
</script>

<?php include '../includes/footer.php'; ?>