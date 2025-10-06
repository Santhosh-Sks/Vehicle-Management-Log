<?php
require_once 'includes/db_connect.php';
checkLogin();

$page_title = "Manage Drivers - Vehicle Management System";
$success_message = '';
$error_message = '';

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM drivers WHERE driver_id = ?");
        $stmt->execute([$_GET['delete']]);
        $success_message = "Driver deleted successfully!";
    } catch (PDOException $e) {
        $error_message = "Error deleting driver: " . $e->getMessage();
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $driver_id = $_POST['driver_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $conn->prepare("UPDATE drivers SET status = ? WHERE driver_id = ?");
        $stmt->execute([$new_status, $driver_id]);
        $success_message = "Driver status updated successfully!";
    } catch (PDOException $e) {
        $error_message = "Error updating status: " . $e->getMessage();
    }
}

// Get all drivers
try {
    $stmt = $conn->query("
        SELECT d.*, 
               COUNT(tl.log_id) as total_trips,
               MAX(tl.date) as last_trip_date
        FROM drivers d 
        LEFT JOIN trip_logs tl ON d.driver_id = tl.driver_id 
        GROUP BY d.driver_id 
        ORDER BY d.created_at DESC
    ");
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching drivers: " . $e->getMessage();
    $drivers = [];
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Manage Drivers</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-users"></i> Manage Drivers
                </h5>
                <div>
                    <a href="add_driver.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Add New Driver
                    </a>
                    <button class="btn btn-success btn-sm" onclick="exportToCSV('driverTable', 'drivers')">
                        <i class="fas fa-download"></i> Export CSV
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Search Filter -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" class="form-control" id="searchInput" 
                                   placeholder="Search drivers...">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <select class="form-select" id="statusFilter" onchange="filterByStatus(this.value)">
                            <option value="">All Status</option>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="On Leave">On Leave</option>
                        </select>
                    </div>
                </div>
                
                <?php if (empty($drivers)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No drivers found</h5>
                        <p class="text-muted">Start by adding your first driver.</p>
                        <a href="add_driver.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Driver
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="driverTable">
                            <thead>
                                <tr>
                                    <th>Driver Name</th>
                                    <th>License No.</th>
                                    <th>Contact No.</th>
                                    <th>Address</th>
                                    <th>Total Trips</th>
                                    <th>Last Trip</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($drivers as $driver): ?>
                                <tr data-status="<?php echo $driver['status']; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($driver['driver_name']); ?></strong>
                                        <?php if ($driver['hire_date']): ?>
                                            <br><small class="text-muted">Hired: <?php echo formatDate($driver['hire_date']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($driver['license_no']); ?></td>
                                    <td>
                                        <i class="fas fa-phone text-primary"></i>
                                        <?php echo htmlspecialchars($driver['contact_no']); ?>
                                    </td>
                                    <td>
                                        <?php if ($driver['address']): ?>
                                            <?php echo htmlspecialchars(substr($driver['address'], 0, 50)); ?>
                                            <?php if (strlen($driver['address']) > 50): ?>...<?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not provided</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $driver['total_trips']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($driver['last_trip_date']): ?>
                                            <?php echo formatDate($driver['last_trip_date']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">No trips</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to update the status?')">
                                            <input type="hidden" name="driver_id" value="<?php echo $driver['driver_id']; ?>">
                                            <select name="status" class="form-select form-select-sm status-select" 
                                                    onchange="this.form.submit()" style="width: auto;">
                                                <option value="Active" <?php echo $driver['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="Inactive" <?php echo $driver['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                <option value="On Leave" <?php echo $driver['status'] == 'On Leave' ? 'selected' : ''; ?>>On Leave</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="edit_driver.php?id=<?php echo $driver['driver_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               data-bs-toggle="tooltip" title="Edit Driver">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="driver_details.php?id=<?php echo $driver['driver_id']; ?>" 
                                               class="btn btn-sm btn-outline-info" 
                                               data-bs-toggle="tooltip" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?delete=<?php echo $driver['driver_id']; ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               data-bs-toggle="tooltip" title="Delete Driver"
                                               onclick="return confirm('Are you sure you want to delete this driver? This will also delete all related trip logs.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const table = document.getElementById('driverTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;
        
        for (let j = 0; j < cells.length - 1; j++) { // Exclude actions column
            if (cells[j].textContent.toLowerCase().indexOf(filter) > -1) {
                found = true;
                break;
            }
        }
        
        row.style.display = found ? '' : 'none';
    }
});

// Filter by status
function filterByStatus(status) {
    const table = document.getElementById('driverTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const rowStatus = row.getAttribute('data-status');
        
        if (status === '' || rowStatus === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
}
</script>

<?php include 'includes/footer.php'; ?>
