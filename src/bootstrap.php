<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ProductRepository.php';
require_once __DIR__ . '/UserRepository.php';
require_once __DIR__ . '/CommerceRepository.php';
require_once __DIR__ . '/Application.php';

try {
    // Build the shared dependencies once, then pass them into the request handler.
    $database = Database::connect();
    $productRepository = new ProductRepository($database);
    $userRepository = new UserRepository($database);
    $commerceRepository = new CommerceRepository($database, $productRepository);
    $application = new Application(
        $database,
        $userRepository,
        $productRepository,
        $commerceRepository
    );
    $viewData = $application->run(
        (string) ($_GET['page'] ?? 'home'),
        $_GET,
        $_POST,
        $_SERVER['REQUEST_METHOD'] ?? 'GET'
    );
    extract($viewData, EXTR_SKIP);
} catch (RuntimeException $exception) {
    // Show a safe message if setup or database initialization fails before rendering.
    http_response_code(500);
    exit(htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8'));
}

/** Returns whether the current visitor has an authenticated session. */
function loggedIn(): bool
{
    global $application;
    return $application->isLoggedIn();
}

/** Redirects protected pages to the login screen when needed. */
function requireLogin(): void
{
    global $application;
    $application->requireLogin();
}

/** Formats catalog and order amounts consistently across the templates. */
function money($amount): string
{
    global $application;
    return $application->formatMoney($amount);
}

/** Returns the display label for a stored discount selection. */
function discountLabel(?string $code): string
{
    switch ($code) {
        case "SENIOR_CITIZEN":
            return "Senior Citizen calculation";
        case "PWD":
            return "PWD calculation";
        case "STORE_SALE":
            return "Store sale savings";
        case "XPECS10":
            return "XPECS10 promotion";
        default:
            return "No discount";
    }
}

/** Renders a current price and, when applicable, its regular-price comparison. */
function productPriceMarkup(array $product, string $class = "product-price"): string
{
    $price = (float) $product["price"];
    $regularPrice = (float) ($product["regular_price"] ?? $price);
    $markup = '<div class="product-price ' . htmlspecialchars($class, ENT_QUOTES, "UTF-8") . '">';
    $markup .= '<span class="product-price-current">' . money($price) . '</span>';
    if ($regularPrice > $price) {
        $savingsRate = (int) round(($regularPrice - $price) / $regularPrice * 100);
        $markup .= '<span class="product-price-regular">Regular <s>' . money($regularPrice) . '</s></span>';
        $markup .= '<span class="product-price-badge">Save ' . $savingsRate . '%</span>';
    }

    return $markup . '</div>';
}

/** Adds the request token required for state-changing form submissions. */
function csrfInput(): string
{
    global $application;
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars($application->csrfToken(), ENT_QUOTES, 'UTF-8')
        . '">';
}

/** Returns the current user's cart quantity for the navigation badge. */
function cartCount(): int
{
    global $application;
    return $application->cartCount();
}

/** Returns the current user's profile for the navigation bar. */
function currentUser(): ?array
{
    global $application;
    return $application->currentUser();
}

/** Returns whether the signed-in account can manage store orders. */
function isAdmin(): bool
{
    global $application;
    return $application->isAdmin();
}

/** Returns whether the signed-in account can manage administrator accounts. */
function isSuperAdmin(): bool
{
    global $application;
    return $application->isSuperAdmin();
}

/** Formats a stored UTC date and time for display in Philippine time. */
function philippineDateTime(string $value, string $format = "F j, Y g:i A"): string
{
    $date = new DateTimeImmutable($value, new DateTimeZone("UTC"));
    return $date->setTimezone(new DateTimeZone("Asia/Manila"))->format($format);
}
