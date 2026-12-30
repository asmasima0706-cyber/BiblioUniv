<?php
require_once __DIR__ . "/../includes/db.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

function reservationResponse(bool $success, string $message, int $status = 200): void {
    http_response_code($status);
    echo json_encode([
        "success" => $success,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    reservationResponse(false, "Invalid request method.", 405);
}

if (empty($_SESSION["user_id"])) {
    reservationResponse(false, "Please log in with your student account first.", 401);
}

if (($_SESSION["user_role"] ?? "") !== "etudiant") {
    reservationResponse(false, "Only students can reserve books.", 403);
}

$bookId = filter_input(INPUT_POST, "book_id", FILTER_VALIDATE_INT);
$token = $_POST["csrf_token"] ?? "";

if (!$bookId || $bookId <= 0) {
    reservationResponse(false, "Invalid book information.", 400);
}

if (!is_string($token) || empty($_SESSION["reservation_token"]) ||
    !hash_equals($_SESSION["reservation_token"], $token)) {
    reservationResponse(false, "Your session has expired. Refresh the page and try again.", 403);
}

$userId = (int) $_SESSION["user_id"];

try {
    $pdo->beginTransaction();

    // Lock the student row so simultaneous requests cannot bypass the limit.
    $student = $pdo->prepare("SELECT id, actif FROM utilisateurs WHERE id = :id FOR UPDATE");
    $student->execute(["id" => $userId]);
    $studentRow = $student->fetch();

    if (!$studentRow || (int) $studentRow["actif"] !== 1) {
        $pdo->rollBack();
        reservationResponse(false, "This student account is inactive.", 403);
    }

    // Lock the requested book and verify its current availability.
    $bookQuery = $pdo->prepare("SELECT id, nb_disponibles FROM livres WHERE id = :id FOR UPDATE");
    $bookQuery->execute(["id" => $bookId]);
    $book = $bookQuery->fetch();

    if (!$book) {
        $pdo->rollBack();
        reservationResponse(false, "This book could not be found.", 404);
    }

    if ((int) $book["nb_disponibles"] < 1) {
        $pdo->rollBack();
        reservationResponse(false, "This book is currently unavailable.", 409);
    }

    // A student cannot request a book already reserved or currently borrowed.
    $duplicate = $pdo->prepare("\n        SELECT id FROM reservations\n        WHERE utilisateur_id = :user_id AND livre_id = :book_id\n          AND statut IN ('en_attente', 'validee')\n        LIMIT 1\n    ");
    $duplicate->execute(["user_id" => $userId, "book_id" => $bookId]);
    if ($duplicate->fetch()) {
        $pdo->rollBack();
        reservationResponse(false, "You already have an active reservation for this book.", 409);
    }

    $borrowed = $pdo->prepare("\n        SELECT id FROM emprunts\n        WHERE utilisateur_id = :user_id AND livre_id = :book_id\n          AND statut IN ('en_cours', 'en_retard')\n        LIMIT 1\n    ");
    $borrowed->execute(["user_id" => $userId, "book_id" => $bookId]);
    if ($borrowed->fetch()) {
        $pdo->rollBack();
        reservationResponse(false, "You already have this book on loan.", 409);
    }

    // An overdue loan blocks any new reservation until it is returned.
    $overdue = $pdo->prepare("\n        SELECT id FROM emprunts\n        WHERE utilisateur_id = :user_id\n          AND date_retour_effective IS NULL\n          AND (statut = 'en_retard' OR (statut = 'en_cours' AND date_retour_prevue < CURDATE()))\n        LIMIT 1\n    ");
    $overdue->execute(["user_id" => $userId]);
    if ($overdue->fetch()) {
        $pdo->rollBack();
        reservationResponse(false, "You have an overdue loan. Return it before reserving another book.", 409);
    }

    // Maximum three combined active loans and pending/approved reservations.
    $activeCount = $pdo->prepare("\n        SELECT\n          (SELECT COUNT(*) FROM emprunts\n           WHERE utilisateur_id = :user_id_loan AND statut IN ('en_cours', 'en_retard'))\n          +\n          (SELECT COUNT(*) FROM reservations r\n           WHERE r.utilisateur_id = :user_id_res\n             AND r.statut IN ('en_attente', 'validee')\n             AND NOT EXISTS (\n               SELECT 1 FROM emprunts e\n               WHERE e.utilisateur_id = r.utilisateur_id\n                 AND e.livre_id = r.livre_id\n                 AND e.statut IN ('en_cours', 'en_retard')\n             ))\n          AS total_active\n    ");
    $activeCount->execute([
        "user_id_loan" => $userId,
        "user_id_res" => $userId
    ]);
    $activeTotal = (int) $activeCount->fetchColumn();

    if ($activeTotal >= 3) {
        $pdo->rollBack();
        reservationResponse(false, "You have reached the limit of three active loans and reservations.", 409);
    }

    $insert = $pdo->prepare("\n        INSERT INTO reservations (utilisateur_id, livre_id, date_reservation, statut)\n        VALUES (:user_id, :book_id, NOW(), 'en_attente')\n    ");
    $insert->execute(["user_id" => $userId, "book_id" => $bookId]);

    $pdo->commit();
    reservationResponse(true, "Your reservation request has been submitted successfully.");

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("BiblioUniv reservation AJAX error: " . $e->getMessage());
    reservationResponse(false, "An unexpected error occurred. Please try again.", 500);
}
