
<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "Loans management";
$activePage = "emprunts";

/* Vérifier les droits administrateur */
if (empty($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

$message = $_SESSION["loan_message"] ?? "";
$messageType = $_SESSION["loan_message_type"] ?? "";

unset($_SESSION["loan_message"], $_SESSION["loan_message_type"]);

/* CSRF token */
if (empty($_SESSION["loan_token"])) {
    $_SESSION["loan_token"] = bin2hex(random_bytes(32));
}

/* Traitement des actions */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["loan_token"], $token)
    ) {
        $message = "Invalid request. Please try again.";
        $messageType = "error";

    } else {

        try {

            /* Créer un emprunt depuis une réservation validée */
            if ($action === "create_loan") {

                $reservationId = filter_input(
                    INPUT_POST,
                    "reservation_id",
                    FILTER_VALIDATE_INT
                );

                if (!$reservationId || $reservationId <= 0) {
                    throw new Exception("Invalid reservation.");
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT
                        r.id,
                        r.utilisateur_id,
                        r.livre_id,
                        r.statut
                    FROM reservations r
                    WHERE r.id = :id
                    FOR UPDATE
                ");

                $stmt->execute(["id" => $reservationId]);
                $reservation = $stmt->fetch();

                if (!$reservation || $reservation["statut"] !== "validee") {

                    throw new Exception(
                        "Only approved reservations can become loans."
                    );

                }

                /* Vérifier qu'il n'existe pas déjà un emprunt actif */
                $check = $pdo->prepare("
                    SELECT id
                    FROM emprunts
                    WHERE utilisateur_id = :user_id
                      AND livre_id = :book_id
                      AND statut IN ('en_cours', 'en_retard')
                    LIMIT 1
                ");

                $check->execute([
                    "user_id" => $reservation["utilisateur_id"],
                    "book_id" => $reservation["livre_id"]
                ]);

                if ($check->fetch()) {
                    throw new Exception(
                        "This student already has an active loan for this book."
                    );
                }

                /* Créer l'emprunt avec un délai de 14 jours */
                $insert = $pdo->prepare("
                    INSERT INTO emprunts (
                        utilisateur_id,
                        livre_id,
                        date_emprunt,
                        date_retour_prevue,
                        statut
                    )
                    VALUES (
                        :user_id,
                        :book_id,
                        CURDATE(),
                        DATE_ADD(CURDATE(), INTERVAL 14 DAY),
                        'en_cours'
                    )
                ");

                    $insert->execute([
                   "user_id" => $reservation["utilisateur_id"],
                    "book_id" => $reservation["livre_id"]
                    ]);

                     $markReservation = $pdo->prepare("
                      UPDATE reservations
                      SET statut = 'empruntee'
                     WHERE id = :reservation_id
                      AND statut = 'validee'
                     ");

$markReservation->execute([
    "reservation_id" => $reservationId
]);

if ($markReservation->rowCount() !== 1) {
    throw new Exception("Impossible de mettre à jour le statut de la réservation.");
}

$pdo->commit();

                $message = "Loan created successfully. Return date: 14 days from today.";
                $messageType = "success";
            }

            /* Enregistrer le retour du livre */
            elseif ($action === "return_loan") {

                $loanId = filter_input(
                    INPUT_POST,
                    "loan_id",
                    FILTER_VALIDATE_INT
                );

                if (!$loanId || $loanId <= 0) {
                    throw new Exception("Invalid loan.");
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT id, livre_id, statut
                    FROM emprunts
                    WHERE id = :id
                    FOR UPDATE
                ");

                $stmt->execute(["id" => $loanId]);
                $loan = $stmt->fetch();

                if (
                    !$loan ||
                    !in_array($loan["statut"], ["en_cours", "en_retard"], true)
                ) {
                    throw new Exception(
                        "This loan is not active or has already been returned."
                    );
                }

                $update = $pdo->prepare("
                    UPDATE emprunts
                    SET statut = 'rendu',
                        date_retour_effective = CURDATE()
                    WHERE id = :id
                ");

                $update->execute(["id" => $loanId]);

                /* Remettre une copie dans le stock */
                $stock = $pdo->prepare("
                    UPDATE livres
                    SET nb_disponibles = nb_disponibles + 1
                    WHERE id = :book_id
                      AND nb_disponibles < nb_exemplaires
                ");

                $stock->execute([
                    "book_id" => $loan["livre_id"]
                ]);

                if ($stock->rowCount() !== 1) {
                    throw new Exception(
                        "Could not update the available book stock."
                    );
                }

                $pdo->commit();

                $message = "Book returned successfully. Stock updated.";
                $messageType = "success";
            }

            else {
                throw new Exception("Unknown action.");
            }

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e instanceof PDOException
                ? "A database error occurred. Please try again."
                : $e->getMessage();

            $messageType = "error";
        }
    }

    $_SESSION["loan_message"] = $message;
    $_SESSION["loan_message_type"] = $messageType;

    header("Location: emprunts.php");
    exit;
}

/* Mettre à jour les emprunts en retard */
$pdo->exec("
    UPDATE emprunts
    SET statut = 'en_retard'
    WHERE statut = 'en_cours'
      AND date_retour_prevue < CURDATE()
      AND date_retour_effective IS NULL
");

/* Récupérer tous les emprunts */
$stmt = $pdo->query("
    SELECT
        e.id,
        e.date_emprunt,
        e.date_retour_prevue,
        e.date_retour_effective,
        e.statut,
        u.nom,
        u.prenom,
        u.matricule,
        l.titre,
        l.auteur
    FROM emprunts e
    INNER JOIN utilisateurs u
        ON u.id = e.utilisateur_id
    INNER JOIN livres l
        ON l.id = e.livre_id
    ORDER BY e.date_emprunt DESC, e.id DESC
");

$loans = $stmt->fetchAll();

/* Récupérer les réservations approuvées sans emprunt actif */
$stmt = $pdo->query("
    SELECT
        r.id AS reservation_id,
        r.date_reservation,
        u.nom,
        u.prenom,
        u.matricule,
        l.titre,
        l.auteur
    FROM reservations r
    INNER JOIN utilisateurs u
        ON u.id = r.utilisateur_id
    INNER JOIN livres l
        ON l.id = r.livre_id
    WHERE r.statut = 'validee'
      AND NOT EXISTS (
          SELECT 1
          FROM emprunts e
          WHERE e.utilisateur_id = r.utilisateur_id
            AND e.livre_id = r.livre_id
            AND e.statut IN ('en_cours', 'en_retard')
      )
    ORDER BY r.date_reservation ASC
");

$approvedReservations = $stmt->fetchAll();

function loanAdminEscape($value) {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

require __DIR__ . "/../includes/header.php";
?>

<main class="container page-main">

    <div class="page-intro admin-page-intro">

        <div>
            <span class="eyebrow">ADMINISTRATION</span>

            <h1>
                Loans <em>management.</em>
            </h1>

            <p>
                Track active loans, due dates and returns.
            </p>
        </div>

    </div>

    <?php if ($message !== ""): ?>

        <p
            class="form-feedback"
            role="status"
            style="<?= $messageType === "success"
                ? "color:#287a50;"
                : "color:#b04444;" ?>"
        >
            <?= loanAdminEscape($message) ?>
        </p>

    <?php endif; ?>


    <!-- Réservations approuvées à transformer en emprunts -->
    <section class="content-card table-card">

        <div class="page-intro">
            <span class="eyebrow">APPROVED RESERVATIONS</span>
            <h2>Ready for <em>loan.</em></h2>
            <p>
                Create a loan when the student receives the reserved book.
            </p>
        </div>

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Matricule</th>
                        <th>Book</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($approvedReservations)): ?>

                        <tr>
                            <td colspan="4">
                                No approved reservations waiting for a loan.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($approvedReservations as $reservation): ?>

                            <tr>

                                <td>
                                    <?= loanAdminEscape(
                                        $reservation["prenom"] . " " . $reservation["nom"]
                                    ) ?>
                                </td>

                                <td>
                                    <?= loanAdminEscape($reservation["matricule"]) ?>
                                </td>

                                <td>
                                    <?= loanAdminEscape($reservation["titre"]) ?>
                                </td>

                                <td>

                                    <form method="POST" action="emprunts.php">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= loanAdminEscape($_SESSION["loan_token"]) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="reservation_id"
                                            value="<?= (int) $reservation["reservation_id"] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="create_loan"
                                        >

                                        <button
                                            class="btn btn-primary btn-xs"
                                            type="submit"
                                            onclick="return confirm('Confirm that the book has been handed to the student?');"
                                        >
                                            Create loan
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- Liste des emprunts -->
    <section class="content-card table-card">

        <div class="table-toolbar">

            <label class="search-box compact-search">
                <span>⌕</span>

                <input
                    type="search"
                    id="loanSearch"
                    placeholder="Search student or book..."
                >
            </label>

            <span class="muted">
                <?= count($loans) ?> loan(s)
            </span>

        </div>

        <div class="table-scroll">

            <table id="loansTable">

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Matricule</th>
                        <th>Book</th>
                        <th>Loan date</th>
                        <th>Due date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($loans)): ?>

                        <tr>
                            <td colspan="7">
                                No loan records found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($loans as $loan): ?>

                            <?php
                            $statusLabels = [
                                "en_cours" => "In progress",
                                "en_retard" => "Overdue",
                                "rendu" => "Returned"
                            ];

                            $statusClasses = [
                                "en_cours" => "current",
                                "en_retard" => "overdue",
                                "rendu" => "returned"
                            ];

                            $status = $loan["statut"];
                            ?>

                            <tr class="loan-row">

                                <td>
                                    <?= loanAdminEscape(
                                        $loan["prenom"] . " " . $loan["nom"]
                                    ) ?>
                                </td>

                                <td>
                                    <?= loanAdminEscape($loan["matricule"]) ?>
                                </td>

                                <td>
                                    <?= loanAdminEscape($loan["titre"]) ?>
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

                                    <span class="table-status <?= loanAdminEscape(
                                        $statusClasses[$status] ?? "current"
                                    ) ?>">
                                        <?= loanAdminEscape(
                                            $statusLabels[$status] ?? $status
                                        ) ?>
                                    </span>

                                </td>

                                <td>

                                    <?php if (in_array($status, ["en_cours", "en_retard"], true)): ?>

                                        <form method="POST" action="emprunts.php">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= loanAdminEscape($_SESSION["loan_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="loan_id"
                                                value="<?= (int) $loan["id"] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="return_loan"
                                            >

                                            <button
                                                class="btn btn-outline btn-xs"
                                                type="submit"
                                                onclick="return confirm('Confirm that this book has been returned?');"
                                            >
                                                Mark as returned
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="muted">—</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="muted table-note">
            Loan records are loaded directly from the library database.
        </p>

    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("loanSearch");
    const rows = document.querySelectorAll(".loan-row");

    if (!searchInput) return;

    searchInput.addEventListener("input", function () {

        const query = this.value.toLowerCase().trim();

        rows.forEach(function (row) {

            const content = row.textContent.toLowerCase();

            row.style.display = content.includes(query) ? "" : "none";

        });

    });

});
</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>
