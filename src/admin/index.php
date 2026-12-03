<?php
// This page is served through /admin/index.php so assets and redirects stay rooted correctly.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit('Not found.');
}

if (!isset($_GET['page']) || in_array($_GET['page'], ['admin_login', 'login'], true)) {
    header('Location: ../index.php?page=login');
    exit;
}

$adminPages = ['admin', 'admin_archived', 'admin_accounts', 'admin_feedback', 'logout', 'confirmation'];
// Keep unrelated storefront routes out of the admin page.
if (!in_array((string) $_GET['page'], $adminPages, true)) {
    header('Location: ../index.php?page=home');
    exit;
}

require_once __DIR__ . '/../bootstrap.php';

$logoutRedirect = $page === 'confirmation' && $confirmationMessage
    ? '../index.php?page=home'
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>X-PECS Admin Portal</title>
    <link rel="icon" type="image/svg+xml" href="../public/images/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../public/styles/site.css">
</head>
<body data-confirmation-redirect="<?= htmlspecialchars($logoutRedirect) ?>">
    <header>
        <a href="<?= loggedIn() && isAdmin() ? '?page=admin' : '../index.php?page=login' ?>" class="logo">
            X-<span>PECS ADMIN</span>
        </a>
        <nav>
            <?php if (loggedIn() && isAdmin()): ?>
                <a href="?page=admin" class="nav-link <?= $page === 'admin' ? 'active' : '' ?>">
                    <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                    Order Dashboard
                </a>
                <a href="?page=admin_feedback" class="nav-link <?= $page === 'admin_feedback' ? 'active' : '' ?>">
                    <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
                    Customer Feedback
                    <span class="cart-badge"><?= count($adminFeedback) ?></span>
                </a>
                <a href="?page=admin_archived" class="nav-link <?= $page === 'admin_archived' ? 'active' : '' ?>">
                    <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
                    Archived Orders
                    <span class="cart-badge"><?= count($archivedOrders) ?></span>
                </a>
                <?php if (isSuperAdmin()): ?>
                    <a href="?page=admin_accounts" class="nav-link <?= $page === 'admin_accounts' ? 'active' : '' ?>">
                        <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
                        Admin Accounts
                    </a>
                <?php endif; ?>
                <span class="user-name">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <?= htmlspecialchars(currentUser()['username']) ?>
                </span>
                <a href="?page=logout" class="nav-link nav-btn">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    Sign out
                </a>
            <?php else: ?>
                <a href="../index.php?page=home" class="nav-link">
                    <i class="fa-solid fa-store" aria-hidden="true"></i>
                    Customer Store
                </a>
            <?php endif; ?>
        </nav>
    </header>

    <?php if ($page === 'confirmation' && $confirmationMessage): ?>
        <!-- Logout confirmation uses the same timed notice behavior as the storefront. -->
        <main class="auth-page">
            <section class="auth-card confirmation-card" style="text-align:center;">
                <div style="font-size:3rem;color:#16a34a;margin-bottom:15px;">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                </div>
                <h1>Signed out</h1>
                <p><?= htmlspecialchars($confirmationMessage) ?></p>
                <small>Returning to the customer store in <span id="confirmation-countdown">3</span> seconds...</small>
            </section>
        </main>
    <?php elseif ($page === 'admin'): ?>
        <!-- Active orders and return requests are managed from the main dashboard. -->
        <main class="page-inner admin-dashboard">
            <div class="admin-heading">
                <div>
                    <h1 class="page-title">Order Dashboard</h1>
                    <p class="page-sub">Review orders and update their payment and delivery progress.</p>
                </div>
                <span class="compare-limit">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <?= isSuperAdmin() ? 'Super Admin' : 'Admin' ?>
                </span>
            </div>
            <section class="admin-stats" aria-label="Order summary">
                <article class="admin-stat">
                    <span>Total purchases</span>
                    <strong><?= (int) $adminStats['totalPurchases'] ?></strong>
                </article>
                <article class="admin-stat">
                    <span>Full payment</span>
                    <strong><?= (int) $adminStats['paidOrders'] ?></strong>
                </article>
                <article class="admin-stat">
                    <span>Payment pending</span>
                    <strong><?= (int) $adminStats['paymentPending'] ?></strong>
                </article>
                <article class="admin-stat">
                    <span>Not delivered</span>
                    <strong><?= (int) $adminStats['notDelivered'] ?></strong>
                </article>
            </section>
            <?php if ($adminError): ?>
                <div class="alert alert-error"><?= htmlspecialchars($adminError) ?></div>
            <?php endif; ?>
            <?php if ($adminMessage): ?>
                <div class="alert alert-success"><?= htmlspecialchars($adminMessage) ?></div>
            <?php endif; ?>
            <section class="admin-panel">
                <div class="compare-panel-heading">
                    <strong>Customer purchases</strong>
                    <span>Set payment and delivery statuses, then save your changes.</span>
                </div>
                <div class="admin-order-filters" data-admin-order-filter>
                    <label class="admin-order-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span class="sr-only">Search orders</span>
                        <input type="search" class="form-control" data-order-search
                            placeholder="Search buyer, order, product, payment, phone..." autocomplete="off">
                    </label>
                    <label>
                        <span class="sr-only">Filter by payment status</span>
                        <select class="form-control" data-payment-filter aria-label="Filter by payment status">
                            <option value="">All payment statuses</option>
                            <option value="Pending">Payment pending</option>
                            <option value="Paid">Paid</option>
                            <option value="Failed">Payment failed</option>
                        </select>
                    </label>
                    <label>
                        <span class="sr-only">Filter by delivery status</span>
                        <select class="form-control" data-delivery-filter aria-label="Filter by delivery status">
                            <option value="">All delivery statuses</option>
                            <option value="Pending">Delivery pending</option>
                            <option value="Processing">Processing</option>
                            <option value="Shipped">Shipped</option>
                            <option value="Delivered">Delivered</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </label>
                    <button type="button" class="admin-filter-reset" data-filter-reset>Clear filters</button>
                    <span class="admin-filter-count" data-order-count role="status" aria-live="polite"></span>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Buyer</th>
                                <th scope="col">Product</th>
                                <th scope="col">Payment</th>
                                <th scope="col">Total</th>
                                <th scope="col">Purchased</th>
                                <th scope="col">Delivery</th>
                                <th scope="col">Remarks</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$adminOrders): ?>
                                <tr><td colspan="8">There are no orders to display yet.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($adminOrders as $order): ?>
                                <?php
                                $orderFormId = 'update-order-' . (int) $order['id'];
                                $orderProducts = $adminOrderItemsByOrder[(int) $order['id']] ?? [];
                                $orderSearchText = implode(' ', array_merge(
                                    [
                                        (string) $order['id'],
                                        (string) $order['customer_name'],
                                        (string) $order['username'],
                                        (string) $order['contact_number'],
                                        (string) $order['payment_method'],
                                        (string) $order['payment_status'],
                                        (string) $order['total'],
                                        (string) $order['created_at'],
                                        (string) ($order['payment_reference'] ?? ''),
                                        (string) $order['delivery_status'],
                                        (string) ($order['remarks'] ?? ''),
                                    ],
                                    array_column($orderProducts, 'product_name')
                                ));
                                ?>
                                <tr id="order-<?= (int) $order['id'] ?>" data-order-row
                                    data-order-search="<?= htmlspecialchars($orderSearchText, ENT_QUOTES, 'UTF-8') ?>"
                                    data-payment-status="<?= htmlspecialchars((string) $order['payment_status'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-delivery-status="<?= htmlspecialchars((string) $order['delivery_status'], ENT_QUOTES, 'UTF-8') ?>">
                                    <td>
                                        <?= htmlspecialchars($order['customer_name']) ?>
                                        <small>Order #<?= (int) $order['id'] ?> · <?= htmlspecialchars($order['username']) ?></small>
                                        <small>Reference: <?= htmlspecialchars((string) $order['payment_reference']) ?></small>
                                        <small><?= htmlspecialchars($order['contact_number']) ?></small>
                                        <form id="<?= $orderFormId ?>" method="POST" action="?page=admin">
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="admin_action" value="update_order">
                                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                        </form>
                                    </td>
                                    <td>
                                        <?php foreach ($orderProducts as $item): ?>
                                            <?= htmlspecialchars($item['product_name']) ?>
                                            <small>Qty <?= (int) $item['quantity'] ?> · <?= money($item['price']) ?> each</small>
                                        <?php endforeach; ?>
                                    </td>
                                    <td>
                                        <div class="admin-payment-method">
                                            <?= htmlspecialchars($order['payment_method']) ?>
                                            <span class="admin-payment-status status-<?= strtolower(htmlspecialchars($order['payment_status'])) ?>">
                                                <?= htmlspecialchars($order['payment_status']) ?>
                                            </span>
                                        </div>
                                        <label class="admin-payment-update-label" for="payment-status-<?= (int) $order['id'] ?>">Update status</label>
                                        <select id="payment-status-<?= (int) $order['id'] ?>" form="<?= $orderFormId ?>" name="payment_status" class="form-control" aria-label="Payment status for order <?= (int) $order['id'] ?>">
                                            <?php foreach (['Pending', 'Paid', 'Failed'] as $statusOption): ?>
                                                <option <?= $order['payment_status'] === $statusOption ? 'selected' : '' ?>><?= $statusOption ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><?= money($order['total']) ?></td>
                                    <td><?= htmlspecialchars(philippineDateTime((string) $order['created_at'], 'M j, Y, g:i A')) ?> PHT</td>
                                    <td>
                                        <select form="<?= $orderFormId ?>" name="delivery_status" class="form-control" aria-label="Delivery status for order <?= (int) $order['id'] ?>">
                                            <?php foreach (['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $statusOption): ?>
                                                <option <?= $order['delivery_status'] === $statusOption ? 'selected' : '' ?>><?= $statusOption ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (!empty($order['customer_confirmed_at'])): ?>
                                            <small class="admin-delivery-confirmed">Customer confirmed receipt</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <input form="<?= $orderFormId ?>" type="text" name="remarks" class="form-control" value="<?= htmlspecialchars($order['remarks'] ?? '') ?>" placeholder="Optional note" aria-label="Remarks for order <?= (int) $order['id'] ?>">
                                    </td>
                                    <td class="admin-order-actions">
                                        <button form="<?= $orderFormId ?>" class="btn-primary" type="submit">Save</button>
                                        <form method="POST" action="?page=admin" data-confirm="Archive order #<?= (int) $order['id'] ?>? It will be hidden from active orders but kept in Archived Orders.">
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="admin_action" value="archive_order">
                                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                            <button class="btn-outline" type="submit">Archive</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr data-order-no-results hidden><td colspan="8">No orders match these filters. Try changing or clearing your search.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="admin-panel admin-returns-panel">
                <div class="compare-panel-heading">
                    <strong>Returns &amp; refunds (<?= count($adminReturnRequests) ?>)</strong>
                    <span>Review customer claims, arrange pickup, then manually issue and record the refund.</span>
                </div>
                <?php if (!$adminReturnRequests): ?>
                    <div class="admin-feedback-empty">
                        <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                        <p>No return requests yet.</p>
                    </div>
                <?php else: ?>
                    <div class="admin-returns-list">
                        <?php foreach ($adminReturnRequests as $returnRequest): ?>
                            <?php $returnStatus = (string) $returnRequest['status']; ?>
                            <?php
                            $returnRefundMax = 0.0;
                            foreach ($returnRequest['items'] as $returnItem) {
                                $returnRefundMax += (float) $returnItem['unit_price'] * (int) $returnItem['quantity'];
                            }
                            $returnRefundMax = min($returnRefundMax, (float) $returnRequest['order_total']);
                            $returnPickupLocal = $returnRequest['pickup_at']
                                ? (new DateTimeImmutable((string) $returnRequest['pickup_at'], new DateTimeZone('UTC')))
                                    ->setTimezone(new DateTimeZone('Asia/Manila'))
                                    ->format('Y-m-d\TH:i')
                                : '';
                            ?>
                            <article class="admin-return-card">
                                <div class="admin-return-card-heading">
                                    <div>
                                        <span class="admin-return-eyebrow">RETURN #<?= (int) $returnRequest['id'] ?> · ORDER #<?= (int) $returnRequest['order_id'] ?></span>
                                        <h3><?= htmlspecialchars($returnRequest['customer_name']) ?> <small>@<?= htmlspecialchars($returnRequest['username']) ?></small></h3>
                                        <span class="admin-return-contact"><?= htmlspecialchars($returnRequest['contact_number']) ?> · Requested <?= htmlspecialchars(philippineDateTime((string) $returnRequest['created_at'], 'M j, Y, g:i A')) ?> PHT</span>
                                        <p class="admin-return-address"><strong>Delivery address:</strong> <?= nl2br(htmlspecialchars($returnRequest['address'])) ?></p>
                                        <p class="admin-return-address"><strong>Original payment:</strong> <?= htmlspecialchars($returnRequest['payment_method']) ?></p>
                                    </div>
                                    <span class="admin-return-status status-<?= strtolower(str_replace(' ', '-', htmlspecialchars($returnStatus))) ?>"><?= htmlspecialchars($returnStatus) ?></span>
                                </div>
                                <div class="admin-return-grid">
                                    <div>
                                        <h4>Customer's reason</h4>
                                        <p><strong><?= htmlspecialchars($returnRequest['reason']) ?></strong></p>
                                        <p><?= nl2br(htmlspecialchars($returnRequest['reason_details'])) ?></p>
                                    </div>
                                    <div>
                                        <h4>Requested items</h4>
                                        <ul class="admin-return-items">
                                            <?php foreach ($returnRequest['items'] as $returnItem): ?>
                                                <li><?= htmlspecialchars($returnItem['product_name']) ?> <span>× <?= (int) $returnItem['quantity'] ?></span></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                                <?php if ($returnStatus === 'Approved' || $returnStatus === 'Picked Up' || $returnStatus === 'Refunded'): ?>
                                    <div class="admin-return-approved-details">
                                        <span>Pickup: <strong><?= htmlspecialchars(philippineDateTime((string) $returnRequest['pickup_at'], 'M j, Y, g:i A')) ?> PHT</strong></span>
                                        <span>Refund: <strong><?= money($returnRequest['refund_amount']) ?> via <?= htmlspecialchars($returnRequest['refund_method']) ?></strong></span>
                                        <p><?= nl2br(htmlspecialchars((string) $returnRequest['pickup_instructions'])) ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($returnStatus !== 'Rejected' && $returnStatus !== 'Refunded'): ?>
                                    <form method="POST" action="?page=admin" class="admin-return-form">
                                        <?= csrfInput() ?>
                                        <input type="hidden" name="admin_action" value="update_return_request">
                                        <input type="hidden" name="return_request_id" value="<?= (int) $returnRequest['id'] ?>">
                                        <label>
                                            <span>Next step</span>
                                            <select name="return_status" class="form-control" required>
                                                <option value="">Choose action</option>
                                                <?php if ($returnStatus === 'Submitted'): ?>
                                                    <option value="Approved">Approve &amp; arrange pickup</option>
                                                    <option value="Rejected">Reject request</option>
                                                <?php elseif ($returnStatus === 'Approved'): ?>
                                                    <option value="Approved">Update pickup/refund details</option>
                                                    <option value="Picked Up">Mark as picked up</option>
                                                <?php elseif ($returnStatus === 'Picked Up'): ?>
                                                    <option value="Refunded">Mark refund as processed</option>
                                                <?php endif; ?>
                                            </select>
                                        </label>
                                        <label>
                                            <span>Pickup date &amp; time, PHT (required for approval)</span>
                                            <input type="datetime-local" name="pickup_at" class="form-control"
                                                value="<?= htmlspecialchars($returnPickupLocal) ?>">
                                        </label>
                                        <label>
                                            <span>Pickup instructions (required for approval)</span>
                                            <textarea name="pickup_instructions" class="form-control" rows="2" maxlength="1000"
                                                placeholder="Pickup address, contact, and handover instructions"><?= htmlspecialchars((string) ($returnRequest['pickup_instructions'] ?? $returnRequest['address'])) ?></textarea>
                                        </label>
                                        <label>
                                            <span>Refund amount (up to <?= money($returnRefundMax) ?>)</span>
                                            <input type="number" name="refund_amount" class="form-control" min="0.01"
                                                max="<?= htmlspecialchars(number_format($returnRefundMax, 2, '.', '')) ?>" step="0.01"
                                                value="<?= htmlspecialchars((string) ($returnRequest['refund_amount'] ?? '')) ?>">
                                        </label>
                                        <label>
                                            <span>Refund method (required for approval)</span>
                                            <select name="refund_method" class="form-control">
                                                <option value="">Choose method</option>
                                                <?php foreach (['Original payment method', 'Bank transfer', 'Cash'] as $refundMethod): ?>
                                                    <option value="<?= htmlspecialchars($refundMethod) ?>" <?= ($returnRequest['refund_method'] ?? '') === $refundMethod ? 'selected' : '' ?>><?= htmlspecialchars($refundMethod) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <label>
                                            <span>Admin note (required when rejecting)</span>
                                            <textarea name="admin_note" class="form-control" rows="2" maxlength="2000"
                                                placeholder="Reason for rejection or update for the customer"><?= htmlspecialchars((string) ($returnRequest['admin_note'] ?? '')) ?></textarea>
                                        </label>
                                        <button type="submit" class="btn-primary">
                                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                            Save return update
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!empty($returnRequest['refunded_at'])): ?>
                                    <p class="admin-return-refunded">Refund marked processed <?= htmlspecialchars(philippineDateTime((string) $returnRequest['refunded_at'], 'M j, Y, g:i A')) ?> PHT.</p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    <?php elseif ($page === 'admin_feedback'): ?>
        <!-- Customer reviews and service feedback share one searchable inbox. -->
        <main class="page-inner admin-dashboard admin-feedback-dashboard">
            <div class="admin-heading">
                <div>
                    <h1 class="page-title">Customer Feedback</h1>
                    <p class="page-sub">Review customer ratings with their order details and reply directly from one place.</p>
                </div>
                <span class="compare-limit">
                    <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
                    <?= count($adminFeedback) ?> reviews
                </span>
            </div>
            <?php if ($adminError): ?>
                <div class="alert alert-error" role="alert"><?= htmlspecialchars($adminError) ?></div>
            <?php endif; ?>
            <?php if ($adminMessage): ?>
                <div class="alert alert-success" role="status"><?= htmlspecialchars($adminMessage) ?></div>
            <?php endif; ?>
            <section class="admin-panel admin-feedback-inbox">
                <div class="admin-feedback-toolbar">
                    <label class="admin-feedback-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span class="sr-only">Search customer feedback</span>
                        <input type="search" class="form-control" data-feedback-search
                            placeholder="Search customer, product, comment, or order..." autocomplete="off">
                    </label>
                    <span class="admin-filter-count" data-feedback-count role="status" aria-live="polite"></span>
                </div>
                <?php if (!$adminFeedback): ?>
                    <div class="admin-feedback-empty">
                        <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
                        <p>No customer feedback yet. Reviews will appear here after customers confirm delivery.</p>
                    </div>
                <?php else: ?>
                    <div class="admin-feedback-list admin-feedback-inbox-list">
                        <?php foreach ($adminFeedback as $feedback): ?>
                            <?php
                            $feedbackSearch = implode(' ', [
                                (string) $feedback['feedback_id'],
                                (string) $feedback['feedback_type'],
                                (string) $feedback['subject'],
                                (string) $feedback['customer_name'],
                                (string) $feedback['username'],
                                (string) $feedback['order_id'],
                                (string) $feedback['comment'],
                                (string) $feedback['admin_reply'],
                            ]);
                            ?>
                            <article class="admin-feedback-card admin-feedback-inbox-card"
                                data-feedback-card data-feedback-search="<?= htmlspecialchars($feedbackSearch, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="admin-feedback-card-heading">
                                    <div>
                                        <span class="admin-feedback-type"><?= htmlspecialchars($feedback['feedback_type']) ?> feedback</span>
                                        <h2><?= htmlspecialchars($feedback['subject']) ?></h2>
                                    </div>
                                    <div class="admin-feedback-rating" aria-label="<?= (int) $feedback['rating'] ?> out of 5 stars">
                                        <?php for ($star = 1; $star <= 5; $star++): ?>
                                            <i class="fa-solid fa-star <?= $star <= (int) $feedback['rating'] ? 'is-filled' : '' ?>" aria-hidden="true"></i>
                                        <?php endfor; ?>
                                        <strong><?= (int) $feedback['rating'] ?>/5</strong>
                                    </div>
                                </div>
                                <div class="admin-feedback-inbox-meta">
                                    <span><i class="fa-regular fa-user" aria-hidden="true"></i> <?= htmlspecialchars($feedback['customer_name']) ?> <small>@<?= htmlspecialchars($feedback['username']) ?></small></span>
                                    <span><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= htmlspecialchars(philippineDateTime((string) $feedback['created_at'], 'M j, Y, g:i A')) ?> PHT</span>
                                </div>
                                <blockquote class="admin-feedback-comment"><?= trim((string) $feedback['comment']) !== ''
                                    ? nl2br(htmlspecialchars((string) $feedback['comment']))
                                    : '<span class="admin-feedback-no-comment">Customer left a rating without a comment.</span>' ?></blockquote>
                                <details class="admin-feedback-order-details">
                                    <summary>
                                        <span><i class="fa-solid fa-receipt" aria-hidden="true"></i> Order #<?= (int) $feedback['order_id'] ?> details</span>
                                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                                    </summary>
                                    <div class="admin-feedback-order-grid">
                                        <div><span>Order date</span><strong><?= htmlspecialchars(philippineDateTime((string) $feedback['order_created_at'], 'M j, Y, g:i A')) ?> PHT</strong></div>
                                        <div><span>Total</span><strong><?= money($feedback['order_total']) ?></strong></div>
                                        <div><span>Payment</span><strong><?= htmlspecialchars($feedback['payment_method']) ?> · <?= htmlspecialchars($feedback['payment_status']) ?></strong></div>
                                        <div><span>Delivery</span><strong><?= htmlspecialchars($feedback['delivery_status']) ?></strong></div>
                                        <div><span>Contact</span><strong><?= htmlspecialchars($feedback['contact_number']) ?></strong></div>
                                        <div><span>Order / payment reference</span><strong><?= htmlspecialchars((string) $feedback['payment_reference']) ?></strong></div>
                                        <div class="admin-feedback-address"><span>Delivery address</span><strong><?= nl2br(htmlspecialchars($feedback['address'])) ?></strong></div>
                                    </div>
                                    <h3 class="admin-feedback-items-heading">Items in this order</h3>
                                    <ul class="admin-feedback-order-items">
                                        <?php foreach ($feedback['order_items'] as $feedbackItem): ?>
                                            <li>
                                                <span><?= htmlspecialchars($feedbackItem['product_name']) ?> <small>× <?= (int) $feedbackItem['quantity'] ?></small></span>
                                                <strong><?= money((float) $feedbackItem['price'] * (int) $feedbackItem['quantity']) ?></strong>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <a class="admin-feedback-order-link" href="?page=<?= !empty($feedback['archived_at']) ? 'admin_archived#archived-order-' : 'admin#order-' ?><?= (int) $feedback['order_id'] ?>">
                                        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        Open order in dashboard
                                    </a>
                                </details>
                                <?php if (!empty($feedback['admin_reply'])): ?>
                                    <section class="admin-feedback-reply-preview">
                                        <div>
                                            <strong><i class="fa-solid fa-reply" aria-hidden="true"></i> Store reply</strong>
                                            <time><?= htmlspecialchars(philippineDateTime((string) $feedback['admin_replied_at'], 'M j, Y, g:i A')) ?> PHT</time>
                                        </div>
                                        <p><?= nl2br(htmlspecialchars((string) $feedback['admin_reply'])) ?></p>
                                    </section>
                                <?php endif; ?>
                                <form method="POST" action="?page=admin_feedback" class="admin-feedback-reply-form">
                                    <?= csrfInput() ?>
                                    <input type="hidden" name="admin_action" value="reply_feedback">
                                    <input type="hidden" name="feedback_id" value="<?= (int) $feedback['feedback_id'] ?>">
                                    <input type="hidden" name="feedback_type" value="<?= htmlspecialchars($feedback['feedback_type']) ?>">
                                    <label for="feedback-reply-<?= htmlspecialchars($feedback['feedback_type']) ?>-<?= (int) $feedback['feedback_id'] ?>">
                                        <?= !empty($feedback['admin_reply']) ? 'Update your reply' : 'Reply to customer' ?>
                                    </label>
                                    <textarea id="feedback-reply-<?= htmlspecialchars($feedback['feedback_type']) ?>-<?= (int) $feedback['feedback_id'] ?>"
                                        name="admin_reply" class="form-control" rows="3" maxlength="2000" required
                                        placeholder="Write a helpful, respectful reply..."><?= htmlspecialchars((string) ($feedback['admin_reply'] ?? '')) ?></textarea>
                                    <div class="admin-feedback-reply-footer">
                                        <span>Visible to the customer in their order history.</span>
                                        <button type="submit" class="btn-primary">
                                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                                            <?= !empty($feedback['admin_reply']) ? 'Update reply' : 'Send reply' ?>
                                        </button>
                                    </div>
                                </form>
                            </article>
                        <?php endforeach; ?>
                        <div class="admin-feedback-empty admin-feedback-no-results" data-feedback-no-results hidden>
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <p>No feedback matches your search. Try another name, product, comment, or order number.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    <?php elseif ($page === 'admin_archived'): ?>
        <!-- Archived orders stay available here so admins can restore them if needed. -->
        <main class="page-inner admin-dashboard admin-archived-dashboard">
            <div class="admin-heading">
                <div>
                    <h1 class="page-title">Archived Orders</h1>
                    <p class="page-sub">Archived orders are hidden from the active order dashboard. Restore an order to return it to active management.</p>
                </div>
                <span class="compare-limit">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <?= isSuperAdmin() ? 'Super Admin' : 'Admin' ?>
                </span>
            </div>
            <?php if ($adminError): ?>
                <div class="alert alert-error" role="alert"><?= htmlspecialchars($adminError) ?></div>
            <?php endif; ?>
            <?php if ($adminMessage): ?>
                <div class="alert alert-success" role="status"><?= htmlspecialchars($adminMessage) ?></div>
            <?php endif; ?>
            <section class="admin-panel archived-orders-panel">
                <div class="compare-panel-heading">
                    <strong>Archived records (<?= count($archivedOrders) ?>)</strong>
                    <span>Restore an order to continue managing its payment and delivery status.</span>
                </div>
                <div class="admin-order-filters" data-admin-order-filter>
                    <label class="admin-order-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span class="sr-only">Search archived orders</span>
                        <input type="search" class="form-control" data-order-search
                            placeholder="Search buyer, order, phone, payment..." autocomplete="off">
                    </label>
                    <button type="button" class="admin-filter-reset" data-filter-reset>Clear search</button>
                    <span class="admin-filter-count" data-order-count role="status" aria-live="polite"></span>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Buyer</th>
                                <th scope="col">Order</th>
                                <th scope="col">Total</th>
                                <th scope="col">Archived</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$archivedOrders): ?>
                                <tr><td colspan="5">No orders have been archived.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($archivedOrders as $order): ?>
                                <?php
                                $archivedSearchText = implode(' ', [
                                    (string) $order['id'],
                                    (string) $order['customer_name'],
                                    (string) $order['username'],
                                    (string) $order['contact_number'],
                                    (string) $order['total'],
                                    (string) $order['created_at'],
                                    (string) $order['payment_method'],
                                    (string) $order['payment_status'],
                                    (string) ($order['payment_reference'] ?? ''),
                                    (string) $order['delivery_status'],
                                    (string) $order['archived_at'],
                                ]);
                                ?>
                                <tr id="archived-order-<?= (int) $order['id'] ?>" data-order-row data-order-search="<?= htmlspecialchars($archivedSearchText, ENT_QUOTES, 'UTF-8') ?>">
                                    <td>
                                        <?= htmlspecialchars($order['customer_name']) ?>
                                        <small><?= htmlspecialchars($order['username']) ?></small>
                                        <small>Reference: <?= htmlspecialchars((string) $order['payment_reference']) ?></small>
                                    </td>
                                    <td>#<?= (int) $order['id'] ?></td>
                                    <td><?= money($order['total']) ?></td>
                                    <td><?= htmlspecialchars(philippineDateTime((string) $order['archived_at'], 'M j, Y, g:i A')) ?> PHT</td>
                                    <td class="admin-order-actions">
                                        <form method="POST" action="?page=admin_archived">
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="admin_action" value="restore_order">
                                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                            <button class="btn-outline" type="submit">
                                                <i class="fa-solid fa-arrow-rotate-left" aria-hidden="true"></i>
                                                Restore
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr data-order-no-results hidden><td colspan="5">No archived orders match your search.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    <?php elseif ($page === 'admin_accounts' && isSuperAdmin()): ?>
        <!-- Only super-admins can add or remove other admin accounts. -->
        <main class="page-inner admin-dashboard admin-accounts-dashboard">
            <div class="admin-heading">
                <div>
                    <h1 class="page-title">Administrator Accounts</h1>
                    <p class="page-sub">Create and remove admin sign-ins. Customer accounts are managed separately.</p>
                </div>
                <span class="compare-limit">
                    <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
                    Super Admin
                </span>
            </div>
            <?php if ($adminError): ?>
                <div class="alert alert-error"><?= htmlspecialchars($adminError) ?></div>
            <?php endif; ?>
            <section class="admin-panel admin-users">
                <div class="compare-panel-heading">
                    <strong>Create an administrator</strong>
                    <span>Admin accounts can manage orders but cannot manage other administrators.</span>
                </div>
                <form method="POST" action="?page=admin_accounts" class="admin-form">
                    <?= csrfInput() ?>
                    <input type="hidden" name="admin_action" value="create_admin">
                    <input name="name" class="form-control" placeholder="Full name" aria-label="Administrator full name" required>
                    <input name="username" class="form-control" placeholder="Username" aria-label="Administrator username" required>
                    <input name="email" type="email" class="form-control" placeholder="Email" aria-label="Administrator email" required>
                    <input name="password" type="password" class="form-control" placeholder="Password (12+ characters)" aria-label="Initial password, at least 12 characters" minlength="12" autocomplete="new-password" required>
                    <button class="btn-primary" type="submit">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        Add Admin
                    </button>
                </form>
                <div class="compare-panel-heading">
                    <strong>Current administrators</strong>
                    <span>The super-admin account is protected and cannot be removed here.</span>
                </div>
                <div class="admin-list">
                    <?php if (!$admins): ?>
                        <p>No administrator accounts were found.</p>
                    <?php endif; ?>
                    <?php foreach ($admins as $admin): ?>
                        <div>
                            <span>
                                <strong><?= htmlspecialchars($admin['username']) ?></strong>
                                — <?= htmlspecialchars($admin['name']) ?>
                                <small><?= htmlspecialchars($admin['role']) ?></small>
                            </span>
                            <?php if ($admin['role'] === 'admin'): ?>
                                <form method="POST" action="?page=admin_accounts"
                                    data-confirm="Remove administrator <?= htmlspecialchars($admin['username']) ?>?">
                                    <?= csrfInput() ?>
                                    <input type="hidden" name="admin_action" value="remove_admin">
                                    <input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
                                    <button class="btn-danger" type="submit">Remove</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    <?php endif; ?>

    <footer>
        <div class="logo" style="margin-bottom:10px;">X-<span>PECS ADMIN</span></div>
        <p>Private tools for store order operations and account administration.</p>
    </footer>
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
    <script src="../public/js/site.js"></script>
</body>
</html>