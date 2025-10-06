<?php
require_once 'includes/db_connect.php';
checkLogin();

$page_title = "Dashboard - Vehicle Management System";

// Get statistics
try {
    // Total vehicles
    $stmt = $conn->query("SELECT COUNT(*) as total_vehicles FROM vehicles");
    $total_vehicles = $stmt->fetch(PDO::FETCH_ASSOC)['total_vehicles'];
    
    // Active vehicles
    $stmt = $conn->query("SELECT COUNT(*) as active_vehicles FROM vehicles WHERE status = 'Active'");
    $active_vehicles = $stmt->fetch(PDO::FETCH_ASSOC)['active_vehicles'];
    
    // Total drivers
    $stmt = $conn->query("SELECT COUNT(*) as total_drivers FROM drivers WHERE status = 'Active'");
    $total_drivers = $stmt->fetch(PDO::FETCH_ASSOC)['total_drivers'];
    
    // Today's trips
    $stmt = $conn->query("SELECT COUNT(*) as today_trips FROM trip_logs WHERE DATE(date) = CURDATE()");
    $today_trips = $stmt->fetch(PDO::FETCH_ASSOC)['today_trips'];
    
    // Recent trips
    $stmt = $conn->query("
        SELECT tl.*, v.vehicle_name, v.registration_no, d.driver_name 
        FROM trip_logs tl 
        JOIN vehicles v ON tl.vehicle_id = v.vehicle_id 
        JOIN drivers d ON tl.driver_id = d.driver_id 
        ORDER BY tl.date DESC, tl.created_at DESC 
        LIMIT 5
    ");
    $recent_trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Vehicles due for maintenance (example: every 5000 km)
    $stmt = $conn->query("
        SELECT v.*, 
               COALESCE(MAX(tl.end_km), 0) as current_km,
               COALESCE(MAX(m.next_service_km), 5000) as next_service_km
        FROM vehicles v 
        LEFT JOIN trip_logs tl ON v.vehicle_id = tl.vehicle_id 
        LEFT JOIN maintenance m ON v.vehicle_id = m.vehicle_id 
        WHERE v.status = 'Active'
        GROUP BY v.vehicle_id 
        HAVING current_km >= next_service_km
        LIMIT 5
    ");
    $maintenance_due = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Error fetching dashboard data: " . $e->getMessage();
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="h3 mb-4">
            <i class="fas fa-tachometer-alt"></i> Dashboard
            <small class="text-muted">Welcome back, <?php echo $_SESSION['admin_name']; ?>!</small>
        </h1>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row dashboard-stats">
    <div class="col-lg-3 col-md-6">
        <div class="stat-card stat-card-primary">
            <i class="fas fa-car fa-2x mb-2"></i>
            <h3><?php echo $total_vehicles; ?></h3>
            <p>Total Vehicles</p>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stat-card stat-card-success">
            <i class="fas fa-check-circle fa-2x mb-2"></i>
            <h3><?php echo $active_vehicles; ?></h3>
            <p>Active Vehicles</p>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stat-card stat-card-warning">
            <i class="fas fa-users fa-2x mb-2"></i>
            <h3><?php echo $total_drivers; ?></h3>
            <p>Active Drivers</p>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stat-card stat-card-info">
            <i class="fas fa-route fa-2x mb-2"></i>
            <h3><?php echo $today_trips; ?></h3>
            <p>Today's Trips</p>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Trips -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-clock"></i> Recent Trips
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_trips)): ?>
                    <p class="text-muted text-center py-4">
                        <i class="fas fa-info-circle"></i> No recent trips found.
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Vehicle</th>
                                    <th>Driver</th>
                                    <th>Distance</th>
                                    <th>Fuel Used</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_trips as $trip): ?>
                                <tr>
                                    <td><?php echo formatDate($trip['date']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($trip['vehicle_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($trip['registration_no']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($trip['driver_name']); ?></td>
                                    <td><?php echo calculateDistance($trip['start_km'], $trip['end_km']); ?> km</td>
                                    <td><?php echo $trip['fuel_used']; ?> L</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="report.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-chart-bar"></i> View All Reports
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Maintenance Alerts -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-exclamation-triangle text-warning"></i> Maintenance Alerts
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($maintenance_due)): ?>
                    <p class="text-success text-center py-4">
                        <i class="fas fa-check-circle"></i> All vehicles are up to date!
                    </p>
                <?php else: ?>
                    <div class="recent-activities">
                        <?php foreach ($maintenance_due as $vehicle): ?>
                        <div class="activity-item">
                            <h6 class="mb-1"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></h6>
                            <p class="mb-1 text-muted small">
                                <?php echo htmlspecialchars($vehicle['registration_no']); ?>
                            </p>
                            <p class="mb-0 text-warning small">
                                <i class="fas fa-tools"></i> 
                                Service due at <?php echo $vehicle['current_km']; ?> km
                            </p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="maintenance.php" class="btn btn-warning btn-sm">
                            <i class="fas fa-tools"></i> Schedule Maintenance
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-bolt"></i> Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="log_trip.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Log New Trip
                    </a>
                    <a href="add_vehicle.php" class="btn btn-success">
                        <i class="fas fa-car"></i> Add Vehicle
                    </a>
                    <a href="add_driver.php" class="btn btn-info">
                        <i class="fas fa-user-plus"></i> Add Driver
                    </a>
                    <a href="maintenance.php" class="btn btn-warning">
                        <i class="fas fa-tools"></i> Add Maintenance
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
