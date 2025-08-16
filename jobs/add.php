<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'New Job';

// Get technicians for dropdown
$sql = "SELECT id, name FROM users WHERE role = 'technician' ORDER BY name ASC";
$result = mysqli_query($conn, $sql);
$technicians = [];
while ($row = mysqli_fetch_assoc($result)) {
    $technicians[] = $row;
}

// Get inventory items
$sql = "SELECT id, part_name, part_number, price, quantity FROM inventory WHERE quantity > 0 ORDER BY part_name ASC";
$result = mysqli_query($conn, $sql);
$inventory_items = [];
while ($row = mysqli_fetch_assoc($result)) {
    $inventory_items[] = $row;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get customer information based on selection
    $customer_id = (int)$_POST['customer_id'];
    $new_customer_name = '';
    $new_customer_mobile = '';
    $new_customer_email = '';
    $new_customer_address = '';
    
    if ($customer_id > 0) {
        // Using existing customer
        $sql = "SELECT id FROM customers WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $customer_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) == 0) {
            $errors[] = 'Invalid customer selected';
        }
    } else {
        // Adding new customer - get values from form
        $new_customer_name = sanitize_input($_POST['customer_search']); // Get from search field
        $new_customer_mobile = sanitize_input($_POST['new_customer_mobile']);
        $new_customer_email = sanitize_input($_POST['new_customer_email']);
        $new_customer_address = sanitize_input($_POST['new_customer_address']);
        
        if (empty($new_customer_name)) {
            $errors[] = 'Customer name is required';
        }
        
        if (empty($new_customer_mobile)) {
            $errors[] = 'Customer mobile number is required';
        } elseif (!preg_match('/^[0-9]{10,15}$/', $new_customer_mobile)) {
            $errors[] = 'Invalid mobile number format';
        } else {
            // Check if mobile already exists
            $sql = "SELECT id FROM customers WHERE mobile = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "s", $new_customer_mobile);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if (mysqli_num_rows($result) > 0) {
                $errors[] = 'Mobile number already exists';
            }
        }
        
        if (!empty($new_customer_email) && !filter_var($new_customer_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }
    }
    
    $device_brand = sanitize_input($_POST['device_brand']);
    $device_model = sanitize_input($_POST['device_model']);
    $device_type = sanitize_input($_POST['device_type']);
    $device_imei = sanitize_input($_POST['device_imei']);
    $device_issue = sanitize_input($_POST['device_issue']);
    
    $assigned_to = (int)$_POST['assigned_to'];
    $estimated_cost = (float)$_POST['estimated_cost'];
    $advance_payment = (float)$_POST['advance_payment'];
    $notes = sanitize_input($_POST['notes']);
    $lock_code = sanitize_input($_POST['lock_code']);
    $delivery_date = sanitize_input($_POST['delivery_date']);
    $priority = sanitize_input($_POST['priority']);
    $reference = sanitize_input($_POST['reference']);
    $reference_type = sanitize_input($_POST['reference_type']);
    
    // Handle device photo upload
    $device_photo = '';
    if (isset($_FILES['device_photo']) && $_FILES['device_photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['device_photo']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($ext), $allowed)) {
            $new_filename = 'device_' . time() . '.' . $ext;
            $upload_path = '../uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['device_photo']['tmp_name'], $upload_path)) {
                $device_photo = 'uploads/' . $new_filename;
            }
        }
    }
    
    // Validate device information
    if (empty($device_brand)) {
        $errors[] = 'Device brand is required';
    }
    
    if (empty($device_model)) {
        $errors[] = 'Device model is required';
    }
    
    if (empty($device_type)) {
        $errors[] = 'Device type is required';
    }
    
    // Validate reference
    if (!empty($reference)) {
        if ($reference_type == 'existing') {
            // Check if reference customer exists
            $sql = "SELECT id FROM customers WHERE name LIKE ?";
            $stmt = mysqli_prepare($conn, $sql);
            $ref_name = "%$reference%";
            mysqli_stmt_bind_param($stmt, "s", $ref_name);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if (mysqli_num_rows($result) == 0) {
                // If not found, treat as new reference
                $reference_type = 'new';
            }
        }
    }
    
    if (empty($errors)) {
        // Begin transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Add new customer if needed
            if ($customer_id <= 0) {
                $sql = "INSERT INTO customers (name, mobile, email, address) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssss", $new_customer_name, $new_customer_mobile, $new_customer_email, $new_customer_address);
                mysqli_stmt_execute($stmt);
                $customer_id = mysqli_insert_id($conn);
            }
            
            // Add device
            $sql = "INSERT INTO devices (customer_id, brand, model, type, imei, issue, photo) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "issssss", $customer_id, $device_brand, $device_model, $device_type, $device_imei, $device_issue, $device_photo);
            mysqli_stmt_execute($stmt);
            $device_id = mysqli_insert_id($conn);
            
            // Add job
            $sql = "INSERT INTO jobs (customer_id, device_id, assigned_to, estimated_cost, advance_payment, notes, lock_code, delivery_date, priority, reference, reference_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "iiddsssssss", $customer_id, $device_id, $assigned_to, $estimated_cost, $advance_payment, $notes, $lock_code, $delivery_date, $priority, $reference, $reference_type);
            mysqli_stmt_execute($stmt);
            $job_id = mysqli_insert_id($conn);
            
            // Commit transaction
            mysqli_commit($conn);
            
            toast('Job created successfully', 'success');
            redirect('view.php?id=' . $job_id);
        } catch (Exception $e) {
            // Rollback transaction
            mysqli_rollback($conn);
            toast('Error creating job: ' . $e->getMessage(), 'error');
        }
    } else {
        foreach ($errors as $error) {
            toast($error, 'error');
        }
    }
}
        
// ...existing code...

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">New Job</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Jobs
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Job Information</h5>
    </div>
    <div class="card-body">
        <form method="post" action="add.php" id="jobForm" enctype="multipart/form-data">
            <!-- Customer Information -->
            <div class="mb-4">
                <h5>Customer Information</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="customer_search" class="form-label">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="customer_search" name="customer_search" placeholder="Type customer name to search..." required>
                        <input type="hidden" id="customer_id" name="customer_id" value="0">
                        <div id="customer_suggestions" class="customer-suggestions"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="customer_mobile" class="form-label">Mobile <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="customer_mobile" name="new_customer_mobile" placeholder="Enter mobile number">
                    </div>
                </div>
                
                <div id="new_customer_fields" style="display: none;">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="new_customer_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="new_customer_email" name="new_customer_email">
                        </div>
                        <div class="col-md-6">
                            <label for="new_customer_address" class="form-label">Address</label>
                            <textarea class="form-control" id="new_customer_address" name="new_customer_address" rows="1"></textarea>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Device Information -->
            <div class="mb-4">
                <h5>Device Information</h5>
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label for="device_type" class="form-label">Device Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="device_type" name="device_type" required>
                            <option value="">Select Type</option>
                            <option value="Smartphone">Smartphone</option>
                            <option value="Tablet">Tablet</option>
                            <option value="Laptop">Laptop</option>
                            <option value="iPad">iPad</option>
                            <option value="Airpod">Airpod</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="device_brand" class="form-label">Brand <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="device_brand" name="device_brand" required>
                    </div>
                    <div class="col-md-3">
                        <label for="device_model" class="form-label">Model <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="device_model" name="device_model" required>
                    </div>
                    <div class="col-md-3">
                        <label for="device_imei" class="form-label">IMEI/Sr No</label>
                        <input type="text" class="form-control" id="device_imei" name="device_imei">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="lock_code" class="form-label">Lock Code/Pattern</label>
                        <input type="text" class="form-control" id="lock_code" name="lock_code">
                    </div>
                    <div class="col-md-6">
                        <label for="delivery_date" class="form-label">Delivery Date</label>
                        <input type="date" class="form-control" id="delivery_date" name="delivery_date">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="device_issue" class="form-label">Issue Description</label>
                    <textarea class="form-control" id="device_issue" name="device_issue" rows="2"></textarea>
                </div>
                
                <div class="mb-3">
                    <label for="device_photo" class="form-label">Device Photo</label>
                    <input type="file" class="form-control" id="device_photo" name="device_photo" accept="image/*">
                    <div class="form-text">Upload a photo of the device condition or capture with camera</div>
                </div>
            </div>
            
            <!-- Job Details -->
            <div class="mb-4">
                <h5>Job Details</h5>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="assigned_to" class="form-label">Assigned To</label>
                        <select class="form-select" id="assigned_to" name="assigned_to">
                            <option value="">Select Technician</option>
                            <?php foreach ($technicians as $tech): ?>
                                <option value="<?php echo $tech['id']; ?>"><?php echo $tech['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="priority" class="form-label">Priority</label>
                        <select class="form-select" id="priority" name="priority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="estimated_cost" class="form-label">Estimated Cost</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                            <input type="number" class="form-control" id="estimated_cost" name="estimated_cost" step="0.01" min="0">
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="advance_payment" class="form-label">Advance Payment</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo get_setting('currency'); ?></span>
                            <input type="number" class="form-control" id="advance_payment" name="advance_payment" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="reference" class="form-label">Reference</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="reference" name="reference" placeholder="Referred by...">
                            <select class="form-select" id="reference_type" name="reference_type" style="max-width: 120px;">
                                <option value="none">None</option>
                                <option value="existing">Existing Customer</option>
                                <option value="new">New</option>
                            </select>
                        </div>
                        <div id="reference_suggestions" class="reference-suggestions"></div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Create Job</button>
            </div>
        </form>
    </div>
</div>

<style>
.customer-suggestions, .reference-suggestions {
    position: absolute;
    width: 100%;
    max-height: 200px;
    overflow-y: auto;
    background: white;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    z-index: 10;
    display: none;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.customer-suggestions div, .reference-suggestions div {
    padding: 8px 12px;
    cursor: pointer;
}

.customer-suggestions div:hover, .reference-suggestions div:hover {
    background-color: #f8f9fa;
}

.customer-option {
    border-bottom: 1px solid #eee;
}

.customer-option:last-child {
    border-bottom: none;
}

.add-customer-option {
    color: #007bff;
    font-weight: 500;
    background-color: #f8f9fa;
    border-top: 1px solid #dee2e6;
    margin-top: 4px;
}

.add-customer-option:hover {
    background-color: #e9ecef;
}
</style>

<script>
$(document).ready(function() {
    // Customer search functionality
    let customerSearchTimeout;
    $('#customer_search').on('input', function() {
        const searchTerm = $(this).val().trim();
        
        clearTimeout(customerSearchTimeout);
        
        if (searchTerm.length < 2) {
            $('#customer_suggestions').hide();
            $('#new_customer_fields').hide();
            $('#customer_id').val(0);
            return;
        }
        
        customerSearchTimeout = setTimeout(function() {
            $.ajax({
                url: 'search_customers.php',
                type: 'POST',
                data: { search: searchTerm },
                dataType: 'json',
                success: function(response) {
                    console.log('Customer search response:', response); // Debug log
                    let html = '';
                    
                    if (response.length > 0) {
                        // Show matching customers
                        response.forEach(function(customer) {
                            html += `<div class="customer-option" data-id="${customer.id}" data-name="${customer.name}" data-mobile="${customer.mobile}" data-email="${customer.email || ''}" data-address="${customer.address || ''}">${customer.name} - ${customer.mobile}</div>`;
                        });
                        
                        // Add "Add New Customer" option with the typed name
                        html += `<div class="add-customer-option" data-name="${searchTerm}">+ Add New Customer: "${searchTerm}"</div>`;
                        
                        $('#customer_suggestions').html(html).show();
                        $('#new_customer_fields').hide();
                    } else {
                        // No customers found, show "Add New Customer" option
                        html = `<div class="add-customer-option" data-name="${searchTerm}">+ Add New Customer: "${searchTerm}"</div>`;
                        $('#customer_suggestions').html(html).show();
                        $('#new_customer_fields').hide();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Customer search error:', error); // Debug log
                    $('#customer_suggestions').hide();
                    $('#new_customer_fields').show();
                }
            });
        }, 300);
    });
    
    // Customer selection
    $(document).on('click', '.customer-option', function() {
        const customerId = $(this).data('id');
        const customerName = $(this).data('name');
        const customerMobile = $(this).data('mobile');
        const customerEmail = $(this).data('email');
        const customerAddress = $(this).data('address');
        
        $('#customer_search').val(customerName);
        $('#customer_id').val(customerId);
        $('#customer_mobile').val(customerMobile);
        $('#new_customer_email').val(customerEmail);
        $('#new_customer_address').val(customerAddress);
        $('#customer_suggestions').hide();
        $('#new_customer_fields').hide();
    });
    
    // Add new customer option
    $(document).on('click', '.add-customer-option', function() {
        const customerName = $(this).data('name');
        
        $('#customer_search').val(customerName);
        $('#customer_id').val(0);
        $('#customer_mobile').val('');
        $('#new_customer_email').val('');
        $('#new_customer_address').val('');
        $('#customer_suggestions').hide();
        $('#new_customer_fields').show();
        $('#customer_mobile').focus();
    });
    
    // Reference search functionality
    let referenceSearchTimeout;
    $('#reference').on('input', function() {
        const searchTerm = $(this).val().trim();
        
        clearTimeout(referenceSearchTimeout);
        
        if (searchTerm.length < 2) {
            $('#reference_suggestions').hide();
            return;
        }
        
        if ($('#reference_type').val() !== 'existing') {
            $('#reference_suggestions').hide();
            return;
        }
        
        referenceSearchTimeout = setTimeout(function() {
            $.ajax({
                url: 'search_customers.php',
                type: 'POST',
                data: { search: searchTerm },
                dataType: 'json',
                success: function(response) {
                    console.log('Reference search response:', response); // Debug log
                    if (response.length > 0) {
                        let html = '';
                        response.forEach(function(customer) {
                            html += `<div class="reference-option" data-name="${customer.name}">${customer.name}</div>`;
                        });
                        $('#reference_suggestions').html(html).show();
                    } else {
                        $('#reference_suggestions').hide();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Reference search error:', error); // Debug log
                    $('#reference_suggestions').hide();
                }
            });
        }, 300);
    });
    
    // Reference selection
    $(document).on('click', '.reference-option', function() {
        const referenceName = $(this).data('name');
        $('#reference').val(referenceName);
        $('#reference_suggestions').hide();
    });
    
    // Reference type change
    $('#reference_type').on('change', function() {
        if ($(this).val() !== 'existing') {
            $('#reference_suggestions').hide();
        }
    });
    
    // Hide suggestions when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#customer_search, #customer_suggestions').length) {
            $('#customer_suggestions').hide();
        }
        if (!$(e.target).closest('#reference, #reference_suggestions, #reference_type').length) {
            $('#reference_suggestions').hide();
        }
    });
    
    // Form validation
    $('#jobForm').on('submit', function(e) {
        const customerId = $('#customer_id').val();
        const customerName = $('#customer_search').val().trim();
        const customerMobile = $('#customer_mobile').val().trim();
        
        if (customerId == 0 && (customerName == '' || customerMobile == '')) {
            e.preventDefault();
            alert('Please enter customer details');
            return false;
        }
        
        return true;
    });
    
    // Test AJAX functionality
    function testAJAX() {
        $.ajax({
            url: 'search_customers.php',
            type: 'POST',
            data: { search: 'test' },
            dataType: 'json',
            success: function(response) {
                console.log('AJAX test successful:', response);
            },
            error: function(xhr, status, error) {
                console.error('AJAX test failed:', error);
            }
        });
    }
    
    // Run test on page load
    testAJAX();
});
</script>

<?php include '../includes/footer.php'; ?>