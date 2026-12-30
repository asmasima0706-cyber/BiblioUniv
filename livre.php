<?php
require_once __DIR__ . "/includes/db.php";

$pageTitle = "Book details";
$activePage = "catalogue";

function bookEscape($value) {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

/* Vérifier l'identifiant du livre */
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

$book = null;
$reservationMessage = "";
$reservationType = "";

/* Créer un token CSRF pour la réservation AJAX */
if (empty($_SESSION["reservation_token"])) {
    $_SESSION["reservation_token"] = bin2hex(random_bytes(32));
}

/* Récupérer les informations du livre */
if ($id && $id > 0) {

    $stmt = $pdo->prepare("
        SELECT
            l.id,
            l.titre,
            l.auteur,
            l.editeur,
            l.annee,
            l.isbn,
            l.resume,
            l.couverture,
            l.nb_exemplaires,
            l.nb_disponibles,
            c.nom AS categorie
        FROM livres l
        LEFT JOIN categories c
            ON c.id = l.categorie_id
        WHERE l.id = :id
        LIMIT 1
    ");

    $stmt->execute(["id" => $id]);
    $book = $stmt->fetch();
}

require __DIR__ . "/includes/header.php";
?>

<main class="container page-main">

    <a class="back-link" href="catalogue.php">
        ← Back to catalogue
    </a>

    <?php if (!$book): ?>

        <section class="page-intro">
            <span class="eyebrow">BOOK DETAILS</span>
            <h1>Book not <em>found.</em></h1>
            <p>The requested book does not exist or the link is invalid.</p>

            <a href="catalogue.php" class="btn btn-primary">
                Return to catalogue
            </a>
        </section>

    <?php else: ?>

        <?php
        $available = (int) $book["nb_disponibles"] > 0;

        $cover = trim($book["couverture"] ?? "");

        if ($cover === "") {
            $cover = "assets/img/books/default-book.jpg";
        }
        ?>

        <section class="detail-layout" id="bookDetail">

            <div class="detail-cover">

                <img
                    src="<?= bookEscape($cover) ?>"
                    alt="Cover image for <?= bookEscape($book["titre"]) ?>"
                    onerror="this.onerror=null;this.src='assets/img/books/default-book.jpg';"
                >

            </div>

            <div class="detail-copy">

                <span class="eyebrow">BOOK DETAILS</span>

                <h1>
                    <?= bookEscape($book["titre"]) ?>
                </h1>

                <p class="lead">
                    <?= !empty($book["resume"])
                        ? nl2br(bookEscape($book["resume"]))
                        : "Discover this book in our university library collection."
                    ?>
                </p>

                <dl class="detail-list">

                    <div>
                        <dt>Category</dt>
                        <dd>
                            <?= bookEscape($book["categorie"] ?? "Uncategorized") ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Author</dt>
                        <dd>
                            <?= bookEscape($book["auteur"]) ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Publisher</dt>
                        <dd>
                            <?= bookEscape($book["editeur"] ?? "Not specified") ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Year</dt>
                        <dd>
                            <?= bookEscape($book["annee"] ?? "Not specified") ?>
                        </dd>
                    </div>

                    <div>
                        <dt>ISBN</dt>
                        <dd>
                            <?= bookEscape($book["isbn"] ?? "Not specified") ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Total copies</dt>
                        <dd>
                            <?= (int) $book["nb_exemplaires"] ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Available copies</dt>
                        <dd>
                            <?= (int) $book["nb_disponibles"] ?>
                        </dd>
                    </div>

                </dl>

                <div class="availability-pill">
                    <span class="status-dot"></span>
                    <?= $available ? "Available" : "Unavailable" ?>
                </div>

                <p
                    id="reservationFeedback"
                    class="form-feedback"
                    role="status"
                    aria-live="polite"
                ></p>

                <?php if ($available): ?>

                    <form
                        id="reserveBookForm"
                        method="POST"
                        action="<?= bookEscape(BASE_URL) ?>ajax/reserve_book.php"
                    >
                        <input type="hidden" name="book_id" value="<?= (int) $book["id"] ?>">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= bookEscape($_SESSION["reservation_token"]) ?>"
                        >
                        <button class="btn btn-primary" type="submit">
                            Reserve this book
                        </button>
                    </form>

                <?php else: ?>

                    <button
                        class="btn btn-primary"
                        type="button"
                        disabled
                    >
                        Currently unavailable
                    </button>

                <?php endif; ?>

            </div>

        </section>

    <?php endif; ?>

</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
