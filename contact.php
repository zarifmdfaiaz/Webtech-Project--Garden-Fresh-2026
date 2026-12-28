<?php
require_once "DatabaseConnection.php";
$db = new DatabaseConnection();
$connection = $db->openConnection();
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }
$success_message = "";
$server_error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $message = trim($_POST["message"] ?? "");
    $errors = [];
    if ($name === "") $errors[] = "Name is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Enter a valid email.";
    if ($message === "") $errors[] = "Message is required.";
    if (empty($errors)) {
        $statement = $connection->prepare("INSERT INTO contacts (name, email, message) VALUES (?, ?, ?)");
        $statement->bind_param("sss", $name, $email, $message);
        if ($statement->execute()) $success_message = "Your message has been saved. Thank you for contacting us.";
        else $server_error = "Could not save your message.";
        $statement->close();
    } else $server_error = implode(" ", $errors);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garden Fresh | Contact</title>
    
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
    <script src="js/contact.js" defer></script>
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
                <a href="cart.php">Cart</a>
                <a href="about.html">About</a>
                <a class="active" href="contact.php">Contact</a>
                
            </nav>
        </div>
    </header>

    <main class="container section">
        <div class="section-heading">
            <h1>Contact Us</h1>
            <p>Send us a message using the form below.</p>
            <?php if ($success_message !== ""): ?><p class="success-message"><?= e($success_message) ?></p><?php endif; ?>
            <?php if ($server_error !== ""): ?><p class="error"><?= e($server_error) ?></p><?php endif; ?>
        </div>

        <div class="contact-layout">
            <section class="content-card">
                <h2>Contact Information</h2>
                <p><strong>Website:</strong> Garden Fresh</p>
                <p><strong>Location:</strong> Dhaka, Bangladesh</p>
                <p>
                    <strong>Email:</strong>
                    <a href="mailto:hello@gardenfresh.example">
                        hello@gardenfresh.example
                    </a>
                </p>
                <p class="note">
                    Enjoy fresh fruits from the comfort of your home. We are here to assist you with any inquiries or support you may need.
                </p>
            </section>

            <!-- PHP: handle this form later -->
            <form id="contactForm" class="form-card" method="POST" action="contact.php"
                  onsubmit="return checkContactForm()">
                <fieldset>
                    <legend>Send a Message</legend>

                    <div class="form-group">
                        <label for="contactName">Your name *</label>
                        <input type="text" id="contactName" name="name" required>
                        <span class="error" id="contactNameError"></span>
                    </div>

                    <div class="form-group">
                        <label for="contactEmail">Your email *</label>
                        <input type="email" id="contactEmail" name="email" required>
                        <span class="error" id="contactEmailError"></span>
                    </div>

                    <div class="form-group">
                        <label for="contactMessage">Message *</label>
                        <textarea id="contactMessage" name="message" required
                                  rows="5"></textarea>
                        <span class="error" id="contactMessageError"></span>
                    </div>

                    <p id="contactSuccess" class="success-message"
                       aria-live="polite"></p>

                    <div class="form-buttons">
                        <button type="submit" class="button">Send Message</button>
                        <button type="reset" class="button button-light">Reset</button>
                    </div>
                </fieldset>
            </form>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-content">
            <p><strong>Garden Fresh</strong> — A online fruit marketplace.</p>
            <p>&copy; 2026 Garden Fresh.</p>
        </div>
    </footer>
</body>
</html>
