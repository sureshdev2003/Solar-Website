<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get cart count
$cartCount = 0;
if (isset($_SESSION['user_id'])) {
    require_once '../src/services/CartService.php';
    $cartService = new CartService($pdo);
    $cartCount = $cartService->getCartItemCount($_SESSION['user_id']);
}
?>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
        <!-- Brand -->
        <a class="navbar-brand fw-bold text-primary" href="index.php">
            <i class="fas fa-solar-panel me-2"></i>SolarShop
        </a>

        <!-- Mobile toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navigation -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="productsDropdown" role="button" data-bs-toggle="dropdown">
                        Products
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="products.php">All Products</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="products.php?category=solar-panels">Solar Panels</a></li>
                        <li><a class="dropdown-item" href="products.php?category=inverters">Inverters</a></li>
                        <li><a class="dropdown-item" href="products.php?category=batteries">Batteries</a></li>
                        <li><a class="dropdown-item" href="products.php?category=accessories">Accessories</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="contact.php">Contact</a>
                </li>
            </ul>

            <!-- Search -->
            <form class="d-flex me-3" action="search.php" method="GET">
                <div class="input-group">
                    <input class="form-control" type="search" name="q" placeholder="Search products..." 
                           value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                    <button class="btn btn-outline-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>

            <!-- User actions -->
            <ul class="navbar-nav">
                <!-- Cart -->
                <li class="nav-item">
                    <a class="nav-link position-relative" href="cart.php">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cartCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-count">
                            <?php echo $cartCount; ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </li>

                <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Logged in user -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user me-1"></i>
                        <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Account'); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">
                            <i class="fas fa-user me-2"></i>My Profile
                        </a></li>
                        <li><a class="dropdown-item" href="orders.php">
                            <i class="fas fa-box me-2"></i>My Orders
                        </a></li>
                        <li><a class="dropdown-item" href="wishlist.php">
                            <i class="fas fa-heart me-2"></i>Wishlist
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                        <li><a class="dropdown-item" href="admin/index.php">
                            <i class="fas fa-cog me-2"></i>Admin Panel
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </li>
                <?php else: ?>
                <!-- Guest user -->
                <li class="nav-item">
                    <a class="nav-link" href="login.php">
                        <i class="fas fa-sign-in-alt me-1"></i>Login
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="register.php">
                        <i class="fas fa-user-plus me-1"></i>Register
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Breadcrumb (if not on homepage) -->
<?php if (basename($_SERVER['PHP_SELF']) !== 'index.php'): ?>
<nav aria-label="breadcrumb" class="bg-light py-2">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <?php
            $currentPage = basename($_SERVER['PHP_SELF'], '.php');
            $pageNames = [
                'products' => 'Products',
                'product' => 'Product Details',
                'cart' => 'Shopping Cart',
                'checkout' => 'Checkout',
                'profile' => 'My Profile',
                'orders' => 'My Orders',
                'about' => 'About Us',
                'contact' => 'Contact Us',
                'login' => 'Login',
                'register' => 'Register'
            ];
            
            if (isset($pageNames[$currentPage])):
            ?>
            <li class="breadcrumb-item active"><?php echo $pageNames[$currentPage]; ?></li>
            <?php endif; ?>
        </ol>
    </div>
</nav>
<?php endif; ?>