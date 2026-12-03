<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit("Not found.");
}

// Require an explicit flag because this script deletes and rebuilds local demo records.
if (!in_array("--confirm-local-demo-reset", $argv, true)) {
    fwrite(STDERR, "This replaces local demo records. Re-run with --confirm-local-demo-reset to continue.\n");
    exit(2);
}

$databasePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . "data"
    . DIRECTORY_SEPARATOR . "xpecs.sqlite";
if (!is_file($databasePath)) {
    fwrite(STDERR, "Local SQLite database not found: {$databasePath}\n");
    exit(1);
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . "src"
    . DIRECTORY_SEPARATOR . "ProductRepository.php";

function demoTimestamp(int $daysAgo, string $time = "12:00:00"): string
{
    // Demo timestamps are stored in UTC, like timestamps created by the application.
    $date = new DateTimeImmutable("now", new DateTimeZone("UTC"));
    $date = $date->modify(sprintf("%+d days", -$daysAgo));
    [$hour, $minute, $second] = array_map("intval", explode(":", $time));

    return $date->setTime($hour, $minute, $second)->format("Y-m-d H:i:s");
}

function demoMoney(float $amount): string
{
    return number_format($amount, 2, ".", "");
}

try {
    // Validate the existing schema before clearing any records.
    $database = new PDO("sqlite:" . $databasePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $database->exec("PRAGMA foreign_keys = ON");

    $requiredTables = [
        "users",
        "products",
        "cart",
        "orders",
        "order_items",
        "service_feedback",
        "product_reviews",
        "return_requests",
        "return_request_items",
    ];
    $tables = $database->query(
        "SELECT name FROM sqlite_master WHERE type = 'table'"
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($requiredTables as $table) {
        if (!in_array($table, $tables, true)) {
            throw new RuntimeException(
                "The local database is missing the {$table} table. Start the app once to initialize its schema."
            );
        }
    }

    // Clear dependent tables first so the fixture rebuild remains consistent.
    $database->beginTransaction();
    $database->exec("DELETE FROM cart");
    $database->exec("DELETE FROM product_reviews");
    $database->exec("DELETE FROM service_feedback");
    $database->exec("DELETE FROM return_request_items");
    $database->exec("DELETE FROM return_requests");
    $database->exec("DELETE FROM order_items");
    $database->exec("DELETE FROM orders");
    $database->exec("DELETE FROM users WHERE role = 'customer'");
    $database->exec("DELETE FROM products");
    $database->prepare(
        "DELETE FROM sqlite_sequence
         WHERE name IN ('products', 'orders', 'order_items', 'service_feedback',
                        'product_reviews', 'return_requests', 'return_request_items', 'cart')"
    )->execute();

    new ProductRepository($database);

    $productRows = $database->query("SELECT * FROM products")->fetchAll();
    $products = [];
    foreach ($productRows as $product) {
        $products[$product["name"]] = $product;
    }
    $requiredProducts = [
        "iPhone 16 Pro",
        "iPhone 16",
        "Galaxy S25 Ultra",
        "Galaxy A56 5G",
        "Pixel 9 Pro",
        "Pixel 9a",
        "Redmi Note 14 Pro+ 5G",
        "OnePlus 13",
        "OnePlus 13R",
        "Reno13 Pro 5G",
        "Vivo V50",
    ];
    foreach ($requiredProducts as $productName) {
        if (!isset($products[$productName])) {
            throw new RuntimeException("The product catalog did not seed {$productName}.");
        }
    }

    $demoPassword = password_hash("Demo123!", PASSWORD_DEFAULT);
    $customerRows = [
        ["Maria Santos", "maria.santos", "maria.santos@example.test", "0917-000-0101"],
        ["Paolo Reyes", "paolo.reyes", "paolo.reyes@example.test", "0917-000-0102"],
        ["Angela Dela Cruz", "angela.delacruz", "angela.delacruz@example.test", "0917-000-0103"],
        ["Miguel Navarro", "miguel.navarro", "miguel.navarro@example.test", "0917-000-0104"],
    ];
    $insertUser = $database->prepare(
        "INSERT INTO users (name, username, email, password, role, created_at)
         VALUES (?, ?, ?, ?, 'customer', ?)"
    );
    $customers = [];
    foreach ($customerRows as $index => $customer) {
        $insertUser->execute([
            $customer[0],
            $customer[1],
            $customer[2],
            $demoPassword,
            demoTimestamp(45 - $index * 4),
        ]);
        $customers[$customer[1]] = [
            "id" => (int) $database->lastInsertId(),
            "name" => $customer[0],
            "phone" => $customer[3],
        ];
    }

    // Keeping fixture details together makes the sample order set easy to adjust.
    $orderSpecs = [
        [
            "customer" => "maria.santos",
            "days_ago" => 6,
            "payment" => "GCash",
            "payment_status" => "Paid",
            "delivery_status" => "Delivered",
            "delivery_method" => "Standard Delivery",
            "reference" => "XPECS-DEMO-0001",
            "remarks" => "Delivered to the customer at the lobby.",
            "confirmed_days_ago" => 5,
            "items" => [["iPhone 16 Pro", 1], ["Pixel 9a", 1]],
        ],
        [
            "customer" => "paolo.reyes",
            "days_ago" => 2,
            "payment" => "Credit Card",
            "payment_status" => "Paid",
            "delivery_status" => "Shipped",
            "delivery_method" => "Express Delivery",
            "reference" => "XPECS-DEMO-0002",
            "remarks" => "Courier pickup completed; tracking is in transit.",
            "confirmed_days_ago" => null,
            "items" => [["Galaxy S25 Ultra", 1]],
        ],
        [
            "customer" => "angela.delacruz",
            "days_ago" => 1,
            "payment" => "Bank Transfer",
            "payment_status" => "Paid",
            "delivery_status" => "Processing",
            "delivery_method" => "Standard Delivery",
            "reference" => "XPECS-DEMO-0003",
            "remarks" => "Payment received; preparing the order for dispatch.",
            "confirmed_days_ago" => null,
            "items" => [["OnePlus 13", 1], ["Redmi Note 14 Pro+ 5G", 1]],
        ],
        [
            "customer" => "miguel.navarro",
            "days_ago" => 1,
            "payment" => "Cash on Delivery",
            "payment_status" => "Pending",
            "delivery_status" => "Pending",
            "delivery_method" => "Standard Delivery",
            "reference" => null,
            "remarks" => "Customer requested an evening delivery if available.",
            "confirmed_days_ago" => null,
            "items" => [["iPhone 16", 1]],
        ],
        [
            "customer" => "maria.santos",
            "days_ago" => 12,
            "payment" => "Bank Transfer",
            "payment_status" => "Paid",
            "delivery_status" => "Delivered",
            "delivery_method" => "Standard Delivery",
            "reference" => "XPECS-DEMO-0005",
            "remarks" => "Customer reported a fault after delivery.",
            "confirmed_days_ago" => 10,
            "items" => [["Galaxy A56 5G", 1]],
        ],
        [
            "customer" => "angela.delacruz",
            "days_ago" => 4,
            "payment" => "Credit Card",
            "payment_status" => "Paid",
            "delivery_status" => "Delivered",
            "delivery_method" => "Express Delivery",
            "reference" => "XPECS-DEMO-0006",
            "remarks" => "Delivered; waiting for customer delivery confirmation.",
            "confirmed_days_ago" => null,
            "items" => [["Pixel 9 Pro", 1]],
        ],
        [
            "customer" => "paolo.reyes",
            "days_ago" => 24,
            "payment" => "GCash",
            "payment_status" => "Paid",
            "delivery_status" => "Delivered",
            "delivery_method" => "Standard Delivery",
            "reference" => "XPECS-DEMO-0007",
            "remarks" => "Completed order retained in the archive for demo.",
            "confirmed_days_ago" => 21,
            "archived_days_ago" => 2,
            "items" => [["Reno13 Pro 5G", 1]],
        ],
        [
            "customer" => "miguel.navarro",
            "days_ago" => 8,
            "payment" => "Credit Card",
            "payment_status" => "Failed",
            "delivery_status" => "Cancelled",
            "delivery_method" => "Standard Delivery",
            "reference" => "XPECS-DEMO-0008",
            "remarks" => "Sandbox payment was declined; customer cancelled the order.",
            "confirmed_days_ago" => null,
            "items" => [["Vivo V50", 1]],
        ],
        [
            "customer" => "angela.delacruz",
            "days_ago" => 9,
            "payment" => "GCash",
            "payment_status" => "Paid",
            "delivery_status" => "Delivered",
            "delivery_method" => "Express Delivery",
            "reference" => "XPECS-DEMO-0009",
            "remarks" => "Delivered and customer confirmed receipt.",
            "confirmed_days_ago" => 7,
            "items" => [["OnePlus 13R", 1], ["Pixel 9a", 1]],
        ],
    ];

    // Store totals and item prices on the order so later catalog changes do not alter history.
    $insertOrder = $database->prepare(
        "INSERT INTO orders (
            user_id, total, payment_method, delivery_method, address,
            customer_name, contact_number, payment_status, delivery_status,
            payment_reference, remarks, archived_at, customer_confirmed_at,
            vat_rate, vatable_sales, vat_amount, discount_amount, discount_code,
            discount_rate, status, created_at
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 12, ?, ?, 0, NULL, 0, ?, ?)"
    );
    $insertItem = $database->prepare(
        "INSERT INTO order_items
         (order_id, product_id, product_name, quantity, price, regular_price)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $orders = [];
    $orderItemIds = [];
    foreach ($orderSpecs as $index => $spec) {
        $customer = $customers[$spec["customer"]];
        $total = 0.0;
        foreach ($spec["items"] as [$productName, $quantity]) {
            $total += (float) $products[$productName]["price"] * $quantity;
        }
        $total = round($total, 2);
        $vatableSales = round($total / 1.12, 2);
        $vatAmount = round($total - $vatableSales, 2);
        $confirmedAt = $spec["confirmed_days_ago"] === null
            ? null
            : demoTimestamp((int) $spec["confirmed_days_ago"]);
        $archivedAt = isset($spec["archived_days_ago"])
            ? demoTimestamp((int) $spec["archived_days_ago"])
            : null;
        $orderStatus = $spec["delivery_status"] === "Delivered"
            ? "Completed"
            : $spec["delivery_status"];
        $address = match ($spec["customer"]) {
            "maria.santos" => "Unit 5B, Sample Residences, Quezon City, Metro Manila 1100",
            "paolo.reyes" => "18 Demo Street, Pasig City, Metro Manila 1600",
            "angela.delacruz" => "42 Example Avenue, Makati City, Metro Manila 1200",
            default => "7 Placeholder Lane, Mandaluyong City, Metro Manila 1550",
        };
        $insertOrder->execute([
            $customer["id"],
            demoMoney($total),
            $spec["payment"],
            $spec["delivery_method"],
            $address,
            $customer["name"],
            $customer["phone"],
            $spec["payment_status"],
            $spec["delivery_status"],
            $spec["reference"],
            $spec["remarks"],
            $archivedAt,
            $confirmedAt,
            demoMoney($vatableSales),
            demoMoney($vatAmount),
            $orderStatus,
            demoTimestamp((int) $spec["days_ago"], sprintf("%02d:00:00", 9 + ($index % 8))),
        ]);
        $orderId = (int) $database->lastInsertId();
        $orders[$index + 1] = $orderId;
        $orderItemIds[$index + 1] = [];
        foreach ($spec["items"] as [$productName, $quantity]) {
            $product = $products[$productName];
            $insertItem->execute([
                $orderId,
                (int) $product["id"],
                $productName,
                $quantity,
                demoMoney((float) $product["price"]),
                demoMoney((float) $product["regular_price"]),
            ]);
            $orderItemIds[$index + 1][$productName] = (int) $database->lastInsertId();
        }
    }

    // Attach feedback to fixture orders to make both admin and customer views useful for demos.
    $insertServiceFeedback = $database->prepare(
        "INSERT INTO service_feedback
         (order_id, user_id, rating, comment, admin_reply, admin_replied_at, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $insertServiceFeedback->execute([
        $orders[1],
        $customers["maria.santos"]["id"],
        5,
        "Checkout was straightforward and the delivery updates were helpful. The phone arrived securely packed.",
        "Thank you for sharing your experience, Maria. We are glad the order arrived safely and the updates were useful.",
        demoTimestamp(3),
        demoTimestamp(4),
    ]);
    $insertServiceFeedback->execute([
        $orders[7],
        $customers["paolo.reyes"]["id"],
        4,
        "The order arrived in good condition. Delivery took a little longer than expected, but support kept me updated.",
        null,
        null,
        demoTimestamp(20),
    ]);

    $insertProductReview = $database->prepare(
        "INSERT INTO product_reviews
         (order_item_id, order_id, user_id, product_id, product_name, rating,
          comment, admin_reply, admin_replied_at, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $insertProductReview->execute([
        $orderItemIds[1]["iPhone 16 Pro"],
        $orders[1],
        $customers["maria.santos"]["id"],
        (int) $products["iPhone 16 Pro"]["id"],
        "iPhone 16 Pro",
        5,
        "The camera is excellent and the display is bright. It feels like a worthwhile upgrade.",
        "Thanks, Maria! We appreciate the detailed product review.",
        demoTimestamp(3),
        demoTimestamp(4),
    ]);
    $insertProductReview->execute([
        $orderItemIds[7]["Reno13 Pro 5G"],
        $orders[7],
        $customers["paolo.reyes"]["id"],
        (int) $products["Reno13 Pro 5G"]["id"],
        "Reno13 Pro 5G",
        4,
        "Good battery life and a clear screen. The camera has been reliable for everyday photos.",
        null,
        null,
        demoTimestamp(20),
    ]);

    $insertReturn = $database->prepare(
        "INSERT INTO return_requests (
            order_id, user_id, reason, reason_details, status, pickup_at,
            pickup_instructions, refund_amount, refund_method, admin_note,
            created_at, updated_at, refunded_at
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $insertReturnItem = $database->prepare(
        "INSERT INTO return_request_items
         (return_request_id, order_item_id, product_name, quantity)
         VALUES (?, ?, ?, ?)"
    );
    $returnCases = [
        [
            "order_number" => 5,
            "customer" => "maria.santos",
            "reason" => "Broken",
            "details" => "The device restarts unexpectedly during setup, even after charging and resetting it.",
            "status" => "Submitted",
            "product" => "Galaxy A56 5G",
            "pickup_at" => null,
            "pickup_instructions" => null,
            "refund_amount" => null,
            "refund_method" => null,
            "admin_note" => "",
            "created_days_ago" => 2,
            "refunded_at" => null,
        ],
        [
            "order_number" => 9,
            "customer" => "angela.delacruz",
            "reason" => "Not as described",
            "details" => "The included accessories listed on the product page were not in the sealed package.",
            "status" => "Approved",
            "product" => "OnePlus 13R",
            "pickup_at" => (new DateTimeImmutable("+3 days", new DateTimeZone("UTC")))
                ->setTime(3, 0)
                ->format("Y-m-d H:i:s"),
            "pickup_instructions" => "Please keep the original box ready. The courier will call before arrival.",
            "refund_amount" => (float) $products["OnePlus 13R"]["price"],
            "refund_method" => "Original payment method",
            "admin_note" => "Approved for pickup and refund after the returned item is inspected.",
            "created_days_ago" => 1,
            "refunded_at" => null,
        ],
    ];
    foreach ($returnCases as $returnCase) {
        $customer = $customers[$returnCase["customer"]];
        $createdAt = demoTimestamp((int) $returnCase["created_days_ago"]);
        $insertReturn->execute([
            $orders[$returnCase["order_number"]],
            $customer["id"],
            $returnCase["reason"],
            $returnCase["details"],
            $returnCase["status"],
            $returnCase["pickup_at"],
            $returnCase["pickup_instructions"],
            $returnCase["refund_amount"] === null ? null : demoMoney($returnCase["refund_amount"]),
            $returnCase["refund_method"],
            $returnCase["admin_note"],
            $createdAt,
            $createdAt,
            $returnCase["refunded_at"],
        ]);
        $returnId = (int) $database->lastInsertId();
        $insertReturnItem->execute([
            $returnId,
            $orderItemIds[$returnCase["order_number"]][$returnCase["product"]],
            $returnCase["product"],
            1,
        ]);
    }

    $database->commit();
    echo "Local demo database has been reset and populated.\n";
    echo "Existing admin accounts were preserved. Catalog: " . count($products)
        . " products; customers: " . count($customers)
        . "; orders: " . count($orderSpecs) . "; returns: " . count($returnCases) . ".\n";
    echo "All customer names, addresses, contact numbers, and orders are fictional demo data.\n";
    echo "Demo customer password: Demo123!\n";
    foreach ($customers as $username => $customer) {
        echo "  {$customer['name']} - username: {$username}\n";
    }
    echo "Login usernames: maria.santos, paolo.reyes, angela.delacruz, miguel.navarro\n";
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }
    fwrite(STDERR, "Demo data was not committed: {$exception->getMessage()}\n");
    exit(1);
}
