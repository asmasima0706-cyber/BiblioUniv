<?php
require_once __DIR__ . "/../includes/db.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed."]);
    exit;
}

$email = trim($_POST["email"] ?? "");
$matricule = trim($_POST["matricule"] ?? "");

if ($email === "" && $matricule === "") {
    echo json_encode([
        "success" => true,
        "emailAvailable" => null,
        "matriculeAvailable" => null
    ]);
    exit;
}

$emailAvailable = null;
$matriculeAvailable = null;

try {
    if ($email !== "") {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailAvailable = null;
        } else {
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email LIMIT 1");
            $stmt->execute(["email" => $email]);
            $emailAvailable = !$stmt->fetch();
        }
    }

    if ($matricule !== "") {
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE matricule = :matricule LIMIT 1");
        $stmt->execute(["matricule" => $matricule]);
        $matriculeAvailable = !$stmt->fetch();
    }

    echo json_encode([
        "success" => true,
        "emailAvailable" => $emailAvailable,
        "matriculeAvailable" => $matriculeAvailable
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Unable to verify these details right now."]);
}
