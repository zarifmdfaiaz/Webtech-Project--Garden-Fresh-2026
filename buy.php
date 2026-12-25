<?php
session_start();

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

if (isset($_POST["add_to_cart"])) {
    $fruit_name = trim($_POST["name"] ?? "");
    $fruit_price = (float)($_POST["price"] ?? 0);
    $fruit_quantity = (int)($_POST["quantity"] ?? 0);
    $fruit_seller = trim($_POST["seller"] ?? "Local Seller");
    $fruit_image = trim($_POST["image"] ?? "");

    if ($fruit_name != "" && $fruit_price > 0 && $fruit_quantity > 0) {
        $found = false;

        for ($i = 0; $i < count($_SESSION["cart"]); $i++) {
            if ($_SESSION["cart"][$i]["name"] == $fruit_name) {
                $_SESSION["cart"][$i]["quantity"] += $fruit_quantity;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $_SESSION["cart"][] = [
                "name" => $fruit_name,
                "price" => $fruit_price,
                "quantity" => $fruit_quantity,
                "seller" => $fruit_seller,
                "image" => $fruit_image
            ];
        }

        $_SESSION["message"] = $fruit_name . " added to your cart successfully.";

        if (isset($_POST["buy_now"])) {
            header("Location: cart.php");
        } else {
            header("Location: buy.php");
        }
        exit;
    }
}

$buy_message = "";
if (isset($_SESSION["message"])) {
    $buy_message = $_SESSION["message"];
    unset($_SESSION["message"]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garden Fresh | Buy Fruits</title>
    
<link rel="icon" type="image/png" href="css/image/garden-fresh-logo.png">

    <link rel="stylesheet" href="css/01-base.css">
<link rel="stylesheet" href="css/02-header-nav.css">
<link rel="stylesheet" href="css/03-buttons.css">
<link rel="stylesheet" href="css/04-home.css">
<link rel="stylesheet" href="css/05-fruit-cards.css">
<link rel="stylesheet" href="css/06-forms-filter.css">
<link rel="stylesheet" href="css/07-cart.css">
<link rel="stylesheet" href="css/08-payment.css">
<link rel="stylesheet" href="css/09-content.css">
<link rel="stylesheet" href="css/10-contact.css">
<link rel="stylesheet" href="css/11-about.css">
<link rel="stylesheet" href="css/12-footer.css">
<link rel="stylesheet" href="css/13-responsive.css">
<link rel="stylesheet" href="css/14-logo.css">
    <?php
require_once "DatabaseConnection.php";
require_once "Model/Product.php";
$db = new DatabaseConnection();
$connection = $db->openConnection();
$product_model = new Product();
$db_products = $product_model->getProducts($connection);
$product_array = [];
if ($db_products) {
    while ($row = $db_products->fetch_assoc()) {
        $product_array[] = ["name" => $row["fruit_name"], "price" => (float)$row["price"], "seller" => $row["seller_name"], "location" => $row["location"], "image" => $row["image_path"], "description" => $row["description"], "category" => $row["category"]];
    }
}
?>
        <script>window.databaseFruits = <?= json_encode($product_array, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
    <script src="js/data.js" defer></script>
    <script src="js/main.js" defer></script>
    <script src="js/buy.js" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="container header-content">
           

<a class="logo" href="index.html" aria-label="Garden Fresh Home">
    <img src="css/image/garden-fresh-logo.png" alt="Garden Fresh Logo">
    <span>Garden Fresh</span>
</a>


            <nav>
                <a href="index.html">Home</a>
                <a class="active" href="buy.php">Buy Fruits</a>
                <a href="sell.php">Sell Fruits</a>
                <a href="cart.php">Cart</a>
                <a href="about.html">About</a>
                <a href="contact.php">Contact</a>
               
            </nav>
        </div>
    </header>

    <main class="container section">
        <div class="section-heading">
            <h1>Buy Fresh Fruits</h1>
            <p>Choose fresh fruits from sellers across Bangladesh.</p>
        </div>

        <div class="filter-area">
            <div class="form-group">
                <label for="searchFruit">Search by fruit name</label>
                <input
                    type="search"
                    id="searchFruit"
                    placeholder="Example: Mango"
                >
            </div>

            <div class="form-group">
                <label for="maxPrice">Maximum price (Tk per kg)</label>
                <input
                    type="number"
                    id="maxPrice"
                    min="0"
                    step="any"
                    placeholder="Enter maximum price"
                >
            </div>

            <div class="form-group">
                <label for="sortPrice">Sort by price</label>
                <select id="sortPrice">
                    <option value="default">Default order</option>
                    <option value="low">Lowest first</option>
                    <option value="high">Highest first</option>
                </select>
            </div>
        </div>

        <p
            id="buyMessage"
            class="success-message"
            aria-live="polite"
        ><?= htmlspecialchars($buy_message, ENT_QUOTES, "UTF-8") ?></p>

        <div id="fruitListings" class="fruit-grid"></div>
    </main>

    <footer class="site-footer">
        <div class="container footer-content">
            <p><strong>Garden Fresh</strong> — An online fruit marketplace.</p>
            <p>&copy; 2026 Garden Fresh.</p>
        </div>
    </footer>
</body>
</html>
