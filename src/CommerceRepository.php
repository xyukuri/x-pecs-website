<?php

/**
 * Encapsulates cart, order, and comparison persistence operations.
 */
final class CommerceRepository
{
    private PDO $database;
    private ProductRepository $products;

    public function __construct(PDO $database, ProductRepository $products)
    {
        $this->database = $database;
        $this->products = $products;
    }

    /** Loads the signed-in customer's cart with the matching product details. */
    public function cartItems(int $userId): array
    {
        $statement = $this->database->prepare(
            "SELECT cart.id AS cart_id, cart.quantity, products.*
             FROM cart JOIN products ON products.id = cart.product_id
             WHERE cart.user_id = ? ORDER BY cart.id DESC"
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    /** Returns the number of individual items used by the cart badges. */
    public function cartCount(int $userId): int
    {
        $statement = $this->database->prepare(
            "SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?"
        );
        $statement->execute([$userId]);

        return (int) $statement->fetchColumn();
    }

    /** Adds an item only when it is in stock, using the active driver's upsert syntax. */
    public function addToCart(int $userId, int $productId, int $quantity): bool
    {
        $product = $this->products->find($productId);
        if (!$product || (int) $product["stock"] <= 0) {
            return false;
        }

        $quantity = min(max(1, $quantity), (int) $product["stock"]);
        if ($this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite") {
            $statement = $this->database->prepare(
                "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)
                 ON CONFLICT(user_id, product_id) DO UPDATE SET quantity = quantity + excluded.quantity"
            );
            $statement->execute([$userId, $productId, $quantity]);
            return true;
        }

        $statement = $this->database->prepare(
            "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + ?"
        );
        $statement->execute([$userId, $productId, $quantity, $quantity]);
        return true;
    }

    /** Keeps a cart quantity within the current stock for that customer's row. */
    public function updateCartItem(int $cartId, int $userId, int $quantity): void
    {
        $stock = $this->products->stockForCartItem($cartId, $userId);
        if ($stock === false) {
            return;
        }

        $statement = $this->database->prepare(
            "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?"
        );
        $statement->execute([min(max(1, $quantity), (int) $stock), $cartId, $userId]);
    }

    /** Deletes a cart row only when it belongs to the requesting customer. */
    public function removeCartItem(int $cartId, int $userId): void
    {
        $statement = $this->database->prepare(
            "DELETE FROM cart WHERE id = ? AND user_id = ?"
        );
        $statement->execute([$cartId, $userId]);
    }

    /** Lists orders belonging to one customer, newest first. */
    public function orders(int $userId): array
    {
        $statement = $this->database->prepare(
            "SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC"
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    /** Lists active or archived orders for the admin screens. */
    public function allOrders(bool $archived = false): array
    {
        $archiveFilter = $archived ? "IS NOT NULL" : "IS NULL";
        return $this->database->query(
            "SELECT orders.*, users.name AS account_name, users.username
             FROM orders JOIN users ON users.id = orders.user_id
             WHERE orders.archived_at {$archiveFilter}
             ORDER BY orders.id DESC"
        )->fetchAll();
    }

    /** Finds an order for admin-side updates. */
    public function findOrder(int $orderId): ?array
    {
        $statement = $this->database->prepare("SELECT * FROM orders WHERE id = ?");
        $statement->execute([$orderId]);
        $order = $statement->fetch();
        return $order ?: null;
    }

    /** Saves payment and delivery progress and keeps the overall status in sync. */
    public function updateOrderStatus(int $orderId, string $paymentStatus, string $deliveryStatus, string $remarks): void
    {
        $statement = $this->database->prepare(
            "UPDATE orders SET payment_status = ?, delivery_status = ?, remarks = ?, status = ?,
             customer_confirmed_at = CASE WHEN ? = 'Delivered' THEN customer_confirmed_at ELSE NULL END
             WHERE id = ?"
        );
        $status = $deliveryStatus === "Delivered" ? "Completed" : $deliveryStatus;
        $statement->execute([$paymentStatus, $deliveryStatus, $remarks, $status, $deliveryStatus, $orderId]);
    }

    /** Hides an order from the active list without deleting its history. */
    public function archiveOrder(int $orderId): bool
    {
        $statement = $this->database->prepare(
            "UPDATE orders SET archived_at = CURRENT_TIMESTAMP
             WHERE id = ? AND archived_at IS NULL"
        );
        $statement->execute([$orderId]);

        return $statement->rowCount() === 1;
    }

    /** Returns an archived order to the active list. */
    public function restoreOrder(int $orderId): bool
    {
        $statement = $this->database->prepare(
            "UPDATE orders SET archived_at = NULL
             WHERE id = ? AND archived_at IS NOT NULL"
        );
        $statement->execute([$orderId]);

        return $statement->rowCount() === 1;
    }

    /** Cancels an eligible unpaid order and restores its stock in one transaction. */
    public function cancelCustomerOrder(int $orderId, int $userId): bool
    {
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                "SELECT payment_status, delivery_status
                 FROM orders WHERE id = ? AND user_id = ?"
            );
            $statement->execute([$orderId, $userId]);
            $order = $statement->fetch();

            if (!$order
                || $order["payment_status"] === "Paid"
                || !in_array($order["delivery_status"], ["Pending", "Processing"], true)) {
                $this->database->rollBack();
                return false;
            }

            $items = $this->database->prepare(
                "SELECT product_id, quantity FROM order_items WHERE order_id = ?"
            );
            $items->execute([$orderId]);
            $orderItems = $items->fetchAll();

            $update = $this->database->prepare(
                "UPDATE orders SET delivery_status = 'Cancelled', status = 'Cancelled'
                 WHERE id = ? AND user_id = ? AND payment_status != 'Paid'
                 AND delivery_status IN ('Pending', 'Processing')"
            );
            $update->execute([$orderId, $userId]);
            if ($update->rowCount() !== 1) {
                $this->database->rollBack();
                return false;
            }

            $restoreStock = $this->database->prepare(
                "UPDATE products SET stock = stock + ? WHERE id = ?"
            );
            foreach ($orderItems as $item) {
                $restoreStock->execute([(int) $item["quantity"], (int) $item["product_id"]]);
            }

            $this->database->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    /** Loads the products recorded when an order was placed. */
    public function orderItems(int $orderId): array
    {
        $statement = $this->database->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $statement->execute([$orderId]);

        return $statement->fetchAll();
    }

    /** Enforces the delivery-confirmation and 30-day return window. */
    public function canRequestReturn(array $order): bool
    {
        if (($order["delivery_status"] ?? "") !== "Delivered" || empty($order["customer_confirmed_at"])) {
            return false;
        }

        try {
            $confirmedAt = new DateTimeImmutable(
                (string) $order["customer_confirmed_at"],
                new DateTimeZone("UTC")
            );
        } catch (Exception $exception) {
            return false;
        }

        $now = new DateTimeImmutable("now", new DateTimeZone("UTC"));
        return $confirmedAt <= $now && $confirmedAt >= $now->modify("-30 days");
    }

    /** Validates and saves a return request together with its selected items. */
    public function createReturnRequest(int $orderId, int $userId, array $request): void
    {
        $orderStatement = $this->database->prepare(
            "SELECT * FROM orders WHERE id = ? AND user_id = ?"
        );
        $orderStatement->execute([$orderId, $userId]);
        $order = $orderStatement->fetch();
        if (!$order || !$this->canRequestReturn($order)) {
            throw new RuntimeException("Return requests are available within 30 days after confirming receipt of a delivered order.");
        }
        if ($this->returnRequestForOrder($orderId, $userId)) {
            throw new RuntimeException("A return request has already been submitted for this order.");
        }

        $allowedReasons = ["Broken", "Missing parts", "Wrong item", "Not as described", "Other"];
        if (!is_scalar($request["return_reason"] ?? null) || !is_scalar($request["return_details"] ?? null)) {
            throw new RuntimeException("Enter a valid reason and description for the return.");
        }
        $reason = trim((string) ($request["return_reason"] ?? ""));
        $details = trim((string) ($request["return_details"] ?? ""));
        if (!in_array($reason, $allowedReasons, true)) {
            throw new RuntimeException("Choose a valid reason for the return.");
        }
        if (strlen($details) < 10 || strlen($details) > 2000) {
            throw new RuntimeException("Please describe the issue in 10 to 2,000 characters.");
        }

        $selectedItems = $request["return_items"] ?? [];
        if (!is_array($selectedItems)) {
            throw new RuntimeException("Select at least one product to return.");
        }
        $availableItems = [];
        foreach ($this->orderItems($orderId) as $item) {
            $availableItems[(int) $item["id"]] = $item;
        }

        $validatedItems = [];
        foreach ($selectedItems as $itemId => $quantityValue) {
            $itemId = filter_var($itemId, FILTER_VALIDATE_INT);
            if (!is_scalar($quantityValue)) {
                throw new RuntimeException("One or more selected product quantities are invalid.");
            }
            $quantityValue = trim((string) $quantityValue);
            if ($quantityValue === "" || $quantityValue === "0") {
                continue;
            }
            if (!$itemId || !isset($availableItems[$itemId]) || !ctype_digit($quantityValue)) {
                throw new RuntimeException("One or more selected products are invalid.");
            }
            $quantity = (int) $quantityValue;
            if ($quantity < 1 || $quantity > (int) $availableItems[$itemId]["quantity"]) {
                throw new RuntimeException("Return quantities must be within the quantity purchased.");
            }
            $validatedItems[] = [
                $itemId,
                (string) $availableItems[$itemId]["product_name"],
                $quantity,
            ];
        }
        if (!$validatedItems) {
            throw new RuntimeException("Select at least one product to return.");
        }

        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                "INSERT INTO return_requests (order_id, user_id, reason, reason_details)
                 VALUES (?, ?, ?, ?)"
            );
            $statement->execute([$orderId, $userId, $reason, $details]);
            $returnRequestId = (int) $this->database->lastInsertId();
            $itemStatement = $this->database->prepare(
                "INSERT INTO return_request_items
                 (return_request_id, order_item_id, product_name, quantity)
                 VALUES (?, ?, ?, ?)"
            );
            foreach ($validatedItems as [$itemId, $productName, $quantity]) {
                $itemStatement->execute([$returnRequestId, $itemId, $productName, $quantity]);
            }
            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            if ($exception instanceof PDOException && (string) $exception->getCode() === "23000") {
                throw new RuntimeException("A return request has already been submitted for this order.", 0, $exception);
            }
            throw $exception;
        }
    }

    /** Loads one customer's return request and its item-level quantities. */
    public function returnRequestForOrder(int $orderId, int $userId): ?array
    {
        $statement = $this->database->prepare(
            "SELECT * FROM return_requests WHERE order_id = ? AND user_id = ?"
        );
        $statement->execute([$orderId, $userId]);
        $returnRequest = $statement->fetch();
        if (!$returnRequest) {
            return null;
        }

        $items = $this->database->prepare(
            "SELECT return_request_items.*, order_items.price AS unit_price
             FROM return_request_items
             JOIN order_items ON order_items.id = return_request_items.order_item_id
             WHERE return_request_id = ? ORDER BY return_request_items.id"
        );
        $items->execute([(int) $returnRequest["id"]]);
        $returnRequest["items"] = $items->fetchAll();
        return $returnRequest;
    }

    /** Loads all return requests for admins, including their requested products. */
    public function allReturnRequests(): array
    {
        $requests = $this->database->query(
            "SELECT return_requests.*, orders.customer_name, orders.contact_number,
                    orders.address, orders.payment_method, orders.total AS order_total,
                    users.username
             FROM return_requests
             JOIN orders ON orders.id = return_requests.order_id
             JOIN users ON users.id = return_requests.user_id
             ORDER BY CASE return_requests.status
                        WHEN 'Submitted' THEN 0
                        WHEN 'Approved' THEN 1
                        WHEN 'Picked Up' THEN 2
                        ELSE 3
                      END,
                      return_requests.created_at DESC"
        )->fetchAll();
        $items = $this->database->prepare(
            "SELECT return_request_items.*, order_items.price AS unit_price
             FROM return_request_items
             JOIN order_items ON order_items.id = return_request_items.order_item_id
             WHERE return_request_id = ? ORDER BY return_request_items.id"
        );
        foreach ($requests as &$request) {
            $items->execute([(int) $request["id"]]);
            $request["items"] = $items->fetchAll();
        }
        unset($request);

        return $requests;
    }

    /** Applies only valid next steps in the return-review workflow. */
    public function updateReturnRequest(int $returnRequestId, array $input): void
    {
        foreach (["return_status", "admin_note", "pickup_at", "pickup_instructions", "refund_method", "refund_amount"] as $field) {
            if (isset($input[$field]) && !is_scalar($input[$field])) {
                throw new RuntimeException("One or more return update fields are invalid.");
            }
        }
        $statement = $this->database->prepare("SELECT * FROM return_requests WHERE id = ?");
        $statement->execute([$returnRequestId]);
        $request = $statement->fetch();
        if (!$request) {
            throw new RuntimeException("That return request could not be found.");
        }

        $status = trim((string) ($input["return_status"] ?? ""));
        $adminNote = trim((string) ($input["admin_note"] ?? ""));
        if (strlen($adminNote) > 2000) {
            throw new RuntimeException("Admin notes must be 2,000 characters or fewer.");
        }

        if ($status === "Rejected") {
            if ($request["status"] !== "Submitted" || $adminNote === "") {
                throw new RuntimeException("Only a new request can be rejected, and a reason must be provided.");
            }
            $update = $this->database->prepare(
                "UPDATE return_requests SET status = 'Rejected', admin_note = ?,
                 updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'Submitted'"
            );
            $update->execute([$adminNote, $returnRequestId]);
            return;
        }

        if ($status === "Approved") {
            if (!in_array($request["status"], ["Submitted", "Approved"], true)) {
                throw new RuntimeException("This request can no longer be approved or rescheduled.");
            }
            $pickupValue = trim((string) ($input["pickup_at"] ?? ""));
            $philippineTimezone = new DateTimeZone("Asia/Manila");
            $pickupDate = DateTimeImmutable::createFromFormat(
                "Y-m-d\\TH:i",
                $pickupValue,
                $philippineTimezone
            );
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (!$pickupDate || ($dateErrors !== false && ($dateErrors["warning_count"] > 0 || $dateErrors["error_count"] > 0))
                || $pickupDate <= new DateTimeImmutable("now", $philippineTimezone)) {
                throw new RuntimeException("Choose a valid pickup date and time in the future.");
            }

            $pickupInstructions = trim((string) ($input["pickup_instructions"] ?? ""));
            $refundMethod = trim((string) ($input["refund_method"] ?? ""));
            $refundAmountValue = trim((string) ($input["refund_amount"] ?? ""));
            $refundMethods = ["Original payment method", "Bank transfer", "Cash"];
            if (strlen($pickupInstructions) < 5 || strlen($pickupInstructions) > 1000) {
                throw new RuntimeException("Pickup instructions must be 5 to 1,000 characters.");
            }
            if (!in_array($refundMethod, $refundMethods, true)
                || !preg_match("/^\\d{1,8}(\\.\\d{1,2})?$/", $refundAmountValue)) {
                throw new RuntimeException("Enter a valid refund amount and refund method.");
            }
            $refundAmount = (float) $refundAmountValue;
            $orderStatement = $this->database->prepare("SELECT total FROM orders WHERE id = ?");
            $orderStatement->execute([(int) $request["order_id"]]);
            $orderTotal = (float) $orderStatement->fetchColumn();
            $returnItems = $this->database->prepare(
                "SELECT order_items.price, return_request_items.quantity
                 FROM return_request_items
                 JOIN order_items ON order_items.id = return_request_items.order_item_id
                 WHERE return_request_items.return_request_id = ?"
            );
            $returnItems->execute([$returnRequestId]);
            $returnValue = 0.0;
            foreach ($returnItems->fetchAll() as $returnItem) {
                $returnValue += (float) $returnItem["price"] * (int) $returnItem["quantity"];
            }
            $maxRefund = min($orderTotal, $returnValue);
            if ($refundAmount <= 0 || $refundAmount > $maxRefund) {
                throw new RuntimeException("The refund amount must be greater than zero and no more than the selected items' value.");
            }
            $update = $this->database->prepare(
                "UPDATE return_requests
                 SET status = 'Approved', pickup_at = ?, pickup_instructions = ?,
                     refund_amount = ?, refund_method = ?, admin_note = ?,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND status IN ('Submitted', 'Approved')"
            );
            $update->execute([
                $pickupDate->setTimezone(new DateTimeZone("UTC"))->format("Y-m-d H:i:s"),
                $pickupInstructions,
                number_format($refundAmount, 2, ".", ""),
                $refundMethod,
                $adminNote,
                $returnRequestId,
            ]);
            return;
        }

        if ($status === "Picked Up" && $request["status"] === "Approved") {
            $update = $this->database->prepare(
                "UPDATE return_requests SET status = 'Picked Up', admin_note = ?,
                 updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'Approved'"
            );
            $update->execute([$adminNote, $returnRequestId]);
            return;
        }
        if ($status === "Refunded" && $request["status"] === "Picked Up") {
            $update = $this->database->prepare(
                "UPDATE return_requests SET status = 'Refunded', admin_note = ?,
                 refunded_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND status = 'Picked Up'"
            );
            $update->execute([$adminNote, $returnRequestId]);
            return;
        }

        throw new RuntimeException("Choose a valid next step for this return request.");
    }

    /** Records when a customer confirms that a delivered order arrived. */
    public function confirmOrderReceived(int $orderId, int $userId): bool
    {
        $statement = $this->database->prepare(
            "UPDATE orders SET customer_confirmed_at = CURRENT_TIMESTAMP
             WHERE id = ? AND user_id = ? AND delivery_status = 'Delivered'
             AND customer_confirmed_at IS NULL"
        );
        $statement->execute([$orderId, $userId]);

        return $statement->rowCount() === 1;
    }

    /** Validates and saves service feedback and product reviews together. */
    public function saveOrderFeedback(int $orderId, int $userId, array $feedback): void
    {
        $orderStatement = $this->database->prepare(
            "SELECT delivery_status, customer_confirmed_at
             FROM orders WHERE id = ? AND user_id = ?"
        );
        $orderStatement->execute([$orderId, $userId]);
        $order = $orderStatement->fetch();
        if (!$order || $order["delivery_status"] !== "Delivered" || !$order["customer_confirmed_at"]) {
            throw new RuntimeException("Confirm that you received the delivered order before leaving feedback.");
        }

        $serviceRatingValue = trim((string) ($feedback["service_rating"] ?? ""));
        $serviceComment = trim((string) ($feedback["service_comment"] ?? ""));
        if ($serviceComment !== "" && $serviceRatingValue === "") {
            throw new RuntimeException("Choose a service rating before adding a service comment.");
        }
        if ($serviceRatingValue !== "" && (!ctype_digit($serviceRatingValue)
            || (int) $serviceRatingValue < 1 || (int) $serviceRatingValue > 5)) {
            throw new RuntimeException("Service ratings must be from 1 to 5 stars.");
        }
        if (strlen($serviceComment) > 2000) {
            throw new RuntimeException("Service feedback must be 2,000 characters or fewer.");
        }

        $items = $this->orderItems($orderId);
        $productFeedback = $feedback["products"] ?? [];
        if (!is_array($productFeedback)) {
            throw new RuntimeException("The product feedback could not be read.");
        }

        $validatedReviews = [];
        foreach ($items as $item) {
            $itemId = (int) $item["id"];
            $itemFeedback = $productFeedback[$itemId] ?? [];
            if (!is_array($itemFeedback)) {
                continue;
            }
            $ratingValue = trim((string) ($itemFeedback["rating"] ?? ""));
            $comment = trim((string) ($itemFeedback["comment"] ?? ""));
            if ($ratingValue === "" && $comment === "") {
                continue;
            }
            if ($ratingValue === "" || !ctype_digit($ratingValue)
                || (int) $ratingValue < 1 || (int) $ratingValue > 5) {
                throw new RuntimeException("Choose a 1 to 5 star rating for each product with a review.");
            }
            if (strlen($comment) > 2000) {
                throw new RuntimeException("Product feedback must be 2,000 characters or fewer.");
            }
            $validatedReviews[] = [
                $itemId,
                (int) $item["product_id"],
                (string) $item["product_name"],
                (int) $ratingValue,
                $comment,
            ];
        }

        if ($serviceRatingValue === "" && !$validatedReviews) {
            throw new RuntimeException("Add a service rating or at least one product review before submitting.");
        }

        $this->database->beginTransaction();
        try {
            if ($serviceRatingValue !== "") {
                $statement = $this->database->prepare(
                    "INSERT INTO service_feedback (order_id, user_id, rating, comment)
                     VALUES (?, ?, ?, ?)"
                );
                $statement->execute([$orderId, $userId, (int) $serviceRatingValue, $serviceComment]);
            }
            $statement = $this->database->prepare(
                "INSERT INTO product_reviews
                 (order_item_id, order_id, user_id, product_id, product_name, rating, comment)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            foreach ($validatedReviews as [$itemId, $productId, $productName, $rating, $comment]) {
                $statement->execute([$itemId, $orderId, $userId, $productId, $productName, $rating, $comment]);
            }
            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            if ($exception instanceof PDOException && (string) $exception->getCode() === "23000") {
                throw new RuntimeException("Feedback for this order has already been submitted.", 0, $exception);
            }
            throw $exception;
        }
    }

    /** Loads the feedback a customer has already left for one order. */
    public function feedbackForOrder(int $orderId, int $userId): array
    {
        $service = $this->database->prepare(
            "SELECT * FROM service_feedback WHERE order_id = ? AND user_id = ?"
        );
        $service->execute([$orderId, $userId]);
        $product = $this->database->prepare(
            "SELECT * FROM product_reviews WHERE order_id = ? AND user_id = ?"
        );
        $product->execute([$orderId, $userId]);

        return [
            "service" => $service->fetch() ?: null,
            "products" => $product->fetchAll(),
        ];
    }

    /** Combines service and product reviews for the admin feedback screen. */
    public function allFeedback(): array
    {
        $service = $this->database->query(
            "SELECT service_feedback.id AS feedback_id, service_feedback.rating,
                    service_feedback.comment, service_feedback.admin_reply,
                    service_feedback.admin_replied_at, service_feedback.created_at,
                    service_feedback.order_id, orders.customer_name, orders.contact_number,
                    orders.address, orders.payment_method, orders.payment_status,
                    orders.delivery_status, orders.total AS order_total,
                    orders.payment_reference, orders.archived_at,
                    orders.created_at AS order_created_at,
                    users.username, 'Service' AS feedback_type, 'Store service' AS subject
             FROM service_feedback
             JOIN orders ON orders.id = service_feedback.order_id
             JOIN users ON users.id = service_feedback.user_id"
        )->fetchAll();
        $products = $this->database->query(
            "SELECT product_reviews.id AS feedback_id, product_reviews.rating,
                    product_reviews.comment, product_reviews.admin_reply,
                    product_reviews.admin_replied_at, product_reviews.created_at,
                    product_reviews.order_id, orders.customer_name, orders.contact_number,
                    orders.address, orders.payment_method, orders.payment_status,
                    orders.delivery_status, orders.total AS order_total,
                    orders.payment_reference, orders.archived_at,
                    orders.created_at AS order_created_at,
                    users.username, 'Product' AS feedback_type,
                    product_reviews.product_name AS subject
             FROM product_reviews
             JOIN orders ON orders.id = product_reviews.order_id
             JOIN users ON users.id = product_reviews.user_id"
        )->fetchAll();

        $feedback = array_merge($service, $products);
        $orderItemsByOrder = [];
        foreach ($feedback as &$entry) {
            $orderId = (int) $entry["order_id"];
            if (!isset($orderItemsByOrder[$orderId])) {
                $orderItemsByOrder[$orderId] = $this->orderItems($orderId);
            }
            $entry["order_items"] = $orderItemsByOrder[$orderId];
        }
        unset($entry);
        usort($feedback, static function (array $left, array $right): int {
            return strcmp((string) $right["created_at"], (string) $left["created_at"]);
        });

        return $feedback;
    }

    /** Saves an admin reply to either a service review or a product review. */
    public function replyToFeedback(string $feedbackType, int $feedbackId, string $reply): void
    {
        $reply = trim($reply);
        if ($feedbackId < 1 || !in_array($feedbackType, ["Service", "Product"], true)) {
            throw new RuntimeException("Select a valid customer feedback entry.");
        }
        if ($reply === "" || strlen($reply) > 2000) {
            throw new RuntimeException("Your reply must be between 1 and 2,000 characters.");
        }

        $table = $feedbackType === "Service" ? "service_feedback" : "product_reviews";
        $exists = $this->database->prepare("SELECT 1 FROM {$table} WHERE id = ?");
        $exists->execute([$feedbackId]);
        if (!$exists->fetchColumn()) {
            throw new RuntimeException("That feedback could not be found.");
        }
        $statement = $this->database->prepare(
            "UPDATE {$table} SET admin_reply = ?, admin_replied_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        $statement->execute([$reply, $feedbackId]);
    }

    /** Chooses the better of the store sale and the eligible 20% discount calculation. */
    public static function calculateOrderTotals(array $items, string $discountCode): array
    {
        $discountCode = strtoupper(trim($discountCode));
        if ($discountCode !== "" && !in_array($discountCode, ["SENIOR_CITIZEN", "PWD"], true)) {
            throw new RuntimeException("That Senior Citizen/PWD calculation is not valid.");
        }

        $regularSubtotal = 0.0;
        $saleSubtotal = 0.0;
        foreach ($items as $item) {
            $quantity = (int) $item["quantity"];
            $regularPrice = (float) ($item["regular_price"] ?? $item["price"]);
            $salePrice = (float) $item["price"];
            $regularSubtotal += $regularPrice * $quantity;
            $saleSubtotal += $salePrice * $quantity;
        }
        $regularSubtotal = round($regularSubtotal, 2);
        $saleSubtotal = round($saleSubtotal, 2);

        $trainingTotal = null;
        $trainingSalesBasis = 0.0;
        if ($discountCode !== "") {
            // The training discount is based on the regular VAT-exclusive price.
            $trainingSalesBasis = round($regularSubtotal / 1.12, 2);
            $trainingTotal = round($trainingSalesBasis * 0.8, 2);
        }
        // Never stack discounts: apply whichever result gives the customer the lower total.
        $trainingWins = $trainingTotal !== null && $trainingTotal < $saleSubtotal;
        $total = $trainingWins ? $trainingTotal : $saleSubtotal;
        $discountAmount = $trainingWins
            ? round($trainingSalesBasis * 0.2, 2)
            : round($regularSubtotal - $saleSubtotal, 2);
        $appliedDiscountCode = $trainingWins
            ? $discountCode
            : ($discountAmount > 0 ? "STORE_SALE" : null);
        $discountRate = $trainingWins
            ? 20.0
            : ($regularSubtotal > 0 ? round($discountAmount / $regularSubtotal * 100, 2) : 0.0);
        $vatableSales = $trainingWins ? 0.0 : round($total / 1.12, 2);
        $vatAmount = $trainingWins ? 0.0 : round($total - $vatableSales, 2);
        $vatExemptAmount = $trainingWins ? round($regularSubtotal - $trainingSalesBasis, 2) : 0.0;

        return [
            "regularSubtotal" => $regularSubtotal,
            "saleSubtotal" => $saleSubtotal,
            "trainingTotal" => $trainingTotal,
            "trainingWins" => $trainingWins,
            "trainingSalesBasis" => $trainingSalesBasis,
            "total" => $total,
            "discountAmount" => $discountAmount,
            "discountCode" => $appliedDiscountCode,
            "discountRate" => $discountRate,
            "vatableSales" => $vatableSales,
            "vatAmount" => $vatAmount,
            "vatExemptAmount" => $vatExemptAmount,
        ];
    }

    /** Loads up to three distinct products selected for side-by-side comparison. */
    public function compareProducts(array $ids): array
    {
        $ids = array_slice(array_unique(array_map("intval", $ids)), 0, 3);
        if (!$ids) {
            return [];
        }

        $placeholders = implode(",", array_fill(0, count($ids), "?"));
        $statement = $this->database->prepare("SELECT * FROM products WHERE id IN ({$placeholders})");
        $statement->execute($ids);

        return $statement->fetchAll();
    }

    /** Creates the order and its item snapshots, then clears the cart as one transaction. */
    public function checkout(
        int $userId,
        string $customerName,
        string $contactNumber,
        string $payment,
        string $delivery,
        string $address,
        string $paymentStatus,
        ?string $paymentReference,
        string $discountCode = ""
    ): int
    {
        $this->database->beginTransaction();
        try {
            $items = $this->cartItems($userId);
            if (!$items) {
                $this->database->rollBack();
                throw new RuntimeException("Your cart is empty.");
            }

            // Check stock again here because it may have changed since the cart was displayed.
            foreach ($items as $item) {
                if ((int) $item["quantity"] > (int) $item["stock"]) {
                    throw new RuntimeException("Not enough stock for " . $item["name"]);
                }
            }
            $totals = self::calculateOrderTotals($items, $discountCode);
            $vatRate = 12.0;

            $statement = $this->database->prepare(
                "INSERT INTO orders
                (user_id, total, payment_method, delivery_method, address, customer_name, contact_number,
                 payment_status, delivery_status, payment_reference, vat_rate, vatable_sales, vat_amount,
                 discount_amount, discount_code, discount_rate, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?, ?, ?, ?, ?, 'Pending')"
            );
            $statement->execute([
                $userId,
                $totals["total"],
                $payment,
                $delivery,
                $address,
                $customerName,
                $contactNumber,
                $paymentStatus,
                $paymentReference,
                $vatRate,
                $totals["vatableSales"],
                $totals["vatAmount"],
                $totals["discountAmount"],
                $totals["discountCode"],
                $totals["discountRate"],
            ]);
            $orderId = (int) $this->database->lastInsertId();
            if ($paymentReference === null || trim($paymentReference) === "") {
                $this->database->prepare(
                    "UPDATE orders SET payment_reference = ? WHERE id = ?"
                )->execute([
                    "XPECS-ORDER-" . str_pad((string) $orderId, 8, "0", STR_PAD_LEFT),
                    $orderId,
                ]);
            }

            $itemStatement = $this->database->prepare(
                "INSERT INTO order_items
                (order_id, product_id, product_name, quantity, price, regular_price)
                VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($items as $item) {
                $itemStatement->execute([
                    $orderId,
                    $item["id"],
                    $item["name"],
                    $item["quantity"],
                    $item["price"],
                    $item["regular_price"] ?? $item["price"],
                ]);
                $this->products->decreaseStock((int) $item["id"], (int) $item["quantity"]);
            }

            $statement = $this->database->prepare("DELETE FROM cart WHERE user_id = ?");
            $statement->execute([$userId]);
            $this->database->commit();
            return $orderId;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }
}
