<?php
require_once 'includes/db_connect.php';
checkLogin();

$page_title = "Add Driver - Vehicle Management System";
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $driver_name = sanitizeInput($_POST['driver_name']);
    $license_no = sanitizeInput($_POST['license_no']);
    $contact_no = sanitizeInput($_POST['contact_no']);
    $address = sanitizeInput($_POST['address']);
    $hire_date = sanitizeInput($_POST['hire_date']);
    $status = sanitizeInput($_POST['status']);
    
    // Validation
    if (empty($driver_name) || empty($license_no) || empty($contact_no)) {
        $error_message = "Please fill in all required fields!";
    } elseif (!preg_match('/^[0-9]{10}$/', $contact_no)) {
        $error_message = "Please enter a valid 10-digit contact number!";
    } else {
        try {
            // Check if license number already exists
            $stmt = $conn->prepare("SELECT driver_id FROM drivers WHERE license_no = ?");
            $stmt->execute([$license_no]);
            
            if ($stmt->fetch()) {
                $error_message = "License number already exists!";
            } else {
                // Insert new driver
                $stmt = $conn->prepare("
                    INSERT INTO drivers (driver_name, license_no, contact_no, address, hire_date, status) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $driver_name, 
                    $license_no, 
                    $contact_no, 
                    $address, 
                    $hire_date ?: null, 
                    $status
                ]);
                
                $success_message = "Driver added successfully!";
                
                // Clear form data
                $_POST = array();
            }
        } catch (PDOException $e) {
            $error_message = "Error adding driver: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="manage_driver.php">Manage Drivers</a></li>
                <li class="breadcrumb-item active">Add Driver</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-user-plus"></i> Add New Driver
                </h5>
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
                
                <form method="POST" action="" id="driverForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="driver_name" class="form-label">
                                    <i class="fas fa-user"></i> Driver Name *
                                </label>
                                <input type="text" class="form-control" id="driver_name" name="driver_name" 
                                       placeholder="Enter full name" 
                                       value="<?php echo isset($_POST['driver_name']) ? htmlspecialchars($_POST['driver_name']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="license_no" class="form-label">
                                    <i class="fas fa-id-card"></i> License Number *
                                </label>
                                <input type="text" class="form-control" id="license_no" name="license_no" 
                                       placeholder="e.g., TN45/2020/00987" 
                                       value="<?php echo isset($_POST['license_no']) ? htmlspecialchars($_POST['license_no']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="contact_no" class="form-label">
                                    <i class="fas fa-phone"></i> Contact Number *
                                </label>
                                <input type="tel" class="form-control" id="contact_no" name="contact_no" 
                                       placeholder="10-digit mobile number" 
                                       pattern="[0-9]{10}"
                                       maxlength="10"
                                       value="<?php echo isset($_POST['contact_no']) ? htmlspecialchars($_POST['contact_no']) : ''; ?>" 
                                       required>
                                <div class="form-text">Enter 10-digit mobile number without country code</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="hire_date" class="form-label">
                                    <i class="fas fa-calendar"></i> Hire Date
                                </label>
                                <input type="date" class="form-control" id="hire_date" name="hire_date" 
                                       value="<?php echo isset($_POST['hire_date']) ? htmlspecialchars($_POST['hire_date']) : ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="address" class="form-label">
                                    <i class="fas fa-map-marker-alt"></i> Address
                                </label>
                                <textarea class="form-control" id="address" name="address" rows="3" 
                                          placeholder="Enter complete address"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="status" class="form-label">
                                    <i class="fas fa-toggle-on"></i> Status
                                </label>
                                <select class="form-select" id="status" name="status">
                                    <option value="Active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Active') ? 'selected' : 'selected'; ?>>Active</option>
                                    <option value="Inactive" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="On Leave" <?php echo (isset($_POST['status']) && $_POST['status'] == 'On Leave') ? 'selected' : ''; ?>>On Leave</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Driver
                        </button>
                        <a href="manage_driver.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Contact number validation
document.getElementById('contact_no').addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, '');
    if (this.value.length > 10) {
        this.value = this.value.slice(0, 10);
    }
});

// Form validation
document.getElementById('driverForm').addEventListener('submit', function(e) {
    const contactNo = document.getElementById('contact_no').value;
    
    if (contactNo.length !== 10) {
        e.preventDefault();
        alert('Please enter a valid 10-digit contact number!');
        document.getElementById('contact_no').focus();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
