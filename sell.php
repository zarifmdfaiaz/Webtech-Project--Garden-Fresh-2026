<?php
session_start();
require_once "DatabaseConnection.php";
require_once "Model/Product.php";
$db = new DatabaseConnection();
$connection = $db->openConnection();
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }
$success_message = "";
$server_error = "";

if (isset($_SESSION["message"])) {
    $success_message = $_SESSION["message"];
    unset($_SESSION["message"]);
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fruit_name = trim($_POST["fruit_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $quantity = filter_var($_POST["quantity"] ?? "", FILTER_VALIDATE_INT);
    $price = filter_var($_POST["price"] ?? "", FILTER_VALIDATE_FLOAT);
    $description = trim($_POST["description"] ?? "");
    $seller_name = trim($_POST["seller_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $seller_email = trim($_POST["seller_email"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $agree = isset($_POST["terms"]);
    $errors = [];
    if ($fruit_name === "") $errors[] = "Fruit name is required.";
    if (!in_array($category, ["Citrus", "Tropical", "Berries", "Other"], true)) $errors[] = "Choose a valid category.";
    if ($quantity === false || $quantity < 1) $errors[] = "Quantity must be a whole number greater than zero.";
    if ($price === false || $price <= 0) $errors[] = "Price must be greater than zero.";
    if ($description === "" || $seller_name === "" || $phone === "" || $location === "") $errors[] = "Please complete all required fields.";
    if (!filter_var($seller_email, FILTER_VALIDATE_EMAIL)) $errors[] = "Enter a valid seller email.";
    if (!$agree) $errors[] = "Please accept the confirmation checkbox.";
    $image_path = "";
    if (!isset($_FILES["fruit_picture"]) || $_FILES["fruit_picture"]["error"] !== UPLOAD_ERR_OK) {
        $errors[] = "Please choose a product picture.";
    } else {
        $file = $_FILES["fruit_picture"];
        if ($file["size"] > 3 * 1024 * 1024) $errors[] = "Image size must be 3 MB or less.";
        $image_info = @getimagesize($file["tmp_name"]);
        $mime = $image_info ? $image_info["mime"] : "";
        $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
        if (!isset($allowed[$mime])) $errors[] = "Only JPG, PNG and WEBP images are allowed.";
        if (empty($errors)) {
            if (!is_dir("uploads")) mkdir("uploads", 0755, true);
            $new_name = uniqid("product_", true) . "." . $allowed[$mime];
            if (move_uploaded_file($file["tmp_name"], "uploads/" . $new_name)) $image_path = "uploads/" . $new_name;
            else $errors[] = "Could not save the uploaded image.";
        }
    }
    if (empty($errors)) {
        $product = new Product();
        if ($product->addProduct($connection, $fruit_name, $category, $quantity, $price, $description, $seller_name, $phone, $seller_email, $location, $image_path)) {
            $_SESSION["message"] = "Your fruit has been saved successfully.";
            header("Location: sell.php");
            exit;
        } else {
            $server_error = "Could not save product. Please check the database tables.";
            if ($image_path !== "" && file_exists($image_path)) unlink($image_path);
        }
    } else {
        $server_error = implode(" ", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garden Fresh | Sell Fruits</title>
    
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
    <script src="js/data.js" defer></script>
    <script src="js/main.js" defer></script>
    <script src="js/sell.js" defer></script>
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
                <a class="active" href="sell.php">Sell Fruits</a>
                <a href="cart.php">Cart</a>
                <a href="about.html">About</a>
                <a href="contact.php">Contact</a>
                
            </nav>
        </div>
    </header>

    <main class="container section">
        <div class="section-heading">
            <h1>Sell Your Fruits</h1>
            <p>Enter the details below to add your fruit to the current listing.</p>
            <?php if (isset($success_message)): ?><p class="success-message"><?= e($success_message) ?></p><?php endif; ?>
            <?php if (isset($server_error)): ?><p class="error"><?= e($server_error) ?></p><?php endif; ?>
        </div>

        <!-- PHP: handle this form later -->
        <form id="sellForm" class="form-card" method="POST" action="sell.php" enctype="multipart/form-data" onsubmit="return checkSellForm()">
            <fieldset>
                <legend>Fruit Information</legend>

                <div class="form-group">
                    <label for="fruitName">Fruit name *</label>
                    <input type="text" id="fruitName" name="fruit_name" required>
                    <span class="error" id="fruitNameError"></span>
                </div>

                <div class="form-group">
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <option value="">Choose a category</option>
                        <option value="Citrus">Citrus</option>
                        <option value="Tropical">Tropical</option>
                        <option value="Berries">Berries</option>
                        <option value="Other">Other</option>
                    </select>
                    <span class="error" id="categoryError"></span>
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity (kg) *</label>
                    <input type="number" id="quantity" name="quantity" min="1" required>
                    <span class="error" id="quantityError"></span>
                </div>

                <div class="form-group">
                    <label for="price">Asking price (Tk per kg) *</label>
                    <input type="number" id="price" name="price" min="0" step="0.01" required>
                    <span class="error" id="priceError"></span>
                </div>

                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="4" required></textarea>
                    <span class="error" id="descriptionError"></span>
                </div>
            </fieldset>

            <fieldset>
                <legend>Seller Information</legend>

                <div class="form-group">
                    <label for="sellerName">Seller name *</label>
                    <input type="text" id="sellerName" name="seller_name" required>
                    <span class="error" id="sellerNameError"></span>
                </div>

                <div class="form-group">
                    <label for="phone">Phone number *</label>
                    <input type="text" id="phone" name="phone" required>
                    <span class="error" id="phoneError"></span>
                </div>

                <div class="form-group">
                    <label for="sellerEmail">Email address *</label>
                    <input type="email" id="sellerEmail" name="seller_email" required>
                    <span class="error" id="sellerEmailError"></span>
                </div>

                <div class="form-group">
                    <label for="location">Location *</label>
                    <input type="text" id="location" name="location" required>
                    <span class="error" id="locationError"></span>
                </div>

                <div class="form-group">
                    <label for="fruitPicture">Fruit picture *</label>
                    <input type="file" id="fruitPicture" name="fruit_picture" accept="image/jpeg,image/png,image/webp" required
                           accept="image/*">
                    <span class="error" id="pictureError"></span>
                    <img id="picturePreview" class="picture-preview"
                         alt="Preview of the selected fruit">
                </div>
            </fieldset>

            <div class="form-group checkbox-group">
                <input type="checkbox" id="terms" name="terms" value="yes">
                <label for="terms">I confirm that the information is correct.</label>
                <span class="error" id="termsError"></span>
            </div>

            <p id="sellMessage" class="success-message" aria-live="polite"></p>

            <div class="form-buttons">
                <button type="submit" class="button">List Fruit</button>
                <button type="reset" class="button button-light">Reset Form</button>
            </div>
        </form>
    </main>

    <footer class="site-footer">
        <div class="container footer-content">
            <p><strong>Garden Fresh</strong> — A online fruit marketplace.</p>
            <p>&copy; 2026 Garden Fresh.</p>
        </div>
    </footer>
</body>
</html>
