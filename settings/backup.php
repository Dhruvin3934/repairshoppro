<?php
// Process backup creation
if (isset($_POST['create_backup'])) {
    $backup_file = create_database_backup();
    
    if ($backup_file) {
        toast('Database backup created successfully', 'success');
        
        // Force download
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($backup_file) . '"');
        header('Content-Length: ' . filesize($backup_file));
        readfile($backup_file);
        exit;
    } else {
        toast('Error creating database backup', 'error');
    }
}

// Process restore
if (isset($_POST['restore_backup']) && isset($_FILES['backup_file'])) {
    if ($_FILES['backup_file']['error'] == 0) {
        $backup_content = file_get_contents($_FILES['backup_file']['tmp_name']);
        
        if ($backup_content) {
            // Execute SQL
            $queries = explode(';', $backup_content);
            $success = true;
            $error = '';
            
            foreach ($queries as $query) {
                $query = trim($query);
                if (!empty($query)) {
                    if (!mysqli_query($conn, $query)) {
                        $success = false;
                        $error = mysqli_error($conn);
                        break;
                    }
                }
            }
            
            if ($success) {
                toast('Database restored successfully', 'success');
            } else {
                toast('Error restoring database: ' . $error, 'error');
            }
        } else {
            toast('Invalid backup file', 'error');
        }
    } else {
        toast('Error uploading backup file', 'error');
    }
}

// Get list of backup files
$backup_files = [];
if (is_dir('../backups')) {
    $files = scandir('../backups');
    foreach ($files as $file) {
        if ($file != '.' && $file != '..' && pathinfo($file, PATHINFO_EXTENSION) == 'sql') {
            $backup_files[] = [
                'name' => $file,
                'path' => '../backups/' . $file,
                'size' => filesize('../backups/' . $file),
                'date' => date('Y-m-d H:i:s', filemtime('../backups/' . $file))
            ];
        }
    }
    
    // Sort by date (newest first)
    usort($backup_files, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Database Backup</h5>
    </div>
    <div class="card-body">
        <form method="post" class="mb-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <p>Create a backup of your entire database. This includes all customers, jobs, invoices, and other data.</p>
                </div>
                <div class="col-md-4 text-end">
                    <button type="submit" name="create_backup" class="btn btn-primary">
                        <i class="fas fa-download me-2"></i> Create Backup
                    </button>
                </div>
            </div>
        </form>
        
        <hr>
        
        <h5 class="mb-3">Restore Database</h5>
        <form method="post" enctype="multipart/form-data">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="backup_file" class="form-label">Select Backup File</label>
                        <input type="file" class="form-control" id="backup_file" name="backup_file" accept=".sql">
                        <div class="form-text">Warning: This will replace all current data with the backup data.</div>
                    </div>
                </div>
                <div class="col-md-4 text-end">
                    <button type="submit" name="restore_backup" class="btn btn-warning">
                        <i class="fas fa-upload me-2"></i> Restore Backup
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">Existing Backups</h5>
    </div>
    <div class="card-body">
        <?php if (empty($backup_files)): ?>
            <p class="text-center text-muted">No backup files found</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Size</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backup_files as $file): ?>
                            <tr>
                                <td><?php echo $file['name']; ?></td>
                                <td><?php echo format_bytes($file['size']); ?></td>
                                <td><?php echo $file['date']; ?></td>
                                <td>
                                    <a href="<?php echo $file['path']; ?>" class="btn btn-sm btn-outline-primary" download>
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
// Helper function to format bytes
function format_bytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}
?>