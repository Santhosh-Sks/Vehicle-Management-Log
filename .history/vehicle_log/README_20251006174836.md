# 🚗 Vehicle Management Log System

A comprehensive PHP-MySQL web application for managing vehicle details, tracking usage logs, maintenance activities, and driver information.

## 📋 Features

### Core Modules
- **Admin Login** - Secure admin authentication
- **Vehicle Management** - Add, edit, delete, and manage vehicles
- **Driver Management** - Manage driver information and status
- **Trip Logging** - Record vehicle usage with distance and fuel tracking
- **Maintenance Records** - Track service history and costs
- **Reports & Analytics** - Comprehensive reporting with filters

### Key Functionality
- Dashboard with real-time statistics
- Fuel efficiency calculations
- Maintenance alerts and scheduling
- Advanced search and filtering
- Data export to CSV
- Print-friendly reports
- Responsive design for mobile/tablet

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Server**: Apache (XAMPP recommended)
- **Icons**: Font Awesome 6

## 📁 Project Structure

```
vehicle_log/
├── index.php               # Login page
├── dashboard.php           # Admin dashboard
├── add_vehicle.php         # Add new vehicle
├── manage_vehicle.php      # Manage vehicles
├── add_driver.php          # Add new driver
├── manage_driver.php       # Manage drivers
├── log_trip.php           # Log vehicle trips
├── maintenance.php        # Maintenance records
├── report.php             # Reports and analytics
├── logout.php             # Logout functionality
├── database_setup.sql     # Database schema
│
├── includes/
│   ├── db_connect.php     # Database connection
│   ├── header.php         # Common header
│   └── footer.php         # Common footer
│
└── assets/
    ├── css/
    │   └── style.css      # Custom styles
    ├── js/
    │   └── script.js      # JavaScript functions
    └── images/            # Image assets
```

## 🚀 Installation Guide

### Prerequisites
- XAMPP (or any PHP/MySQL environment)
- Web browser
- Text editor (optional)

### Setup Steps

1. **Download and Install XAMPP**
   - Download from [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Install and start Apache and MySQL services

2. **Setup Project Files**
   ```bash
   # Copy the vehicle_log folder to your XAMPP htdocs directory
   # Usually located at: C:\xampp\htdocs\
   ```

3. **Create Database**
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Import the `database_setup.sql` file
   - This will create the database and sample data

4. **Configure Database Connection**
   - Open `includes/db_connect.php`
   - Update database credentials if needed:
   ```php
   $servername = "localhost";
   $username = "root";
   $password = "";
   $dbname = "vehicle_log_system";
   ```

5. **Access the Application**
   - Open browser and go to: `http://localhost/vehicle_log`
   - Login with default credentials:
     - Username: `admin`
     - Password: `admin123`

## 📊 Database Schema

### Tables Overview

1. **admin** - Admin user authentication
2. **vehicles** - Vehicle information and status
3. **drivers** - Driver details and credentials
4. **trip_logs** - Daily vehicle usage records
5. **maintenance** - Service and maintenance history

### Sample Data Included
- 3 sample vehicles (Honda City, Maruti Swift, Mahindra Bolero)
- 3 sample drivers with contact information
- Default admin user for immediate access

## 🎯 Usage Guide

### Getting Started
1. **Login** - Use admin credentials to access the system
2. **Add Vehicles** - Start by adding your vehicles
3. **Add Drivers** - Register drivers who will use the vehicles
4. **Log Trips** - Record daily vehicle usage
5. **Track Maintenance** - Add service records and costs
6. **Generate Reports** - View analytics and export data

### Key Features

#### Dashboard
- Real-time statistics and metrics
- Recent trip activities
- Maintenance alerts for due services
- Quick action buttons

#### Vehicle Management
- Add/edit vehicle details
- Track current odometer readings
- Monitor vehicle status (Active/Maintenance/Inactive)
- View trip history per vehicle

#### Trip Logging
- Record start/end kilometers
- Track fuel consumption and efficiency
- Calculate distance automatically
- Add trip purpose and remarks

#### Maintenance Tracking
- Schedule regular services
- Record service costs and descriptions
- Set next service kilometers
- Track maintenance history

#### Reports & Analytics
- Filter by vehicle, driver, date range
- Vehicle-wise usage summary
- Maintenance cost analysis
- Export data to CSV format

## 🔒 Security Features

- Password hashing for admin accounts
- SQL injection prevention using PDO
- Input sanitization and validation
- Session management for user authentication
- XSS protection through HTML escaping

## 📱 Responsive Design

The application is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones
- Various screen resolutions

## 🛠️ Customization

### Adding New Features
- Follow the existing code structure
- Use the included helper functions
- Maintain consistent styling with Bootstrap classes

### Database Modifications
- Always backup before making changes
- Update corresponding PHP queries
- Test thoroughly after modifications

## 📞 Support

For technical support or feature requests:
- Check the code comments for guidance
- Ensure all requirements are met
- Verify database connection settings

## 🔄 Updates & Maintenance

### Regular Tasks
- Backup database regularly
- Update admin passwords periodically
- Monitor disk space usage
- Check for PHP/MySQL compatibility

### Performance Tips
- Regularly clean old log entries if needed
- Optimize database queries for large datasets
- Enable MySQL query caching
- Use appropriate indexes on frequently queried columns

## 📄 License

This project is created for educational and organizational use. Feel free to modify according to your requirements.

## 🤝 Contributing

1. Fork the project
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Open a Pull Request

---

**Happy Vehicle Management!** 🚗✨
