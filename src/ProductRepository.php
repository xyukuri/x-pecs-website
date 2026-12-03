<?php

/**
 * Owns product queries and adds any missing catalog entries.
 */
final class ProductRepository
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
        // Seed missing catalog entries so a new local install has something to browse.
        $this->seedCatalog();
    }

    /** Returns the catalog, with optional name/brand search and brand filtering. */
    public function all(string $search = "", string $brand = ""): array
    {
        $sql = "SELECT * FROM products WHERE 1 = 1";
        $parameters = [];

        if ($search !== "") {
            $sql .= " AND (name LIKE ? OR brand LIKE ? OR description LIKE ?)";
            $wildcard = "%{$search}%";
            $parameters = [$wildcard, $wildcard, $wildcard];
        }
        if ($brand !== "") {
            $sql .= " AND brand = ?";
            $parameters[] = $brand;
        }

        $statement = $this->database->prepare($sql . " ORDER BY id DESC");
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    /** Finds one catalog item by its database ID. */
    public function find(int $id): ?array
    {
        $statement = $this->database->prepare("SELECT * FROM products WHERE id = ?");
        $statement->execute([$id]);
        $product = $statement->fetch();

        return $product ?: null;
    }

    /** Lists the brands currently present in the catalog. */
    public function brands(): array
    {
        return $this->database
            ->query("SELECT DISTINCT brand FROM products ORDER BY brand")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Looks up stock for a cart row owned by the given customer. */
    public function stockForCartItem(int $cartId, int $userId)
    {
        $statement = $this->database->prepare(
            "SELECT products.stock
             FROM cart JOIN products ON products.id = cart.product_id
             WHERE cart.id = ? AND cart.user_id = ?"
        );
        $statement->execute([$cartId, $userId]);

        return $statement->fetchColumn();
    }

    /** Reduces available stock after an order has been placed. */
    public function decreaseStock(int $productId, int $quantity): void
    {
        $statement = $this->database->prepare(
            "UPDATE products SET stock = stock - ? WHERE id = ?"
        );
        $statement->execute([$quantity, $productId]);
    }

    /** Adds only missing catalog rows and refreshes the few maintained image/price values. */
    private function seedCatalog(): void
    {
        $products = [
            ["Apple", "iPhone 16 Pro", "Premium Apple smartphone featuring a professional camera system, powerful processor and OLED display.", 69999, "256GB", "8GB", "6.3-inch OLED", "48MP", "3582mAh", "https://fdn2.gsmarena.com/vv/pics/apple/apple-iphone-16-pro-1.jpg", 15],
            ["Apple", "iPhone 16", "A versatile Apple smartphone with a bright OLED display, capable cameras and long-term software support.", 49990, "128GB", "8GB", "6.1-inch OLED", "48MP", "3561mAh", "https://fdn2.gsmarena.com/vv/pics/apple/apple-iphone-16-1.jpg", 18],
            ["Apple", "iPhone 16 Plus", "A larger-screen Apple smartphone designed for everyday use, photography and all-day battery life.", 57990, "128GB", "8GB", "6.7-inch OLED", "48MP", "4674mAh", "https://fdn2.gsmarena.com/vv/pics/apple/apple-iphone-16-plus-1.jpg", 12],
            ["Samsung", "Galaxy S25", "Compact Samsung flagship with a high-quality AMOLED display, versatile cameras and Galaxy AI features.", 47999, "256GB", "12GB", "6.2-inch AMOLED", "50MP", "4000mAh", "https://fdn2.gsmarena.com/vv/pics/samsung/samsung-galaxy-s25-sm-s931-1.jpg", 16],
            ["Samsung", "Galaxy S25 Ultra", "Samsung flagship smartphone with an advanced camera system and S Pen support.", 79999, "256GB", "12GB", "6.9-inch AMOLED", "200MP", "5000mAh", "https://fdn2.gsmarena.com/vv/bigpic/samsung-galaxy-s25-ultra-sm-s938.jpg", 12],
            ["Samsung", "Galaxy A56 5G", "Mid-range Samsung smartphone with a large AMOLED display, multi-camera setup and 5G connectivity.", 26999, "256GB", "8GB", "6.7-inch AMOLED", "50MP", "5000mAh", "https://fdn2.gsmarena.com/vv/pics/samsung/samsung-galaxy-a56-1.jpg", 22],
            ["Google", "Pixel 9 Pro", "Google flagship smartphone designed for photography, AI features and a clean Android experience.", 59999, "256GB", "16GB", "6.3-inch OLED", "50MP", "4700mAh", "https://fdn2.gsmarena.com/vv/pics/google/google-pixel-9-pro-1.jpg", 20],
            ["Google", "Pixel 9", "Google smartphone with helpful AI features, a clean Android experience and a versatile camera system.", 44999, "128GB", "12GB", "6.3-inch OLED", "50MP", "4700mAh", "https://fdn2.gsmarena.com/vv/pics/google/google-pixel-9-1.jpg", 14],
            ["Google", "Pixel 9a", "A more affordable Pixel smartphone with Google software features, an OLED display and reliable cameras.", 29999, "128GB", "8GB", "6.3-inch OLED", "48MP", "5100mAh", "https://fdn2.gsmarena.com/vv/pics/google/google-pixel-9a-1.jpg", 20],
            ["Xiaomi", "Xiaomi 15 Ultra", "High-performance Xiaomi smartphone with a premium display and advanced camera system.", 54999, "512GB", "16GB", "6.73-inch AMOLED", "50MP", "5410mAh", "https://fdn2.gsmarena.com/vv/pics/xiaomi/xiaomi-15-ultra.jpg", 18],
            ["Xiaomi", "Redmi Note 14 Pro+ 5G", "Feature-rich Redmi smartphone with a curved AMOLED display, high-resolution camera and fast charging.", 21999, "256GB", "12GB", "6.67-inch AMOLED", "200MP", "5110mAh", "https://fdn2.gsmarena.com/vv/pics/xiaomi/xiaomi-redmi-note-14-pro-plus-5g-1.jpg", 24],
            ["OnePlus", "OnePlus 13", "Fast flagship smartphone with a high refresh-rate display and large battery.", 49999, "256GB", "12GB", "6.82-inch AMOLED", "50MP", "6000mAh", "https://fdn2.gsmarena.com/vv/pics/oneplus/oneplus-13-1.jpg", 25],
            ["OnePlus", "OnePlus 13R", "Performance-focused smartphone with a smooth AMOLED display, capable cameras and a large battery.", 32999, "256GB", "12GB", "6.78-inch AMOLED", "50MP", "6000mAh", "https://fdn2.gsmarena.com/vv/pics/oneplus/oneplus-13r-1.jpg", 18],
            ["Nothing", "Nothing Phone 3", "Distinctive smartphone featuring a clean design and modern Android experience.", 39999, "256GB", "12GB", "6.7-inch OLED", "50MP", "5000mAh", "https://fdn2.gsmarena.com/vv/bigpic/nothing-phone-3-new.jpg", 16],
            ["OPPO", "OPPO Find X8 Pro", "Premium OPPO smartphone with an advanced camera system and fast charging.", 59999, "512GB", "16GB", "6.78-inch AMOLED", "50MP", "5910mAh", "https://fdn2.gsmarena.com/vv/bigpic/oppo-find-x8-pro.jpg", 14],
            ["OPPO", "Reno13 Pro 5G", "Slim OPPO smartphone with a vivid AMOLED display, portrait-focused cameras and 5G support.", 34999, "512GB", "12GB", "6.83-inch AMOLED", "50MP", "5800mAh", "https://www.oppo.com/content/dam/oppo/common/mkt/v2-2/reno13-series/list-page/reno13-pro-5g/purple.png", 15],
            ["Vivo", "Vivo X200 Pro", "Flagship Vivo smartphone with a premium camera system and high-capacity battery.", 57999, "512GB", "16GB", "6.78-inch AMOLED", "50MP", "6000mAh", "https://fdn2.gsmarena.com/vv/bigpic/vivo-x200-pro.jpg", 10],
            ["Vivo", "Vivo V50", "Stylish Vivo smartphone with a bright AMOLED display, portrait photography features and a large battery.", 27999, "256GB", "12GB", "6.77-inch AMOLED", "50MP", "6000mAh", "https://fdn2.gsmarena.com/vv/pics/vivo/vivo-v50-1.jpg", 18],
        ];

        $statement = $this->database->prepare(
            "INSERT INTO products
            (brand, name, description, price, storage, ram, display, camera, battery, image, stock)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $exists = $this->database->prepare(
            "SELECT 1 FROM products WHERE brand = ? AND name = ? LIMIT 1"
        );
        foreach ($products as $product) {
            $exists->execute([$product[0], $product[1]]);
            if ($exists->fetchColumn()) {
                continue;
            }
            $statement->execute($product);
        }

        $imageFixes = [
            ["OPPO", "Reno13 Pro 5G", "https://www.oppo.com/content/dam/oppo/common/mkt/v2-2/reno13-series/list-page/reno13-pro-5g/purple.png"],
            ["Samsung", "Galaxy A56 5G", "https://fdn2.gsmarena.com/vv/pics/samsung/samsung-galaxy-a56-1.jpg"],
            ["Samsung", "Galaxy S25", "https://fdn2.gsmarena.com/vv/pics/samsung/samsung-galaxy-s25-sm-s931-1.jpg"],
        ];
        $updateImage = $this->database->prepare(
            "UPDATE products SET image = ? WHERE brand = ? AND name = ?"
        );
        foreach ($imageFixes as [$brand, $name, $image]) {
            $updateImage->execute([$image, $brand, $name]);
        }

        $this->database->exec("UPDATE products SET regular_price = price WHERE regular_price IS NULL");
        $sales = [
            ["Apple", "iPhone 16", 49990, 47490.50],
            ["Samsung", "Galaxy A56 5G", 26999, 25649.05],
            ["Xiaomi", "Redmi Note 14 Pro+ 5G", 21999, 20899.05],
            ["Vivo", "Vivo V50", 27999, 26599.05],
        ];
        $updatePrice = $this->database->prepare(
            "UPDATE products SET regular_price = ?, price = ? WHERE brand = ? AND name = ?"
        );
        foreach ($sales as [$brand, $name, $regularPrice, $salePrice]) {
            $updatePrice->execute([$regularPrice, $salePrice, $brand, $name]);
        }
    }
}
