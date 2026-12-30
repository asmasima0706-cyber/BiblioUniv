<?php
require_once __DIR__ . "/includes/db.php";

$pageTitle = "Catalogue";
$activePage = "catalogue";

/* Récupérer les catégories */
$catStmt = $pdo->query("
    SELECT id, nom
    FROM categories
    ORDER BY nom ASC
");
$categories = $catStmt->fetchAll();

/* Récupérer les livres depuis la base de données */
$bookStmt = $pdo->query("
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
    ORDER BY l.date_ajout DESC, l.id DESC
");
$books = $bookStmt->fetchAll();

/* Préparer les données pour JavaScript */
$catalogueBooks = [];

foreach ($books as $book) {
    $catalogueBooks[] = [
        "id" => (int) $book["id"],
        "title" => $book["titre"],
        "author" => $book["auteur"],
        "category" => $book["categorie"] ?? "Uncategorized",
        "isbn" => $book["isbn"] ?? "",
        "available" => (int) $book["nb_disponibles"] > 0,
        "cover" => $book["couverture"] ?? ""
    ];
}

require __DIR__ . "/includes/header.php";
?>

<main class="container page-main">

    <div class="page-intro">
        <span class="eyebrow">THE COLLECTION</span>
        <h1>Find your next <em>read.</em></h1>
        <p>Search the collection and discover books for your studies and curiosity.</p>
    </div>

    <section class="catalogue-tools">

        <label class="search-box">
            <span>⌕</span>
            <input
                id="bookSearch"
                type="search"
                placeholder="Search by title, author or ISBN…"
                autocomplete="off"
            >
        </label>

        <label class="filter-label">
            <span>Category</span>
            <select id="categoryFilter">
                <option value="">All categories</option>

                <?php foreach ($categories as $category): ?>
                    <option value="<?= htmlspecialchars($category["nom"], ENT_QUOTES, "UTF-8") ?>">
                        <?= htmlspecialchars($category["nom"], ENT_QUOTES, "UTF-8") ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </label>

        <label class="filter-label">
            <span>Availability</span>
            <select id="availabilityFilter">
                <option value="">All books</option>
                <option value="available">Available</option>
                <option value="unavailable">Unavailable</option>
            </select>
        </label>

    </section>

    <div class="results-line">
        <span id="resultsCount">Loading books...</span>
        <span class="muted">9 books per page</span>
    </div>

    <div
        class="book-grid catalogue-grid"
        id="catalogueBooks"
        aria-live="polite"
    ></div>

    <nav
        class="pagination"
        id="pagination"
        aria-label="Catalogue pages"
    ></nav>

</main>

<script>
window.catalogueBooks = <?= json_encode(
    $catalogueBooks,
    JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_HEX_TAG
    | JSON_HEX_APOS
    | JSON_HEX_AMP
    | JSON_HEX_QUOT
) ?>;
</script>

<?php require __DIR__ . "/includes/footer.php"; ?>