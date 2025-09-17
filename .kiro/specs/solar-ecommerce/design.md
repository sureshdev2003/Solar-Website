# Design Document

## Overview

The Solar E-Commerce platform is designed as a traditional server-rendered web application using PHP with MySQL, following MVC architectural patterns. The system prioritizes security, performance, and maintainability while providing a seamless shopping experience across all devices. The architecture separates concerns between presentation (HTML/CSS/JS), business logic (PHP controllers and models), and data persistence (MySQL with proper normalization).

## Architecture

### High-Level Architecture

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Frontend      │    │   Backend       │    │   Database      │
│   (Browser)     │◄──►│   (Apache/PHP)  │◄──►│   (MySQL)       │
│                 │    │                 │    │                 │
│ • HTML/CSS/JS   │    │ • Controllers   │    │ • Normalized    │
│ • Responsive    │    │ • Models        │    │   Schema        │
│ • Client        │    │ • Services      │    │ • Indexes       │
│   Validation    │    │ • Middleware    │    │ • Constraints   │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

### Directory Structure

```
solar-ecommerce/
├── public/                 # Web-accessible files
│   ├── index.php          # Home page
│   ├── category.php       # Category listings
│   ├── product.php        # Product details
│   ├── cart.php           # Shopping cart
│   ├── checkout.php       # Checkout process
│   ├── login.php          # Authentication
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
├── uploads/            # User-uploaded files (outside webroot)
├── db/                 # Database files
│   ├── schema.sql      # Database schema
│   └── seed.sql        # Sample data
├── tests/              # Test files
└── .env.example        # Environment template
```

## Components and Interfaces

### Database Layer

**Connection Management:**
- PDO with prepared statements for all queries
- Connection pooling through persistent connections
- Transaction support for multi-table operations
- Error handling with appropriate logging

**Key Models:**
- `User`: Authentication and profile management
- `Product`: Catalog items with categories and images
- `Category`: Hierarchical product organization
- `Cart`: Session and persistent cart management
- `Order`: Purchase transactions and fulfillment
- `OrderItem`: Individual order line items

### Business Logic Layer

**Controllers:**
- `HomeController`: Landing page and featured content
- `ProductController`: Catalog browsing and search
- `CartController`: Shopping cart operations
- `OrderController`: Checkout and order management
- `AuthController`: User authentication flows
- `AdminController`: Administrative functions

**Services:**
- `AuthService`: User authentication and session management
- `CartService`: Cart operations and persistence
- `OrderService`: Order processing and fulfillment
- `ProductService`: Catalog management and search
- `EmailService`: Notification delivery (stubbed)
- `PaymentService`: Payment processing (stubbed)

### Presentation Layer

**Frontend Components:**
- Responsive grid system using CSS Grid and Flexbox
- Modular CSS architecture with BEM naming convention
- Progressive enhancement with vanilla JavaScript
- Client-side validation with server-side fallback
- Accessible forms and navigation

**Template System:**
- PHP-based templating with shared layouts
- Component-based approach for reusable elements
- XSS protection through proper output escaping
- SEO-friendly markup with semantic HTML

## Data Models

### Core Database Schema

```sql
-- Users table with role-based access
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- Hierarchical categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description TEXT,
    parent_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_parent (parent_id)
);

-- Products with full-text search support
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    sku VARCHAR(64) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    weight DECIMAL(8,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    INDEX idx_sku (sku),
    INDEX idx_category (category_id),
    INDEX idx_price (price),
    FULLTEXT idx_search (name, description)
);

-- Product images with ordering
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    url VARCHAR(255) NOT NULL,
    alt VARCHAR(255),
    position INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_position (product_id, position)
);

-- Session and persistent carts
CREATE TABLE carts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    session_id VARCHAR(128) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_session (session_id)
);

CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cart_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    UNIQUE KEY unique_cart_product (cart_id, product_id)
);

-- Orders with comprehensive tracking
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    order_number VARCHAR(64) NOT NULL UNIQUE,
    status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') DEFAULT 'Pending',
    total DECIMAL(10,2) NOT NULL,
    shipping_address JSON,
    payment_status ENUM('Pending','Paid','Failed') DEFAULT 'Pending',
    tracking_number VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_order_number (order_number),
    INDEX idx_user_orders (user_id),
    INDEX idx_status (status)
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Password reset tokens
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_expires (expires_at)
);
```

### Data Relationships

- **Users** have many **Orders** (one-to-many)
- **Categories** can have **Products** and child **Categories** (one-to-many, hierarchical)
- **Products** belong to **Categories** and have many **ProductImages** (many-to-one, one-to-many)
- **Carts** contain **CartItems** which reference **Products** (one-to-many)
- **Orders** contain **OrderItems** which reference **Products** (one-to-many)

## Error Handling

### Client-Side Error Handling

**Form Validation:**
- Real-time validation feedback using JavaScript
- Visual indicators for field errors and success states
- Graceful degradation when JavaScript is disabled
- Accessibility-compliant error messaging

**User Experience:**
- Loading states for asynchronous operations
- Retry mechanisms for failed requests
- Clear error messages with actionable guidance
- Fallback content for missing images or data

### Server-Side Error Handling

**Exception Management:**
- Custom exception classes for different error types
- Centralized error logging with appropriate detail levels
- User-friendly error pages with helpful information
- Security-conscious error messages (no sensitive data exposure)

**Database Error Handling:**
- Transaction rollback on multi-table operation failures
- Graceful handling of constraint violations
- Connection failure recovery mechanisms
- Query timeout handling

**Security Error Handling:**
- Rate limiting for authentication attempts
- CSRF token validation with clear error responses
- Input validation with sanitization and rejection
- File upload security with type and size validation

## Testing Strategy

### Unit Testing

**PHP Unit Tests:**
- Model validation and business logic testing
- Service layer functionality verification
- Database interaction testing with test fixtures
- Authentication and authorization flow testing

**JavaScript Testing:**
- Cart manipulation functionality
- Form validation logic
- Client-side utility functions
- DOM interaction components

### Integration Testing

**API Endpoint Testing:**
- Complete request/response cycle validation
- Authentication and authorization integration
- Database transaction integrity
- Error handling and edge case coverage

**User Flow Testing:**
- Registration and login processes
- Product browsing and search functionality
- Cart operations and checkout flow
- Admin panel operations and data management

### Security Testing

**Vulnerability Assessment:**
- SQL injection prevention verification
- XSS protection validation
- CSRF token implementation testing
- File upload security validation
- Session management security review

**Performance Testing:**
- Database query optimization validation
- Page load time measurement
- Concurrent user simulation
- Resource utilization monitoring

### Test Data Management

**Fixtures and Seed Data:**
- Consistent test data across environments
- Realistic product catalog for testing
- User accounts with various permission levels
- Order data covering different scenarios

**Test Environment Setup:**
- Isolated test database configuration
- Automated test data reset procedures
- Environment-specific configuration management
- Continuous integration pipeline integration