<?php
require_once 'includes/db_connect.php';
checkLogin();

$page_title = "Manage Vehicles - Vehicle Management System";
$success_message = '';
$error_message = '';

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM vehicles WHERE vehicle_id = ?");
        $stmt->execute([$_GET['delete']]);
        $success_message = "Vehicle deleted successfully!";
    } catch (PDOException $e) {
        $error_message = "Error deleting vehicle: " . $e->getMessage();
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $vehicle_id = $_POST['vehicle_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $conn->prepare("UPDATE vehicles SET status = ? WHERE vehicle_id = ?");
        $stmt->execute([$new_status, $vehicle_id]);
        $success_message = "Vehicle status updated successfully!";
    } catch (PDOException $e) {
        $error_message = "Error updating status: " . $e->getMessage();
    }
}

// Get all vehicles
try {
    $stmt = $conn->query("
        SELECT v.*, 
               COUNT(tl.log_id) as total_trips,
               COALESCE(MAX(tl.end_km), 0) as current_km
        FROM vehicles v 
        LEFT JOIN trip_logs tl ON v.vehicle_id = tl.vehicle_id 
        GROUP BY v.vehicle_id 
        ORDER BY v.created_at DESC
    ");
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching vehicles: " . $e->getMessage();
    $vehicles = [];
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Manage Vehicles</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-cars"></i> Manage Vehicles
                </h5>
                <div>
                    <a href="add_vehicle.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Add New Vehicle
                    </a>
                    <button class="btn btn-success btn-sm" onclick="exportToCSV('vehicleTable', 'vehicles')">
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
                                   placeholder="Search vehicles...">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <select class="form-select" id="statusFilter" onchange="filterByStatus(this.value)">
                            <option value="">All Status</option>
                            <option value="Active">Active</option>
                            <option value="Under Maintenance">Under Maintenance</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                
                <?php if (empty($vehicles)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-car fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No vehicles found</h5>
                        <p class="text-muted">Start by adding your first vehicle.</p>
                        <a href="add_vehicle.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Vehicle
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="vehicleTable">
                            <thead>
                                <tr>
                                    <th>Vehicle Name</th>
                                    <th>Registration No.</th>
                                    <th>Model Year</th>
                                    <th>Fuel Type</th>
                                    <th>Current KM</th>
                                    <th>Total Trips</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicles as $vehicle): ?>
                                <tr data-status="<?php echo $vehicle['status']; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($vehicle['registration_no']); ?></td>
                                    <td><?php echo $vehicle['model_year']; ?></td>
                                    <td>
                                        <i class="fas fa-gas-pump text-primary"></i>
                                        <?php echo htmlspecialchars($vehicle['fuel_type']); ?>
                                    </td>
                                    <td><?php echo number_format($vehicle['current_km']); ?> km</td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $vehicle['total_trips']; ?></span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to update the status?')">
                                            <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['vehicle_id']; ?>">
                                            <select name="status" class="form-select form-select-sm status-select" 
                                                    onchange="this.form.submit()" style="width: auto;">
                                                <option value="Active" <?php echo $vehicle['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="Under Maintenance" <?php echo $vehicle['status'] == 'Under Maintenance' ? 'selected' : ''; ?>>Under Maintenance</option>
                                                <option value="Inactive" <?php echo $vehicle['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="edit_vehicle.php?id=<?php echo $vehicle['vehicle_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               data-bs-toggle="tooltip" title="Edit Vehicle">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="vehicle_details.php?id=<?php echo $vehicle['vehicle_id']; ?>" 
                                               class="btn btn-sm btn-outline-info" 
                                               data-bs-toggle="tooltip" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?delete=<?php echo $vehicle['vehicle_id']; ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               data-bs-toggle="tooltip" title="Delete Vehicle"
                                               onclick="return confirm('Are you sure you want to delete this vehicle? This will also delete all related trip logs and maintenance records.')">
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
    const table = document.getElementById('vehicleTable');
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
    const table = document.getElementById('vehicleTable');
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
