<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Add Customer';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize_input($_POST['name']);
    $mobile = sanitize_input($_POST['mobile']);
    $email = sanitize_input($_POST['email']);
    $address = sanitize_input($_POST['address']);
    
    // Validate input
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (empty($mobile)) {
        $errors[] = 'Mobile number is required';
    } elseif (!preg_match('/^[0-9]{10,15}$/', $mobile)) {
        $errors[] = 'Invalid mobile number format';
    } else {
        // Check if mobile already exists
        $sql = "SELECT id FROM customers WHERE mobile = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $mobile);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $errors[] = 'Mobile number already exists';
        }
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    if (empty($errors)) {
        // Insert customer
        $sql = "INSERT INTO customers (name, mobile, email, address) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $name, $mobile, $email, $address);
        
        if (mysqli_stmt_execute($stmt)) {
            $customer_id = mysqli_insert_id($conn);
            toast('Customer added successfully', 'success');
            redirect('view.php?id=' . $customer_id);
        } else {
            toast('Error adding customer: ' . mysqli_error($conn), 'error');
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
        <h1 class="h3">Add Customer</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Customers
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Customer Information</h5>
    </div>
    <div class="card-body">
        <form method="post" action="add.php">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="name" name="name" placeholder="Enter customer name" required>
                </div>
                <div class="col-md-6">
                    <label for="mobile" class="form-label">Mobile <span class="text-danger">*</span></label>
                    <input type="tel" class="form-control" id="mobile" name="mobile" placeholder="Enter mobile number" required>
                    <div class="invalid-feedback">Please provide a valid mobile number.</div>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="Enter email address">
                </div>
                <div class="col-md-6">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="1" placeholder="Enter address"></textarea>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Check mobile number availability when user leaves the field
    $('#mobile').on('blur', function() {
        const mobile = $(this).val();
        
        if (mobile && /^[0-9]{10,15}$/.test(mobile)) {
            $.ajax({
                url: 'check_mobile.php',
                type: 'POST',
                data: { mobile: mobile },
                dataType: 'json',
                success: function(response) {
                    if (response.exists) {
                        $('#mobile').addClass('is-invalid');
                        $('#mobile').siblings('.invalid-feedback').text('Mobile number already exists');
                    } else {
                        $('#mobile').removeClass('is-invalid');
                    }
                }
            });
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>