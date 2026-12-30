<?php
require_once __DIR__ . "/../includes/db.php";

header("Content-Type: application/json; charset=utf-8");

function jsonResponse(bool $success, string $message, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(["success" => $success, "message" => $message]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    jsonResponse(false, "Method not allowed.", 405);
}

if (!isset($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    jsonResponse(false, "You are not authorized to perform this action.", 403);
}

$token = $_POST["token"] ?? "";
if (empty($_SESSION["book_token"]) || !is_string($token) || !hash_equals($_SESSION["book_token"], $token)) {
    jsonResponse(false, "Invalid request token. Refresh the page and try again.", 403);
}

$id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    jsonResponse(false, "Invalid book.", 400);
}

try {
    $check = $pdo->prepare("SELECT id, titre FROM livres WHERE id = ?");
    $check->execute([$id]);
    $book = $check->fetch(PDO::FETCH_ASSOC);

    if (!$book) {
        jsonResponse(false, "Book not found.", 404);
    }

    $records = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM reservations WHERE livre_id = ?) +
            (SELECT COUNT(*) FROM emprunts WHERE livre_id = ?)
    ");
    $records->execute([$id, $id]);

    if ((int)$records->fetchColumn() > 0) {
        jsonResponse(false, "This book cannot be deleted because it has reservation or loan records.", 409);
    }

    $delete = $pdo->prepare("DELETE FROM livres WHERE id = ?");
    $delete->execute([$id]);

    if ($delete->rowCount() !== 1) {
        jsonResponse(false, "Book could not be deleted.", 409);
    }

    jsonResponse(true, "Book deleted successfully.");
} catch (Throwable $e) {
    jsonResponse(false, "A server error occurred while deleting the book.", 500);
}
