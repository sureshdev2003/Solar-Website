# Solar E-Commerce Platform

A complete full-stack e-commerce solution for solar products built with PHP, MySQL, HTML, CSS, and JavaScript. Features secure user authentication, product catalog management, shopping cart functionality, order processing, and comprehensive admin panel.

## Features

### Customer Features
- **Product Browsing**: Browse solar panels, inverters, batteries, and accessories
- **Advanced Search**: Search by product name, SKU, or description
- **Shopping Cart**: Add/remove items, update quantities, calculate totals
- **User Accounts**: Registration, login, order history, profile management
- **Secure Checkout**: Address management, order placement, payment processing
- **Responsive Design**: Mobile-first design that works on all devices

### Admin Features
- **Product Management**: CRUD operations for products, categories, and images
- **Order Management**: View, update, and track customer orders
- **User Management**: Manage customer accounts and permissions
- **Analytics Dashboard**: Sales reports, revenue tracking, product performance
- **Inventory Management**: Stock tracking and low-stock alerts

### Security Features
- **SQL Injection Protection**: All queries use prepared statements
- **CSRF Protection**: Token validation on all forms
- **Password Security**: Bcrypt hashing with salt
- **Input Validation**: Server-side validation and sanitization
- **Secure File Uploads**: Type validation and safe storage
- **Session Security**: Secure session configuration

## Technology Stack

- **Frontend**: HTML5, CSS3 (BEM methodology), Vanilla JavaScript
- **Backend**: PHP 7.4+, Apache/Nginx
- **Database**: MySQL 5.7+ or MariaDB 10.3+
- **Security**: PDO prepared statements, CSRF tokens, password hashing

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache or Nginx web server
- XAMPP/LAMP/WAMP (for local development)

### XAMPP Installation (Recommended for Development)

1. **Download and Install XAMPP**
   - Download from [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Install and start Apache and MySQL services

2. **Clone/Download Project**
   ```bash
   # Clone to XAMPP htdocs directory
   cd C:\xampp\htdocs  # Windows
   cd /opt/lampp/htdocs  # Linux
   cd /Applications/XAMPP/htdocs  # macOS
   
   # Extract or clone the project
   git clone <repository-url> solar-ecommerce
   cd solar-ecommerce
   ```

3. **Database Setup**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create new database: `solar_ecommerce`
   - Import database schema:
     ```sql
     -- In phpMyAdmin SQL tab, run:
     SOURCE db/schema.sql;
     SOURCE db/seed.sql;
     ```

4. **Environment Configuration**
   ```bash
   # Copy environment template
   cp .env.example .env
   
   # Edit .env file with your settings
   DB_HOST=localhost
   DB_NAME=solar_ecommerce
   DB_USER=root
   DB_PASS=
   APP_URL=http://localhost/solar-ecommerce
   ```

5. **File Permissions**
   ```bash
   # Create required directories
   mkdir -p uploads logs
   
   # Set permissions (Linux/macOS)
   chmod 755 uploads logs
   chmod 644 .env
   ```

6. **Access Application**
   - Frontend: http://localhost/solar-ecommerce
   - Admin Panel: http://localhost/solar-ecommerce/admin
   - Default Admin: admin@solarstore.com / admin123

### Production Deployment

1. **Server Requirements**
   - PHP 7.4+ with extensions: PDO, mysqli, gd, mbstring, openssl
   - MySQL 5.7+ or MariaDB 10.3+
   - Apache with mod_rewrite or Nginx
   - SSL certificate (recommended)

2. **Security Configuration**
   ```bash
   # Update .env for production
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com
   
   # Set secure file permissions
   find . -type f -exec chmod 644 {} \;
   find . -type d -exec chmod 755 {} \;
   chmod 600 .env
   ```

3. **Apache Configuration**
   ```apache
   # Add to .htaccess or virtual host
   RewriteEngine On
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteCond %{REQUEST_FILENAME} !-d
   RewriteRule ^(.*)$ index.php [QSA,L]
   
   # Security headers
   Header always set X-Content-Type-Options nosniff
   Header always set X-Frame-Options DENY
   Header always set X-XSS-Protection "1; mode=block"
   ```

## Project Structure

```
solar-ecommerce/
├── public/                 # Web-accessible files
│   ├── index.php          # Home page
│   ├── category.php       # Category listings
│   ├── product.php        # Product details
│   ├── cart.php           # Shopping cart
│   ├── checkout.php       # Checkout process
│   ├── login.php          # User authentication
│   ├── register.php       # User registration
│   ├── orders.php         # Order history
│   └── admin/             # Admin panel
├── src/                   # Application logic
│   ├── controllers/       # Request handlers
│   ├── models/           # Data models
│   ├── services/         # Business logic
│   └── middleware/       # Request middleware
├── includes/             # Shared components
│   ├── config.php        # Configuration
│   ├── db.php           # Database connection
│   ├── auth.php         # Authentication helpers
│   └── helpers.php      # Utility functions
├── templates/            # HTML templates
│   ├── header.php       # Common header
│   ├── footer.php       # Common footer
│   └── components/      # Reusable components
├── assets/              # Static assets
│   ├── css/            # Stylesheets
│   ├── js/             # JavaScript modules
│   └── images/         # Static images
├── uploads/            # User uploads (secure)
├── db/                 # Database files
│   ├── schema.sql      # Database schema
│   └── seed.sql        # Sample data
├── tests/              # Test files
├── logs/               # Application logs
├── .env.example        # Environment template
└── README.md           # This file
```

## Configuration

### Environment Variables

Key configuration options in `.env`:

```bash
# Database
DB_HOST=localhost
DB_NAME=solar_ecommerce
DB_USER=root
DB_PASS=your_password

# Application
APP_NAME="Solar E-Commerce"
APP_URL=http://localhost/solar-ecommerce
APP_ENV=development
APP_DEBUG=true

# Security
SESSION_LIFETIME=7200
PASSWORD_MIN_LENGTH=8

# File Uploads
UPLOAD_MAX_SIZE=5242880  # 5MB
UPLOAD_ALLOWED_TYPES=jpg,jpeg,png,gif,webp
```

### Database Configuration

The application uses MySQL with the following key tables:
- `users` - User accounts and authentication
- `categories` - Product categories (hierarchical)
- `products` - Product catalog with full-text search
- `orders` - Customer orders and status tracking
- `carts` - Shopping cart persistence

## Usage

### Customer Workflow
1. Browse products by category or search
2. Add items to shopping cart
3. Register account or login
4. Complete checkout with shipping address
5. View order history and status

### Admin Workflow
1. Login to admin panel (/admin)
2. Manage products and categories
3. Process customer orders
4. View sales analytics and reports
5. Manage user accounts

## API Endpoints

### Frontend Routes
- `GET /` - Home page
- `GET /category.php?slug=solar-panels` - Category listing
- `GET /product.php?id=123` - Product details
- `POST /cart_add.php` - Add to cart
- `GET /checkout.php` - Checkout page
- `POST /place_order.php` - Place order

### Admin Routes
- `GET /admin/dashboard.php` - Admin dashboard
- `GET /admin/products.php` - Product management
- `GET /admin/orders.php` - Order management
- `POST /admin/products.php?action=create` - Create product

## Testing

### Manual Testing
1. **Registration Flow**: Create account, verify email validation
2. **Shopping Flow**: Browse → Add to cart → Checkout → Order
3. **Admin Flow**: Login → Manage products → Process orders

### Automated Testing
```bash
# Run PHP unit tests
php tests/run_tests.php

# Test database connection
php tests/test_db_connection.php

# Test authentication
php tests/test_auth.php
```

## Security Considerations

### Implemented Security Measures
- **SQL Injection Prevention**: PDO prepared statements
- **XSS Protection**: Output escaping and CSP headers
- **CSRF Protection**: Token validation on forms
- **Password Security**: Bcrypt hashing
- **File Upload Security**: Type/size validation
- **Session Security**: Secure cookie settings

### Production Security Checklist
- [ ] Enable HTTPS with valid SSL certificate
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`
- [ ] Configure secure file permissions (644/755)
- [ ] Enable database user with minimal privileges
- [ ] Configure firewall rules
- [ ] Set up regular database backups
- [ ] Enable error logging and monitoring
- [ ] Configure rate limiting for login attempts

## Maintenance

### Regular Tasks
- **Database Backups**: Daily automated backups
- **Log Rotation**: Weekly log file rotation
- **Security Updates**: Monthly PHP/MySQL updates
- **Performance Monitoring**: Monitor page load times

### Adding Payment Gateway
1. Update `PAYMENT_PROVIDER` in `.env`
2. Implement payment service in `src/services/PaymentService.php`
3. Update checkout flow in `checkout.php`
4. Configure webhook endpoints for payment notifications

### Adding Email Service
1. Configure SMTP settings in `.env`
2. Update `src/services/EmailService.php`
3. Create email templates in `templates/emails/`
4. Test email delivery and formatting

## Troubleshooting

### Common Issues

**Database Connection Error**
```bash
# Check MySQL service
sudo systemctl status mysql  # Linux
# Verify credentials in .env file
# Check database exists and user has permissions
```

**File Upload Issues**
```bash
# Check upload directory permissions
chmod 755 uploads/
# Verify PHP upload settings
php -i | grep upload
```

**Session Issues**
```bash
# Check session directory permissions
# Verify session configuration in php.ini
# Clear browser cookies and cache
```

## Support

For technical support or questions:
- Check the troubleshooting section above
- Review error logs in `logs/app.log`
- Verify environment configuration in `.env`
- Test with sample data from `db/seed.sql`

## License

This project is licensed under the MIT License. See LICENSE file for details.

## Contributing

1. Fork the repository
2. Create feature branch (`git checkout -b feature/new-feature`)
3. Commit changes (`git commit -am 'Add new feature'`)
4. Push to branch (`git push origin feature/new-feature`)
5. Create Pull Request

---

**Default Admin Account:**
- Email: admin@solarstore.com
- Password: admin123
- **⚠️ Change this password immediately in production!**