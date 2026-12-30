
<?php
require_once __DIR__ . "/../includes/db.php";

// Admin protection
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

// CSRF token
if (empty($_SESSION["book_token"])) {
    $_SESSION["book_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Upload book cover
function uploadBookCover($file)
{
    if (!isset($file) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("Error while uploading the cover image.");
    }

    if ($file["size"] > 5 * 1024 * 1024) {
        throw new Exception("The image must not exceed 5 MB.");
    }

    $allowedTypes = [
        "image/jpeg" => "jpg",
        "image/png"  => "png",
        "image/webp" => "webp"
    ];

    $mime = mime_content_type($file["tmp_name"]);

    if (!isset($allowedTypes[$mime])) {
        throw new Exception("Only JPG, PNG and WEBP images are allowed.");
    }

    $folder = __DIR__ . "/../assets/img/books/";

    if (!is_dir($folder) || !is_writable($folder)) {
        throw new Exception("The book images folder is not writable.");
    }

    $filename = "book_" . bin2hex(random_bytes(12)) . "." . $allowedTypes[$mime];

    if (!move_uploaded_file($file["tmp_name"], $folder . $filename)) {
        throw new Exception("Could not save the cover image.");
    }

    return "assets/img/books/" . $filename;
}

// Handle POST actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        if (
            !isset($_POST["token"]) ||
            !hash_equals($_SESSION["book_token"], $_POST["token"])
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $action = $_POST["action"] ?? "";

        // ADD BOOK
        if ($action === "add") {

            $titre = trim($_POST["titre"] ?? "");
            $auteur = trim($_POST["auteur"] ?? "");
            $editeur = trim($_POST["editeur"] ?? "");
            $annee = trim($_POST["annee"] ?? "");
            $isbn = trim($_POST["isbn"] ?? "");
            $resume = trim($_POST["resume"] ?? "");
            $categorie_id = (int)($_POST["categorie_id"] ?? 0);
            $nb_exemplaires = filter_var(
                $_POST["nb_exemplaires"] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($titre === "" || $auteur === "") {
                throw new Exception("Title and author are required.");
            }

            if ($nb_exemplaires === false || $nb_exemplaires < 1) {
                throw new Exception("Enter a valid number of copies.");
            }

            if ($annee !== "" && !preg_match('/^\d{4}$/', $annee)) {
                throw new Exception("Enter a valid publication year.");
            }

            $checkCategory = $pdo->prepare(
                "SELECT id FROM categories WHERE id = ?"
            );
            $checkCategory->execute([$categorie_id]);

            if (!$checkCategory->fetch()) {
                throw new Exception("Please select a valid category.");
            }

            if ($isbn !== "") {
                $checkISBN = $pdo->prepare(
                    "SELECT id FROM livres WHERE isbn = ?"
                );
                $checkISBN->execute([$isbn]);

                if ($checkISBN->fetch()) {
                    throw new Exception("This ISBN already exists.");
                }
            }

            $couverture = uploadBookCover($_FILES["couverture"] ?? null);

            $stmt = $pdo->prepare("
                INSERT INTO livres
                (
                    titre,
                    auteur,
                    editeur,
                    annee,
                    isbn,
                    resume,
                    couverture,
                    nb_exemplaires,
                    nb_disponibles,
                    categorie_id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $titre,
                $auteur,
                $editeur,
                $annee !== "" ? (int)$annee : null,
                $isbn !== "" ? $isbn : null,
                $resume,
                $couverture,
                $nb_exemplaires,
                $nb_exemplaires,
                $categorie_id
            ]);

            $message = "Book added successfully.";
        }

        // UPDATE BOOK
        elseif ($action === "update") {

            $id = (int)($_POST["id"] ?? 0);
            $titre = trim($_POST["titre"] ?? "");
            $auteur = trim($_POST["auteur"] ?? "");
            $editeur = trim($_POST["editeur"] ?? "");
            $annee = trim($_POST["annee"] ?? "");
            $isbn = trim($_POST["isbn"] ?? "");
            $resume = trim($_POST["resume"] ?? "");
            $categorie_id = (int)($_POST["categorie_id"] ?? 0);

            $nb_exemplaires = filter_var(
                $_POST["nb_exemplaires"] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($id <= 0 || $titre === "" || $auteur === "") {
                throw new Exception("Please complete the required fields.");
            }

            if ($nb_exemplaires === false || $nb_exemplaires < 1) {
                throw new Exception("Enter a valid number of copies.");
            }

            if ($annee !== "" && !preg_match('/^\d{4}$/', $annee)) {
                throw new Exception("Enter a valid publication year.");
            }

            $stmt = $pdo->prepare(
                "SELECT * FROM livres WHERE id = ?"
            );
            $stmt->execute([$id]);
            $oldBook = $stmt->fetch();

            if (!$oldBook) {
                throw new Exception("Book not found.");
            }

            $checkCategory = $pdo->prepare(
                "SELECT id FROM categories WHERE id = ?"
            );
            $checkCategory->execute([$categorie_id]);

            if (!$checkCategory->fetch()) {
                throw new Exception("Please select a valid category.");
            }

            if ($isbn !== "") {
                $checkISBN = $pdo->prepare(
                    "SELECT id FROM livres WHERE isbn = ? AND id != ?"
                );
                $checkISBN->execute([$isbn, $id]);

                if ($checkISBN->fetch()) {
                    throw new Exception("This ISBN already exists.");
                }
            }

            // Preserve copies currently unavailable
            $unavailable = (int)$oldBook["nb_exemplaires"]
                         - (int)$oldBook["nb_disponibles"];

            if ($nb_exemplaires < $unavailable) {
                throw new Exception(
                    "Total copies cannot be less than the copies currently borrowed or reserved."
                );
            }

            $newAvailable = $nb_exemplaires - $unavailable;

            $newCover = uploadBookCover($_FILES["couverture"] ?? null);

            $couverture = $newCover ?? $oldBook["couverture"];

            $stmt = $pdo->prepare("
                UPDATE livres SET
                    titre = ?,
                    auteur = ?,
                    editeur = ?,
                    annee = ?,
                    isbn = ?,
                    resume = ?,
                    couverture = ?,
                    nb_exemplaires = ?,
                    nb_disponibles = ?,
                    categorie_id = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $titre,
                $auteur,
                $editeur,
                $annee !== "" ? (int)$annee : null,
                $isbn !== "" ? $isbn : null,
                $resume,
                $couverture,
                $nb_exemplaires,
                $newAvailable,
                $categorie_id,
                $id
            ]);

            $message = "Book updated successfully.";
        }

        // DELETE BOOK
        elseif ($action === "delete") {

            $id = (int)($_POST["id"] ?? 0);

            if ($id <= 0) {
                throw new Exception("Invalid book.");
            }

            $check = $pdo->prepare("
                SELECT
                    (SELECT COUNT(*) FROM reservations WHERE livre_id = ?) +
                    (SELECT COUNT(*) FROM emprunts WHERE livre_id = ?)
            ");

            $check->execute([$id, $id]);

            if ((int)$check->fetchColumn() > 0) {
                throw new Exception(
                    "This book cannot be deleted because it has reservation or loan records."
                );
            }

            $stmt = $pdo->prepare(
                "DELETE FROM livres WHERE id = ?"
            );
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Book not found.");
            }

            $message = "Book deleted successfully.";
        }

        else {
            throw new Exception("Unknown action.");
        }

    } catch (Throwable $e) {

        $message = $e->getMessage();
        $messageType = "error";
    }

    $_SESSION["book_flash"] = [
        "message" => $message,
        "type" => $messageType
    ];

    header("Location: " . BASE_URL . "admin/livres.php");
    exit;
}

// Flash message
if (isset($_SESSION["book_flash"])) {
    $message = $_SESSION["book_flash"]["message"];
    $messageType = $_SESSION["book_flash"]["type"];
    unset($_SESSION["book_flash"]);
}

// Categories
$categories = $pdo->query("
    SELECT id, nom
    FROM categories
    ORDER BY nom ASC
")->fetchAll();

// Edit book
$editBook = null;
$editId = (int)($_GET["edit"] ?? 0);

if ($editId > 0) {
    $stmt = $pdo->prepare(
        "SELECT * FROM livres WHERE id = ?"
    );
    $stmt->execute([$editId]);
    $editBook = $stmt->fetch();

    if (!$editBook) {
        $message = "Book not found.";
        $messageType = "error";
    }
}

// Books list
$stmt = $pdo->query("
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
        l.categorie_id,
        c.nom AS categorie_nom
    FROM livres l
    LEFT JOIN categories c ON c.id = l.categorie_id
    ORDER BY l.date_ajout DESC, l.id DESC
");

$books = $stmt->fetchAll();

$totalBooks = count($books);
$totalCopies = 0;
$totalAvailable = 0;

foreach ($books as $book) {
    $totalCopies += (int)$book["nb_exemplaires"];
    $totalAvailable += (int)$book["nb_disponibles"];
}

$pageTitle = "Books";
$activePage = "books";

require __DIR__ . "/../includes/header.php";
?>

<main class="container page-main">

    <div class="page-intro admin-page-intro">
        <div>
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Books <em>management.</em></h1>
            <p>Manage the university book collection.</p>
        </div>

        <a href="#book-form" class="btn btn-primary btn-small">
            + Add new
        </a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert <?php echo $messageType === "error" ? "alert-error" : "alert-success"; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <section class="stats-grid">

        <article class="stat-card">
            <span class="stat-label">Book Titles</span>
            <strong><?php echo $totalBooks; ?></strong>
        </article>

        <article class="stat-card">
            <span class="stat-label">Total Copies</span>
            <strong><?php echo $totalCopies; ?></strong>
        </article>

        <article class="stat-card">
            <span class="stat-label">Available Copies</span>
            <strong><?php echo $totalAvailable; ?></strong>
        </article>

    </section>

    <!-- ADD / EDIT FORM -->
    <section class="content-card" id="book-form">

        <div class="section-heading">
            <div>
                <span class="eyebrow">BOOK DETAILS</span>
                <h2>
                    <?php echo $editBook ? "Edit book" : "Add a new book"; ?>
                </h2>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data" class="form-card">

            <input type="hidden" name="token"
                   value="<?php echo htmlspecialchars($_SESSION["book_token"]); ?>">

            <input type="hidden" name="action"
                   value="<?php echo $editBook ? "update" : "add"; ?>">

            <?php if ($editBook): ?>
                <input type="hidden" name="id"
                       value="<?php echo (int)$editBook["id"]; ?>">
            <?php endif; ?>

            <label for="titre">Book title *</label>
            <input type="text" id="titre" name="titre" required
                   value="<?php echo htmlspecialchars($editBook["titre"] ?? ""); ?>">

            <label for="auteur">Author *</label>
            <input type="text" id="auteur" name="auteur" required
                   value="<?php echo htmlspecialchars($editBook["auteur"] ?? ""); ?>">

            <label for="categorie_id">Category *</label>
            <select id="categorie_id" name="categorie_id" required>
                <option value="">Select a category</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?php echo (int)$category["id"]; ?>"
                        <?php echo (
                            (int)($editBook["categorie_id"] ?? 0)
                            === (int)$category["id"]
                        ) ? "selected" : ""; ?>
                    >
                        <?php echo htmlspecialchars($category["nom"]); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label for="editeur">Publisher</label>
            <input type="text" id="editeur" name="editeur"
                   value="<?php echo htmlspecialchars($editBook["editeur"] ?? ""); ?>">

            <label for="annee">Publication year</label>
            <input type="number" id="annee" name="annee"
                   min="1000" max="2100"
                   value="<?php echo htmlspecialchars($editBook["annee"] ?? ""); ?>">

            <label for="isbn">ISBN</label>
            <input type="text" id="isbn" name="isbn"
                   value="<?php echo htmlspecialchars($editBook["isbn"] ?? ""); ?>">

            <label for="nb_exemplaires">Total copies *</label>
            <input type="number" id="nb_exemplaires" name="nb_exemplaires"
                   min="1" required
                   value="<?php echo htmlspecialchars($editBook["nb_exemplaires"] ?? "1"); ?>">

            <label for="couverture">Book cover (JPG, PNG, WEBP)</label>
            <input type="file" id="couverture" name="couverture"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

            <?php if (!empty($editBook["couverture"])): ?>
                <p class="muted">Current cover:</p>
                <img
                    src="<?php echo BASE_URL . htmlspecialchars($editBook["couverture"]); ?>"
                    alt="Current book cover"
                    style="width:100px;height:130px;object-fit:cover;border-radius:8px;"
                >
            <?php endif; ?>

            <label for="resume">Book description</label>
            <textarea id="resume" name="resume" rows="5"><?php
                echo htmlspecialchars($editBook["resume"] ?? "");
            ?></textarea>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    <?php echo $editBook ? "Save changes" : "Add book"; ?>
                </button>

                <?php if ($editBook): ?>
                    <a href="livres.php" class="btn btn-outline">
                        Cancel
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </section>

    <!-- BOOKS TABLE -->
    <section class="content-card table-card">

        <div class="table-toolbar">

            <label class="search-box compact-search">
                <span>⌕</span>
                <input type="search" id="bookSearch"
                       placeholder="Search books...">
            </label>

            <span class="muted">
                <?php echo $totalBooks; ?> books
            </span>

        </div>

        <div class="table-scroll">

            <table id="booksTable">

                <thead>
                    <tr>
                        <th>Cover</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Total copies</th>
                        <th>Available copies</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($books)): ?>

                    <tr>
                        <td colspan="7">No books found.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($books as $book): ?>

                        <tr>

                            <td>
                                <?php if (!empty($book["couverture"])): ?>
                                    <img
                                        src="<?php echo BASE_URL . htmlspecialchars($book["couverture"]); ?>"
                                        alt="Book cover"
                                        style="width:48px;height:65px;object-fit:cover;border-radius:5px;"
                                    >
                                <?php else: ?>
                                    <span class="muted">No cover</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($book["titre"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($book["auteur"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($book["categorie_nom"] ?? "Uncategorized"); ?>
                            </td>

                            <td>
                                <?php echo (int)$book["nb_exemplaires"]; ?>
                            </td>

                            <td>
                                <?php echo (int)$book["nb_disponibles"]; ?>
                            </td>

                            <td>
                                <div class="table-actions">

                                    <a
                                        href="livres.php?edit=<?php echo (int)$book["id"]; ?>#book-form"
                                        class="btn btn-small btn-outline"
                                    >
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="<?php echo BASE_URL; ?>ajax/delete_book.php"
                                          class="ajax-delete-book-form"
                                          data-book-title="<?php echo htmlspecialchars($book["titre"], ENT_QUOTES, "UTF-8"); ?>">

                                        <input type="hidden" name="token"
                                               value="<?php echo htmlspecialchars($_SESSION["book_token"]); ?>">

                                        <input type="hidden" name="id"
                                               value="<?php echo (int)$book["id"]; ?>">

                                        <button type="submit"
                                                class="btn btn-small btn-danger">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("bookSearch");
    const rows = document.querySelectorAll("#booksTable tbody tr");

    searchInput.addEventListener("input", function () {

        const search = this.value.toLowerCase().trim();

        rows.forEach(function (row) {
            row.style.display = row.textContent.toLowerCase().includes(search)
                ? ""
                : "none";
        });

    });

});
</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>
