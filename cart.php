<?php
session_start();
require_once "DatabaseConnection.php";
$db = new DatabaseConnection();
$connection = $db->openConnection();
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }
$order_message = "";
$order_error = "";

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

if (isset($_POST["update_cart"])) {
    $item_index = (int)($_POST["item_index"] ?? -1);
    $new_quantity = (int)($_POST["quantity"] ?? 0);

    if (isset($_SESSION["cart"][$item_index]) && $new_quantity > 0) {
        $_SESSION["cart"][$item_index]["quantity"] = $new_quantity;
    }

    header("Location: cart.php");
    exit;
}

if (isset($_POST["remove_cart"])) {
    $item_index = (int)($_POST["item_index"] ?? -1);

    if (isset($_SESSION["cart"][$item_index])) {
        array_splice($_SESSION["cart"], $item_index, 1);
    }

    header("Location: cart.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["customer_name"])) {
    $customer_name = trim($_POST["customer_name"] ?? "");
    $customer_phone = trim($_POST["customer_phone"] ?? "");
    $delivery_address = trim($_POST["delivery_address"] ?? "");
    $delivery_area = trim($_POST["delivery_area"] ?? "");
    $payment_method = trim($_POST["payment_method"] ?? "COD");
    $items = $_SESSION["cart"];
    $allowed_payments = ["COD", "bKash", "Nagad", "Rocket", "Visa"];
    if ($customer_name === "" || $customer_phone === "" || $delivery_address === "" || $delivery_area === "") $order_error = "Please complete all delivery information.";
    elseif (!preg_match('/^01[3-9][0-9]{8}$/', $customer_phone)) $order_error = "Enter a valid Bangladeshi phone number.";
    elseif (!in_array($payment_method, $allowed_payments, true)) $order_error = "Choose a valid payment method.";
    elseif (!is_array($items) || count($items) === 0) $order_error = "Your cart is empty.";
    else {
        $subtotal = 0;
        foreach ($items as $item) {
            $p = isset($item["price"]) ? (float)$item["price"] : 0;
            $q = isset($item["quantity"]) ? (int)$item["quantity"] : 0;
            if ($p <= 0 || $q < 1 || $q > 1000) { $order_error = "Invalid cart item."; break; }
            $subtotal += $p * $q;
        }
        if ($order_error === "") {
            $delivery_fee = 60;
            $total = $subtotal + $delivery_fee;
            $statement = $connection->prepare("INSERT INTO orders (customer_name, customer_phone, delivery_address, delivery_area, payment_method, subtotal, delivery_fee, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $statement->bind_param("sssssddd", $customer_name, $customer_phone, $delivery_address, $delivery_area, $payment_method, $subtotal, $delivery_fee, $total);
            if ($statement->execute()) {
                $order_id = $statement->insert_id;
                $statement->close();
                $item_statement = $connection->prepare("INSERT INTO order_items (order_id, fruit_name, price, quantity, seller_name, image_path) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($items as $item) {
                    $item_name = (string)($item["name"] ?? "Fruit");
                    $item_price = (float)$item["price"];
                    $item_quantity = (int)$item["quantity"];
                    $item_seller = (string)($item["seller"] ?? "Local Seller");
                    $item_image = (string)($item["image"] ?? "");
                    $item_statement->bind_param("isdiss", $order_id, $item_name, $item_price, $item_quantity, $item_seller, $item_image);
                    $item_statement->execute();
                }
                $item_statement->close();
                $_SESSION["cart"] = [];
                $_SESSION["message"] = "Order #" . $order_id . " saved successfully. Thank you for choosing Garden Fresh!";
                header("Location: cart.php");
                exit;
            } else { $order_error = "Could not save the order."; $statement->close(); }
        }
    }
}

if (isset($_SESSION["message"])) {
    $order_message = $_SESSION["message"];
    unset($_SESSION["message"]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Garden Fresh | Checkout</title>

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

    <script>window.sessionCart = <?= json_encode($_SESSION["cart"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
    <script src="js/data.js" defer></script>
    <script src="js/main.js" defer></script>
    <script src="js/cart.js" defer></script>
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
                <a href="buy.php">Buy Fruits</a>
                <a href="sell.php">Sell Fruits</a>
                <a class="active" href="cart.php">Cart</a>
                <a href="about.html">About</a>
                <a href="contact.php">Contact</a>
            </nav>

        </div>
    </header>

    <main class="container section">

        <div class="section-heading">
            <h1>Checkout</h1>
            <p>Review your fruits and enter your delivery information.</p>
            <?php if ($order_message !== ""): ?><p class="success-message"><?= e($order_message) ?></p><?php endif; ?>
            <?php if ($order_error !== ""): ?><p class="error"><?= e($order_error) ?></p><?php endif; ?>
        </div>

        <div class="contact-layout">

            <section class="content-card">
                <h2>Order Summary</h2>

                <div id="cartItems"></div>

                <hr>

                <p>
                    Subtotal:
                    Tk <span id="cartSubtotal">0.00</span>
                </p>

                <p>
                    Delivery Fee:
                    Tk <span id="deliveryFee">0.00</span>
                </p>

                <h2>
                    Total:
                    Tk <span id="cartTotal">0.00</span>
                </h2>

                <a href="buy.php" class="button button-light">
                    Continue Shopping
                </a>
            </section>

            <form id="checkoutForm" class="form-card" method="POST" action="cart.php">

                <fieldset>
                    <legend>Delivery Information</legend>

                    <div class="form-group">
                        <label for="customerName">Full Name *</label>
                        <input
                            type="text"
                            id="customerName"
                            name="customer_name"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="customerPhone">Phone Number *</label>
                        <input
                            type="tel"
                            id="customerPhone"
                            name="customer_phone"
                            placeholder="01XXXXXXXXX"
                            pattern="01[3-9][0-9]{8}"
                            title="Enter a valid 11-digit Bangladeshi mobile number."
                            autocomplete="tel"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="deliveryAddress">Delivery Address *</label>
                        <textarea
                            id="deliveryAddress"
                            name="delivery_address"
                            rows="3"
                            autocomplete="street-address"
                            required
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <label for="deliveryArea">City or Area *</label>
                        <input
                            type="text"
                            id="deliveryArea"
                            name="delivery_area"
                            autocomplete="address-level2"
                            required
                        >
                    </div>

                </fieldset>

                <fieldset class="payment-section">
                    <legend>Payment Method</legend>

                    <label class="payment-choice" for="cod">
                        <input
                            type="radio"
                            id="cod"
                            name="payment_method"
                            value="COD"
                            checked
                        >
                        <span>Cash on Delivery (COD)</span>
                    </label>

                    <label class="payment-choice" for="bkash">
                        <input
                            type="radio"
                            id="bkash"
                            name="payment_method"
                            value="bKash"
                        >
                        <img
                            src="https://commons.wikimedia.org/wiki/Special:FilePath/Bkash.webp"
                            alt="bKash logo"
                            class="payment-logo"
                        >
                        <span>bKash</span>
                    </label>

                    <label class="payment-choice" for="nagad">
                        <input
                            type="radio"
                            id="nagad"
                            name="payment_method"
                            value="Nagad"
                        >
                        <img
                            src="https://logotyp.us/file/nagad.svg"
                            alt="Nagad logo"
                            class="payment-logo"
                        >
                        <span>Nagad</span>
                    </label>

                    <label class="payment-choice" for="rocket">
                        <input
                            type="radio"
                            id="rocket"
                            name="payment_method"
                            value="Rocket"
                        >
                        <img
                            src="https://commons.wikimedia.org/wiki/Special:FilePath/Rocket_mobile_banking_logo.svg"
                            alt="Rocket logo"
                            class="payment-logo"
                        >
                        <span>Rocket</span>
                    </label>

                    <label class="payment-choice" for="visa">
                        <input
                            type="radio"
                            id="visa"
                            name="payment_method"
                            value="Visa"
                        >
                        <img
                            src="https://commons.wikimedia.org/wiki/Special:FilePath/Visa_2021.svg"
                            alt="Visa logo"
                            class="payment-logo"
                        >
                        <span>Debit or Credit Card</span>
                    </label>

                </fieldset>

                <p
                    id="orderMessage"
                    class="success-message"
                    aria-live="polite"
                ></p>

                <button type="submit" class="button">
                    Confirm Order
                </button>

            </form>

        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-content">
            <p><strong>Garden Fresh</strong> — An online fruit marketplace.</p>
            <p>&copy; 2026 Garden Fresh.</p>
        </div>
    </footer>

</body>
</html>
