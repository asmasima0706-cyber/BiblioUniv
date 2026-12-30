
<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "Loan history";
$activePage = "history";

// Student authentication
if (empty($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION["user_role"] ?? "") !== "etudiant") {
    header("Location: ../index.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

// Get completed loans belonging to the connected student
$stmt = $pdo->prepare("
    SELECT
        e.id,
        e.date_emprunt,
        e.date_retour_prevue,
        e.date_retour_effective,
        l.titre,
        l.auteur,
        l.couverture
    FROM emprunts e
    INNER JOIN livres l ON l.id = e.livre_id
    WHERE e.utilisateur_id = :user_id
      AND e.statut = 'rendu'
      AND e.date_retour_effective IS NOT NULL
    ORDER BY e.date_retour_effective DESC, e.id DESC
");

$stmt->execute(["user_id" => $userId]);
$history = $stmt->fetchAll();

function historyEscape($value): string {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

require __DIR__ . "/../includes/header.php";
?>

<main class="container page-main">

    <div class="page-intro">
        <span class="eyebrow">STUDENT SPACE</span>
        <h1>Reading <em>history.</em></h1>
        <p>A record of the books you have successfully returned.</p>
    </div>

    <section class="content-card table-card">

        <div class="table-toolbar">
            <div>
                <h2>Completed loans</h2>
                <p class="muted">
                    Total returned books:
                    <strong><?= count($history) ?></strong>
                </p>
            </div>
        </div>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Author</th>
                        <th>Borrowed</th>
                        <th>Returned</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="5">
                                You have no completed loans yet.
                                <a href="../catalogue.php">
                                    Explore the catalogue
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($history as $loan): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?= historyEscape($loan["titre"]) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= historyEscape($loan["auteur"]) ?>
                                </td>

                                <td>
                                    <?= date(
                                        "d M Y",
                                        strtotime($loan["date_emprunt"])
                                    ) ?>
                                </td>

                                <td>
                                    <?= date(
                                        "d M Y",
                                        strtotime($loan["date_retour_effective"])
                                    ) ?>
                                </td>

                                <td>
                                    <span class="table-status returned">
                                        Returned
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p class="muted table-note">
            This history is retrieved directly from your library account.
        </p>

    </section>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
