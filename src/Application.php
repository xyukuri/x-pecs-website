<?php

/**
 * Coordinates request handling and exposes the data required by the view.
 */
final class Application
{
    private UserRepository $users;
    private ProductRepository $products;
    private CommerceRepository $commerce;

    private PDO $database;

    /** Keeps request handling separate from the database-specific repository classes. */
    public function __construct(
        PDO $database,
        UserRepository $users,
        ProductRepository $products,
        CommerceRepository $commerce
    )
    {
        $this->database = $database;
        $this->users = $users;
        $this->products = $products;
        $this->commerce = $commerce;
    }
    /** Routes requests and assembles the data required by the selected view. */
    public function run(string $page, array $get, array $post, string $method): array
    {
        // Reject unverified form submissions before any action can change data.
        if ($method === "POST" && !$this->isValidCsrfToken((string) ($post["csrf_token"] ?? ""))) {
            http_response_code(403);
            exit("This request could not be verified. Reload the page and try again.");
        }

        // Start with every template value defined so pages can safely share the same layout.
        $state = [
            "page" => $page,
            "db" => $this->database,
            "registerError" => "",
            "loginError" => "",
            "checkoutError" => "",
            "paymentSandboxError" => "",
            "paymentSandboxDetails" => null,
            "checkoutDiscountCode" => $page === "checkout"
                ? strtoupper(trim((string) ($post["discount_code"] ?? "")))
                : "",
            "confirmationMessage" => "",
            "confirmationRedirect" => "?page=home",
            "cartError" => ($get["cart_error"] ?? "") === "unavailable"
                ? "That item is no longer available. Please refresh the product list and try again."
                : "",
            "products" => [],
            "brands" => [],
            "search" => trim((string) ($get["search"] ?? "")),
            "brand" => trim((string) ($get["brand"] ?? "")),
            "singleProduct" => null,
            "cartItems" => [],
            "cartTotal" => 0,
            "cartRegularTotal" => 0,
            "checkoutAppliedDiscountCode" => null,
            "checkoutDiscountAmount" => 0,
            "checkoutVatableSales" => 0,
            "checkoutSalesBasis" => 0,
            "checkoutVatAmount" => 0,
            "checkoutOrderTotal" => 0,
            "orders" => [],
            "ordersNotice" => "",
            "returnRequestErrorOrderId" => 0,
            "orderItemsByOrder" => [],
            "customerFeedbackByOrder" => [],
            "returnRequestsByOrder" => [],
            "returnEligibleByOrder" => [],
            "adminOrders" => [],
            "adminOrderItemsByOrder" => [],
            "adminFeedback" => [],
            "adminReturnRequests" => [],
            "archivedOrders" => [],
            "adminStats" => [
                "totalPurchases" => 0,
                "paidOrders" => 0,
                "paymentPending" => 0,
                "notDelivered" => 0,
            ],
            "admins" => [],
            "adminError" => "",
            "adminMessage" => "",
            "receiptOrder" => null,
            "receiptItems" => [],
            "compareProducts" => [],
        ];

        if ($page === "orders") {
            $notices = [
                "cancelled" => "Order cancelled. The items were returned to stock.",
                "cannot-cancel" => "This order can no longer be cancelled. Paid or shipped orders require store support.",
                "invalid-action" => "That order action could not be completed.",
                "delivery-confirmed" => "Delivery confirmed. You can now rate the products and your experience.",
                "feedback-saved" => "Thank you. Your feedback has been submitted.",
                "feedback-exists" => "Feedback for this order has already been submitted.",
                "return-requested" => "Your return request was sent to the store for review.",
                "return-request-error" => "The return request could not be submitted. Please review the request and try again.",
            ];
            $state["ordersNotice"] = $notices[(string) ($get["notice"] ?? "")] ?? "";
        }

        // Check the session role before handling any admin-only route or action.
        if ($page === "logout") {
            $this->logout();
        }
        if ($this->isAdmin() && !in_array($page, ["admin", "admin_archived", "admin_accounts", "admin_feedback", "logout", "confirmation"], true)) {
            $this->redirect("admin");
        }
        // Handle account forms here so both customer and admin sign-in use the same session.
        if ($page === "register" && $method === "POST") {
            $state["registerError"] = $this->register($post);
        }
        if ($page === "login" && $method === "POST") {
            $state["loginError"] = $this->login($post);
        }
        if (in_array($page, ["admin", "admin_archived", "admin_accounts", "admin_feedback"], true) && !$this->isAdmin()) {
            $this->redirect("login");
        }
        if ($page === "admin_accounts" && !$this->isSuperAdmin()) {
            $this->redirect("admin");
        }
        // Cart changes can come from either a normal form or the storefront's AJAX request.
        if ($page === "add_cart") {
            $this->requireLogin();
            $source = $method === "POST" ? $post : $get;
            $added = $this->commerce->addToCart(
                $this->userId(),
                (int) ($source["id"] ?? 0),
                (int) ($source["quantity"] ?? 1)
            );
            $isAjax = $method === "POST"
                && strtolower((string) ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "")) === "xmlhttprequest";
            if ($isAjax) {
                header("Content-Type: application/json; charset=utf-8");
                if (!$added) {
                    http_response_code(409);
                }
                echo json_encode([
                    "success" => $added,
                    "count" => $this->commerce->cartCount($this->userId()),
                    "message" => $added
                        ? "Added to your basket."
                        : "That item is no longer available. Please refresh the product list and try again.",
                ]);
                exit;
            }

            if ($added && (string) ($source["buy_now"] ?? "") === "1") {
                $this->redirect("checkout");
            }

            $returnTarget = $this->cartReturnTarget($source);
            if (!$added) {
                $returnTarget .= "&cart_error=unavailable";
            }
            $this->redirect($returnTarget);
        }
        if ($page === "cart" && $method === "POST") {
            $this->requireLogin();
            $this->updateCart($post);
        }
        // Order actions are scoped to the signed-in customer by the repository methods.
        if ($page === "orders" && $method === "POST") {
            $this->requireLogin();
            $orderId = (int) ($post["order_id"] ?? 0);
            $action = (string) ($post["order_action"] ?? "");
            if ($action === "cancel") {
                $this->redirect(
                    "orders&notice=" . ($this->commerce->cancelCustomerOrder($orderId, $this->userId())
                        ? "cancelled"
                        : "cannot-cancel")
                );
            }
            if ($action === "confirm_delivery") {
                $this->redirect(
                    "orders&notice=" . ($this->commerce->confirmOrderReceived($orderId, $this->userId())
                        ? "delivery-confirmed"
                        : "invalid-action")
                );
            }
            if ($action === "submit_feedback") {
                try {
                    $this->commerce->saveOrderFeedback($orderId, $this->userId(), $post);
                    $this->redirect("orders&notice=feedback-saved");
                } catch (RuntimeException $exception) {
                    $state["ordersNotice"] = $exception->getMessage();
                }
            } elseif ($action === "request_return") {
                try {
                    $this->commerce->createReturnRequest($orderId, $this->userId(), $post);
                    $this->redirect("orders&notice=return-requested");
                } catch (PDOException $exception) {
                    error_log("Return request persistence failed: " . $exception->getMessage());
                    $state["ordersNotice"] = "The return request could not be saved. Please try again.";
                    $state["returnRequestErrorOrderId"] = $orderId;
                } catch (RuntimeException $exception) {
                    $state["ordersNotice"] = $exception->getMessage();
                    $state["returnRequestErrorOrderId"] = $orderId;
                }
            } else {
                $this->redirect("orders&notice=invalid-action");
            }
        }
        // Payment sandbox details are validated separately; raw payment credentials are not stored.
        if ($page === "checkout" && $method === "POST") {
            $this->requireLogin();
            $state["checkoutError"] = $this->checkout($post);
            $state["checkoutDiscountCode"] = strtoupper(trim((string) ($post["discount_code"] ?? "")));
        }
        if ($page === "checkout" && $method !== "POST") {
            $state["checkoutDiscountCode"] = strtoupper(trim((string) ($get["discount_code"] ?? "")));
        }
        if ($page === "payment_sandbox" || $page === "gcash_sandbox") {
            $this->requireLogin();
            if ($method === "POST") {
                if (($post["sandbox_action"] ?? "") === "cancel") {
                    unset($_SESSION["payment_sandbox_checkout"], $_SESSION["gcash_sandbox_checkout"]);
                    $this->redirect("checkout&payment=cancelled");
                }
                if (($post["sandbox_action"] ?? "") === "approve") {
                    $state["paymentSandboxError"] = $this->approvePaymentSandbox($post);
                } else {
                    $this->redirect("checkout");
                }
            }
            $sandboxCheckout = $_SESSION["payment_sandbox_checkout"] ?? $_SESSION["gcash_sandbox_checkout"] ?? null;
            if (!$sandboxCheckout || (int) ($sandboxCheckout["user_id"] ?? 0) !== $this->userId()) {
                unset($_SESSION["payment_sandbox_checkout"], $_SESSION["gcash_sandbox_checkout"]);
                $this->redirect("checkout");
            }
            if (in_array(($sandboxCheckout["payment"] ?? ""), ["GCash", "Bank Transfer", "Credit Card"], true)
                && empty($sandboxCheckout["payment_reference"])) {
                $sandboxCheckout["payment_reference"] = "XPECS-" . date("Ymd") . "-" . strtoupper(bin2hex(random_bytes(4)));
                $_SESSION["payment_sandbox_checkout"] = $sandboxCheckout;
            }
            $state["paymentSandboxDetails"] = $sandboxCheckout;
        }
        if ($page === "checkout" && ($get["payment"] ?? "") === "cancelled") {
            $state["checkoutError"] = " payment was cancelled. Your order was not placed.";
        }
        if (in_array($page, ["admin", "admin_archived", "admin_accounts", "admin_feedback"], true) && $method === "POST") {
            $this->requireAdmin();
            $adminResult = $this->adminAction($post);
            $state["adminError"] = $adminResult["error"];
            $state["adminMessage"] = $adminResult["message"];
        }
        if (in_array($page, ["admin", "admin_archived", "admin_accounts", "admin_feedback"], true) && $this->isAdmin()) {
            $state["adminOrders"] = $this->commerce->allOrders();
            $state["archivedOrders"] = $this->commerce->allOrders(true);
            $state["adminReturnRequests"] = $this->commerce->allReturnRequests();
            $state["adminFeedback"] = $this->commerce->allFeedback();
            $allOrders = array_merge($state["adminOrders"], $state["archivedOrders"]);
            $state["adminStats"]["totalPurchases"] = count($allOrders);
            foreach ($allOrders as $order) {
                $orderId = (int) $order["id"];
                $state["adminOrderItemsByOrder"][$orderId] = $this->commerce->orderItems($orderId);
                $isPaid = $order["payment_status"] === "Paid";
                if ($isPaid) {
                    $state["adminStats"]["paidOrders"]++;
                } else {
                    $state["adminStats"]["paymentPending"]++;
                }
                if ($order["delivery_status"] !== "Delivered") {
                    $state["adminStats"]["notDelivered"]++;
                }
            }
            if ($this->isSuperAdmin()) {
                $state["admins"] = $this->users->allAdmins();
            }
        }
        if ($page === "receipt") {
            $this->requireLogin();
            $state["receiptOrder"] = $this->commerce->findOrder((int) ($get["id"] ?? 0));
            if (!$state["receiptOrder"] || (int) $state["receiptOrder"]["user_id"] !== $this->userId()) {
                $state["receiptOrder"] = null;
            } else {
                $state["receiptItems"] = $this->commerce->orderItems((int) $state["receiptOrder"]["id"]);
            }
        }
        if ($page === "compare_add") {
            $this->addComparison((int) ($get["id"] ?? 0));
            $this->redirect("compare");
        }
        if ($page === "compare_clear") {
            $_SESSION["compare"] = [];
            $this->redirect("compare");
        }

        $type = (string) ($get["type"] ?? "");
        if ($type === "registered") {
            $state["confirmationMessage"] = "Your account has been created successfully.";
        } elseif ($type === "login") {
            $state["confirmationMessage"] = "You have logged in successfully.";
        } elseif ($type === "order") {
            $paymentStatus = (string) ($get["paymentStatus"] ?? "");
            if ($paymentStatus === "Failed") {
                $state["confirmationMessage"] = "Your order was recorded, but the  payment failed. No charge was made.";
            } elseif ($paymentStatus === "Pending") {
                $state["confirmationMessage"] = "Your order was recorded. The  payment is pending and has not been verified.";
            } elseif ($paymentStatus === "Paid") {
                $state["confirmationMessage"] = "Your online sandbox payment was approved. The order is marked as paid; no real payment was processed.";
            } else {
                $state["confirmationMessage"] = "Your order has been successfully placed.";
            }
            $state["confirmationRedirect"] = "?page=orders";
        } elseif ($type === "logout") {
            $state["confirmationMessage"] = "You have been logged out securely.";
        }

        $state["products"] = $this->products->all(
            $state["search"],
            $state["brand"]
        );
        $state["brands"] = $this->products->brands();

        if ($page === "product") {
            $state["singleProduct"] = $this->products->find((int) ($get["id"] ?? 0));
            if (!$state["singleProduct"]) {
                $state["page"] = "products";
            }
        }

        if ($this->isLoggedIn()) {
            $userId = $this->userId();
            $state["cartItems"] = $this->commerce->cartItems($userId);
            foreach ($state["cartItems"] as $item) {
                $state["cartTotal"] += (float) $item["price"] * (int) $item["quantity"];
                $state["cartRegularTotal"] += (float) ($item["regular_price"] ?? $item["price"])
                    * (int) $item["quantity"];
            }
            $state["orders"] = $this->commerce->orders($userId);
            foreach ($state["orders"] as $order) {
                $orderId = (int) $order["id"];
                $state["orderItemsByOrder"][$orderId] = $this->commerce->orderItems($orderId);
                $state["customerFeedbackByOrder"][$orderId] = $this->commerce->feedbackForOrder($orderId, $userId);
                $state["returnRequestsByOrder"][$orderId] = $this->commerce->returnRequestForOrder($orderId, $userId);
                $state["returnEligibleByOrder"][$orderId] = $state["returnRequestsByOrder"][$orderId] === null
                    && $this->commerce->canRequestReturn($order);
            }
        }

        $summaryDiscountCode = $state["checkoutDiscountCode"];
        if ($page === "payment_sandbox") {
            $summaryDiscountCode = (string) ($_SESSION["payment_sandbox_checkout"]["discount_code"] ?? "");
            $state["checkoutDiscountCode"] = $summaryDiscountCode;
        }
        $checkoutTotals = CommerceRepository::calculateOrderTotals($state["cartItems"], $summaryDiscountCode);
        $state["checkoutAppliedDiscountCode"] = $checkoutTotals["discountCode"];
        $state["checkoutDiscountAmount"] = $checkoutTotals["discountAmount"];
        $state["checkoutOrderTotal"] = $checkoutTotals["total"];
        $state["checkoutVatableSales"] = $checkoutTotals["vatableSales"];
        $state["checkoutSalesBasis"] = $checkoutTotals["trainingWins"]
            ? $checkoutTotals["trainingSalesBasis"]
            : $checkoutTotals["vatableSales"];
        $state["checkoutVatAmount"] = $checkoutTotals["trainingWins"]
            ? $checkoutTotals["vatExemptAmount"]
            : $checkoutTotals["vatAmount"];

        $state["compareProducts"] = $this->commerce->compareProducts($_SESSION["compare"] ?? []);

        return $state;
    }

    /** Checks whether the session contains an authenticated account ID. */
    public function isLoggedIn(): bool
    {
        return isset($_SESSION["user_id"]);
    }

    /** Sends guests to sign-in before a protected action continues. */
    public function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            $this->redirect("login");
        }
    }

    /** Applies the store's currency format consistently in its templates. */
    public function formatMoney($amount): string
    {
        return "₱" . number_format((float) $amount, 2);
    }

    /** Creates one session token that forms can include to guard state-changing requests. */
    public function csrfToken(): string
    {
        if (!isset($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION["csrf_token"];
    }

    /** Returns the authenticated user's cart quantity for the navigation badge. */
    public function cartCount(): int
    {
        return $this->isLoggedIn() ? $this->commerce->cartCount($this->userId()) : 0;
    }

    /** Returns the authenticated user's account details for the navigation bar. */
    public function currentUser(): ?array
    {
        return $this->isLoggedIn() ? $this->users->find($this->userId()) : null;
    }

    /** Checks whether the active user belongs to the admin role group. */
    public function isAdmin(): bool
    {
        $user = $this->currentUser();
        return $user && in_array($user["role"], ["admin", "super_admin"], true);
    }

    /** Checks whether the active user is the super-admin, which grants account-management permissions. */
    public function isSuperAdmin(): bool
    {
        $user = $this->currentUser();
        return $user && $user["role"] === "super_admin";
    }

    /** Redirects non-admin users away from restricted admin-only actions. */
    public function requireAdmin(): void
    {
        if (!$this->isAdmin()) {
            $this->redirect("home");
        }
    }

    /** Restricts administrative account-management actions to the super-admin role only. */
    public function requireSuperAdmin(): void
    {
        if (!$this->isSuperAdmin()) {
            $this->redirect("home");
        }
    }

    /** Returns the current logged-in user ID from session state. */
    private function userId(): int
    {
        return (int) $_SESSION["user_id"];
    }

    /** Compares the submitted form token without leaking whether part of it matched. */
    private function isValidCsrfToken(string $token): bool
    {
        return $token !== ""
            && isset($_SESSION["csrf_token"])
            && hash_equals((string) $_SESSION["csrf_token"], $token);
    }

    /** Creates a new customer account and signs the user in immediately. */
    private function register(array $post): string
    {
        $name = trim((string) ($post["name"] ?? ""));
        $username = strtolower(trim((string) ($post["username"] ?? "")));
        $email = trim((string) ($post["email"] ?? ""));
        $password = (string) ($post["password"] ?? "");
        $confirm = (string) ($post["confirm"] ?? "");

        if ($name === "" || $username === "" || $email === "" || $password === "") {
            return "Please complete all fields.";
        }
        if (!preg_match("/^[a-z0-9][a-z0-9._-]{2,19}$/", $username)) {
            return "Username must be 3-20 characters and use only letters, numbers, dots, underscores, or hyphens.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Please enter a valid email address.";
        }
        if (strlen($password) < 6) {
            return "Password must contain at least 6 characters.";
        }
        if ($password !== $confirm) {
            return "Passwords do not match.";
        }

        try {
            $this->users->create($name, $username, $email, $password);
            $user = $this->users->findByUsernameOrEmail($username);
            session_regenerate_id(true);
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            $_SESSION["user_id"] = $user["id"];
            $this->redirect("confirmation&type=registered");
        } catch (PDOException $exception) {
            if (stripos($exception->getMessage(), "username") !== false) {
                return "This username is already taken.";
            }
            if (stripos($exception->getMessage(), "email") !== false) {
                return "This email address is already registered.";
            }

            return "Registration failed. Please try again.";
        }
    }

    /** Authenticates customers and admins, routing each role to its home page. */
    private function login(array $post): string
    {
        $identity = strtolower(trim((string) ($post["identity"] ?? "")));
        $user = $this->users->findByUsernameOrEmail($identity);
        if (!$user || !password_verify((string) ($post["password"] ?? ""), $user["password"])) {
            return "Invalid email address or password.";
        }
        if (!in_array($user["role"], ["customer", "admin", "super_admin"], true)) {
            return "Invalid email address or password.";
        }

        session_regenerate_id(true);
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        $_SESSION["user_id"] = $user["id"];
        if (in_array($user["role"], ["admin", "super_admin"], true)) {
            $this->redirect("admin");
        }
        $this->redirect("confirmation&type=login");
    }

    /** Updates quantities or removes items from the customer cart after validation. */
    private function updateCart(array $post): void
    {
        if (isset($post["update_cart"])) {
            foreach (($post["quantity"] ?? []) as $cartId => $quantity) {
                $this->commerce->updateCartItem((int) $cartId, $this->userId(), (int) $quantity);
            }
            $this->redirect("cart");
        }
        if (isset($post["remove_item"])) {
            $this->commerce->removeCartItem((int) $post["remove_item"], $this->userId());
            $this->redirect("cart");
        }
    }

    /** Validates checkout and routes every non-COD payment through the local sandbox. */
    private function checkout(array $post): string
    {
        $customerName = trim((string) ($post["customer_name"] ?? ""));
        $contactNumber = trim((string) ($post["contact_number"] ?? ""));
        $address = trim((string) ($post["address"] ?? ""));
        $payment = (string) ($post["payment"] ?? "");
        $delivery = (string) ($post["delivery"] ?? "");
        $discountCode = strtoupper(trim((string) ($post["discount_code"] ?? "")));

        if ($customerName === "") {
            return "Please enter the customer's delivery name.";
        }
        if (!preg_match("/^[0-9+().\\s-]{7,20}$/", $contactNumber)
            || strlen(preg_replace("/\\D/", "", $contactNumber)) < 7
            || strlen(preg_replace("/\\D/", "", $contactNumber)) > 15) {
            return "Please enter a valid contact number with 7 to 15 digits.";
        }
        if ($address === "") {
            return "Please enter your delivery address.";
        }
        if (!in_array($payment, ["Cash on Delivery", "GCash", "Bank Transfer", "Credit Card"], true)) {
            return "Please select a payment method.";
        }
        if (!in_array($delivery, ["Standard Delivery", "Express Delivery"], true)) {
            return "Please select a delivery method.";
        }
        if ($discountCode !== "" && !in_array($discountCode, ["SENIOR_CITIZEN", "PWD"], true)) {
            return "Please choose a valid Senior Citizen/PWD calculation or leave the selection blank.";
        }

        if ($payment !== "Cash on Delivery") {
            $sandboxCheckout = [
                "user_id" => $this->userId(),
                "customer_name" => $customerName,
                "contact_number" => $contactNumber,
                "address" => $address,
                "payment" => $payment,
                "delivery" => $delivery,
                "discount_code" => $discountCode,
            ];
            if (in_array($payment, ["GCash", "Bank Transfer", "Credit Card"], true)) {
                $sandboxCheckout["payment_reference"] = "XPECS-" . date("Ymd") . "-" . strtoupper(bin2hex(random_bytes(4)));
            }
            $_SESSION["payment_sandbox_checkout"] = $sandboxCheckout;
            $this->redirect("payment_sandbox");
        }

        try {
            $this->commerce->checkout(
                $this->userId(),
                $customerName,
                $contactNumber,
                $payment,
                $delivery,
                $address,
                "Pending",
                null,
                $discountCode
            );
            $this->redirect("confirmation&type=order");
        } catch (Throwable $exception) {
            return $exception->getMessage();
        }
    }

    /** Validates sandbox-only card fields and records the order without storing payment credentials. */
    private function approvePaymentSandbox(array $post): string
    {
        $details = $_SESSION["payment_sandbox_checkout"] ?? $_SESSION["gcash_sandbox_checkout"] ?? null;
        if (!$details || (int) ($details["user_id"] ?? 0) !== $this->userId()) {
            unset($_SESSION["payment_sandbox_checkout"], $_SESSION["gcash_sandbox_checkout"]);
            $this->redirect("checkout");
        }
        if (!in_array($details["payment"] ?? "", ["GCash", "Bank Transfer", "Credit Card"], true)) {
            unset($_SESSION["payment_sandbox_checkout"], $_SESSION["gcash_sandbox_checkout"]);
            $this->redirect("checkout");
        }

        if ($details["payment"] === "Credit Card") {
            $cardName = trim((string) ($post["card_name"] ?? ""));
            $cardNumber = preg_replace("/\\s+/", "", (string) ($post["card_number"] ?? ""));
            $cardExpiry = trim((string) ($post["card_expiry"] ?? ""));
            $cardCvv = trim((string) ($post["card_cvv"] ?? ""));

            if ($cardName === "" || strlen($cardName) > 100) {
                return "Enter the name printed on the card (up to 100 characters).";
            }
            if (!preg_match("/^[0-9]{12,19}$/", $cardNumber)) {
                return "Enter a valid sandbox card number containing 12 to 19 digits.";
            }
            if (!preg_match("/^(0[1-9]|1[0-2])\\/([0-9]{2})$/", $cardExpiry, $expiryParts)) {
                return "Enter the card expiration date as MM/YY.";
            }
            $expiryMonth = (int) $expiryParts[1];
            $expiryYear = 2000 + (int) $expiryParts[2];
            $currentYear = (int) date("Y");
            $currentMonth = (int) date("n");
            if ($expiryYear < $currentYear || ($expiryYear === $currentYear && $expiryMonth < $currentMonth)) {
                return "The sandbox card has expired. Enter a future expiration date.";
            }
            if (!preg_match("/^[0-9]{3,4}$/", $cardCvv)) {
                return "Enter a valid 3- or 4-digit sandbox security code.";
            }
        }

        try {
            $paymentReference = (string) ($details["payment_reference"] ?? "");
            if ($paymentReference === "") {
                throw new RuntimeException("A payment reference could not be created. Please return to checkout and try again.");
            }
            $this->commerce->checkout(
                $this->userId(),
                (string) $details["customer_name"],
                (string) $details["contact_number"],
                (string) $details["payment"],
                (string) $details["delivery"],
                (string) $details["address"],
                "Paid",
                $paymentReference,
                (string) ($details["discount_code"] ?? "")
            );
            unset($_SESSION["payment_sandbox_checkout"], $_SESSION["gcash_sandbox_checkout"]);
            $this->redirect("confirmation&type=order&paymentStatus=Paid");
        } catch (Throwable $exception) {
            return $exception->getMessage();
        }
    }

    /** Processes authorized order-management and administrator-account actions. */
    private function adminAction(array $post): array
    {
        $action = (string) ($post["admin_action"] ?? "");
        try {
            if ($action === "update_order") {
                $paymentStatus = (string) ($post["payment_status"] ?? "");
                $deliveryStatus = (string) ($post["delivery_status"] ?? "");
                if (!in_array($paymentStatus, ["Pending", "Paid", "Failed"], true)) {
                    return ["error" => "Please select a valid payment status.", "message" => ""];
                }
                if (!in_array($deliveryStatus, ["Pending", "Processing", "Shipped", "Delivered", "Cancelled"], true)) {
                    return ["error" => "Please select a valid delivery status.", "message" => ""];
                }
                $this->commerce->updateOrderStatus(
                    (int) ($post["order_id"] ?? 0),
                    $paymentStatus,
                    $deliveryStatus,
                    trim((string) ($post["remarks"] ?? ""))
                );
                return ["error" => "", "message" => "Order status updated."];
            }
            if ($action === "update_return_request") {
                $returnRequestId = (int) ($post["return_request_id"] ?? 0);
                if ($returnRequestId < 1) {
                    return ["error" => "Select a valid return request.", "message" => ""];
                }
                $this->commerce->updateReturnRequest($returnRequestId, $post);
                return ["error" => "", "message" => "Return request #{$returnRequestId} updated."];
            }
            if ($action === "reply_feedback") {
                $feedbackId = (int) ($post["feedback_id"] ?? 0);
                $feedbackType = (string) ($post["feedback_type"] ?? "");
                $reply = trim((string) ($post["admin_reply"] ?? ""));
                $this->commerce->replyToFeedback($feedbackType, $feedbackId, $reply);
                return ["error" => "", "message" => "Your reply has been saved and is visible to the customer."];
            }
            if ($action === "archive_order") {
                $orderId = (int) ($post["order_id"] ?? 0);
                if ($orderId < 1) {
                    return ["error" => "Select a valid order to archive.", "message" => ""];
                }
                return $this->commerce->archiveOrder($orderId)
                    ? ["error" => "", "message" => "Order #{$orderId} was archived."]
                    : ["error" => "That order no longer exists or is already archived.", "message" => ""];
            }
            if ($action === "restore_order") {
                $orderId = (int) ($post["order_id"] ?? 0);
                if ($orderId < 1) {
                    return ["error" => "Select a valid archived order to restore.", "message" => ""];
                }
                return $this->commerce->restoreOrder($orderId)
                    ? ["error" => "", "message" => "Order #{$orderId} was restored."]
                    : ["error" => "That archived order could not be restored.", "message" => ""];
            }
            if ($action === "create_admin") {
                $this->requireSuperAdmin();
                $name = trim((string) ($post["name"] ?? ""));
                $username = strtolower(trim((string) ($post["username"] ?? "")));
                $email = trim((string) ($post["email"] ?? ""));
                $password = (string) ($post["password"] ?? "");
                if ($name === "" || $username === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
                    return ["error" => "Enter a name, valid email, username, and a password of at least 12 characters.", "message" => ""];
                }
                if (!preg_match("/^[a-z0-9][a-z0-9._-]{2,19}$/", $username)) {
                    return ["error" => "Username must be 3-20 characters and use only letters, numbers, dots, underscores, or hyphens.", "message" => ""];
                }
                $this->users->createAdmin($name, $username, $email, $password);
                return ["error" => "", "message" => "Admin account created."];
            }
            if ($action === "remove_admin") {
                $this->requireSuperAdmin();
                $this->users->removeAdmin((int) ($post["admin_id"] ?? 0));
                return ["error" => "", "message" => "Admin account removed."];
            }
        } catch (PDOException $exception) {
            if (in_array($action, ["update_order", "update_return_request", "archive_order", "restore_order"], true)) {
                return ["error" => "The order could not be updated. Please try again.", "message" => ""];
            }
            $error = stripos($exception->getMessage(), "username") !== false
                ? "That username is already in use."
                : "That email address is already in use.";
            return ["error" => $error, "message" => ""];
        } catch (RuntimeException $exception) {
            return ["error" => $exception->getMessage(), "message" => ""];
        }
        return ["error" => "No admin action was selected.", "message" => ""];
    }

    /** Adds a product to the comparison session while keeping the set capped at three items. */
    private function addComparison(int $id): void
    {
        if (!isset($_SESSION["compare"])) {
            $_SESSION["compare"] = [];
        }
        if (!in_array($id, $_SESSION["compare"], true)) {
            if (count($_SESSION["compare"]) >= 3) {
                array_shift($_SESSION["compare"]);
            }
            $_SESSION["compare"][] = $id;
        }
    }

    /** Clears the active session and redirects the user back to the storefront sign-in page. */
    private function logout(): void
    {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $parameters = session_get_cookie_params();
            setcookie(session_name(), "", time() - 42000, $parameters["path"], $parameters["domain"], $parameters["secure"], $parameters["httponly"]);
        }
        session_destroy();
        $this->redirect("confirmation&type=logout");
    }

    /** Redirects the request to the target page while preserving query-string parameters when needed. */
    private function redirect(string $page): void
    {
        header("Location: ?" . (strpos($page, "&") !== false ? "page={$page}" : "page=" . urlencode($page)));
        exit;
    }

    private function cartReturnTarget(array $source): string
    {
        // Only allow known storefront pages as return targets; never redirect to a submitted URL.
        $page = (string) ($source["return_page"] ?? "");
        if (!in_array($page, ["home", "products", "product"], true)) {
            return "products";
        }

        $parameters = [];
        if ($page === "product") {
            $productId = filter_var($source["return_product_id"] ?? null, FILTER_VALIDATE_INT);
            if (!$productId || $productId < 1) {
                return "products";
            }
            $parameters["id"] = $productId;
        } elseif ($page === "products") {
            foreach (["search", "brand"] as $key) {
                $value = trim((string) ($source["return_" . $key] ?? ""));
                if ($value !== "") {
                    $parameters[$key] = $value;
                }
            }
        }

        return $page . ($parameters ? "&" . http_build_query($parameters) : "");
    }
}
