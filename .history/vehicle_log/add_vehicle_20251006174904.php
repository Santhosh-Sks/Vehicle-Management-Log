<?php
require_once 'includes/db_connect.php';
checkLogin();

$page_title = "Add Vehicle - Vehicle Management System";
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $vehicle_name = sanitizeInput($_POST['vehicle_name']);
    $registration_no = sanitizeInput($_POST['registration_no']);
    $model_year = sanitizeInput($_POST['model_year']);
    $fuel_type = sanitizeInput($_POST['fuel_type']);
    $purchase_date = sanitizeInput($_POST['purchase_date']);
    $status = sanitizeInput($_POST['status']);
    
    // Validation
    if (empty($vehicle_name) || empty($registration_no) || empty($model_year) || empty($fuel_type)) {
        $error_message = "Please fill in all required fields!";
    } elseif (!is_numeric($model_year) || $model_year < 1900 || $model_year > date('Y') + 1) {
        $error_message = "Please enter a valid model year!";
    } else {
        try {
            // Check if registration number already exists
            $stmt = $conn->prepare("SELECT vehicle_id FROM vehicles WHERE registration_no = ?");
            $stmt->execute([$registration_no]);
            
            if ($stmt->fetch()) {
                $error_message = "Registration number already exists!";
            } else {
                // Insert new vehicle
                $stmt = $conn->prepare("
                    INSERT INTO vehicles (vehicle_name, registration_no, model_year, fuel_type, purchase_date, status) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $vehicle_name, 
                    $registration_no, 
                    $model_year, 
                    $fuel_type, 
                    $purchase_date ?: null, 
                    $status
                ]);
                
                $success_message = "Vehicle added successfully!";
                
                // Clear form data
                $_POST = array();
            }
        } catch (PDOException $e) {
            $error_message = "Error adding vehicle: " . $e->getMessage();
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
                <li class="breadcrumb-item"><a href="manage_vehicle.php">Manage Vehicles</a></li>
                <li class="breadcrumb-item active">Add Vehicle</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-plus-circle"></i> Add New Vehicle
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
                
                <form method="POST" action="" id="vehicleForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="vehicle_name" class="form-label">
                                    <i class="fas fa-car"></i> Vehicle Name *
                                </label>
                                <input type="text" class="form-control" id="vehicle_name" name="vehicle_name" 
                                       placeholder="e.g., Honda City, Maruti Swift" 
                                       value="<?php echo isset($_POST['vehicle_name']) ? htmlspecialchars($_POST['vehicle_name']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="registration_no" class="form-label">
                                    <i class="fas fa-id-card"></i> Registration Number *
                                </label>
                                <input type="text" class="form-control" id="registration_no" name="registration_no" 
                                       placeholder="e.g., TN 56 AB 1234" 
                                       value="<?php echo isset($_POST['registration_no']) ? htmlspecialchars($_POST['registration_no']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="model_year" class="form-label">
                                    <i class="fas fa-calendar"></i> Model Year *
                                </label>
                                <input type="number" class="form-control" id="model_year" name="model_year" 
                                       min="1900" max="<?php echo date('Y') + 1; ?>"
                                       value="<?php echo isset($_POST['model_year']) ? htmlspecialchars($_POST['model_year']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="fuel_type" class="form-label">
                                    <i class="fas fa-gas-pump"></i> Fuel Type *
                                </label>
                                <select class="form-select" id="fuel_type" name="fuel_type" required>
                                    <option value="">Select Fuel Type</option>
                                    <option value="Petrol" <?php echo (isset($_POST['fuel_type']) && $_POST['fuel_type'] == 'Petrol') ? 'selected' : ''; ?>>Petrol</option>
                                    <option value="Diesel" <?php echo (isset($_POST['fuel_type']) && $_POST['fuel_type'] == 'Diesel') ? 'selected' : ''; ?>>Diesel</option>
                                    <option value="CNG" <?php echo (isset($_POST['fuel_type']) && $_POST['fuel_type'] == 'CNG') ? 'selected' : ''; ?>>CNG</option>
                                    <option value="Electric" <?php echo (isset($_POST['fuel_type']) && $_POST['fuel_type'] == 'Electric') ? 'selected' : ''; ?>>Electric</option>
                                    <option value="Hybrid" <?php echo (isset($_POST['fuel_type']) && $_POST['fuel_type'] == 'Hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="purchase_date" class="form-label">
                                    <i class="fas fa-shopping-cart"></i> Purchase Date
                                </label>
                                <input type="date" class="form-control" id="purchase_date" name="purchase_date" 
                                       value="<?php echo isset($_POST['purchase_date']) ? htmlspecialchars($_POST['purchase_date']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">
                                    <i class="fas fa-toggle-on"></i> Status
                                </label>
                                <select class="form-select" id="status" name="status">
                                    <option value="Active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Active') ? 'selected' : 'selected'; ?>>Active</option>
                                    <option value="Under Maintenance" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Under Maintenance') ? 'selected' : ''; ?>>Under Maintenance</option>
                                    <option value="Inactive" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Vehicle
                        </button>
                        <a href="manage_vehicle.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
