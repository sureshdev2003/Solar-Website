<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';
require_once '../src/services/ProductService.php';
require_once '../src/services/CategoryService.php';

$productService = new ProductService($pdo);
$categoryService = new CategoryService($pdo);

// Get featured products
$featuredProducts = $productService->getFeaturedProducts(8);

// Get popular categories
$categories = $categoryService->getMainCategories();

// Get latest products
$latestProducts = $productService->getLatestProducts(4);

$pageTitle = 'Solar Energy Solutions - Home';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <?php include '../templates/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">Power Your Future with Solar Energy</h1>
                    <p class="lead mb-4">Discover our comprehensive range of solar panels, inverters, and energy storage solutions. Join thousands of customers who've made the switch to clean, renewable energy.</p>
                    <div class="d-flex gap-3">
                        <a href="products.php" class="btn btn-light btn-lg">
                            <i class="fas fa-solar-panel me-2"></i>Shop Now
                        </a>
                        <a href="#learn-more" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-info-circle me-2"></i>Learn More
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="assets/images/hero-solar.jpg" alt="Solar Installation" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-4 mb-4">
                    <div class="feature-box p-4">
                        <i class="fas fa-leaf fa-3x text-success mb-3"></i>
                        <h4>Eco-Friendly</h4>
                        <p>Reduce your carbon footprint with clean, renewable solar energy solutions.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box p-4">
                        <i class="fas fa-dollar-sign fa-3x text-warning mb-3"></i>
                        <h4>Cost Savings</h4>
                        <p>Save up to 90% on your electricity bills with our efficient solar systems.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box p-4">
                        <i class="fas fa-tools fa-3x text-primary mb-3"></i>
                        <h4>Expert Installation</h4>
                        <p>Professional installation and 25-year warranty on all solar panel systems.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Product Categories -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <h2 class="display-5 fw-bold mb-3">Shop by Category</h2>
                    <p class="lead text-muted">Find the perfect solar solution for your needs</p>
                </div>
            </div>
            <div class="row">
                <?php foreach ($categories as $category): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card category-card h-100 border-0 shadow-sm">
                        <div class="card-img-top position-relative overflow-hidden">
                            <img src="<?php echo $category['image'] ?: 'assets/images/category-default.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($category['name']); ?>" 
                                 class="img-fluid category-image">
                            <div class="category-overlay">
                                <a href="products.php?category=<?php echo $category['id']; ?>" 
                                   class="btn btn-primary">View Products</a>
                            </div>
                        </div>
                        <div class="card-body text-center">
                            <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($category['description']); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <h2 class="display-5 fw-bold mb-3">Featured Products</h2>
                    <p class="lead text-muted">Our most popular solar energy solutions</p>
                </div>
            </div>
            <div class="row">
                <?php foreach ($featuredProducts as $product): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card product-card h-100 border-0 shadow-sm">
                        <div class="position-relative">
                            <img src="<?php echo $product['image'] ?: 'assets/images/product-default.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                 class="card-img-top product-image">
                            <?php if ($product['is_featured']): ?>
                            <span class="badge bg-warning position-absolute top-0 start-0 m-2">Featured</span>
                            <?php endif; ?>
                            <?php if ($product['stock_quantity'] <= 5): ?>
                            <span class="badge bg-danger position-absolute top-0 end-0 m-2">Low Stock</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="card-text text-muted flex-grow-1"><?php echo truncateText($product['description'], 100); ?></p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="h5 text-primary mb-0">$<?php echo number_format($product['price'], 2); ?></span>
                                    <div class="rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= 4 ? 'text-warning' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary">View Details</a>
                                    <button class="btn btn-primary add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-cart-plus me-2"></i>Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="products.php" class="btn btn-primary btn-lg">View All Products</a>
            </div>
        </div>
    </section>    
<!-- Latest Products -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <h2 class="display-5 fw-bold mb-3">Latest Arrivals</h2>
                    <p class="lead text-muted">Check out our newest solar products</p>
                </div>
            </div>
            <div class="row">
                <?php foreach ($latestProducts as $product): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card product-card h-100 border-0 shadow-sm">
                        <div class="position-relative">
                            <img src="<?php echo $product['image'] ?: 'assets/images/product-default.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                 class="card-img-top product-image">
                            <span class="badge bg-success position-absolute top-0 start-0 m-2">New</span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="card-text text-muted flex-grow-1"><?php echo truncateText($product['description'], 100); ?></p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="h5 text-primary mb-0">$<?php echo number_format($product['price'], 2); ?></span>
                                    <small class="text-muted">Stock: <?php echo $product['stock_quantity']; ?></small>
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary">View Details</a>
                                    <button class="btn btn-primary add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-cart-plus me-2"></i>Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h3 class="fw-bold mb-3">Stay Updated with Solar Innovations</h3>
                    <p class="mb-0">Get the latest news, product updates, and exclusive offers delivered to your inbox.</p>
                </div>
                <div class="col-lg-6">
                    <form class="newsletter-form">
                        <div class="input-group">
                            <input type="email" class="form-control form-control-lg" placeholder="Enter your email address" required>
                            <button class="btn btn-light btn-lg" type="submit">
                                <i class="fas fa-paper-plane me-2"></i>Subscribe
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <h2 class="display-5 fw-bold mb-3">What Our Customers Say</h2>
                    <p class="lead text-muted">Real experiences from satisfied solar customers</p>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="card testimonial-card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="fas fa-quote-left fa-2x text-primary"></i>
                            </div>
                            <p class="card-text">"Excellent service and high-quality solar panels. Our electricity bill has dropped by 85% since installation!"</p>
                            <div class="rating mb-3">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <h6 class="card-title">Sarah Johnson</h6>
                            <small class="text-muted">Homeowner, California</small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 mb-4">
                    <div class="card testimonial-card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="fas fa-quote-left fa-2x text-primary"></i>
                            </div>
                            <p class="card-text">"Professional installation team and great customer support. The system has been working flawlessly for 2 years."</p>
                            <div class="rating mb-3">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <h6 class="card-title">Mike Chen</h6>
                            <small class="text-muted">Business Owner, Texas</small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 mb-4">
                    <div class="card testimonial-card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="fas fa-quote-left fa-2x text-primary"></i>
                            </div>
                            <p class="card-text">"Amazing ROI on our solar investment. The quality of products exceeded our expectations."</p>
                            <div class="rating mb-3">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <h6 class="card-title">Emily Rodriguez</h6>
                            <small class="text-muted">Engineer, Florida</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include '../templates/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <script>
    // Add to cart functionality
    document.addEventListener('DOMContentLoaded', function() {
        const addToCartButtons = document.querySelectorAll('.add-to-cart');
        
        addToCartButtons.forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product-id');
                addToCart(productId);
            });
        });
        
        // Newsletter subscription
        const newsletterForm = document.querySelector('.newsletter-form');
        if (newsletterForm) {
            newsletterForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const email = this.querySelector('input[type="email"]').value;
                
                // Here you would typically send the email to your backend
                alert('Thank you for subscribing to our newsletter!');
                this.reset();
            });
        }
    });
    
    function addToCart(productId) {
        fetch('cart_add.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&quantity=1`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update cart count in header
                updateCartCount();
                
                // Show success message
                showNotification('Product added to cart successfully!', 'success');
            } else {
                showNotification(data.message || 'Error adding product to cart', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error adding product to cart', 'error');
        });
    }
    
    function updateCartCount() {
        fetch('cart_count.php')
        .then(response => response.json())
        .then(data => {
            const cartBadge = document.querySelector('.cart-count');
            if (cartBadge) {
                cartBadge.textContent = data.count;
            }
        });
    }
    
    function showNotification(message, type) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 3000);
    }
    </script>
</body>
</html>