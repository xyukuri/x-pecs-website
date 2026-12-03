<?php

/**
 * Creates the application's database connection and required tables.
 */
final class Database
{
    /** Connects to the configured MySQL database, falling back to local SQLite when unavailable. */
    public static function connect(): PDO
    {
        $host = self::environment("DB_HOST", "localhost");
        $port = self::environment("DB_PORT", "3306");
        $name = self::environment("DB_NAME", "xpecs");
        $username = self::environment("DB_USER", "root");
        $password = self::environment("DB_PASSWORD", "");
        $adminPassword = self::environment("ADMIN_PASSWORD", "");
        if ($adminPassword !== "" && strlen($adminPassword) < 12) {
            throw new RuntimeException("ADMIN_PASSWORD must contain at least 12 characters.");
        }
        if ($adminPassword !== "") {
            $adminUsername = self::environment("ADMIN_USERNAME", "admin");
            $adminEmail = self::environment("ADMIN_EMAIL", "admin@localhost");
            if (!preg_match("/^[a-z0-9][a-z0-9._-]{2,19}$/", $adminUsername)) {
                throw new RuntimeException("ADMIN_USERNAME must be 3-20 characters and use lowercase letters, numbers, dots, underscores, or hyphens.");
            }
            if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException("ADMIN_EMAIL must be a valid email address.");
            }
        }

        $mysqlFailure = null;
        try {
            if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
                throw new RuntimeException("DB_PORT must be a valid TCP port number.");
            }
            if (!preg_match("/^[a-zA-Z0-9_]+$/", $name)) {
                throw new RuntimeException("DB_NAME may only contain letters, numbers, and underscores.");
            }

            $database = new PDO(
                "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            self::createTables($database);
            self::migrateUsers($database);
            self::migrateOrders($database);
            self::migrateProductPricing($database);
            self::migrateFeedbackReplies($database);
            self::ensureDefaultAdmin($database);
            return $database;
        } catch (Throwable $exception) {
            $mysqlFailure = $exception;
        }

        try {
            $database = self::connectSqlite();
            self::createTables($database);
            self::migrateUsers($database);
            self::migrateOrders($database);
            self::migrateProductPricing($database);
            self::migrateFeedbackReplies($database);
            self::ensureDefaultAdmin($database);
            error_log(
                "MySQL was unavailable; using the SQLite PDO fallback. Cause: "
                . $mysqlFailure->getMessage()
            );
            return $database;
        } catch (Throwable $sqliteFailure) {
            throw new RuntimeException(
                "MySQL was unavailable and the SQLite fallback could not be initialized.",
                0,
                $sqliteFailure
            );
        }
    }

    /** Keeps a local database available for development without a MySQL server. */
    private static function connectSqlite(): PDO
    {
        $dataDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . "data";
        if (!is_dir($dataDirectory) && !mkdir($dataDirectory, 0775, true) && !is_dir($dataDirectory)) {
            throw new RuntimeException("The SQLite fallback directory could not be created.");
        }

        return new PDO(
            "sqlite:" . $dataDirectory . DIRECTORY_SEPARATOR . "xpecs.sqlite",
            null,
            null,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    /** Reads one setting while keeping local development defaults in one place. */
    private static function environment(string $name, string $default): string
    {
        $value = getenv($name);
        return $value === false ? $default : $value;
    }

    /** Creates the current schema on either supported PDO driver. */
    private static function createTables(PDO $database): void
    {
        // MySQL and SQLite use different identity-column syntax and table options.
        $isSqlite = $database->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite";
        $idType = $isSqlite
            ? "INTEGER PRIMARY KEY AUTOINCREMENT"
            : "INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY";
        $userIdType = $isSqlite ? "INTEGER NOT NULL" : "INT UNSIGNED NOT NULL";
        $tableOptions = $isSqlite
            ? ""
            : " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $database->exec(
            "CREATE TABLE IF NOT EXISTS users (
                id {$idType},
                name VARCHAR(255) NOT NULL,
                username VARCHAR(50) NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(30) NOT NULL DEFAULT 'customer',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ){$tableOptions}"
        );
        $database->exec(
            "CREATE TABLE IF NOT EXISTS products (
                id {$idType},
                brand VARCHAR(100) NOT NULL,
                name VARCHAR(255) NOT NULL,
                description TEXT,
                price DECIMAL(10, 2) NOT NULL,
                regular_price DECIMAL(10, 2) NULL,
                storage VARCHAR(50),
                ram VARCHAR(50),
                display VARCHAR(100),
                camera VARCHAR(100),
                battery VARCHAR(50),
                image TEXT,
                stock INT NOT NULL DEFAULT 10
            ){$tableOptions}"
        );
        $database->exec(
            "CREATE TABLE IF NOT EXISTS cart (
                id {$idType},
                user_id {$userIdType},
                product_id {$userIdType},
                quantity INT NOT NULL DEFAULT 1,
                UNIQUE(user_id, product_id)
            ){$tableOptions}"
        );
        $database->exec(
            "CREATE TABLE IF NOT EXISTS orders (
                id {$idType},
                user_id {$userIdType},
                total DECIMAL(10, 2) NOT NULL,
                payment_method VARCHAR(50) NOT NULL,
                delivery_method VARCHAR(50) NOT NULL,
                address TEXT NOT NULL,
                customer_name VARCHAR(255) NOT NULL DEFAULT '',
                contact_number VARCHAR(32) NOT NULL DEFAULT '',
                payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
                delivery_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
                payment_reference VARCHAR(100) NULL,
                remarks TEXT NULL,
                archived_at DATETIME NULL,
                customer_confirmed_at DATETIME NULL,
                vat_rate DECIMAL(5, 2) NULL,
                vatable_sales DECIMAL(10, 2) NULL,
                vat_amount DECIMAL(10, 2) NULL,
                discount_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
                discount_code VARCHAR(30) NULL,
                discount_rate DECIMAL(5, 2) NOT NULL DEFAULT 0,
                status VARCHAR(30) NOT NULL DEFAULT 'Pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ){$tableOptions}"
        );
        $database->exec(
            "CREATE TABLE IF NOT EXISTS order_items (
                id {$idType},
                order_id {$userIdType},
                product_id {$userIdType},
                product_name VARCHAR(255) NOT NULL,
                quantity INT NOT NULL,
                price DECIMAL(10, 2) NOT NULL,
                regular_price DECIMAL(10, 2) NULL
            ){$tableOptions}"
        );
        $database->exec(
            "CREATE TABLE IF NOT EXISTS service_feedback (
                id {$idType},
                order_id {$userIdType} UNIQUE,
                user_id {$userIdType},
                rating INT NOT NULL,
                comment TEXT NULL,
                admin_reply TEXT NULL,
                admin_replied_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ){$tableOptions}"
        );
        $database->exec(
            "CREATE TABLE IF NOT EXISTS product_reviews (
                id {$idType},
                order_item_id {$userIdType} NOT NULL UNIQUE,
                order_id {$userIdType} NOT NULL,
                user_id {$userIdType} NOT NULL,
                product_id {$userIdType} NOT NULL,
                product_name VARCHAR(255) NOT NULL,
                rating INT NOT NULL,
                comment TEXT NULL,
                admin_reply TEXT NULL,
                admin_replied_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ){$tableOptions}"
        );
        $database->exec(
            "CREATE TABLE IF NOT EXISTS return_requests (
                id {$idType},
                order_id {$userIdType} NOT NULL UNIQUE,
                user_id {$userIdType} NOT NULL,
                reason VARCHAR(50) NOT NULL,
                reason_details TEXT NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'Submitted',
                pickup_at DATETIME NULL,
                pickup_instructions TEXT NULL,
                refund_amount DECIMAL(10, 2) NULL,
                refund_method VARCHAR(50) NULL,
                admin_note TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                refunded_at DATETIME NULL
            ){$tableOptions}"
        );
        $database->exec(
            "CREATE TABLE IF NOT EXISTS return_request_items (
                id {$idType},
                return_request_id {$userIdType},
                order_item_id {$userIdType},
                product_name VARCHAR(255) NOT NULL,
                quantity INT NOT NULL,
                UNIQUE(return_request_id, order_item_id)
            ){$tableOptions}"
        );
    }

    /**
     * Adds the username identity to databases created before username support.
     */
    private static function migrateUsers(PDO $database): void
    {
        if (!self::columnExists($database, "users", "username")) {
            $database->exec("ALTER TABLE users ADD COLUMN username VARCHAR(50) NULL");
        }

        $users = $database->query(
            "SELECT id, name FROM users WHERE username IS NULL OR username = ''"
        )->fetchAll();
        $update = $database->prepare("UPDATE users SET username = ? WHERE id = ?");

        foreach ($users as $user) {
            $base = strtolower((string) preg_replace("/[^a-zA-Z0-9]+/", ".", $user["name"]));
            $base = trim($base, ".");
            $base = $base !== "" ? $base : "user";
            $base = substr($base, 0, 40);
            $username = $base;
            $suffix = 1;

            while (self::usernameExists($database, $username, (int) $user["id"])) {
                $username = substr($base, 0, 50 - strlen((string) $suffix)) . $suffix;
                $suffix++;
            }

            $update->execute([$username, $user["id"]]);
        }

        if (!self::indexExists($database, "users", "idx_users_username")) {
            $database->exec("CREATE UNIQUE INDEX idx_users_username ON users(username)");
        }
    }

    /** Checks whether a generated username is already taken by another account. */
    private static function usernameExists(PDO $database, string $username, int $userId): bool
    {
        $statement = $database->prepare(
            "SELECT 1 FROM users WHERE username = ? AND id != ? LIMIT 1"
        );
        $statement->execute([$username, $userId]);

        return (bool) $statement->fetchColumn();
    }

    /** Adds newer order fields to existing installs and fixes older status values. */
    private static function migrateOrders(PDO $database): void
    {
        self::addColumnIfMissing($database, "users", "role", "VARCHAR(30) NOT NULL DEFAULT 'customer'");
        self::addColumnIfMissing($database, "orders", "customer_name", "VARCHAR(255) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($database, "orders", "contact_number", "VARCHAR(32) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($database, "orders", "payment_status", "VARCHAR(30) NOT NULL DEFAULT 'Pending'");
        self::addColumnIfMissing($database, "orders", "delivery_status", "VARCHAR(30) NOT NULL DEFAULT 'Pending'");
        self::addColumnIfMissing($database, "orders", "payment_reference", "VARCHAR(100) NULL");
        self::addColumnIfMissing($database, "orders", "remarks", "TEXT NULL");
        self::addColumnIfMissing($database, "orders", "archived_at", "DATETIME NULL");
        self::addColumnIfMissing($database, "orders", "customer_confirmed_at", "DATETIME NULL");
        self::addColumnIfMissing($database, "orders", "vat_rate", "DECIMAL(5, 2) NULL");
        self::addColumnIfMissing($database, "orders", "vatable_sales", "DECIMAL(10, 2) NULL");
        self::addColumnIfMissing($database, "orders", "vat_amount", "DECIMAL(10, 2) NULL");
        self::addColumnIfMissing($database, "orders", "discount_amount", "DECIMAL(10, 2) NOT NULL DEFAULT 0");
        self::addColumnIfMissing($database, "orders", "discount_code", "VARCHAR(30) NULL");
        self::addColumnIfMissing($database, "orders", "discount_rate", "DECIMAL(5, 2) NOT NULL DEFAULT 0");
        $database->exec(
            "UPDATE orders SET customer_name = (
                SELECT name FROM users WHERE users.id = orders.user_id
             ) WHERE customer_name = ''"
        );
        $database->exec("UPDATE orders SET payment_status = 'Paid' WHERE payment_status = 'Paid ()'");
        self::ensureOrderReferences($database);
    }

    /** Fills in readable references for orders created before references were stored. */
    private static function ensureOrderReferences(PDO $database): void
    {
        $orders = $database->query(
            "SELECT id FROM orders WHERE payment_reference IS NULL OR TRIM(payment_reference) = ''"
        )->fetchAll(PDO::FETCH_COLUMN);
        $update = $database->prepare("UPDATE orders SET payment_reference = ? WHERE id = ?");
        foreach ($orders as $orderId) {
            $update->execute([
                "XPECS-ORDER-" . str_pad((string) $orderId, 8, "0", STR_PAD_LEFT),
                (int) $orderId,
            ]);
        }
    }

    /** Adds regular-price history without overwriting existing sale prices. */
    private static function migrateProductPricing(PDO $database): void
    {
        self::addColumnIfMissing($database, "products", "regular_price", "DECIMAL(10, 2) NULL");
        self::addColumnIfMissing($database, "order_items", "regular_price", "DECIMAL(10, 2) NULL");
        $database->exec("UPDATE products SET regular_price = price WHERE regular_price IS NULL");
        $database->exec("UPDATE order_items SET regular_price = price WHERE regular_price IS NULL");
    }

    /** Adds the fields used to store replies from the store team. */
    private static function migrateFeedbackReplies(PDO $database): void
    {
        foreach (["service_feedback", "product_reviews"] as $table) {
            self::addColumnIfMissing($database, $table, "admin_reply", "TEXT NULL");
            self::addColumnIfMissing($database, $table, "admin_replied_at", "DATETIME NULL");
        }
    }

    /** Makes schema upgrades safe to run on every application start. */
    private static function addColumnIfMissing(PDO $database, string $table, string $column, string $definition): void
    {
        if (!self::columnExists($database, $table, $column)) {
            $database->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    /** Uses the metadata query supported by the active database driver. */
    private static function columnExists(PDO $database, string $table, string $column): bool
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite") {
            $columns = $database->query("PRAGMA table_info(`{$table}`)")->fetchAll();
            foreach ($columns as $existing) {
                if ($existing["name"] === $column) {
                    return true;
                }
            }
            return false;
        }

        $statement = $database->prepare(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $statement->execute([$table, $column]);
        return (bool) $statement->fetchColumn();
    }

    /** Uses the metadata query supported by the active database driver. */
    private static function indexExists(PDO $database, string $table, string $index): bool
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite") {
            $indexes = $database->query("PRAGMA index_list(`{$table}`)")->fetchAll();
            foreach ($indexes as $existing) {
                if ($existing["name"] === $index) {
                    return true;
                }
            }
            return false;
        }

        $statement = $database->prepare(
            "SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?"
        );
        $statement->execute([$table, $index]);
        return (bool) $statement->fetchColumn();
    }

    /** Creates the configured first super-admin without changing existing account roles. */
    private static function ensureDefaultAdmin(PDO $database): void
    {
        $password = self::environment("ADMIN_PASSWORD", "");
        if ($password === "") {
            return;
        }

        $username = self::environment("ADMIN_USERNAME", "admin");
        $email = self::environment("ADMIN_EMAIL", "admin@localhost");
        $statement = $database->prepare("SELECT role FROM users WHERE username = ? LIMIT 1");
        $statement->execute([$username]);
        $existingRole = $statement->fetchColumn();
        if ($existingRole !== false) {
            if ($existingRole !== "super_admin") {
                throw new RuntimeException(
                    "ADMIN_USERNAME is already assigned to a non-admin account. Choose a different username."
                );
            }
            return;
        }
        $database->prepare(
            "INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, ?)"
        )->execute([
            "System Administrator",
            $username,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            "super_admin",
        ]);
    }
}
