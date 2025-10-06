<?php
require_once 'includes/db_connect.php';
checkLogin();

$page_title = "Maintenance - Vehicle Management System";
$success_message = '';
$error_message = '';

// Handle add maintenance
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_maintenance'])) {
    $vehicle_id = sanitizeInput($_POST['vehicle_id']);
    $service_date = sanitizeInput($_POST['service_date']);
    $description = sanitizeInput($_POST['description']);
    $cost = sanitizeInput($_POST['cost']);
    $service_type = sanitizeInput($_POST['service_type']);
    $next_service_km = sanitizeInput($_POST['next_service_km']);
    
    // Validation
    if (empty($vehicle_id) || empty($service_date) || empty($description)) {
        $error_message = "Please fill in all required fields!";
    } elseif (!empty($cost) && (!is_numeric($cost) || $cost < 0)) {
        $error_message = "Please enter a valid cost amount!";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO maintenance (vehicle_id, service_date, description, cost, service_type, next_service_km) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $vehicle_id, 
                $service_date, 
                $description, 
                $cost ?: 0, 
                $service_type, 
                $next_service_km ?: null
            ]);
            
            $success_message = "Maintenance record added successfully!";
            
            // Clear form data
            $_POST = array();
        } catch (PDOException $e) {
            $error_message = "Error adding maintenance record: " . $e->getMessage();
        }
    }
}

// Handle delete maintenance
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM maintenance WHERE maintenance_id = ?");
        $stmt->execute([$_GET['delete']]);
        $success_message = "Maintenance record deleted successfully!";
    } catch (PDOException $e) {
        $error_message = "Error deleting maintenance record: " . $e->getMessage();
    }
}

// Get all vehicles
try {
    $stmt = $conn->query("SELECT vehicle_id, vehicle_name, registration_no FROM vehicles ORDER BY vehicle_name");
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $vehicles = [];
}

// Get maintenance records
try {
    $stmt = $conn->query("
        SELECT m.*, v.vehicle_name, v.registration_no 
        FROM maintenance m 
        JOIN vehicles v ON m.vehicle_id = v.vehicle_id 
        ORDER BY m.service_date DESC
    ");
    $maintenance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $maintenance_records = [];
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Maintenance</li>
            </ol>
        </nav>
    </div>
</div>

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

<div class="row">
    <!-- Add Maintenance Form -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-plus-circle"></i> Add Maintenance Record
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" id="maintenanceForm">
                    <div class="mb-3">
                        <label for="vehicle_id" class="form-label">
                            <i class="fas fa-car"></i> Vehicle *
                        </label>
                        <select class="form-select" id="vehicle_id" name="vehicle_id" required>
                            <option value="">Select Vehicle</option>
                            <?php foreach ($vehicles as $vehicle): ?>
                                <option value="<?php echo $vehicle['vehicle_id']; ?>" 
                                        <?php echo (isset($_POST['vehicle_id']) && $_POST['vehicle_id'] == $vehicle['vehicle_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vehicle['vehicle_name']); ?> 
                                    (<?php echo htmlspecialchars($vehicle['registration_no']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="service_date" class="form-label">
                            <i class="fas fa-calendar"></i> Service Date *
                        </label>
                        <input type="date" class="form-control" id="service_date" name="service_date" 
                               value="<?php echo isset($_POST['service_date']) ? htmlspecialchars($_POST['service_date']) : date('Y-m-d'); ?>" 
                               max="<?php echo date('Y-m-d'); ?>"
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="service_type" class="form-label">
                            <i class="fas fa-wrench"></i> Service Type
                        </label>
                        <select class="form-select" id="service_type" name="service_type">
                            <option value="">Select Service Type</option>
                            <option value="Regular Service" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Regular Service') ? 'selected' : ''; ?>>Regular Service</option>
                            <option value="Oil Change" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Oil Change') ? 'selected' : ''; ?>>Oil Change</option>
                            <option value="Tire Change" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Tire Change') ? 'selected' : ''; ?>>Tire Change</option>
                            <option value="Brake Service" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Brake Service') ? 'selected' : ''; ?>>Brake Service</option>
                            <option value="Engine Repair" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Engine Repair') ? 'selected' : ''; ?>>Engine Repair</option>
                            <option value="Body Work" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Body Work') ? 'selected' : ''; ?>>Body Work</option>
                            <option value="Other" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">
                            <i class="fas fa-clipboard"></i> Description *
                        </label>
                        <textarea class="form-control" id="description" name="description" rows="3" 
                                  placeholder="Describe the maintenance work performed" 
                                  required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="cost" class="form-label">
                            <i class="fas fa-rupee-sign"></i> Cost (₹)
                        </label>
                        <input type="number" class="form-control" id="cost" name="cost" 
                               placeholder="Service cost" 
                               min="0" step="0.01"
                               value="<?php echo isset($_POST['cost']) ? htmlspecialchars($_POST['cost']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="next_service_km" class="form-label">
                            <i class="fas fa-tachometer-alt"></i> Next Service KM
                        </label>
                        <input type="number" class="form-control" id="next_service_km" name="next_service_km" 
                               placeholder="Next service at KM" 
                               min="0"
                               value="<?php echo isset($_POST['next_service_km']) ? htmlspecialchars($_POST['next_service_km']) : ''; ?>">
                    </div>
                    
                    <button type="submit" name="add_maintenance" class="btn btn-primary w-100">
                        <i class="fas fa-save"></i> Add Maintenance Record
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Maintenance Records -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-tools"></i> Maintenance Records
                </h5>
                <button class="btn btn-success btn-sm" onclick="exportToCSV('maintenanceTable', 'maintenance_records')">
                    <i class="fas fa-download"></i> Export CSV
                </button>
            </div>
            <div class="card-body">
                <!-- Search Filter -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" class="form-control" id="searchInput" 
                                   placeholder="Search maintenance records...">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <select class="form-select" id="serviceTypeFilter" onchange="filterByServiceType(this.value)">
                            <option value="">All Service Types</option>
                            <option value="Regular Service">Regular Service</option>
                            <option value="Oil Change">Oil Change</option>
                            <option value="Tire Change">Tire Change</option>
                            <option value="Brake Service">Brake Service</option>
                            <option value="Engine Repair">Engine Repair</option>
                            <option value="Body Work">Body Work</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                
                <?php if (empty($maintenance_records)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-tools fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No maintenance records found</h5>
                        <p class="text-muted">Start by adding your first maintenance record.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="maintenanceTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Vehicle</th>
                                    <th>Service Type</th>
                                    <th>Description</th>
                                    <th>Cost</th>
                                    <th>Next Service</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maintenance_records as $record): ?>
                                <tr data-service-type="<?php echo $record['service_type']; ?>">
                                    <td><?php echo formatDate($record['service_date']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($record['vehicle_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($record['registration_no']); ?></small>
                                    </td>
                                    <td>
                                        <?php if ($record['service_type']): ?>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($record['service_type']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Not specified</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars(substr($record['description'], 0, 50)); ?>
                                        <?php if (strlen($record['description']) > 50): ?>...<?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['cost'] > 0): ?>
                                            <strong>₹<?php echo number_format($record['cost'], 2); ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted">Not specified</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['next_service_km']): ?>
                                            <?php echo number_format($record['next_service_km']); ?> km
                                        <?php else: ?>
                                            <span class="text-muted">Not set</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-info" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#viewMaintenanceModal"
                                                    onclick="viewMaintenance(<?php echo $record['maintenance_id']; ?>, '<?php echo htmlspecialchars($record['vehicle_name']); ?>', '<?php echo formatDate($record['service_date']); ?>', '<?php echo htmlspecialchars($record['service_type']); ?>', '<?php echo htmlspecialchars($record['description']); ?>', '<?php echo $record['cost']; ?>', '<?php echo $record['next_service_km']; ?>')"
                                                    data-bs-toggle="tooltip" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <a href="?delete=<?php echo $record['maintenance_id']; ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               data-bs-toggle="tooltip" title="Delete Record"
                                               onclick="return confirm('Are you sure you want to delete this maintenance record?')">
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

<!-- View Maintenance Modal -->
<div class="modal fade" id="viewMaintenanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-tools"></i> Maintenance Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="maintenanceDetails">
                <!-- Content will be loaded by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const table = document.getElementById('maintenanceTable');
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

// Filter by service type
function filterByServiceType(serviceType) {
    const table = document.getElementById('maintenanceTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const rowServiceType = row.getAttribute('data-service-type');
        
        if (serviceType === '' || rowServiceType === serviceType) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
}

// View maintenance details
function viewMaintenance(id, vehicle, date, serviceType, description, cost, nextServiceKm) {
    const detailsHtml = `
        <div class="row">
            <div class="col-sm-4"><strong>Vehicle:</strong></div>
            <div class="col-sm-8">${vehicle}</div>
        </div>
        <div class="row mt-2">
            <div class="col-sm-4"><strong>Service Date:</strong></div>
            <div class="col-sm-8">${date}</div>
        </div>
        <div class="row mt-2">
            <div class="col-sm-4"><strong>Service Type:</strong></div>
            <div class="col-sm-8">${serviceType || 'Not specified'}</div>
        </div>
        <div class="row mt-2">
            <div class="col-sm-4"><strong>Description:</strong></div>
            <div class="col-sm-8">${description}</div>
        </div>
        <div class="row mt-2">
            <div class="col-sm-4"><strong>Cost:</strong></div>
            <div class="col-sm-8">${cost > 0 ? '₹' + parseFloat(cost).toFixed(2) : 'Not specified'}</div>
        </div>
        <div class="row mt-2">
            <div class="col-sm-4"><strong>Next Service:</strong></div>
            <div class="col-sm-8">${nextServiceKm ? parseInt(nextServiceKm).toLocaleString() + ' km' : 'Not set'}</div>
        </div>
    `;
    
    document.getElementById('maintenanceDetails').innerHTML = detailsHtml;
}
</script>

<?php include 'includes/footer.php'; ?>
