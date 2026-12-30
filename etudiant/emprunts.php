

<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "My loans";
$activePage = "emprunts";

/* Student authentication */
if (empty($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION["user_role"] ?? "") !== "etudiant") {
    header("Location: ../index.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

/* Automatically update overdue loans */
$update = $pdo->prepare("
    UPDATE emprunts
    SET statut = 'en_retard'
    WHERE utilisateur_id = :user_id
      AND statut = 'en_cours'
      AND date_retour_prevue < CURDATE()
      AND date_retour_effective IS NULL
");

$update->execute(["user_id" => $userId]);

/* Retrieve only active and overdue loans */
$stmt = $pdo->prepare("
    SELECT
        e.id,
        e.date_emprunt,
        e.date_retour_prevue,
        e.date_retour_effective,
        e.statut,
        l.titre,
        l.auteur,
        l.couverture
    FROM emprunts e
    INNER JOIN livres l
        ON l.id = e.livre_id
    WHERE e.utilisateur_id = :user_id
      AND e.statut IN ('en_cours', 'en_retard')
      AND e.date_retour_effective IS NULL
    ORDER BY e.date_emprunt DESC, e.id DESC
");

$stmt->execute(["user_id" => $userId]);
$loans = $stmt->fetchAll();

function loanEscape($value) {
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

        <h1>
            My <em>loans.</em>
        </h1>

        <p>
            Keep track of borrowed books and their expected return dates.
        </p>
    </div>

    <section class="content-card table-card">

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Loan date</th>
                        <th>Due date</th>
                        <th>Return date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($loans)): ?>

                        <tr>
                            <td colspan="5">
                                You have no active loans at the moment.
                                <a href="../catalogue.php">
                                    Explore the catalogue
                                </a>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($loans as $loan): ?>

                            <?php
                            $statusLabels = [
                                "en_cours" => "In progress",
                                "en_retard" => "Overdue"
                            ];

                            $statusClasses = [
                                "en_cours" => "current",
                                "en_retard" => "overdue"
                            ];

                            $status = $loan["statut"];
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= loanEscape($loan["titre"]) ?>
                                    </strong>

                                    <br>

                                    <small>
                                        <?= loanEscape($loan["auteur"]) ?>
                                    </small>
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
                                        strtotime($loan["date_retour_prevue"])
                                    ) ?>
                                </td>

                                <td>
                                    <span class="muted">Not returned</span>
                                </td>

                                <td>
                                    <span class="table-status <?= loanEscape(
                                        $statusClasses[$status] ?? "current"
                                    ) ?>">
                                        <?= loanEscape(
                                            $statusLabels[$status] ?? $status
                                        ) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="muted table-note">
            Your active and overdue loan records are updated from the library database.
        </p>

    </section>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
