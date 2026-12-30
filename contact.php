
<?php
require_once __DIR__ . "/includes/db.php";

$pageTitle = "Contact";
$activePage = "contact";

$errors = [];
$success = false;

// CSRF token
if (empty($_SESSION["contact_token"])) {
    $_SESSION["contact_token"] = bin2hex(random_bytes(32));
}

// Process contact form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["contact_token"], $token)
    ) {
        $errors[] = "Invalid request. Please refresh the page and try again.";

    } else {

        $nom = trim($_POST["nom"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $sujet = trim($_POST["sujet"] ?? "");
        $message = trim($_POST["message"] ?? "");

        // Validation
        if ($nom === "") {
            $errors[] = "Please enter your full name.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        if ($sujet === "") {
            $errors[] = "Please enter a subject.";
        }

        if ($message === "") {
            $errors[] = "Please enter your message.";
        }

        if (empty($errors)) {

            try {

                $stmt = $pdo->prepare("
                    INSERT INTO messages
                    (nom, email, sujet, message, date_envoi, lu)
                    VALUES (?, ?, ?, ?, NOW(), 0)
                ");

                $stmt->execute([
                    $nom,
                    $email,
                    $sujet,
                    $message
                ]);

                // Redirect after successful submission
                $_SESSION["contact_success"] = true;

                // Generate a new token
                $_SESSION["contact_token"] = bin2hex(random_bytes(32));

                header("Location: " . BASE_URL . "contact.php?sent=1");
                exit;

            } catch (PDOException $e) {

                $errors[] = "Your message could not be sent. Please try again later.";
            }
        }
    }
}

// Success message
if (isset($_GET["sent"]) && $_GET["sent"] === "1") {

    if (!empty($_SESSION["contact_success"])) {
        $success = true;
        unset($_SESSION["contact_success"]);
    }
}

require __DIR__ . "/includes/header.php";
?>

<main class="container page-main">

    <div class="page-intro">
        <span class="eyebrow">WE ARE HERE TO HELP</span>

        <h1>
            Let’s start a <em>conversation.</em>
        </h1>

        <p>
            Questions about the collection or library services?
            Send us a message.
        </p>
    </div>

    <div class="contact-layout">

        <!-- CONTACT INFORMATION -->
        <div class="contact-aside">

            <span class="eyebrow">BIBLIOUNIV</span>

            <h2>
                Good questions<br>
                deserve <em>good answers.</em>
            </h2>

            <p>
                Our library team will be happy to help you
                with your enquiry.
            </p>

            <div class="contact-detail">
                <span>✉</span>

                <div>
                    <small>EMAIL</small>
                    <strong>library@example.edu</strong>
                </div>
            </div>

            <div class="contact-detail">
                <span>⌖</span>

                <div>
                    <small>LOCATION</small>
                    <strong>University Library</strong>
                </div>
            </div>

        </div>

        <!-- CONTACT FORM -->
        <form
            class="form-card"
            id="contactMessageForm"
            method="POST"
            action="<?php echo BASE_URL; ?>contact.php"
        >

            <input
                type="hidden"
                name="token"
                value="<?php echo htmlspecialchars($_SESSION["contact_token"]); ?>"
            >

            <?php if ($success): ?>

                <div class="alert alert-success">
                    Your message has been sent successfully.
                    Our library team will contact you soon.
                </div>

            <?php endif; ?>

            <?php if (!empty($errors)): ?>

                <div class="alert alert-error">

                    <?php foreach ($errors as $error): ?>

                        <p>
                            <?php echo htmlspecialchars($error); ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <label>
                Full name

                <input
                    type="text"
                    name="nom"
                    required
                    maxlength="150"
                    placeholder="Your name"
                    value="<?php echo htmlspecialchars($_POST["nom"] ?? ""); ?>"
                >
            </label>

            <label>
                Email address

                <input
                    type="email"
                    name="email"
                    required
                    maxlength="150"
                    placeholder="name@example.com"
                    value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                >
            </label>

            <label>
                Subject

                <input
                    type="text"
                    name="sujet"
                    required
                    maxlength="200"
                    placeholder="How can we help?"
                    value="<?php echo htmlspecialchars($_POST["sujet"] ?? ""); ?>"
                >
            </label>

            <label>
                Message

                <textarea
                    name="message"
                    rows="5"
                    required
                    placeholder="Write your message..."
                ><?php echo htmlspecialchars($_POST["message"] ?? ""); ?></textarea>

            </label>

            <button
                class="btn btn-primary"
                type="submit"
            >
                Send message ↗
            </button>

            <p class="form-feedback" aria-live="polite"></p>

        </form>

    </div>

</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
