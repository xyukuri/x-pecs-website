<?php
// Keep old admin page links working while the admin interface has its own entry point.
$adminPages = ['admin', 'admin_archived', 'admin_accounts', 'admin_feedback'];
$requestedPage = (string) ($_GET['page'] ?? '');
if ($requestedPage === 'admin_login') {
    header('Location: index.php?page=login');
    exit;
}
if (in_array($requestedPage, $adminPages, true)) {
    // Preserve filters and anchors when forwarding older query-string routes.
    $query = $_SERVER['QUERY_STRING'] ?? http_build_query($_GET);
    header('Location: admin/index.php?' . $query);
    exit;
}

require_once __DIR__ . '/src/bootstrap.php';
$currentCartCount = cartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>X-PECS | Smartphone Database</title>
    <link rel="icon" type="image/svg+xml" href="public/images/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="public/styles/site.css">
</head>
<body class="<?= $page === 'receipt' ? 'receipt-print-page' : '' ?>" data-confirmation-redirect="<?= htmlspecialchars($confirmationMessage ? $confirmationRedirect : '') ?>">
    <!-- Primary navigation and authenticated-user actions. -->
    <header>
        <a href="?page=home" class="logo">X-<span>PECS</span></a>
        <nav>
            <a href="?page=home" class="nav-link <?= $page === 'home' ? 'active' : '' ?>">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                Home
            </a>
            <a href="?page=products"
                class="nav-link <?= $page === 'products' || $page === 'product' ? 'active' : '' ?>">
                <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i>
                Products
            </a>
            <a href="?page=compare" class="nav-link <?= $page === 'compare' ? 'active' : '' ?>">
                <i class="fa-solid fa-code-compare" aria-hidden="true"></i>
                Compare
            </a>
            <a href="?page=help" class="nav-link <?= $page === 'help' ? 'active' : '' ?>">
                <i class="fa-solid fa-circle-question" aria-hidden="true"></i>
                Help
            </a>
            <a href="?page=support" class="nav-link <?= $page === 'support' ? 'active' : '' ?>">
                <i class="fa-solid fa-headset" aria-hidden="true"></i>
                Support
            </a>
            <?php if (loggedIn() && isAdmin()): ?>
                <a href="admin/index.php?page=admin" class="nav-link">
                    <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                    Admin Dashboard
                </a>
                <span class="user-name">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <?= htmlspecialchars(currentUser()["username"]) ?>
                </span>
                <a href="?page=logout" class="nav-link nav-btn">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    Logout
                </a>
            <?php elseif (loggedIn()): ?>
                <a href="?page=cart" class="nav-link <?= $page === 'cart' ? 'active' : '' ?>">
                    <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                    Cart <span class="cart-badge" data-cart-count><?= $currentCartCount ?></span>
                </a>
                <a href="?page=orders" class="nav-link <?= $page === 'orders' ? 'active' : '' ?>">
                    <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                    Orders
                </a>
                <span class="user-name">
                    <i class="fa-solid fa-user-circle" aria-hidden="true"></i>
                    <?= htmlspecialchars(currentUser()["username"]) ?>
                </span>
                <a href="?page=logout" class="nav-link nav-btn">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    Logout
                </a>
            <?php else: ?>
                <a href="?page=login" class="nav-link">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                    Login
                </a>
                <a href="?page=register" class="nav-link nav-btn">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    Register
                </a>
            <?php endif; ?>
        </nav>
    </header>
    <?php if ($cartError !== ""): ?>
        <div class="alert alert-error cart-error" role="alert"><?= htmlspecialchars($cartError) ?></div>
    <?php endif; ?>
    <!-- Confirmation feedback is shown after registration, login, or checkout. -->
    <?php if ($page === "confirmation" && $confirmationMessage): ?>
        <main class="auth-page">
            <div class="auth-card confirmation-card" style="text-align:center;">
                <div class="confirmation-icon" aria-hidden="true">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <h1>
                    Success
                </h1>
                <p>
                    <?= htmlspecialchars($confirmationMessage) ?>
                </p>
                <small>
                    Redirecting in <span id="confirmation-countdown">3</span> seconds...
                </small>
            </div>
        </main>
    <?php endif; ?>
    <!-- The home page introduces the catalog and highlights featured products. -->
    <?php if ($page === "home"): ?>
        <section class="hero">
            <div class="hero-bg"></div>
            <div class="hero-text">
                <div class="hero-tag">
                    YOUR NEXT SMARTPHONE STARTS HERE
                </div>
                <h1>
                    Explore.<br>
                    Compare. <em>Choose.</em>
                </h1>
                <p>
                    Explore phones, compare the details that matter,
                    and find the right fit for you.
                </p>
                <div class="hero-actions">
                    <a href="?page=products" class="btn-primary">
                        Browse Smartphones
                    </a>
                    <?php if (!loggedIn()): ?>
                        <a href="?page=register" class="btn-outline">
                            Create Account
                        </a>
                    <?php else: ?>
                        <a href="?page=orders" class="btn-outline">
                            My Orders
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="carousel-wrapper">
                <div class="carousel-track">
                    <?php for ($carouselSet = 0; $carouselSet < 2; $carouselSet++): ?>
                        <div class="carousel-group"<?= $carouselSet === 1 ? ' aria-hidden="true"' : '' ?>>
                            <?php foreach ($products as $p): ?>
                                <a href="?page=product&id=<?= $p["id"] ?>" class="carousel-card" style="text-decoration:none;">
                                    <img src="<?= htmlspecialchars($p["image"]) ?>" alt="<?= htmlspecialchars($p["name"]) ?>">
                                    <h4>
                                        <?= htmlspecialchars($p["name"]) ?>
                                    </h4>
                                    <div class="carousel-brand">
                                        <?= htmlspecialchars($p["brand"]) ?>
                                    </div>
                                    <?= productPriceMarkup($p, "carousel-price") ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </section>
        <main class="page-inner home-featured">
            <h1 class="page-title">
                Featured Smartphones
            </h1>
            <p class="page-sub">
                Explore the latest devices in the X-PECS smartphone database.
            </p>
            <div class="phone-grid">
                <?php foreach (array_slice($products, 0, 6) as $p): ?>
                    <article class="phone-card">
                        <div class="phone-img-wrap">
                            <img src="<?= htmlspecialchars($p["image"]) ?>" class="phone-img"
                                alt="<?= htmlspecialchars($p["name"]) ?>">
                        </div>
                        <div class="phone-body">
                            <div class="phone-brand">
                                <?= htmlspecialchars($p["brand"]) ?>
                            </div>
                            <div class="phone-name">
                                <?= htmlspecialchars($p["name"]) ?>
                            </div>
                            <div class="specs">
                                <span class="spec">
                                    <?= htmlspecialchars($p["ram"]) ?>
                                </span>
                                <span class="spec">
                                    <?= htmlspecialchars($p["storage"]) ?>
                                </span>
                                <span class="spec">
                                    <?= htmlspecialchars($p["display"]) ?>
                                </span>
                            </div>
                            <?= productPriceMarkup($p, "price") ?>
                            <div class="actions">
                                <a href="?page=product&id=<?= $p["id"] ?>" class="btn-dark">
                                    Details
                                </a>
                                <?php if ((int) $p["stock"] > 0): ?>
                                    <?php if (loggedIn()): ?>
                                        <form method="POST" action="?page=add_cart" class="add-cart-form" data-add-to-cart>
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="id" value="<?= (int) $p["id"] ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <input type="hidden" name="return_page" value="home">
                                            <button type="submit" name="buy_now" value="1" class="btn-buy" data-buy-now>
                                                <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                                                Buy Now
                                            </button>
                                            <button type="submit" class="btn-primary">
                                                <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                                                Add to Cart
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <a href="?page=login" class="btn-primary">Login to Purchase</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="btn-disabled">Unavailable</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </main>
    <?php endif; ?>
    <!-- Product catalog with search and brand filtering. -->
    <?php if ($page === "products"): ?>
        <main class="page-inner">
            <div class="catalog-heading">
                <div>
                    <h1 class="page-title">Shop smartphones</h1>
                    <p class="page-sub">
                        Compare features, check current prices, and choose your next phone.
                    </p>
                </div>
                <span class="product-count">
                    <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i>
                    <?= count($products) ?> <?= count($products) === 1 ? "phone" : "phones" ?>
                </span>
            </div>
            <form method="GET" class="filter-box" id="product-search-form">
                <input type="hidden" name="page" value="products">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="search-input"
                        placeholder="Search by smartphone, brand, or feature..." aria-label="Search products">
                </div>
                <?php if ($search !== "" || $brand !== ""): ?>
                    <a href="?page=products" class="btn-filter-reset">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        Clear
                    </a>
                <?php endif; ?>
            </form>
            <div class="brand-filters" aria-label="Filter by brand">
                <span class="filter-label">Brand</span>
                <a href="?page=products" class="brand-pill <?= $brand === '' ? 'active' : '' ?>">All</a>
                <?php foreach ($brands as $b): ?>
                    <a href="?page=products&brand=<?= urlencode($b) ?>" class="brand-pill <?= $brand === $b ? 'active' : '' ?>">
                        <?= htmlspecialchars($b) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (!$products): ?>
                <div class="empty">
                    <h2>
                        No Products Found
                    </h2>
                    <p>
                        Try another search.
                    </p>
                </div>
            <?php else: ?>
                <div class="phone-grid">
                    <?php foreach ($products as $p): ?>
                        <article class="phone-card" data-search="<?= htmlspecialchars(strtolower($p["brand"] . " " . $p["name"] . " " . $p["description"] . " " . $p["ram"] . " " . $p["storage"] . " " . $p["camera"]), ENT_QUOTES) ?>">
                            <div class="phone-img-wrap">
                                <img src="<?= htmlspecialchars($p["image"]) ?>" class="phone-img"
                                    alt="<?= htmlspecialchars($p["name"]) ?>">
                            </div>
                            <div class="phone-body">
                                <div class="phone-brand">
                                    <?= htmlspecialchars($p["brand"]) ?>
                                </div>
                                <div class="phone-name">
                                    <?= htmlspecialchars($p["name"]) ?>
                                </div>
                                <div class="phone-description">
                                    <?= htmlspecialchars($p["description"]) ?>
                                </div>
                                <div class="specs">
                                    <span class="spec">
                                        <?= htmlspecialchars($p["ram"]) ?>
                                    </span>
                                    <span class="spec">
                                        <?= htmlspecialchars($p["storage"]) ?>
                                    </span>
                                    <span class="spec">
                                        <?= htmlspecialchars($p["camera"]) ?>
                                    </span>
                                </div>
                                <?= productPriceMarkup($p, "price") ?>
                                <div class="stock-status <?= (int) $p["stock"] > 0 ? 'in-stock' : 'out-of-stock' ?>">
                                    <i class="fa-solid fa-circle" aria-hidden="true"></i>
                                    <?= (int) $p["stock"] > 0 ? ((int) $p["stock"] . ' available') : 'Out of stock' ?>
                                </div>
                                <div class="actions">
                                    <a href="?page=product&id=<?= $p["id"] ?>" class="btn-dark">
                                        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        View Details
                                    </a>
                                    <a href="?page=compare_add&id=<?= $p["id"] ?>" class="btn-dark">
                                        <i class="fa-solid fa-code-compare" aria-hidden="true"></i>
                                        Compare
                                    </a>
                                    <?php if ((int) $p["stock"] > 0): ?>
                                        <?php if (loggedIn()): ?>
                                            <form method="POST" action="?page=add_cart" class="add-cart-form" data-add-to-cart>
                                                <?= csrfInput() ?>
                                                <input type="hidden" name="id" value="<?= (int) $p["id"] ?>">
                                                <input type="hidden" name="quantity" value="1">
                                                <input type="hidden" name="return_page" value="products">
                                                <input type="hidden" name="return_search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="return_brand" value="<?= htmlspecialchars($brand, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" name="buy_now" value="1" class="btn-buy" data-buy-now>
                                                    <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                                                    Buy Now
                                                </button>
                                                <button type="submit" class="btn-primary">
                                                    <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                                                    Add to Cart
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <a href="?page=login" class="btn-primary">Login to Purchase</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="btn-disabled">Unavailable</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="empty client-empty" hidden>
                    <h2>No Products Found</h2>
                    <p>Try another search.</p>
                </div>
            <?php endif; ?>
        </main>
    <?php endif; ?>
    <!-- Detailed view for one selected smartphone. -->
    <?php if ($page === "product" && $singleProduct): ?>
        <main class="page-inner">
            <div class="detail-grid">
                <div class="white-card">
                    <img src="<?= htmlspecialchars($singleProduct["image"]) ?>" class="detail-image"
                        alt="<?= htmlspecialchars($singleProduct["name"]) ?>">
                </div>
                <div class="white-card">
                    <div class="phone-brand">
                        <?= htmlspecialchars($singleProduct["brand"]) ?>
                    </div>
                    <h1 class="detail-title">
                        <?= htmlspecialchars($singleProduct["name"]) ?>
                    </h1>
                    <p class="detail-description">
                        <?= htmlspecialchars($singleProduct["description"]) ?>
                    </p>
                    <?= productPriceMarkup($singleProduct, "product-price-detail") ?>
                    <table class="spec-table">
                        <tr>
                            <td>RAM</td>
                            <td><?= htmlspecialchars($singleProduct["ram"]) ?></td>
                        </tr>
                        <tr>
                            <td>Storage</td>
                            <td><?= htmlspecialchars($singleProduct["storage"]) ?></td>
                        </tr>
                        <tr>
                            <td>Display</td>
                            <td><?= htmlspecialchars($singleProduct["display"]) ?></td>
                        </tr>
                        <tr>
                            <td>Camera</td>
                            <td><?= htmlspecialchars($singleProduct["camera"]) ?></td>
                        </tr>
                        <tr>
                            <td>Battery</td>
                            <td><?= htmlspecialchars($singleProduct["battery"]) ?></td>
                        </tr>
                        <tr>
                            <td>Stock</td>
                            <td><?= $singleProduct["stock"] ?> available</td>
                        </tr>
                    </table>
                    <?php if ($singleProduct["stock"] > 0): ?>
                        <div class="actions" style="margin-top:25px;">
                            <?php if (loggedIn()): ?>
                                <form method="POST" action="?page=add_cart" class="add-cart-form" data-add-to-cart>
                                    <?= csrfInput() ?>
                                    <input type="hidden" name="id" value="<?= (int) $singleProduct["id"] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="return_page" value="product">
                                    <input type="hidden" name="return_product_id" value="<?= (int) $singleProduct["id"] ?>">
                                    <button type="submit" name="buy_now" value="1" class="btn-buy" data-buy-now>
                                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                                        Buy Now
                                    </button>
                                    <button type="submit" class="btn-primary">
                                        <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                                        Add to Cart
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="?page=login" class="btn-primary">
                                    Login to Purchase
                                </a>
                            <?php endif; ?>
                            <a href="?page=compare_add&id=<?= $singleProduct["id"] ?>" class="btn-dark">
                                Add to Compare
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-error">
                            This product is currently out of stock.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    <?php endif; ?>
    <!-- New-account registration form. -->
    <?php if ($page === "register"): ?>
        <div class="auth-page">
            <div class="auth-card register-card">
                <h1>
                    Create Account
                </h1>
                <p>
                    Register to purchase smartphones through X-PECS.
                </p>
                <?php if ($registerError): ?>
                    <div class="alert alert-error">
                        <?= htmlspecialchars($registerError) ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="?page=register" class="register-form">
                    <?= csrfInput() ?>
                    <div class="form-group">
                        <label>
                            Full Name
                        </label>
                        <input type="text" name="name" class="form-control" required autocomplete="name">
                    </div>
                    <div class="form-group">
                        <label>
                            Username
                        </label>
                        <input type="text" name="username" class="form-control" required minlength="3"
                            maxlength="20" pattern="[a-zA-Z0-9._\-]+" autocomplete="username">
                        <small class="field-hint">3-20 characters: letters, numbers, dots, underscores, or hyphens.</small>
                    </div>
                    <div class="form-group">
                        <label>
                            Email Address
                        </label>
                        <input type="email" name="email" class="form-control" required autocomplete="email">
                    </div>
                    <div class="form-group">
                        <label>
                            Password
                        </label>
                        <input type="password" name="password" class="form-control" minlength="6" required
                            autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>
                            Confirm Password
                        </label>
                        <input type="password" name="confirm" class="form-control" minlength="6" required
                            autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn-primary full">
                        Create Account
                    </button>
                </form>
                <p style="margin-top:20px;margin-bottom:0;">
                    Already have an account?
                    <a href="?page=login" style="
                    color:#00d4ff;
                    font-weight:800;
                    text-decoration:none;">
                        Login
                    </a>
                </p>
            </div>
        </div>
    <?php endif; ?>
    <!-- Existing-user login form. -->
    <?php if ($page === "login"): ?>
        <div class="auth-page">
            <div class="auth-card unified-login-card">
                <div class="admin-login-icon">
                    <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                </div>
                <h1>
                    Welcome Back
                </h1>
                <p>
                    Sign in to your X-PECS account. Administrator accounts are routed to the admin dashboard automatically.
                </p>
                <?php if ($loginError): ?>
                    <div class="alert alert-error">
                        <?= htmlspecialchars($loginError) ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="?page=login">
                    <?= csrfInput() ?>
                    <div class="form-group">
                        <label>
                            Username or Email
                        </label>
                        <input type="text" name="identity" class="form-control" required autocomplete="username">
                    </div>
                    <div class="form-group">
                        <label>
                            Password
                        </label>
                        <input type="password" name="password" class="form-control" required
                            autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn-primary full">
                        Login
                    </button>
                </form>
                <p style="margin-top:20px;margin-bottom:0;">
                    Don't have an account?
                    <a href="?page=register" style="
                    color:#00d4ff;
                    font-weight:800;
                    text-decoration:none;">
                        Register
                    </a>
                </p>
                <p class="admin-login-note">Admin accounts use the same sign-in form. Access is based on your assigned account role.</p>
            </div>
        </div>
    <?php endif; ?>
    <!-- Authenticated user's shopping cart. -->
    <?php if ($page === "cart"): ?>
        <?php requireLogin(); ?>
        <main class="page-inner">
            <h1 class="page-title">
                Shopping Cart
            </h1>
            <p class="page-sub">
                Review your selected smartphones.
            </p>
            <?php if (!$cartItems): ?>
                <div class="empty">
                    <h2>
                        Your cart is empty.
                    </h2>
                    <p>
                        Add a smartphone to your cart first.
                    </p>
                    <br>
                    <a href="?page=products" class="btn-primary">
                        Browse Products
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" action="?page=cart">
                    <?= csrfInput() ?>
                    <div class="cart-table-wrapper">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $item): ?>
                                    <tr>
                                        <td>
                                            <strong>
                                                <?= htmlspecialchars($item["name"]) ?>
                                            </strong>
                                            <br>
                                            <small>
                                                <?= htmlspecialchars($item["brand"]) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?= productPriceMarkup($item, "cart-product-price") ?>
                                        </td>
                                        <td>
                                            <input type="number" name="quantity[<?= $item["cart_id"] ?>]"
                                                value="<?= $item["quantity"] ?>" min="1" max="<?= $item["stock"] ?>"
                                                class="form-control" style="width:90px;">
                                        </td>
                                        <td>
                                            <?= money(
                                                $item["price"] *
                                                $item["quantity"]
                                            ) ?>
                                            <?php if ((float) ($item["regular_price"] ?? $item["price"]) > (float) $item["price"]): ?>
                                                <small class="cart-line-regular">Regular: <?= money((float) $item["regular_price"] * (int) $item["quantity"]) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button type="submit" name="remove_item" value="<?= $item["cart_id"] ?>"
                                                class="btn-danger">
                                                Remove
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="total-box">
                        <button type="submit" name="update_cart" class="btn-dark">
                            Update Cart
                        </button>
                        <div style="margin-top:20px;">
                            Regular price total
                        </div>
                        <div class="cart-regular-total"><?= money($cartRegularTotal) ?></div>
                        <?php if ($cartRegularTotal > $cartTotal): ?>
                            <div class="cart-savings-total">Store savings: −<?= money($cartRegularTotal - $cartTotal) ?></div>
                        <?php endif; ?>
                        <div style="margin-top:12px;">Order Total at sale prices</div>
                        <div class="total-price">
                            <?= money($cartTotal) ?>
                        </div>
                        <a href="?page=checkout" class="btn-primary">
                            Proceed to Checkout
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    <?php endif; ?>
    <?php if (in_array($page, ["payment_sandbox", "gcash_sandbox"], true) && $paymentSandboxDetails): ?>
        <main class="auth-page gcash-sandbox-page">
            <section class="gcash-sandbox-card">
                <div class="gcash-sandbox-logo" aria-hidden="true">
                    <i class="fa-solid <?= $paymentSandboxDetails["payment"] === "Credit Card" ? "fa-credit-card" : ($paymentSandboxDetails["payment"] === "Bank Transfer" ? "fa-building-columns" : "fa-wallet") ?>"></i>
                </div>
                <span class="eyebrow"> PAYMENT</span>
                <h1><?= htmlspecialchars($paymentSandboxDetails["payment"]) ?> </h1>
                <p class="page-sub">Review your order and payment reference before completing the sandbox payment.</p>
                <?php if ($paymentSandboxError): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($paymentSandboxError) ?></div>
                <?php endif; ?>
                <dl class="gcash-sandbox-details">
                    <div>
                        <dt>Paying as</dt>
                        <dd><?= htmlspecialchars($paymentSandboxDetails["customer_name"]) ?></dd>
                    </div>
                    <div>
                        <dt>Delivery method</dt>
                        <dd><?= htmlspecialchars($paymentSandboxDetails["delivery"]) ?></dd>
                    </div>
                    <div>
                        <dt>Subtotal before selected discount</dt>
                        <dd><?= money(in_array($checkoutAppliedDiscountCode, ["SENIOR_CITIZEN", "PWD"], true) ? $cartRegularTotal : $cartTotal) ?></dd>
                    </div>
                    <?php if ($checkoutDiscountAmount > 0): ?>
                        <div>
                            <dt><?= htmlspecialchars(discountLabel($checkoutAppliedDiscountCode)) ?></dt>
                            <dd>−<?= money($checkoutDiscountAmount) ?></dd>
                        </div>
                    <?php endif; ?>
                    <div>
                        <dt><?= in_array($checkoutAppliedDiscountCode, ["SENIOR_CITIZEN", "PWD"], true) ? "VAT exempt (calculation)" : "VAT included (12%)" ?></dt>
                        <dd><?= money($checkoutVatAmount) ?></dd>
                    </div>
                    <div>
                        <dt>Total</dt>
                        <dd><?= money($checkoutOrderTotal) ?></dd>
                    </div>
                </dl>
                <?php if ($paymentSandboxDetails["payment"] !== "Bank Transfer"): ?>
                    <section class="sandbox-bank-details sandbox-payment-reference" aria-label="Payment reference for order tracking">
                        <div>
                            <span class="sandbox-copy-label">Payment reference · use to track your order</span>
                            <strong id="sandbox-payment-reference"><?= htmlspecialchars((string) ($paymentSandboxDetails["payment_reference"] ?? "")) ?></strong>
                        </div>
                        <button type="button" class="sandbox-copy-button" data-copy-target="sandbox-payment-reference"
                            aria-label="Copy payment reference">
                            <i class="fa-regular fa-copy" aria-hidden="true"></i>
                            Copy
                        </button>
                        <p class="sandbox-copy-status" aria-live="polite"></p>
                    </section>
                <?php endif; ?>
                <?php if ($paymentSandboxDetails["payment"] === "Bank Transfer"): ?>
                    <section class="sandbox-bank-details" aria-labelledby="sandbox-bank-heading">
                        <div class="sandbox-bank-heading">
                            <h2 id="sandbox-bank-heading">Bank transfer details</h2>
                            <span class="sandbox-bank-badge">Sandbox</span>
                        </div>
                        <div class="sandbox-bank-amount">
                            <span class="sandbox-copy-label">Amount to pay</span>
                            <strong><?= money($checkoutOrderTotal) ?></strong>
                        </div>
                        <div class="sandbox-copy-row">
                            <div>
                                <span class="sandbox-copy-label">Bank</span>
                                <strong id="sandbox-bank-name">AUB</strong>
                            </div>
                            <button type="button" class="sandbox-copy-button" data-copy-target="sandbox-bank-name"
                                aria-label="Copy bank name">
                                <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                Copy
                            </button>
                        </div>
                        <div class="sandbox-copy-row">
                            <div>
                                <span class="sandbox-copy-label">Payment reference number</span>
                                <strong id="sandbox-bank-reference"><?= htmlspecialchars((string) ($paymentSandboxDetails["payment_reference"] ?? "")) ?></strong>
                            </div>
                            <button type="button" class="sandbox-copy-button" data-copy-target="sandbox-bank-reference"
                                aria-label="Copy payment reference number">
                                <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                Copy
                            </button>
                        </div>
                        <div class="sandbox-bank-instructions">
                            <h3>How to complete this payment</h3>
                            <ol>
                                <li>Review the amount and copy the payment reference number for order tracking.</li>
                                <li>This is a sandbox simulation. Do not send a real bank transfer.</li>
                                <li>Select <strong>Confirm payment</strong> to mark this test order as paid.</li>
                            </ol>
                        </div>
                        <p class="sandbox-copy-status" aria-live="polite"></p>
                    </section>
                <?php endif; ?>
                <?php if ($paymentSandboxDetails["payment"] !== "Bank Transfer"): ?>
                    <p class="sandbox-payment-notice">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        Status: confirming marks this order as paid for tracking.
                    </p>
                <?php endif; ?>
                <form method="POST" action="?page=payment_sandbox" class="gcash-sandbox-actions">
                    <?= csrfInput() ?>
                    <?php if ($paymentSandboxDetails["payment"] === "Credit Card"): ?>
                        <div class="sandbox-card-fields" aria-label="Sandbox card details">
                            <div class="sandbox-card-field">
                                <label for="sandbox-card-name">Name on card</label>
                                <input id="sandbox-card-name" type="text" name="card_name" class="form-control"
                                    autocomplete="cc-name" maxlength="100" required>
                            </div>
                            <div class="sandbox-card-field">
                                <label for="sandbox-card-number">Card number</label>
                                <input id="sandbox-card-number" type="text" name="card_number" class="form-control"
                                    inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456"
                                    maxlength="23" pattern="[0-9 ]{12,23}" title="Enter 12 to 19 card digits."
                                    required>
                            </div>

                            <div class="sandbox-card-expiry">
                                <div>
                                    <label for="sandbox-card-expiry">Expiration date</label>
                                    <input id="sandbox-card-expiry" type="text" name="card_expiry" class="form-control"
                                        inputmode="numeric" autocomplete="cc-exp" placeholder="MM/YY"
                                        maxlength="5" pattern="(0[1-9]|1[0-2])/[0-9]{2}"
                                        title="Enter the expiration date as MM/YY."
                                        aria-label="Card expiration date, month and two-digit year" required>
                                </div>
                                <div>
                                    <label for="sandbox-card-cvv">Security code (CVV)</label>
                                    <input id="sandbox-card-cvv" type="password" name="card_cvv" class="form-control"
                                        inputmode="numeric" autocomplete="cc-csc" placeholder="3 or 4 digits"
                                        maxlength="4" pattern="[0-9]{3,4}" title="Enter a 3- or 4-digit security code."
                                        required>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <button type="submit" name="sandbox_action" value="approve" class="btn-primary full">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        Confirm payment
                    </button>
                    <button type="submit" name="sandbox_action" value="cancel" class="btn-outline full" formnovalidate>
                        Cancel and return to checkout
                    </button>
                </form>
                <p class="gcash-sandbox-footnote">After confirmation, the order is marked paid and its reference appears in My Orders and the receipt. This does not verify or process a real payment.</p>
            </section>
        </main>
    <?php endif; ?>
    <!-- Checkout form and order submission. -->
    <?php if ($page === "checkout"): ?>
        <?php requireLogin(); ?>
        <main class="page-inner">
            <h1 class="page-title">
                Payment & Delivery
            </h1>
            <p class="page-sub">
                Complete your order by entering your delivery
                information and selecting a payment method.
            </p>
            <?php if ($checkoutError): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($checkoutError) ?>
                </div>
            <?php endif; ?>
            <form method="POST" action="?page=checkout">
                <?= csrfInput() ?>
                <div class="checkout-grid">
                    <div class="checkout-card">
                        <h2>
                            Delivery Information
                        </h2>
                        <div class="form-group">
                            <label>
                                Customer Name for Delivery
                            </label>
                            <input type="text" name="customer_name" class="form-control"
                                value="<?= htmlspecialchars(currentUser()["name"]) ?>"
                                placeholder="Name of the person receiving the order" required>
                        </div>
                        <div class="form-group">
                            <label for="contact-number">
                                Contact Number
                            </label>
                            <input id="contact-number" type="tel" name="contact_number" class="form-control"
                                value="<?= htmlspecialchars((string) ($_POST["contact_number"] ?? "")) ?>"
                                placeholder="e.g. 09XX XXX XXXX" autocomplete="tel" required
                                pattern="[0-9\x2B\x28\x29.\x20\x2D]{7,20}"
                                title="Enter a phone number using 7 to 15 digits.">
                        </div>
                        <div class="form-group">
                            <label>
                                Delivery Address
                            </label>
                            <textarea name="address" class="form-control" rows="6"
                                placeholder="House/Unit, Street, Barangay, City, Province" required></textarea>
                        </div>
                        <div class="form-group">
                            <label>
                                Delivery Method
                            </label>
                            <select name="delivery" class="form-control" required>
                                <option value="">
                                    Select delivery method
                                </option>
                                <option value="Standard Delivery">
                                    Standard Delivery
                                </option>
                                <option value="Express Delivery">
                                    Express Delivery
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="checkout-card">
                        <h2>
                            Payment
                        </h2>
                        <div class="form-group">
                            <label>
                                Payment Method
                            </label>
                            <select name="payment" class="form-control" required>
                                <option value="">
                                    Select payment method
                                </option>
                                <option value="Cash on Delivery">
                                    Cash on Delivery
                                </option>
                                <option value="GCash">
                                    GCash
                                </option>
                                <option value="Bank Transfer">
                                    Bank Transfer
                                </option>
                                <option value="Credit Card">
                                    Credit Card
                                </option>
                            </select>
                        </div>
                        <div class="checkout-discount">
                            <label for="discount-code">Senior Citizen/PWD discount selection</label>
                            <div class="discount-entry">
                                <select id="discount-code" name="discount_code" class="form-control"
                                    aria-describedby="discount-help">
                                    <option value="" <?= $checkoutDiscountCode === "" ? "selected" : "" ?>>No discount</option>
                                    <option value="SENIOR_CITIZEN" <?= $checkoutDiscountCode === "SENIOR_CITIZEN" ? "selected" : "" ?>>Senior Citizen</option>
                                    <option value="PWD" <?= $checkoutDiscountCode === "PWD" ? "selected" : "" ?>>Person with Disability (PWD)</option>
                                </select>
                                <span id="discount-help">calculation only. Selecting Senior Citizen or PWD requires a browser-only ID image preview</span>
                            </div>
                        </div>
                        <section class="checkout-summary"
                            data-regular-subtotal-cents="<?= (int) round($cartRegularTotal * 100) ?>"
                            data-sale-subtotal-cents="<?= (int) round($cartTotal * 100) ?>"
                            data-tax-rate="12"
                            data-senior-code="SENIOR_CITIZEN"
                            data-pwd-code="PWD"
                            aria-label="Order total and tax estimate">
                            <h3>Order Summary</h3>
                            <dl>
                                <div><dt>Regular price subtotal</dt><dd id="checkout-subtotal"><?= money($cartRegularTotal) ?></dd></div>
                                <div class="checkout-discount-row"><dt id="checkout-discount-label"><?= htmlspecialchars(discountLabel($checkoutAppliedDiscountCode)) ?></dt><dd id="checkout-discount">−<?= money($checkoutDiscountAmount) ?></dd></div>
                                <div><dt id="checkout-vatable-label"><?= in_array($checkoutAppliedDiscountCode, ["SENIOR_CITIZEN", "PWD"], true) ? "VAT-exempt sales basis" : "VATable sales before VAT" ?></dt><dd id="checkout-vatable"><?= money($checkoutSalesBasis) ?></dd></div>
                                <div><dt id="checkout-vat-label"><?= in_array($checkoutAppliedDiscountCode, ["SENIOR_CITIZEN", "PWD"], true) ? "VAT exempt (calculation)" : "VAT included (12%)" ?></dt><dd id="checkout-vat"><?= money($checkoutVatAmount) ?></dd></div>
                            </dl>
                            <div class="checkout-summary-total"><span>Total to pay</span><strong id="checkout-total"><?= money($checkoutOrderTotal) ?></strong></div>
                            <p class="checkout-tax-note">Sale prices apply automatically. If selected, the Senior Citizen/PWD calculation is compared against the store sale and only the larger single saving is used. It estimates a 20% reduction from the VAT-exclusive regular price with VAT exempt.</p>
                        </section>
                        <button type="submit" class="btn-primary full checkout-submit">
                            Place Order · <span id="checkout-button-total"><?= money($checkoutOrderTotal) ?></span>
                        </button>
                        <p class="checkout-payment-note">Status: confirming marks this order as paid for tracking.</p>
                    </div>
                </div>
            </form>
            <dialog id="discount-proof-modal" class="discount-proof-modal"
                aria-labelledby="discount-proof-title" aria-describedby="discount-proof-description">
                <div class="confirmation-modal-icon" aria-hidden="true">
                    <i class="fa-solid fa-id-card"></i>
                </div>
                <h2 id="discount-proof-title">Add ID proof</h2>
                <p id="discount-proof-description">Provide the ID number and a clear image of your Senior Citizen or PWD ID for this demo discount.</p>
                <label class="discount-proof-id-label" for="discount-proof-id-number">ID number on card</label>
                <input id="discount-proof-id-number" type="text" class="form-control"
                    maxlength="50" autocomplete="off" placeholder="Enter the ID number shown on the card">
                <p class="discount-proof-id-hint">Required with the image to apply. This number stays in your browser and is cleared after confirmation.</p>
                <label for="discount-proof-image" class="discount-proof-upload">
                    <i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i>
                    <span>Choose an ID image</span>
                    <input id="discount-proof-image" type="file" accept="image/*">
                </label>
                <p id="discount-proof-error" class="discount-proof-error" role="alert" hidden></p>
                <div class="discount-proof-preview-wrap" id="discount-proof-preview-wrap" hidden>
                    <img id="discount-proof-preview" class="discount-proof-preview" alt="Preview of selected ID image">
                </div>
                <div class="confirmation-modal-actions">
                    <button id="discount-proof-cancel" type="button" class="btn-outline">Cancel</button>
                    <button id="discount-proof-confirm" type="button" class="btn-primary" disabled>Verify ID</button>
                </div>
            </dialog>
        </main>
    <?php endif; ?>
    <!-- Authenticated user's order history. -->
    <?php if ($page === "orders"): ?>
        <?php requireLogin(); ?>
        <main class="page-inner orders-page">
            <div class="orders-heading">
                <div>
                    <span class="eyebrow">YOUR ACCOUNT</span>
                    <h1 class="page-title">My Orders</h1>
                    <p class="page-sub">Track payment and delivery, review order details, and open your receipts.</p>
                </div>
                <a href="?page=products" class="btn-primary">
                    <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i>
                    Browse Products
                </a>
            </div>
            <?php if ($ordersNotice): ?>
                <div class="alert <?= in_array((string) ($_GET["notice"] ?? ""), ["cancelled", "delivery-confirmed", "feedback-saved", "return-requested"], true) ? "alert-success" : "alert-error" ?>" role="status">
                    <?= htmlspecialchars($ordersNotice) ?>
                </div>
            <?php endif; ?>
            <?php if (!$orders): ?>
                <div class="empty orders-empty">
                    <div class="orders-empty-icon">
                        <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                    </div>
                    <h2>No orders yet</h2>
                    <p>Your purchases will appear here after you place an order.</p>
                    <a href="?page=products" class="btn-primary">
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        Explore Smartphones
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-heading-main">
                                <span class="order-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                                <div>
                                    <span class="order-label">ORDER</span>
                                    <h2>#<?= (int) $order["id"] ?></h2>
                                    <p><?= htmlspecialchars(philippineDateTime((string) $order["created_at"], "F j, Y · g:i A")) ?> PHT</p>
                                </div>
                            </div>
                            <div class="order-header-side">
                                <div class="order-total">
                                    <span>Order total</span>
                                    <strong><?= money($order["total"]) ?></strong>
                                </div>
                            </div>
                        </div>
                        <div class="order-status-grid">
                            <div class="order-status-item">
                                <span class="order-detail-icon"><i class="fa-regular fa-credit-card" aria-hidden="true"></i></span>
                                <div>
                                    <span class="order-label">PAYMENT · <?= htmlspecialchars($order["payment_method"]) ?></span>
                                    <span class="status status-<?= strtolower(htmlspecialchars($order["payment_status"])) ?>"><?= htmlspecialchars($order["payment_status"]) ?></span>
                                </div>
                            </div>
                            <div class="order-status-item">
                                <span class="order-detail-icon"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i></span>
                                <div>
                                    <span class="order-label">DELIVERY · <?= htmlspecialchars($order["delivery_method"]) ?></span>
                                    <span class="status status-<?= strtolower(str_replace(" ", "-", htmlspecialchars($order["delivery_status"]))) ?>">
                                        <?= htmlspecialchars($order["delivery_status"]) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="order-content-grid">
                            <section class="order-detail-section">
                                <h3><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Delivery details</h3>
                                <dl class="order-details">
                                    <div><dt>Recipient</dt><dd><?= htmlspecialchars($order["customer_name"]) ?></dd></div>
                                    <div><dt>Contact number</dt><dd><?= htmlspecialchars($order["contact_number"]) ?></dd></div>
                                    <div><dt>Address</dt><dd><?= nl2br(htmlspecialchars($order["address"])) ?></dd></div>
                                </dl>
                                <div class="order-reference">
                                    <span class="order-label">ORDER / PAYMENT REFERENCE</span>
                                    <strong><?= htmlspecialchars((string) $order["payment_reference"]) ?></strong>
                                </div>
                                <?php if ($order["remarks"]): ?>
                                    <div class="order-remarks"><strong>Store note:</strong> <?= htmlspecialchars($order["remarks"]) ?></div>
                                <?php endif; ?>
                            </section>
                            <section class="order-items-section">
                                <h3><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Items in this order</h3>
                                <div class="order-items-list">
                                    <?php foreach ($orderItemsByOrder[$order["id"]] ?? [] as $oi): ?>
                                        <div class="order-item">
                                            <?php $orderUnitPrice = in_array($order["discount_code"], ["SENIOR_CITIZEN", "PWD"], true) ? (float) ($oi["regular_price"] ?? $oi["price"]) : (float) $oi["price"]; ?>
                                            <span><?= htmlspecialchars($oi["product_name"]) ?><small>Quantity: <?= (int) $oi["quantity"] ?> · <?= money($orderUnitPrice) ?> each</small></span>
                                            <strong><?= money($orderUnitPrice * (int) $oi["quantity"]) ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                            <div class="order-action-area">
                                <div class="order-actions-heading">
                                    <strong>Order actions</strong>
                                    <span>Choose an available action for this order.</span>
                                </div>
                                <?php
                                $orderId = (int) $order["id"];
                                $returnRequest = $returnRequestsByOrder[$orderId] ?? null;
                                ?>
                                <?php if ($returnRequest): ?>
                                    <section class="customer-return-summary" aria-label="Return request status">
                                        <div class="customer-return-summary-heading">
                                            <strong><i class="fa-solid fa-box-open" aria-hidden="true"></i> Return request · <?= htmlspecialchars($returnRequest["status"]) ?></strong>
                                            <span>Request #<?= (int) $returnRequest["id"] ?></span>
                                        </div>
                                        <p><b>Reason:</b> <?= htmlspecialchars($returnRequest["reason"]) ?> — <?= nl2br(htmlspecialchars($returnRequest["reason_details"])) ?></p>
                                        <ul>
                                            <?php foreach ($returnRequest["items"] as $returnItem): ?>
                                                <li><?= htmlspecialchars($returnItem["product_name"]) ?> · Qty <?= (int) $returnItem["quantity"] ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                        <?php if (in_array($returnRequest["status"], ["Approved", "Picked Up", "Refunded"], true)): ?>
                                            <div class="customer-return-details">
                                                <p><b>Pickup:</b> <?= htmlspecialchars(philippineDateTime((string) $returnRequest["pickup_at"], "M j, Y, g:i A")) ?> PHT</p>
                                                <p><b>Pickup instructions:</b> <?= nl2br(htmlspecialchars((string) $returnRequest["pickup_instructions"])) ?></p>
                                                <p><b>Refund:</b> <?= money($returnRequest["refund_amount"]) ?> via <?= htmlspecialchars($returnRequest["refund_method"]) ?>
                                                    <?= $returnRequest["status"] === "Refunded" ? "(processed)" : "(to be processed after pickup)" ?></p>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($returnRequest["admin_note"])): ?>
                                            <p class="customer-return-admin-note"><b>Store update:</b> <?= nl2br(htmlspecialchars($returnRequest["admin_note"])) ?></p>
                                        <?php endif; ?>
                                        <?php if ($returnRequest["status"] === "Refunded" && !empty($returnRequest["refunded_at"])): ?>
                                            <p><b>Refund processed:</b> <?= htmlspecialchars(philippineDateTime((string) $returnRequest["refunded_at"], "M j, Y, g:i A")) ?> PHT</p>
                                        <?php endif; ?>
                                    </section>
                                <?php elseif (!empty($returnEligibleByOrder[$orderId])): ?>
                                    <button type="button" class="btn-outline order-return-open"
                                        data-return-dialog="order-return-dialog-<?= $orderId ?>">
                                        <i class="fa-solid fa-arrow-rotate-left" aria-hidden="true"></i>
                                        Request return / refund
                                    </button>
                                    <dialog id="order-return-dialog-<?= $orderId ?>" class="order-return-dialog"
                                        data-reopen="<?= $returnRequestErrorOrderId === $orderId ? 'true' : 'false' ?>"
                                        aria-labelledby="order-return-title-<?= $orderId ?>">
                                        <form method="POST" action="?page=orders" class="order-return-form">
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                            <input type="hidden" name="order_action" value="request_return">
                                            <div class="order-return-heading">
                                                <div>
                                                    <span class="order-return-eyebrow">ORDER #<?= $orderId ?></span>
                                                    <h3 id="order-return-title-<?= $orderId ?>">Request a return or refund</h3>
                                                    <p>Select the product and quantity. Requests are reviewed by our store team.</p>
                                                </div>
                                                <button type="button" class="order-feedback-close" data-return-close
                                                    aria-label="Close return request form">
                                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <fieldset class="order-return-items">
                                                <legend>Choose items to return</legend>
                                                <?php foreach ($orderItemsByOrder[$orderId] ?? [] as $returnItem): ?>
                                                    <label class="order-return-item">
                                                        <span>
                                                            <strong><?= htmlspecialchars($returnItem["product_name"]) ?></strong>
                                                            <small>Purchased quantity: <?= (int) $returnItem["quantity"] ?></small>
                                                        </span>
                                                        <input type="number" class="form-control"
                                                            name="return_items[<?= (int) $returnItem["id"] ?>]"
                                                            min="0" max="<?= (int) $returnItem["quantity"] ?>" value="0"
                                                            aria-label="Quantity of <?= htmlspecialchars($returnItem["product_name"], ENT_QUOTES, "UTF-8") ?> to return">
                                                    </label>
                                                <?php endforeach; ?>
                                            </fieldset>
                                            <label class="order-return-label" for="return-reason-<?= $orderId ?>">Reason for return</label>
                                            <select id="return-reason-<?= $orderId ?>" name="return_reason" class="form-control" required>
                                                <option value="">Select a reason</option>
                                                <option>Broken</option>
                                                <option>Missing parts</option>
                                                <option>Wrong item</option>
                                                <option>Not as described</option>
                                                <option>Other</option>
                                            </select>
                                            <label class="order-return-label" for="return-details-<?= $orderId ?>">Tell us what happened</label>
                                            <textarea id="return-details-<?= $orderId ?>" name="return_details" class="form-control"
                                                rows="4" minlength="10" maxlength="2000" required
                                                placeholder="Include details that will help us review your request (10–2,000 characters)."></textarea>
                                            <p class="order-return-policy"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                                Requests are available within 30 days after confirming delivery. Pickup and refund are arranged after review.</p>
                                            <div class="order-return-actions">
                                                <button type="button" class="btn-outline" data-return-close>Cancel</button>
                                                <button type="submit" class="btn-primary">
                                                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                                                    Send request
                                                </button>
                                            </div>
                                        </form>
                                    </dialog>
                                <?php endif; ?>
                                <?php
                                $orderFeedback = $customerFeedbackByOrder[$orderId] ?? ["service" => null, "products" => []];
                                $productFeedbackByItem = [];
                                foreach ($orderFeedback["products"] as $productFeedback) {
                                    $productFeedbackByItem[(int) $productFeedback["order_item_id"]] = $productFeedback;
                                }
                                $hasSubmittedFeedback = $orderFeedback["service"] !== null || $productFeedbackByItem !== [];
                                ?>
                                <?php if ($order["delivery_status"] === "Delivered" && empty($order["customer_confirmed_at"])): ?>
                                    <form method="POST" action="?page=orders" class="order-action-form order-confirm-delivery">
                                        <?= csrfInput() ?>
                                        <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                        <button type="submit" name="order_action" value="confirm_delivery" class="btn-primary">
                                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                            Confirm I received this order
                                        </button>
                                    </form>
                                <?php elseif (!empty($order["customer_confirmed_at"]) && $hasSubmittedFeedback): ?>
                                    <section class="order-feedback-submitted" aria-label="Submitted order feedback">
                                        <h3><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Thank you for your feedback</h3>
                                        <?php if ($orderFeedback["service"]): ?>
                                            <p><strong>Service · <?= (int) $orderFeedback["service"]["rating"] ?>/5</strong>
                                                <?= htmlspecialchars((string) $orderFeedback["service"]["comment"]) ?></p>
                                            <?php if (!empty($orderFeedback["service"]["admin_reply"])): ?>
                                                <p class="customer-feedback-reply"><strong>Store reply · <?= htmlspecialchars(philippineDateTime((string) $orderFeedback["service"]["admin_replied_at"], "M j, Y, g:i A")) ?> PHT</strong>
                                                    <?= nl2br(htmlspecialchars((string) $orderFeedback["service"]["admin_reply"])) ?></p>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php foreach ($orderFeedback["products"] as $productFeedback): ?>
                                            <p><strong><?= htmlspecialchars($productFeedback["product_name"]) ?> · <?= (int) $productFeedback["rating"] ?>/5</strong>
                                                <?= htmlspecialchars((string) $productFeedback["comment"]) ?></p>
                                            <?php if (!empty($productFeedback["admin_reply"])): ?>
                                                <p class="customer-feedback-reply"><strong>Store reply · <?= htmlspecialchars(philippineDateTime((string) $productFeedback["admin_replied_at"], "M j, Y, g:i A")) ?> PHT</strong>
                                                    <?= nl2br(htmlspecialchars((string) $productFeedback["admin_reply"])) ?></p>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </section>
                                <?php elseif (!empty($order["customer_confirmed_at"])): ?>
                                    <button type="button" class="btn-primary order-feedback-open"
                                        data-feedback-dialog="order-feedback-dialog-<?= $orderId ?>">
                                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        Rate this order
                                    </button>
                                    <dialog id="order-feedback-dialog-<?= $orderId ?>" class="order-feedback-dialog"
                                        aria-labelledby="order-feedback-title-<?= $orderId ?>">
                                        <form method="POST" action="?page=orders" class="order-feedback-form">
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                            <input type="hidden" name="order_action" value="submit_feedback">
                                            <div class="order-feedback-heading">
                                                <div>
                                                    <h3 id="order-feedback-title-<?= $orderId ?>"><i class="fa-solid fa-star" aria-hidden="true"></i> Rate your order</h3>
                                                    <p>Share feedback about the products and/or service. You can leave either or both.</p>
                                                </div>
                                                <button type="button" class="order-feedback-close" data-feedback-close
                                                    aria-label="Close feedback form">
                                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <fieldset class="feedback-rating-group">
                                                <legend>Store service rating</legend>
                                                <select name="service_rating" class="form-control" aria-label="Store service rating">
                                                    <option value="">Skip service rating</option>
                                                    <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                                                        <option value="<?= $rating ?>"><?= $rating ?> star<?= $rating === 1 ? "" : "s" ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                                <label class="sr-only" for="service-feedback-<?= $orderId ?>">Service feedback (optional)</label>
                                                <textarea id="service-feedback-<?= $orderId ?>" name="service_comment" class="form-control"
                                                    rows="2" maxlength="2000" placeholder="How was your ordering and delivery experience? (optional)"></textarea>
                                            </fieldset>
                                            <?php foreach ($orderItemsByOrder[$orderId] ?? [] as $reviewItem): ?>
                                                <?php $reviewItemId = (int) $reviewItem["id"]; ?>
                                                <fieldset class="feedback-rating-group">
                                                    <legend><?= htmlspecialchars($reviewItem["product_name"]) ?></legend>
                                                    <select name="products[<?= $reviewItemId ?>][rating]" class="form-control"
                                                        aria-label="Rating for <?= htmlspecialchars($reviewItem["product_name"], ENT_QUOTES, "UTF-8") ?>">
                                                        <option value="">Skip product rating</option>
                                                        <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                                                            <option value="<?= $rating ?>"><?= $rating ?> star<?= $rating === 1 ? "" : "s" ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                    <label class="sr-only" for="product-feedback-<?= $reviewItemId ?>">Product feedback for <?= htmlspecialchars($reviewItem["product_name"]) ?></label>
                                                    <textarea id="product-feedback-<?= $reviewItemId ?>"
                                                        name="products[<?= $reviewItemId ?>][comment]" class="form-control"
                                                        rows="2" maxlength="2000" placeholder="What did you think of this product? (optional)"></textarea>
                                                </fieldset>
                                            <?php endforeach; ?>
                                            <div class="order-feedback-actions">
                                                <button type="button" class="btn-outline" data-feedback-close>Cancel</button>
                                                <button type="submit" class="btn-primary">
                                                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                                                    Submit feedback
                                                </button>
                                            </div>
                                        </form>
                                    </dialog>
                                <?php endif; ?>
                                <a href="?page=receipt&id=<?= (int) $order["id"] ?>" class="btn-dark order-receipt-link">
                                    <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                                    View Receipt
                                </a>
                                <?php if ($order["payment_status"] !== "Paid" && in_array($order["delivery_status"], ["Pending", "Processing"], true)): ?>
                                    <form method="POST" action="?page=orders" class="order-action-form"
                                        data-confirm="Cancel this order? The items will be returned to stock.">
                                        <?= csrfInput() ?>
                                        <input type="hidden" name="order_id" value="<?= (int) $order["id"] ?>">
                                        <button type="submit" name="order_action" value="cancel" class="btn-outline order-cancel-button">
                                            <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                            Cancel order
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    <?php endif; ?>
    <!-- Printable order receipt for the authenticated customer. -->
    <?php if ($page === "receipt" && $receiptOrder): ?>
        <?php requireLogin(); ?>
        <main class="page-inner receipt-page">
            <div class="receipt-card">
                <div class="receipt-header">
                    <div>
                        <span class="eyebrow">X-PECS ORDER RECEIPT</span>
                        <h1 class="page-title">Order #<?= (int) $receiptOrder["id"] ?></h1>
                    </div>
                    <button type="button" class="btn-outline receipt-print" onclick="window.print()">
                        <i class="fa-solid fa-print" aria-hidden="true"></i>
                        Print Receipt
                    </button>
                </div>
                <div class="receipt-meta">
                    <div><strong>Seller</strong><span>X-PECS</span></div>
                    <div><strong>Seller identity</strong><span>X-Pecs Telecom Services, Inc</span></div>
                    <div><strong>Seller TIN</strong><span>213-343-656-32000</span></div>
                    <div><strong>VAT treatment</strong><span><?= in_array($receiptOrder["discount_code"], ["SENIOR_CITIZEN", "PWD"], true) ? "VAT-exempt estimate" : ($receiptOrder["vat_rate"] !== null ? "VAT-inclusive sale — " . number_format((float) $receiptOrder["vat_rate"], 0) . "% VAT included" : "Not recorded for this order") ?></span></div>
                    <div><strong>VAT status</strong><span>323-654-432-20092</span></div>
                    <div><strong>Customer</strong><span><?= htmlspecialchars($receiptOrder["customer_name"]) ?></span></div>
                    <div><strong>Contact number</strong><span><?= htmlspecialchars($receiptOrder["contact_number"]) ?></span></div>
                    <div><strong>Order date</strong><span><?= htmlspecialchars(philippineDateTime((string) $receiptOrder["created_at"])) ?> PHT</span></div>
                    <div><strong>Payment</strong><span><?= htmlspecialchars($receiptOrder["payment_method"]) ?> — <?= htmlspecialchars($receiptOrder["payment_status"]) ?></span></div>
                    <div><strong>Discount applied</strong><span><?= htmlspecialchars(discountLabel($receiptOrder["discount_code"] ?? null)) ?><?= (float) ($receiptOrder["discount_amount"] ?? 0) > 0 ? " — " . money($receiptOrder["discount_amount"]) : "" ?></span></div>
                    <div><strong>Delivery</strong><span><?= htmlspecialchars($receiptOrder["delivery_method"]) ?> — <?= htmlspecialchars($receiptOrder["delivery_status"]) ?></span></div>
                    <div><strong>Address</strong><span><?= nl2br(htmlspecialchars($receiptOrder["address"])) ?></span></div>
                </div>
                <div class="receipt-items">
                    <?php $receiptSubtotal = 0.0; ?>
                    <?php foreach ($receiptItems as $item): ?>
                        <?php $orderUnitPrice = in_array($receiptOrder["discount_code"], ["SENIOR_CITIZEN", "PWD"], true) ? (float) ($item["regular_price"] ?? $item["price"]) : (float) $item["price"]; ?>
                        <?php $itemTotal = $orderUnitPrice * (int) $item["quantity"]; ?>
                        <?php $receiptSubtotal += (float) ($item["regular_price"] ?? $item["price"]) * (int) $item["quantity"]; ?>
                        <div><span><?= htmlspecialchars($item["product_name"]) ?> × <?= (int) $item["quantity"] ?><?php if ((float) ($item["regular_price"] ?? $item["price"]) > (float) $item["price"] && !in_array($receiptOrder["discount_code"], ["SENIOR_CITIZEN", "PWD"], true)): ?><br><small>Regular: <?= money((float) $item["regular_price"] * (int) $item["quantity"]) ?></small><?php endif; ?></span><strong><?= money($itemTotal) ?></strong></div>
                    <?php endforeach; ?>
                </div>
                <?php if ($receiptOrder["vatable_sales"] !== null && $receiptOrder["vat_amount"] !== null): ?>
                    <?php if (in_array($receiptOrder["discount_code"], ["SENIOR_CITIZEN", "PWD"], true)): ?>
                        <div class="receipt-summary-row"><span>VAT-exempt sales basis (calculation)</span><strong><?= money($receiptSubtotal / 1.12) ?></strong></div>
                        <div class="receipt-summary-row"><span>VAT exempted (calculation)</span><strong>−<?= money($receiptSubtotal - round($receiptSubtotal / 1.12, 2)) ?></strong></div>
                    <?php else: ?>
                        <div class="receipt-summary-row"><span>VATable sales (before VAT)</span><strong><?= money($receiptOrder["vatable_sales"]) ?></strong></div>
                        <div class="receipt-summary-row"><span>VAT included (<?= number_format((float) $receiptOrder["vat_rate"], 0) ?>%)</span><strong><?= money($receiptOrder["vat_amount"]) ?></strong></div>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="receipt-summary-row"><span>Regular price subtotal</span><strong><?= money($receiptSubtotal) ?></strong></div>
                <?php if ((float) ($receiptOrder["discount_amount"] ?? 0) > 0): ?>
                    <div class="receipt-summary-row"><span><?= htmlspecialchars(discountLabel($receiptOrder["discount_code"] ?? null)) ?></span><strong>−<?= money($receiptOrder["discount_amount"]) ?></strong></div>
                <?php endif; ?>
                <div class="receipt-total"><span>Order total</span><strong><?= money($receiptOrder["total"]) ?></strong></div>
                <p class="receipt-reference">Order / payment reference: <?= htmlspecialchars((string) $receiptOrder["payment_reference"]) ?></p>
                <p class="receipt-disclaimer">
                    Order Note: This order summary is for preview and demonstration purposes. Store details and tax figures shown are sample placeholders, and any Senior/PWD adjustments reflect estimated calculations without collecting personal ID details.
                </p>
            </div>
        </main>
    <?php endif; ?>
    <!-- Side-by-side comparison of selected smartphones. -->
    <?php if ($page === "compare"): ?>
        <main class="page-inner">
            <div class="compare-heading">
                <div>
                    <h1 class="page-title">Compare Smartphones</h1>
                    <p class="page-sub">
                        Review up to three devices side by side before you choose.
                    </p>
                </div>
                <span class="compare-limit">
                    <i class="fa-solid fa-code-compare" aria-hidden="true"></i>
                    <?= count($compareProducts) ?>/3 selected
                </span>
            </div>
            <div class="compare-actions">
                <a href="?page=products" class="btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Add a device
                </a>
                <?php if ($compareProducts): ?>
                    <a href="?page=compare_clear" class="btn-danger">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        Clear Comparison
                    </a>
                <?php endif; ?>
            </div>
            <?php if (!$compareProducts): ?>
                <div class="empty compare-empty">
                    <i class="fa-solid fa-code-compare" aria-hidden="true"></i>
                    <h2>
                        Start your comparison
                    </h2>
                    <p>
                        Choose two or three smartphones from Products &amp; Services to see their specifications together.
                    </p>
                    <a href="?page=products" class="btn-primary">
                        <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i>
                        Browse Products
                    </a>
                </div>
            <?php else: ?>
                <div class="compare-panel">
                    <div class="compare-panel-heading">
                        <strong>Side-by-side comparison</strong>
                        <span>Scroll horizontally on smaller screens.</span>
                    </div>
                    <div class="compare-table-wrap">
                    <table class="compare-table">
                        <thead>
                            <tr>
                                <th>
                                    <span class="compare-label">Specification</span>
                                </th>
                                <?php foreach ($compareProducts as $cp): ?>
                                    <th class="compare-product-heading">
                                        <img src="<?= htmlspecialchars($cp["image"]) ?>"
                                            alt="<?= htmlspecialchars($cp["name"]) ?>">
                                        <span class="compare-brand"><?= htmlspecialchars($cp["brand"]) ?></span>
                                        <strong><?= htmlspecialchars($cp["name"]) ?></strong>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $compareRows = [
                                "Brand" => "brand",
                                "Price" => "price",
                                "RAM" => "ram",
                                "Storage" => "storage",
                                "Display" => "display",
                                "Camera" => "camera",
                                "Battery" => "battery",
                                "Stock" => "stock"
                            ];
                            ?>
                            <?php foreach ($compareRows as $label => $field): ?>
                                <tr>
                                    <td class="compare-spec-label">
                                        <i class="fa-solid <?= $field === "price" ? "fa-tag" : ($field === "stock" ? "fa-boxes-stacked" : "fa-circle-info") ?>" aria-hidden="true"></i>
                                        <?= $label ?>
                                    </td>
                                    <?php foreach ($compareProducts as $cp): ?>
                                        <td class="compare-value">
                                            <?php if ($field === "price"): ?>
                                                <?= productPriceMarkup($cp, "compare-price") ?>
                                            <?php elseif ($field === "stock"): ?>
                                                <?= (int) $cp[$field] > 0 ? ((int) $cp[$field] . " available") : "Out of stock" ?>
                                            <?php else: ?>
                                                <?= htmlspecialchars(
                                                    $cp[$field]
                                                ) ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    <?php endif; ?>
    <!-- Frequently asked questions and help information. -->
    <?php if ($page === "help"): ?>
        <main class="page-inner">
            <h1 class="page-title">
                X-PECS Help Center
            </h1>
            <p class="page-sub">
                Learn how to use the X-PECS smartphone database and store.
            </p>
            <div class="help-grid">
                <div class="help-card">
                    <div style="font-size:2rem;margin-bottom:15px;">
                        📱
                    </div>
                    <h3>
                        Browse Products
                    </h3>
                    <p>
                        Browse smartphones by brand, search for a model,
                        view specifications, and check available stock.
                    </p>
                </div>
                <div class="help-card">
                    <div style="font-size:2rem;margin-bottom:15px;">
                        🛒
                    </div>
                    <h3>
                        Shopping Cart
                    </h3>
                    <p>
                        Add smartphones to your cart, adjust quantities,
                        and review your order before checkout.
                    </p>
                </div>
                <div class="help-card">
                    <div style="font-size:2rem;margin-bottom:15px;">
                        💳
                    </div>
                    <h3>
                        Payment
                    </h3>
                    <p>
                        Select Cash on Delivery, GCash or Bank Transfer
                        during checkout.
                    </p>
                </div>
                <div class="help-card">
                    <div style="font-size:2rem;margin-bottom:15px;">
                        🚚
                    </div>
                    <h3>
                        Delivery
                    </h3>
                    <p>
                        Enter your delivery address and select standard
                        or express delivery.
                    </p>
                </div>
            </div>
            <div class="faq">
                <h2 style="
                font-family:'Syne',sans-serif;
                margin-bottom:15px;">
                    Frequently Asked Questions
                </h2>
                <div class="faq-item">
                    <button class="faq-question" onclick="toggleFAQ(this)">
                        How do I create an account?
                        <span>+</span>
                    </button>
                    <div class="faq-answer">
                        Click Register in the navigation menu.
                        Enter your name, email and password,
                        then submit the registration form.
                    </div>
                </div>
                <div class="faq-item">
                    <button class="faq-question" onclick="toggleFAQ(this)">
                        How do I purchase a smartphone?
                        <span>+</span>
                    </button>
                    <div class="faq-answer">
                        Open Products, select a smartphone and click
                        Add to Cart. Open your cart and proceed to
                        checkout.
                    </div>
                </div>
                <div class="faq-item">
                    <button class="faq-question" onclick="toggleFAQ(this)">
                        Can I compare smartphones?
                        <span>+</span>
                    </button>
                    <div class="faq-answer">
                        Yes. Select Compare from the navigation menu
                        or click Add to Compare on a product.
                        You can compare up to three smartphones.
                    </div>
                </div>
                <div class="faq-item">
                    <button class="faq-question" onclick="toggleFAQ(this)">
                        What payment methods are available?
                        <span>+</span>
                    </button>
                    <div class="faq-answer">
                        The  checkout supports Cash on Delivery, GCash,
                        Bank Transfer and Credit Card. Online payments are simulated; no charge is made.
                    </div>
                </div>
            </div>
        </main>
    <?php endif; ?>
    <?php if ($page === "support"): ?>
        <main class="page-inner customer-support-page">
            <section class="support-hero">
                <span class="support-icon" aria-hidden="true"><i class="fa-solid fa-headset"></i></span>
                <span class="eyebrow">WE'RE HERE TO HELP</span>
                <h1 class="page-title">Customer Service</h1>
                <p class="page-sub">Have a question or an idea to share? Email our team and we’ll get back to you.</p>
                <a class="support-email-link" href="mailto:customer-support@xpec.com">
                    <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                    customer-support@xpec.com
                </a>
            </section>
            <section class="support-contact-grid" aria-label="Contact customer support">
                <article class="support-contact-card">
                    <span class="support-contact-icon support-inquiry-icon" aria-hidden="true">
                        <i class="fa-solid fa-circle-question"></i>
                    </span>
                    <h2>Send an inquiry</h2>
                    <p>Ask us about products, orders, delivery, payments, returns, or anything else you need help with.</p>
                    <a class="btn-primary" href="mailto:customer-support@xpec.com?subject=Customer%20Inquiry">
                        <i class="fa-regular fa-paper-plane" aria-hidden="true"></i>
                        Email an inquiry
                    </a>
                </article>
                <article class="support-contact-card">
                    <span class="support-contact-icon support-suggestion-icon" aria-hidden="true">
                        <i class="fa-regular fa-lightbulb"></i>
                    </span>
                    <h2>Share a suggestion</h2>
                    <p>Your ideas help us improve the store and customer experience. We’d love to hear what you think.</p>
                    <a class="btn-outline" href="mailto:customer-support@xpec.com?subject=Store%20Suggestion">
                        <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
                        Send a suggestion
                    </a>
                </article>
            </section>
            <p class="support-email-note">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                These buttons open your email app. Include your order number if your message is about a purchase, and never include passwords or full payment card details.
            </p>
        </main>
    <?php endif; ?>
    <!-- Shared site footer. -->
    <footer>
        <div class="logo" style="margin-bottom:10px;">
            X-<span>PECS</span>
        </div>
        <p>
            Smartphone Database & Store
            <br>
            Explore. Compare. Choose.
        </p>
        <a href="?page=support" class="footer-support-link">Contact Customer Support</a>
    </footer>
    <?php if (loggedIn()): ?>
        <a
            href="?page=cart"
            class="floating-cart"
            id="floating-cart"
            <?= $currentCartCount > 0 ? "" : "hidden" ?>
            aria-live="polite"
            aria-label="View basket, <?= $currentCartCount ?> items"
        >
            <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
            <span>View basket</span>
            <span class="floating-cart-count" data-cart-count><?= $currentCartCount ?></span>
        </a>
        <span id="cart-action-status" class="cart-action-status" role="status" aria-live="polite"></span>
    <?php endif; ?>
<dialog id="confirmation-modal" class="confirmation-modal" aria-labelledby="confirmation-modal-title"
    aria-describedby="confirmation-modal-message">
    <div class="confirmation-modal-icon" aria-hidden="true">
        <i class="fa-solid fa-circle-question"></i>
    </div>
    <h2 id="confirmation-modal-title">Please confirm</h2>
    <p id="confirmation-modal-message"></p>
    <div class="confirmation-modal-actions">
        <button id="confirmation-modal-cancel" type="button" class="btn-outline">Go back</button>
        <button id="confirmation-modal-confirm" type="button" class="btn-primary">Yes, continue</button>
    </div>
</dialog>
<script src="public/js/site.js"></script>
</body>
</html>
