<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/db.php";

header("Content-Type: application/json; charset=utf-8");

try {
    $query = trim((string)($_GET["q"] ?? ""));
    $category = trim((string)($_GET["category"] ?? ""));
    $availability = trim((string)($_GET["availability"] ?? ""));
    $page = max(1, (int)($_GET["page"] ?? 1));
    $perPage = 9;

    if (!in_array($availability, ["", "available", "unavailable"], true)) {
        $availability = "";
    }

    $where = [];
    $params = [];

    if ($query !== "") {
        $where[] = "(l.titre LIKE :q_title OR l.auteur LIKE :q_author OR l.isbn LIKE :q_isbn)";
        $search = "%" . $query . "%";
        $params[":q_title"] = $search;
        $params[":q_author"] = $search;
        $params[":q_isbn"] = $search;
    }

    if ($category !== "") {
        $where[] = "c.nom = :category";
        $params[":category"] = $category;
    }

    if ($availability === "available") {
        $where[] = "l.nb_disponibles > 0";
    } elseif ($availability === "unavailable") {
        $where[] = "l.nb_disponibles <= 0";
    }

    $whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM livres l
        LEFT JOIN categories c ON c.id = l.categorie_id
        $whereSql
    ");
    $countStmt->execute($params);
    $totalBooks = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($totalBooks / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT
            l.id,
            l.titre,
            l.auteur,
            l.isbn,
            l.couverture,
            l.nb_disponibles,
            c.nom AS categorie
        FROM livres l
        LEFT JOIN categories c ON c.id = l.categorie_id
        $whereSql
        ORDER BY l.date_ajout DESC, l.id DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(":limit", $perPage, PDO::PARAM_INT);
    $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();

    $books = [];
    foreach ($stmt->fetchAll() as $book) {
        $books[] = [
            "id" => (int)$book["id"],
            "title" => $book["titre"],
            "author" => $book["auteur"],
            "category" => $book["categorie"] ?? "Uncategorized",
            "isbn" => $book["isbn"] ?? "",
            "available" => (int)$book["nb_disponibles"] > 0,
            "cover" => $book["couverture"] ?? ""
        ];
    }

    echo json_encode([
        "success" => true,
        "books" => $books,
        "total" => $totalBooks,
        "page" => $page,
        "totalPages" => $totalPages,
        "perPage" => $perPage
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    error_log("Catalogue AJAX: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to load catalogue books."
    ]);
}
