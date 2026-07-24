# Poultry Farming and Inventory Management System

A complete web-based management system for poultry farms built with PHP, MySQL, Bootstrap 5, and Chart.js. This system provides comprehensive tools for managing flocks, tracking production, inventory management, sales recording, and financial reporting.

## 🚀 Features

### Core Functionality
- **Secure Authentication** - Role-based access control (Admin/Staff) with password hashing
- **Flock Management** - Add, edit, delete, and track flock information
- **Production Tracking** - Daily egg collection and mortality logging
- **Inventory Management** - Stock tracking with automatic low-stock alerts
- **Consumption Logging** - Track feed and supply consumption per flock
- **Sales Management** - Record egg and meat sales with customer tracking
- **Expense Tracking** - Monitor farm expenses with receipt uploads
- **Comprehensive Reports** - Dashboard KPIs, production trends, FCR calculations
- **Alert System** - Visual notifications for low stock and critical issues

### Technical Features
- **Responsive Design** - Mobile-first Bootstrap 5 interface
- **Interactive Charts** - Chart.js integration for data visualization
- **Search & Pagination** - Efficient data browsing with filters
- **File Upload Support** - Secure image and document handling
- **CSRF Protection** - Form security with token validation
- **Session Management** - Secure login with timeout handling
- **Input Validation** - Client and server-side data validation
- **Prepared Statements** - SQL injection prevention

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript (ES6)
- **Charts**: Chart.js (CDN)
- **Backend**: PHP 8+ with PDO
- **Database**: MySQL 5.7+
- **Development**: XAMPP (Apache + MySQL + PHP)

## 📋 Requirements

- XAMPP 8.0+ (includes Apache, MySQL, PHP 8+)
- Web browser (Chrome, Firefox, Safari, Edge)
- Minimum 2GB RAM
- 500MB free disk space

## 🔧 Installation Instructions

### Step 1: Download and Setup XAMPP

1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Install XAMPP to `C:\xampp` (Windows) or `/Applications/XAMPP` (Mac)
3. Start XAMPP Control Panel
4. Start **Apache** and **MySQL** services

### Step 2: Clone/Download Project

1. Navigate to `C:\xampp\htdocs\dashboard\`
2. Clone or extract the project to `poultry_farming_Inventory` folder
3. Ensure the project structure looks like:
   ```
   C:\xampp\htdocs\dashboard\poultry_farming_Inventory\
   ├── app/
   ├── assets/
   ├── config/
   ├── uploads/
   ├── index.php
   ├── dashboard.php
   └── poultry_db.sql
   ```

### Step 3: Database Setup

1. Open phpMyAdmin: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Click "Import" tab
3. Choose file: `poultry_db.sql`
4. Click "Go" to import the database
5. Verify the database `poultry_farming_db` is created with sample data

### Step 4: Configuration

1. Open `config/config.php`
2. Verify database settings:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'poultry_farming_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
3. Update `BASE_URL` if needed:
   ```php
   define('BASE_URL', 'http://localhost/dashboard/poultry_farming_Inventory/');
   ```

### Step 5: File Permissions

1. Ensure the `uploads/` directory is writable
2. On Windows: Right-click → Properties → Security → Edit → Full Control
3. On Mac/Linux: `chmod 755 uploads/`

### Step 6: Access the Application

1. Open browser and navigate to: [http://localhost/dashboard/poultry_farming_Inventory](http://localhost/dashboard/poultry_farming_Inventory)
2. You'll be redirected to the login page
3. Use default credentials:
   - **Username**: `admin`
   - **Password**: `admin123`

## 👤 Default User Accounts

| Username | Password | Role  | Email |
|----------|----------|-------|-------|
| admin    | admin123 | Admin | admin@poultry.com |
| staff1   | admin123 | Staff | staff@poultry.com |

**⚠️ Important**: Change default passwords immediately after first login!

## 📁 Project Structure

```
poultry_farming_Inventory/
├── app/
│   ├── controllers/
│   │   └── AuthController.php      # Authentication logic
│   ├── models/
│   │   ├── User.php               # User management
│   │   ├── Flock.php              # Flock operations
│   │   ├── Inventory.php          # Inventory management
│   │   ├── Production.php         # Production tracking
│   │   ├── Sales.php              # Sales management
│   │   └── Expense.php            # Expense tracking
│   └── views/                     # View templates (if using MVC)
├── assets/
│   ├── css/
│   │   └── style.css              # Main stylesheet
│   ├── js/                        # Custom JavaScript
│   └── images/                    # Static images
├── config/
│   ├── config.php                 # Application configuration
│   └── database.php               # Database connection
├── uploads/                       # File uploads directory
├── tests/                         # Test files
├── public/                        # Public assets
├── index.php                      # Main entry point
├── login.php                      # Login page
├── dashboard.php                  # Main dashboard
├── flocks.php                     # Flock management
├── inventory.php                  # Inventory management
├── production.php                 # Production tracking
├── sales.php                      # Sales management
├── alerts.php                     # Alert notifications
├── logout.php                     # Logout handler
├── poultry_db.sql                 # Database schema + seed data
├── README.md                      # This file
├── INSTALL.md                     # Detailed installation guide
└── TESTS.md                       # Test cases documentation
```

## 🎨 Design Specifications

### Typography
- **Font Family**: Montserrat (Google Fonts) - ONLY font used
- **Headings**: Only h4, h5, h6 tags allowed (NO h1, h2, h3)
- **Font Sizes**: Restricted to 13px, 14px, 15px, 16px only

### Color Palette (Professional/Mature)
```css
/* Primary Colors */
--primary-dark: #2c3e50;      /* Deep slate blue */
--primary-light: #34495e;     /* Lighter slate */
--accent-gold: #f39c12;       /* Warm gold accent */

/* Supporting Colors */
--success: #27ae60;           /* Muted green */
--warning: #e67e22;           /* Warm orange */
--danger: #e74c3c;            /* Muted red */
--info: #3498db;              /* Soft blue */

/* Backgrounds */
--bg-primary: #ecf0f1;        /* Light grey */
--bg-secondary: #ffffff;      /* White */
```

### Responsive Design
- Mobile-first approach
- Bootstrap 5 grid system
- Collapsible sidebar navigation
- Touch-friendly interface

## 🔒 Security Features

### Authentication & Authorization
- Password hashing with `password_hash()`
- Session management with timeout
- Role-based access control
- Session fixation prevention

### Data Protection
- CSRF token validation on all forms
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- File upload validation (type, size, naming)

### Security Configuration
```php
// Session Security (config.php)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 with HTTPS
ini_set('session.cookie_samesite', 'Strict');

// Rate Limiting
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes
```

## 📊 Sample Data Included

The system comes with pre-populated sample data:

- **3 Flocks**: Rhode Island Red, Leghorn, Broiler
- **5 Inventory Items**: Layer Feed, Broiler Feed, Vitamins, Vaccines, Bedding
- **Production Logs**: 7 days of sample egg collection data
- **Sales Records**: Sample egg and meat sales
- **Expenses**: Sample farm expenses with categories

## 🚀 Getting Started Guide

### First Login
1. Access the application URL
2. Login with admin credentials
3. Explore the dashboard to see sample data
4. Navigate through different modules

### Adding Your First Flock
1. Go to **Flocks** → **Add New Flock**
2. Fill in flock details (name, breed, start date, size)
3. Save and view in the flocks list

### Recording Production
1. Go to **Production** → **Add Production Log**
2. Select flock, date, eggs collected, mortality
3. Add notes and save

### Managing Inventory
1. Go to **Inventory** → **Add New Item**
2. Set item name, unit, stock quantity, threshold
3. Monitor low-stock alerts on dashboard

## 🔧 Customization

### Adding New User Roles
1. Modify the `users` table enum for `role` column
2. Update `AuthController::requireRole()` method
3. Add role-specific menu items

### Extending Functionality
1. Create new models in `app/models/`
2. Add corresponding controllers in `app/controllers/`
3. Create new pages following existing patterns

### Styling Modifications
1. Edit `assets/css/style.css`
2. Maintain font size restrictions (13px-16px)
3. Use only h4-h6 headings
4. Keep Montserrat font family

## 📱 Mobile Responsiveness

The system is fully responsive with:
- Collapsible sidebar on mobile
- Touch-friendly buttons and forms
- Optimized table layouts
- Mobile-first CSS approach

## 🔍 Troubleshooting

### Common Issues

**Database Connection Error**
- Verify MySQL is running in XAMPP
- Check database credentials in `config/config.php`
- Ensure database `poultry_farming_db` exists

**Login Issues**
- Clear browser cache and cookies
- Verify user exists in database
- Check for case-sensitive usernames

**File Upload Problems**
- Check `uploads/` directory permissions
- Verify PHP upload settings in `php.ini`
- Ensure file size limits are appropriate

**Styling Issues**
- Clear browser cache
- Check CSS file path in HTML
- Verify Bootstrap CDN is accessible

### Error Logs
- Check Apache error logs: `C:\xampp\apache\logs\error.log`
- Enable PHP error reporting in development
- Monitor browser console for JavaScript errors

## 🚀 Production Deployment

### HTTPS Configuration
1. Obtain SSL certificate
2. Update `config.php`:
   ```php
   ini_set('session.cookie_secure', 1);
   define('BASE_URL', 'https://yourdomain.com/');
   ```

### Security Hardening
1. Change default passwords
2. Remove or secure phpMyAdmin
3. Set proper file permissions
4. Enable error logging (disable display)
5. Configure firewall rules

### Performance Optimization
1. Enable PHP OPcache
2. Configure MySQL query cache
3. Implement CDN for static assets
4. Enable gzip compression

## 📞 Support & Documentation

### Additional Resources
- [PHP Documentation](https://www.php.net/docs.php)
- [Bootstrap 5 Documentation](https://getbootstrap.com/docs/5.3/)
- [Chart.js Documentation](https://www.chartjs.org/docs/)
- [MySQL Documentation](https://dev.mysql.com/doc/)

### Getting Help
1. Check `TESTS.md` for testing procedures
2. Review `INSTALL.md` for detailed setup
3. Examine error logs for debugging
4. Verify system requirements

## 📄 License

This project is developed for educational and commercial use. Please ensure compliance with all third-party library licenses.

## 🤝 Contributing

To contribute to this project:
1. Follow existing code style and structure
2. Maintain security best practices
3. Test all functionality thoroughly
4. Update documentation as needed

---

**Version**: 1.0.0  
**Last Updated**: 2024  
**Author**: Amazon Q Developer