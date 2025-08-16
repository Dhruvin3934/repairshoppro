<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Check if user is admin
if (!has_role('admin')) {
    toast('You do not have permission to access this page', 'error');
    redirect('dashboard.php');
}

$page_title = 'Settings';

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3">Settings</h1>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="global-tab" data-bs-toggle="tab" data-bs-target="#global" type="button" role="tab" aria-controls="global" aria-selected="true">Global Settings</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tax-tab" data-bs-toggle="tab" data-bs-target="#tax" type="button" role="tab" aria-controls="tax" aria-selected="false">Tax Settings</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="discount-tab" data-bs-toggle="tab" data-bs-target="#discount" type="button" role="tab" aria-controls="discount" aria-selected="false">Discount Settings</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab" aria-controls="users" aria-selected="false">User Management</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="backup-tab" data-bs-toggle="tab" data-bs-target="#backup" type="button" role="tab" aria-controls="backup" aria-selected="false">Data Management</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="whatsapp-tab" data-bs-toggle="tab" data-bs-target="#whatsapp" type="button" role="tab" aria-controls="whatsapp" aria-selected="false">WhatsApp Templates</button>
            </li>
        </ul>
        
        <div class="tab-content" id="settingsTabsContent">
            <!-- Global Settings Tab -->
            <div class="tab-pane fade show active" id="global" role="tabpanel" aria-labelledby="global-tab">
                <?php include 'global.php'; ?>
            </div>
            
            <!-- Tax Settings Tab -->
            <div class="tab-pane fade" id="tax" role="tabpanel" aria-labelledby="tax-tab">
                <?php include 'tax.php'; ?>
            </div>
            
            <!-- Discount Settings Tab -->
            <div class="tab-pane fade" id="discount" role="tabpanel" aria-labelledby="discount-tab">
                <?php include 'discount.php'; ?>
            </div>
            
            <!-- User Management Tab -->
            <div class="tab-pane fade" id="users" role="tabpanel" aria-labelledby="users-tab">
                <?php include 'users.php'; ?>
            </div>
            
            <!-- Data Management Tab -->
            <div class="tab-pane fade" id="backup" role="tabpanel" aria-labelledby="backup-tab">
                <?php include 'backup.php'; ?>
            </div>
            
            <!-- WhatsApp Templates Tab -->
            <div class="tab-pane fade" id="whatsapp" role="tabpanel" aria-labelledby="whatsapp-tab">
                <?php include 'whatsapp.php'; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>