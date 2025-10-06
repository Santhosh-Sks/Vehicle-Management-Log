<?php
require_once 'includes/db_connect.php';
checkLogin();

$page_title = "Log Trip - Vehicle Management System";
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $vehicle_id = sanitizeInput($_POST['vehicle_id']);
    $driver_id = sanitizeInput($_POST['driver_id']);
    $date = sanitizeInput($_POST['date']);
    $start_km = sanitizeInput($_POST['start_km']);
    $end_km = sanitizeInput($_POST['end_km']);
    $fuel_used = sanitizeInput($_POST['fuel_used']);
    $purpose = sanitizeInput($_POST['purpose']);
    $remarks = sanitizeInput($_POST['remarks']);
    
    // Validation
    if (empty($vehicle_id) || empty($driver_id) || empty($date) || empty($start_km) || empty($end_km)) {
        $error_message = "Please fill in all required fields!";
    } elseif (!is_numeric($start_km) || !is_numeric($end_km) || $start_km < 0 || $end_km < 0) {
        $error_message = "Please enter valid kilometer readings!";
    } elseif ($end_km <= $start_km) {
        $error_message = "End kilometer reading must be greater than start kilometer reading!";
    } elseif (!empty($fuel_used) && (!is_numeric($fuel_used) || $fuel_used < 0)) {
        $error_message = "Please enter a valid fuel amount!";
    } else {
        try {
            // Check if vehicle and driver are active
            $stmt = $conn->prepare("SELECT status FROM vehicles WHERE vehicle_id = ?");
            $stmt->execute([$vehicle_id]);
            $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $stmt = $conn->prepare("SELECT status FROM drivers WHERE driver_id = ?");
            $stmt->execute([$driver_id]);
            $driver = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$vehicle || $vehicle['status'] !== 'Active') {
                $error_message = "Selected vehicle is not active!";
            } elseif (!$driver || $driver['status'] !== 'Active') {
                $error_message = "Selected driver is not active!";
            } else {
                // Insert trip log
                $stmt = $conn->prepare("
                    INSERT INTO trip_logs (vehicle_id, driver_id, date, start_km, end_km, fuel_used, purpose, remarks) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $vehicle_id, 
                    $driver_id, 
                    $date, 
                    $start_km, 
                    $end_km, 
                    $fuel_used ?: 0, 
                    $purpose, 
                    $remarks
                ]);
                
                $success_message = "Trip logged successfully!";
                
                // Clear form data
                $_POST = array();
            }
        } catch (PDOException $e) {
            $error_message = "Error logging trip: " . $e->getMessage();
        }
    }
}

// Get active vehicles
try {
    $stmt = $conn->query("SELECT vehicle_id, vehicle_name, registration_no FROM vehicles WHERE status = 'Active' ORDER BY vehicle_name");
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $vehicles = [];
}

// Get active drivers
try {
    $stmt = $conn->query("SELECT driver_id, driver_name, license_no FROM drivers WHERE status = 'Active' ORDER BY driver_name");
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $drivers = [];
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Log Trip</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-route"></i> Log New Trip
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
                
                <form method="POST" action="" id="tripForm">
                    <div class="row">
                        <div class="col-md-6">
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
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="driver_id" class="form-label">
                                    <i class="fas fa-user"></i> Driver *
                                </label>
                                <select class="form-select" id="driver_id" name="driver_id" required>
                                    <option value="">Select Driver</option>
                                    <?php foreach ($drivers as $driver): ?>
                                        <option value="<?php echo $driver['driver_id']; ?>" 
                                                <?php echo (isset($_POST['driver_id']) && $_POST['driver_id'] == $driver['driver_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($driver['driver_name']); ?> 
                                            (<?php echo htmlspecialchars($driver['license_no']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="date" class="form-label">
                                    <i class="fas fa-calendar"></i> Trip Date *
                                </label>
                                <input type="date" class="form-control" id="date" name="date" 
                                       value="<?php echo isset($_POST['date']) ? htmlspecialchars($_POST['date']) : date('Y-m-d'); ?>" 
                                       max="<?php echo date('Y-m-d'); ?>"
                                       required>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="start_km" class="form-label">
                                    <i class="fas fa-tachometer-alt"></i> Start KM *
                                </label>
                                <input type="number" class="form-control" id="start_km" name="start_km" 
                                       placeholder="Starting odometer reading" 
                                       min="0" step="1"
                                       value="<?php echo isset($_POST['start_km']) ? htmlspecialchars($_POST['start_km']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="end_km" class="form-label">
                                    <i class="fas fa-tachometer-alt"></i> End KM *
                                </label>
                                <input type="number" class="form-control" id="end_km" name="end_km" 
                                       placeholder="Ending odometer reading" 
                                       min="0" step="1"
                                       value="<?php echo isset($_POST['end_km']) ? htmlspecialchars($_POST['end_km']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="fuel_used" class="form-label">
                                    <i class="fas fa-gas-pump"></i> Fuel Used (Liters)
                                </label>
                                <input type="number" class="form-control" id="fuel_used" name="fuel_used" 
                                       placeholder="Fuel consumed in liters" 
                                       min="0" step="0.1"
                                       value="<?php echo isset($_POST['fuel_used']) ? htmlspecialchars($_POST['fuel_used']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-route"></i> Distance
                                </label>
                                <div class="form-control bg-light" id="distance_display">0 km</div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-chart-line"></i> Fuel Efficiency
                                </label>
                                <div class="form-control bg-light" id="fuel_efficiency">0 km/l</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="purpose" class="form-label">
                                    <i class="fas fa-clipboard"></i> Purpose
                                </label>
                                <input type="text" class="form-control" id="purpose" name="purpose" 
                                       placeholder="Trip purpose (e.g., Delivery, Official visit)" 
                                       value="<?php echo isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="remarks" class="form-label">
                                    <i class="fas fa-comment"></i> Remarks
                                </label>
                                <textarea class="form-control" id="remarks" name="remarks" rows="3" 
                                          placeholder="Additional notes or comments"><?php echo isset($_POST['remarks']) ? htmlspecialchars($_POST['remarks']) : ''; ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Log Trip
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <a href="report.php" class="btn btn-info">
                            <i class="fas fa-chart-bar"></i> View Reports
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Calculate distance and fuel efficiency
function calculateTrip() {
    const startKm = parseFloat(document.getElementById('start_km').value) || 0;
    const endKm = parseFloat(document.getElementById('end_km').value) || 0;
    const fuelUsed = parseFloat(document.getElementById('fuel_used').value) || 0;
    
    const distance = endKm - startKm;
    
    if (distance > 0) {
        document.getElementById('distance_display').textContent = distance + ' km';
        
        if (fuelUsed > 0) {
            const efficiency = (distance / fuelUsed).toFixed(2);
            document.getElementById('fuel_efficiency').textContent = efficiency + ' km/l';
        } else {
            document.getElementById('fuel_efficiency').textContent = '0 km/l';
        }
    } else {
        document.getElementById('distance_display').textContent = '0 km';
        document.getElementById('fuel_efficiency').textContent = '0 km/l';
    }
}

// Add event listeners
document.getElementById('start_km').addEventListener('input', calculateTrip);
document.getElementById('end_km').addEventListener('input', calculateTrip);
document.getElementById('fuel_used').addEventListener('input', calculateTrip);

// Form validation
document.getElementById('tripForm').addEventListener('submit', function(e) {
    const startKm = parseFloat(document.getElementById('start_km').value) || 0;
    const endKm = parseFloat(document.getElementById('end_km').value) || 0;
    
    if (endKm <= startKm) {
        e.preventDefault();
        alert('End kilometer reading must be greater than start kilometer reading!');
        document.getElementById('end_km').focus();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
