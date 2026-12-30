
<?php
require_once __DIR__ . "/../includes/db.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function contactJson(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    contactJson(405, [
        "success" => false,
        "message" => "Method not allowed."
    ]);
}

// CSRF verification
$sessionToken = $_SESSION["contact_token"] ?? "";
$submittedToken = $_POST["token"] ?? "";

if (
    !is_string($sessionToken) ||
    $sessionToken === "" ||
    !is_string($submittedToken) ||
    !hash_equals($sessionToken, $submittedToken)
) {
    contactJson(403, [
        "success" => false,
        "message" => "Your session expired. Refresh the page and try again."
    ]);
}

// Get form data
$nom = trim((string)($_POST["nom"] ?? ""));
$email = trim((string)($_POST["email"] ?? ""));
$sujet = trim((string)($_POST["sujet"] ?? ""));
$message = trim((string)($_POST["message"] ?? ""));

// Validation
if ($nom === "" || mb_strlen($nom) > 150) {
    contactJson(422, [
        "success" => false,
        "message" => "Please enter your full name."
    ]);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    contactJson(422, [
        "success" => false,
        "message" => "Please enter a valid email address."
    ]);
}

if ($sujet === "" || mb_strlen($sujet) > 200) {
    contactJson(422, [
        "success" => false,
        "message" => "Please enter a subject."
    ]);
}

if ($message === "" || mb_strlen($message) > 10000) {
    contactJson(422, [
        "success" => false,
        "message" => "Please enter your message."
    ]);
}

// Save message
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

    // Generate a new CSRF token
    $_SESSION["contact_token"] = bin2hex(random_bytes(32));

    contactJson(200, [
        "success" => true,
        "message" => "Your message has been sent successfully. Our library team will contact you soon.",
        "token" => $_SESSION["contact_token"]
    ]);

} catch (Throwable $e) {

    error_log("BiblioUniv contact AJAX error: " . $e->getMessage());

    contactJson(500, [
        "success" => false,
        "message" => "Your message could not be sent. Please try again later."
    ]);
}
