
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
if (empty($_SESSION["category_token"])) {
    $_SESSION["category_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Handle actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["token"]) ||
        !hash_equals($_SESSION["category_token"], $_POST["token"])
    ) {
        $message = "Invalid request. Please try again.";
        $messageType = "error";

    } else {

        $action = $_POST["action"] ?? "";

        // ADD CATEGORY
        if ($action === "add") {

            $nom = trim($_POST["nom"] ?? "");
            $description = trim($_POST["description"] ?? "");

            if ($nom === "") {
                $message = "Category name is required.";
                $messageType = "error";

            } else {
                $check = $pdo->prepare(
                    "SELECT id FROM categories WHERE nom = ?"
                );
                $check->execute([$nom]);

                if ($check->fetch()) {
                    $message = "This category already exists.";
                    $messageType = "error";
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO categories (nom, description)
                         VALUES (?, ?)"
                    );
                    $stmt->execute([$nom, $description]);

                    $message = "Category added successfully.";
                }
            }
        }

        // UPDATE CATEGORY
        elseif ($action === "update") {

            $id = (int)($_POST["id"] ?? 0);
            $nom = trim($_POST["nom"] ?? "");
            $description = trim($_POST["description"] ?? "");

            if ($id <= 0 || $nom === "") {
                $message = "Please enter a valid category name.";
                $messageType = "error";

            } else {
                $check = $pdo->prepare(
                    "SELECT id FROM categories
                     WHERE nom = ? AND id != ?"
                );
                $check->execute([$nom, $id]);

                if ($check->fetch()) {
                    $message = "Another category already uses this name.";
                    $messageType = "error";
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE categories
                         SET nom = ?, description = ?
                         WHERE id = ?"
                    );
                    $stmt->execute([$nom, $description, $id]);

                    $message = "Category updated successfully.";
                }
            }
        }

        // DELETE CATEGORY
        elseif ($action === "delete") {

            $id = (int)($_POST["id"] ?? 0);

            $check = $pdo->prepare(
                "SELECT COUNT(*) FROM livres WHERE categorie_id = ?"
            );
            $check->execute([$id]);
            $bookCount = (int)$check->fetchColumn();

            if ($id <= 0) {
                $message = "Invalid category.";
                $messageType = "error";

            } elseif ($bookCount > 0) {
                $message = "Cannot delete this category because it contains books.";
                $messageType = "error";

            } else {
                $stmt = $pdo->prepare(
                    "DELETE FROM categories WHERE id = ?"
                );
                $stmt->execute([$id]);

                $message = "Category deleted successfully.";
            }
        }
    }

    $_SESSION["category_flash"] = [
        "message" => $message,
        "type" => $messageType
    ];

    header("Location: " . BASE_URL . "admin/categories.php");
    exit;
}

// Flash message
if (isset($_SESSION["category_flash"])) {
    $message = $_SESSION["category_flash"]["message"];
    $messageType = $_SESSION["category_flash"]["type"];
    unset($_SESSION["category_flash"]);
}

// Edit category
$editCategory = null;
$editId = (int)($_GET["edit"] ?? 0);

if ($editId > 0) {
    $stmt = $pdo->prepare(
        "SELECT id, nom, description
         FROM categories
         WHERE id = ?"
    );
    $stmt->execute([$editId]);
    $editCategory = $stmt->fetch();

    if (!$editCategory) {
        $message = "Category not found.";
        $messageType = "error";
    }
}

// Categories and number of books
$stmt = $pdo->query("
    SELECT
        c.id,
        c.nom,
        c.description,
        COUNT(l.id) AS books_count
    FROM categories c
    LEFT JOIN livres l ON l.categorie_id = c.id
    GROUP BY c.id, c.nom, c.description
    ORDER BY c.nom ASC
");

$categories = $stmt->fetchAll();

$totalCategories = count($categories);
$totalBooks = 0;

foreach ($categories as $category) {
    $totalBooks += (int)$category["books_count"];
}

$pageTitle = "Categories";
$activePage = "categories";

require __DIR__ . "/../includes/header.php";
?>

<main class="container page-main">

    <div class="page-intro admin-page-intro">
        <div>
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Categories <em>management.</em></h1>
            <p>Organise books into clear subject areas.</p>
        </div>

        <a href="#category-form" class="btn btn-primary btn-small">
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
            <span class="stat-label">Total Categories</span>
            <strong><?php echo $totalCategories; ?></strong>
        </article>

        <article class="stat-card">
            <span class="stat-label">Books in Categories</span>
            <strong><?php echo $totalBooks; ?></strong>
        </article>

    </section>

    <!-- ADD / EDIT FORM -->
    <section class="content-card" id="category-form">

        <div class="section-heading">
            <div>
                <span class="eyebrow">CATEGORY DETAILS</span>

                <h2>
                    <?php echo $editCategory ? "Edit category" : "Create a category"; ?>
                </h2>
            </div>
        </div>

        <form method="POST" class="form-card">

            <input type="hidden" name="token"
                   value="<?php echo htmlspecialchars($_SESSION["category_token"]); ?>">

            <input type="hidden" name="action"
                   value="<?php echo $editCategory ? "update" : "add"; ?>">

            <?php if ($editCategory): ?>
                <input type="hidden" name="id"
                       value="<?php echo (int)$editCategory["id"]; ?>">
            <?php endif; ?>

            <label for="nom">Category name</label>
            <input
                type="text"
                id="nom"
                name="nom"
                placeholder="Example: Computer Science"
                required
                maxlength="150"
                value="<?php echo htmlspecialchars($editCategory["nom"] ?? ""); ?>"
            >

            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                rows="3"
                placeholder="Describe this category..."
            ><?php echo htmlspecialchars($editCategory["description"] ?? ""); ?></textarea>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?php echo $editCategory ? "Save changes" : "Add category"; ?>
                </button>

                <?php if ($editCategory): ?>
                    <a href="categories.php" class="btn btn-outline">
                        Cancel
                    </a>
                <?php endif; ?>
            </div>

        </form>

    </section>

    <!-- CATEGORIES TABLE -->
    <section class="content-card table-card">

        <div class="table-toolbar">

            <label class="search-box compact-search">
                <span>⌕</span>
                <input
                    type="search"
                    id="categorySearch"
                    placeholder="Search categories..."
                >
            </label>

            <span class="muted">
                <?php echo $totalCategories; ?> categories
            </span>

        </div>

        <div class="table-scroll">

            <table id="categoriesTable">

                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Books</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($categories)): ?>

                    <tr>
                        <td colspan="4">No categories found.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($categories as $category): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($category["nom"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $category["description"] ?: "No description"
                                );
                                ?>
                            </td>

                            <td>
                                <?php echo (int)$category["books_count"]; ?>
                            </td>

                            <td>
                                <div class="table-actions">

                                    <a
                                        href="categories.php?edit=<?php echo (int)$category["id"]; ?>#category-form"
                                        class="btn btn-small btn-outline"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this category?');"
                                    >

                                        <input type="hidden" name="token"
                                               value="<?php echo htmlspecialchars($_SESSION["category_token"]); ?>">

                                        <input type="hidden" name="action" value="delete">

                                        <input type="hidden" name="id"
                                               value="<?php echo (int)$category["id"]; ?>">

                                        <button
                                            type="submit"
                                            class="btn btn-small btn-danger"
                                        >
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

    const searchInput = document.getElementById("categorySearch");
    const rows = document.querySelectorAll("#categoriesTable tbody tr");

    searchInput.addEventListener("input", function () {

        const search = this.value.toLowerCase().trim();

        rows.forEach(function (row) {

            const text = row.textContent.toLowerCase();

            row.style.display = text.includes(search) ? "" : "none";

        });

    });

});
</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>
