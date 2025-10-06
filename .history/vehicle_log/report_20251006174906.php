<?php
require_once 'includes/db_connect.php';
checkLogin();

$page_title = "Reports - Vehicle Management System";

// Get filter parameters
$vehicle_filter = isset($_GET['vehicle']) ? sanitizeInput($_GET['vehicle']) : '';
$driver_filter = isset($_GET['driver']) ? sanitizeInput($_GET['driver']) : '';
$date_from = isset($_GET['date_from']) ? sanitizeInput($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitizeInput($_GET['date_to']) : '';

// Build WHERE clause for filters
$where_conditions = [];
$params = [];

if (!empty($vehicle_filter)) {
    $where_conditions[] = "tl.vehicle_id = ?";
    $params[] = $vehicle_filter;
}

if (!empty($driver_filter)) {
    $where_conditions[] = "tl.driver_id = ?";
    $params[] = $driver_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "tl.date >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "tl.date <= ?";
    $params[] = $date_to;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

try {
    // Get vehicles for filter dropdown
    $stmt = $conn->query("SELECT vehicle_id, vehicle_name, registration_no FROM vehicles ORDER BY vehicle_name");
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get drivers for filter dropdown
    $stmt = $conn->query("SELECT driver_id, driver_name FROM drivers ORDER BY driver_name");
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get trip logs with filters
    $query = "
        SELECT tl.*, v.vehicle_name, v.registration_no, d.driver_name,
               (tl.end_km - tl.start_km) as distance,
               CASE 
                   WHEN tl.fuel_used > 0 THEN ROUND((tl.end_km - tl.start_km) / tl.fuel_used, 2)
                   ELSE 0
               END as fuel_efficiency
        FROM trip_logs tl 
        JOIN vehicles v ON tl.vehicle_id = v.vehicle_id 
        JOIN drivers d ON tl.driver_id = d.driver_id 
        $where_clause
        ORDER BY tl.date DESC, tl.created_at DESC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $trip_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate summary statistics
    $total_trips = count($trip_logs);
    $total_distance = array_sum(array_column($trip_logs, 'distance'));
    $total_fuel = array_sum(array_column($trip_logs, 'fuel_used'));
    $average_efficiency = $total_fuel > 0 ? round($total_distance / $total_fuel, 2) : 0;
    
    // Get vehicle-wise summary
    $vehicle_summary_query = "
        SELECT v.vehicle_name, v.registration_no,
               COUNT(tl.log_id) as trip_count,
               SUM(tl.end_km - tl.start_km) as total_distance,
               SUM(tl.fuel_used) as total_fuel,
               ROUND(AVG(CASE WHEN tl.fuel_used > 0 THEN (tl.end_km - tl.start_km) / tl.fuel_used ELSE 0 END), 2) as avg_efficiency
        FROM vehicles v 
        LEFT JOIN trip_logs tl ON v.vehicle_id = tl.vehicle_id 
        $where_clause
        GROUP BY v.vehicle_id 
        ORDER BY total_distance DESC
    ";
    
    $stmt = $conn->prepare($vehicle_summary_query);
    $stmt->execute($params);
    $vehicle_summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get maintenance costs
    $maintenance_query = "
        SELECT v.vehicle_name, v.registration_no,
               COUNT(m.maintenance_id) as maintenance_count,
               SUM(m.cost) as total_maintenance_cost
        FROM vehicles v 
        LEFT JOIN maintenance m ON v.vehicle_id = m.vehicle_id 
        GROUP BY v.vehicle_id 
        ORDER BY total_maintenance_cost DESC
    ";
    
    $stmt = $conn->query($maintenance_query);
    $maintenance_summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Error generating reports: " . $e->getMessage();
    $trip_logs = [];
    $vehicle_summary = [];
    $maintenance_summary = [];
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Reports</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar"></i> Vehicle Usage Reports
                </h5>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label for="vehicle" class="form-label">Vehicle</label>
                        <select class="form-select" id="vehicle" name="vehicle">
                            <option value="">All Vehicles</option>
                            <?php foreach ($vehicles as $vehicle): ?>
                                <option value="<?php echo $vehicle['vehicle_id']; ?>" 
                                        <?php echo $vehicle_filter == $vehicle['vehicle_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vehicle['vehicle_name']); ?> 
                                    (<?php echo htmlspecialchars($vehicle['registration_no']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="driver" class="form-label">Driver</label>
                        <select class="form-select" id="driver" name="driver">
                            <option value="">All Drivers</option>
                            <?php foreach ($drivers as $driver): ?>
                                <option value="<?php echo $driver['driver_id']; ?>" 
                                        <?php echo $driver_filter == $driver['driver_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($driver['driver_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label for="date_from" class="form-label">From Date</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" 
                               value="<?php echo $date_from; ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label for="date_to" class="form-label">To Date</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" 
                               value="<?php echo $date_to; ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
                
                <!-- Summary Statistics -->
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card stat-card-primary">
                            <i class="fas fa-route fa-2x mb-2"></i>
                            <h3><?php echo $total_trips; ?></h3>
                            <p>Total Trips</p>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card stat-card-success">
                            <i class="fas fa-road fa-2x mb-2"></i>
                            <h3><?php echo number_format($total_distance); ?></h3>
                            <p>Total Distance (km)</p>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card stat-card-warning">
                            <i class="fas fa-gas-pump fa-2x mb-2"></i>
                            <h3><?php echo number_format($total_fuel, 1); ?></h3>
                            <p>Total Fuel (L)</p>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card stat-card-info">
                            <i class="fas fa-chart-line fa-2x mb-2"></i>
                            <h3><?php echo $average_efficiency; ?></h3>
                            <p>Avg Efficiency (km/l)</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs for different reports -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <ul class="nav nav-tabs" id="reportTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="trip-logs-tab" data-bs-toggle="tab" 
                                data-bs-target="#trip-logs" type="button" role="tab">
                            <i class="fas fa-list"></i> Trip Logs
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="vehicle-summary-tab" data-bs-toggle="tab" 
                                data-bs-target="#vehicle-summary" type="button" role="tab">
                            <i class="fas fa-car"></i> Vehicle Summary
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="maintenance-summary-tab" data-bs-toggle="tab" 
                                data-bs-target="#maintenance-summary" type="button" role="tab">
                            <i class="fas fa-tools"></i> Maintenance Summary
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content mt-3" id="reportTabContent">
                    <!-- Trip Logs Tab -->
                    <div class="tab-pane fade show active" id="trip-logs" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6><i class="fas fa-list"></i> Detailed Trip Logs</h6>
                            <div>
                                <button class="btn btn-success btn-sm" onclick="exportToCSV('tripLogsTable', 'trip_logs')">
                                    <i class="fas fa-download"></i> Export CSV
                                </button>
                                <button class="btn btn-info btn-sm" onclick="printReport()">
                                    <i class="fas fa-print"></i> Print
                                </button>
                            </div>
                        </div>
                        
                        <?php if (empty($trip_logs)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-info-circle fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No trip logs found</h5>
                                <p class="text-muted">No trips match your current filters.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm" id="tripLogsTable">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Vehicle</th>
                                            <th>Driver</th>
                                            <th>Start KM</th>
                                            <th>End KM</th>
                                            <th>Distance</th>
                                            <th>Fuel Used</th>
                                            <th>Efficiency</th>
                                            <th>Purpose</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($trip_logs as $log): ?>
                                        <tr>
                                            <td><?php echo formatDate($log['date']); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($log['vehicle_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($log['registration_no']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($log['driver_name']); ?></td>
                                            <td><?php echo number_format($log['start_km']); ?></td>
                                            <td><?php echo number_format($log['end_km']); ?></td>
                                            <td><strong><?php echo $log['distance']; ?> km</strong></td>
                                            <td><?php echo $log['fuel_used']; ?> L</td>
                                            <td>
                                                <?php if ($log['fuel_efficiency'] > 0): ?>
                                                    <span class="badge bg-success"><?php echo $log['fuel_efficiency']; ?> km/l</span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($log['purpose']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Vehicle Summary Tab -->
                    <div class="tab-pane fade" id="vehicle-summary" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6><i class="fas fa-car"></i> Vehicle-wise Usage Summary</h6>
                            <button class="btn btn-success btn-sm" onclick="exportToCSV('vehicleSummaryTable', 'vehicle_summary')">
                                <i class="fas fa-download"></i> Export CSV
                            </button>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover" id="vehicleSummaryTable">
                                <thead>
                                    <tr>
                                        <th>Vehicle</th>
                                        <th>Total Trips</th>
                                        <th>Total Distance</th>
                                        <th>Total Fuel</th>
                                        <th>Avg Efficiency</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($vehicle_summary as $summary): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($summary['vehicle_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($summary['registration_no']); ?></small>
                                        </td>
                                        <td><span class="badge bg-info"><?php echo $summary['trip_count']; ?></span></td>
                                        <td><strong><?php echo number_format($summary['total_distance']); ?> km</strong></td>
                                        <td><?php echo number_format($summary['total_fuel'], 1); ?> L</td>
                                        <td>
                                            <?php if ($summary['avg_efficiency'] > 0): ?>
                                                <span class="badge bg-success"><?php echo $summary['avg_efficiency']; ?> km/l</span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Maintenance Summary Tab -->
                    <div class="tab-pane fade" id="maintenance-summary" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6><i class="fas fa-tools"></i> Maintenance Cost Summary</h6>
                            <button class="btn btn-success btn-sm" onclick="exportToCSV('maintenanceSummaryTable', 'maintenance_summary')">
                                <i class="fas fa-download"></i> Export CSV
                            </button>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover" id="maintenanceSummaryTable">
                                <thead>
                                    <tr>
                                        <th>Vehicle</th>
                                        <th>Maintenance Count</th>
                                        <th>Total Cost</th>
                                        <th>Average Cost</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($maintenance_summary as $maintenance): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($maintenance['vehicle_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($maintenance['registration_no']); ?></small>
                                        </td>
                                        <td><span class="badge bg-warning"><?php echo $maintenance['maintenance_count']; ?></span></td>
                                        <td>
                                            <?php if ($maintenance['total_maintenance_cost'] > 0): ?>
                                                <strong>₹<?php echo number_format($maintenance['total_maintenance_cost'], 2); ?></strong>
                                            <?php else: ?>
                                                <span class="text-muted">₹0.00</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($maintenance['maintenance_count'] > 0 && $maintenance['total_maintenance_cost'] > 0): ?>
                                                ₹<?php echo number_format($maintenance['total_maintenance_cost'] / $maintenance['maintenance_count'], 2); ?>
                                            <?php else: ?>
                                                <span class="text-muted">₹0.00</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
