<?php
session_start();
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Create products table if it doesn't exist
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        image_url VARCHAR(500),
        category VARCHAR(100),
        stock_quantity INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Table creation failed
}

// Get products
$query = "SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$query = "SELECT DISTINCT category FROM products WHERE is_active = 1 AND category IS NOT NULL ORDER BY category";
$stmt = $conn->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - GIRA Store</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Products Hero -->
    <section class="courses-hero">
        <div class="container">
            <h1 class="courses-hero-title">GIRA Store</h1>
            <p class="courses-hero-subtitle">Discover premium products for research, education, and professional development</p>
        </div>
    </section>

    <!-- Products Main -->
    <section class="courses-main">
        <div class="container">
            
            <!-- Search and Filter -->
            <div class="search-filter-section">
                <div class="search-controls">
                    <div class="search-form">
                        <div class="search-form-inner">
                            <input type="text" id="productSearch" class="search-input" placeholder="Search products...">
                            <button class="search-btn"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                    <div class="courses-count">
                        <span id="productCount"><?php echo count($products); ?> products</span>
                    </div>
                </div>
                
                <!-- Category Filter -->
                <?php if (!empty($categories)): ?>
                <div class="category-filter-tabs">
                    <a href="#" class="category-filter-tab active" data-category="all">All Products</a>
                    <?php foreach ($categories as $category): ?>
                    <a href="#" class="category-filter-tab" data-category="<?php echo htmlspecialchars($category); ?>">
                        <?php echo htmlspecialchars($category); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Products Grid -->
            <?php if (!empty($products)): ?>
            <div class="courses-listing-grid" id="productsGrid">
                <?php foreach ($products as $product): ?>
                <div class="course-listing-card product-card" data-category="<?php echo htmlspecialchars($product['category'] ?? ''); ?>">
                    
                    <!-- Product Image -->
                    <?php if ($product['image_url']): ?>
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="course-listing-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php else: ?>
                    <div class="course-listing-placeholder">
                        <i class="fas fa-box"></i>
                        <?php echo htmlspecialchars($product['name']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Product Content -->
                    <div class="course-listing-content">
                        
                        <!-- Category Badge -->
                        <?php if ($product['category']): ?>
                        <div class="course-listing-category">
                            <span class="course-listing-category-badge">
                                <?php echo htmlspecialchars($product['category']); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Product Title -->
                        <h3 class="course-listing-title">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h3>
                        
                        <!-- Product Description -->
                        <?php if ($product['description']): ?>
                        <p class="course-listing-instructor">
                            <?php echo htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : ''); ?>
                        </p>
                        <?php endif; ?>
                        
                        <!-- Stock Status -->
                        <div class="course-listing-rating">
                            <?php if ($product['stock_quantity'] > 0): ?>
                            <span class="rating-stars" style="color: var(--secondary-green);">
                                <i class="fas fa-check-circle"></i> In Stock (<?php echo $product['stock_quantity']; ?>)
                            </span>
                            <?php else: ?>
                            <span class="rating-stars" style="color: var(--danger-color);">
                                <i class="fas fa-times-circle"></i> Out of Stock
                            </span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Price and Action -->
                        <div class="course-listing-footer">
                            <div class="course-listing-price">
                                RWF <?php echo number_format($product['price']); ?>
                            </div>
                            <?php if ($product['stock_quantity'] > 0): ?>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <div style="display: flex; align-items: center; border: 1px solid var(--border-color); border-radius: 6px;">
                                    <button onclick="changeQuantity(<?php echo $product['id']; ?>, -1)" style="background: none; border: none; padding: 0.5rem; cursor: pointer;">-</button>
                                    <input type="number" id="qty-<?php echo $product['id']; ?>" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" style="width: 50px; text-align: center; border: none; outline: none;">
                                    <button onclick="changeQuantity(<?php echo $product['id']; ?>, 1)" style="background: none; border: none; padding: 0.5rem; cursor: pointer;">+</button>
                                </div>
                                <button class="course-listing-enroll-btn add-to-cart-btn" data-product-id="<?php echo $product['id']; ?>">
                                    <i class="fas fa-shopping-cart"></i> Add
                                </button>
                            </div>
                            <?php else: ?>
                            <button class="course-listing-enroll-btn" disabled style="opacity: 0.5;">
                                Out of Stock
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php else: ?>
            <!-- No Products -->
            <div class="no-courses">
                <div class="no-courses-icon">
                    <i class="fas fa-store-slash"></i>
                </div>
                <h3 class="no-courses-title">No Products Available</h3>
                <p class="no-courses-text">We're working on adding amazing products to our store. Check back soon!</p>
                <a href="contact.php" class="no-courses-btn">Contact Us</a>
            </div>
            <?php endif; ?>
            
        </div>
    </section>

    <!-- Floating Cart -->
    <div id="floatingCart" class="floating-cart" style="display: none;">
        <div class="cart-icon">
            <i class="fas fa-shopping-cart"></i>
            <span class="cart-count" id="cartCount">0</span>
        </div>
        <div class="cart-dropdown" id="cartDropdown" style="display: none;">
            <div class="cart-header">
                <h4>Shopping Cart</h4>
                <button onclick="toggleCart()" class="close-cart">×</button>
            </div>
            <div class="cart-items" id="cartItems"></div>
            <div class="cart-footer">
                <div class="cart-total" id="cartTotal">Total: RWF 0</div>
                <button onclick="goToCheckout()" class="btn btn-primary">Checkout</button>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Search functionality
        document.getElementById('productSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const products = document.querySelectorAll('.product-card');
            let visibleCount = 0;
            
            products.forEach(product => {
                const title = product.querySelector('.course-listing-title').textContent.toLowerCase();
                const description = product.querySelector('.course-listing-instructor')?.textContent.toLowerCase() || '';
                
                if (title.includes(searchTerm) || description.includes(searchTerm)) {
                    product.style.display = 'block';
                    visibleCount++;
                } else {
                    product.style.display = 'none';
                }
            });
            
            document.getElementById('productCount').textContent = visibleCount + ' products';
        });
        
        // Category filter
        document.querySelectorAll('.category-filter-tab').forEach(tab => {
            tab.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Update active tab
                document.querySelectorAll('.category-filter-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                const category = this.dataset.category;
                const products = document.querySelectorAll('.product-card');
                let visibleCount = 0;
                
                products.forEach(product => {
                    if (category === 'all' || product.dataset.category === category) {
                        product.style.display = 'block';
                        visibleCount++;
                    } else {
                        product.style.display = 'none';
                    }
                });
                
                document.getElementById('productCount').textContent = visibleCount + ' products';
            });
        });
        
        // Cart management
        let cart = JSON.parse(localStorage.getItem('gira_cart') || '[]');
        
        function updateCartDisplay() {
            const cartCount = cart.reduce((sum, item) => sum + item.quantity, 0);
            document.getElementById('cartCount').textContent = cartCount;
            document.getElementById('floatingCart').style.display = 'block';
            
            // Update cart items
            const cartItems = document.getElementById('cartItems');
            cartItems.innerHTML = '';
            let total = 0;
            
            cart.forEach(item => {
                const product = <?php echo json_encode($products); ?>.find(p => p.id == item.id);
                if (product) {
                    const itemTotal = product.price * item.quantity;
                    total += itemTotal;
                    cartItems.innerHTML += `
                        <div class="cart-item">
                            <img src="${product.image_url || 'https://via.placeholder.com/50'}" alt="${product.name}">
                            <div class="item-details">
                                <h5>${product.name}</h5>
                                <p>RWF ${Number(product.price).toLocaleString()} x ${item.quantity}</p>
                            </div>
                            <button onclick="removeFromCart('${item.id}')" class="remove-item">×</button>
                        </div>
                    `;
                }
            });
            
            document.getElementById('cartTotal').textContent = `Total: RWF ${total.toLocaleString()}`;
        }
        
        function toggleCart() {
            const dropdown = document.getElementById('cartDropdown');
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        }
        
        function removeFromCart(productId) {
            cart = cart.filter(item => item.id !== productId);
            localStorage.setItem('gira_cart', JSON.stringify(cart));
            updateCartDisplay();
        }
        
        function goToCheckout() {
            if (cart.length > 0) {
                window.location.href = 'checkout.php';
            }
        }
        
        // Quantity change function
        function changeQuantity(productId, change) {
            const qtyInput = document.getElementById(`qty-${productId}`);
            let newQty = parseInt(qtyInput.value) + change;
            const maxQty = parseInt(qtyInput.max);
            
            if (newQty < 1) newQty = 1;
            if (newQty > maxQty) newQty = maxQty;
            
            qtyInput.value = newQty;
        }
        
        // Add to cart functionality
        document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const productId = this.dataset.productId;
                const quantity = parseInt(document.getElementById(`qty-${productId}`).value);
                const existingItem = cart.find(item => item.id === productId);
                
                if (existingItem) {
                    existingItem.quantity += quantity;
                } else {
                    cart.push({ id: productId, quantity: quantity });
                }
                
                localStorage.setItem('gira_cart', JSON.stringify(cart));
                updateCartDisplay();
                
                // Visual feedback
                this.innerHTML = '<i class="fas fa-check"></i> Added!';
                this.style.background = 'var(--secondary-green)';
                
                setTimeout(() => {
                    this.innerHTML = '<i class="fas fa-shopping-cart"></i> Add';
                    this.style.background = '';
                }, 2000);
            });
        });
        
        // Cart icon click
        document.getElementById('floatingCart').addEventListener('click', toggleCart);
        
        // Initialize cart display
        updateCartDisplay();
    </script>
</body>
</html>