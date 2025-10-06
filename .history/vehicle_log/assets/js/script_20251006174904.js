// JavaScript for Vehicle Management System

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;

    inputs.forEach(function(input) {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
    });

    return isValid;
}

// Confirm delete
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this record?');
}

// Auto-hide alerts
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.remove();
        }, 500);
    });
}, 5000);

// Calculate distance automatically
function calculateDistance() {
    const startKm = parseFloat(document.getElementById('start_km').value) || 0;
    const endKm = parseFloat(document.getElementById('end_km').value) || 0;
    const distance = endKm - startKm;
    
    if (distance > 0) {
        document.getElementById('distance_display').textContent = distance + ' km';
    } else {
        document.getElementById('distance_display').textContent = '0 km';
    }
}

// Format number inputs
function formatNumber(input) {
    let value = input.value.replace(/[^\d.]/g, '');
    if (value.split('.').length > 2) {
        value = value.substring(0, value.lastIndexOf('.'));
    }
    input.value = value;
}

// Print function
function printReport() {
    window.print();
}

// Export to CSV
function exportToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cols = row.querySelectorAll('td, th');
        let csvRow = [];
        
        for (let j = 0; j < cols.length - 1; j++) { // Exclude last column (actions)
            csvRow.push('"' + cols[j].textContent.trim() + '"');
        }
        
        csv.push(csvRow.join(','));
    }
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename + '.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

// Search functionality
function searchTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    input.addEventListener('keyup', function() {
        const filter = input.value.toLowerCase();
        
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');
            let found = false;
            
            for (let j = 0; j < cells.length; j++) {
                if (cells[j].textContent.toLowerCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
            
            row.style.display = found ? '' : 'none';
        }
    });
}

// Date validation
function validateDate(dateInput) {
    const selectedDate = new Date(dateInput.value);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    if (selectedDate > today) {
        alert('Selected date cannot be in the future');
        dateInput.value = '';
        return false;
    }
    return true;
}

// Fuel efficiency calculator
function calculateFuelEfficiency() {
    const distance = parseFloat(document.getElementById('distance_calc').textContent) || 0;
    const fuelUsed = parseFloat(document.getElementById('fuel_used').value) || 0;
    
    if (distance > 0 && fuelUsed > 0) {
        const efficiency = (distance / fuelUsed).toFixed(2);
        document.getElementById('fuel_efficiency').textContent = efficiency + ' km/l';
    } else {
        document.getElementById('fuel_efficiency').textContent = '0 km/l';
    }
}

// Load vehicles based on status
function loadVehiclesByStatus(status) {
    const vehicleSelect = document.getElementById('vehicle_id');
    if (!vehicleSelect) return;
    
    // This would typically make an AJAX call to get vehicles by status
    // For now, we'll filter existing options
    const options = vehicleSelect.querySelectorAll('option');
    options.forEach(function(option) {
        if (option.value === '') return; // Keep the default option
        
        if (status === 'all' || option.dataset.status === status) {
            option.style.display = 'block';
        } else {
            option.style.display = 'none';
        }
    });
}

// Initialize search functionality on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize search for tables
    if (document.getElementById('searchInput') && document.getElementById('dataTable')) {
        searchTable('searchInput', 'dataTable');
    }
    
    // Initialize distance calculation
    const startKmInput = document.getElementById('start_km');
    const endKmInput = document.getElementById('end_km');
    
    if (startKmInput && endKmInput) {
        startKmInput.addEventListener('input', calculateDistance);
        endKmInput.addEventListener('input', calculateDistance);
    }
    
    // Initialize fuel efficiency calculation
    const fuelUsedInput = document.getElementById('fuel_used');
    if (fuelUsedInput) {
        fuelUsedInput.addEventListener('input', calculateFuelEfficiency);
    }
    
    // Initialize date validation
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(function(input) {
        input.addEventListener('change', function() {
            validateDate(this);
        });
    });
});
