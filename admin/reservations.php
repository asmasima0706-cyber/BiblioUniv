
<?php
require_once __DIR__ . "/../includes/db.php";

/* Vérifier le rôle administrateur */
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$pageTitle = "Reservations";
$activePage = "reservations";

$message = "";
$messageType = "success";

/* Traiter une demande */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $reservationId = filter_input(
        INPUT_POST,
        "reservation_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (!$reservationId || !in_array($action, ["approve", "refuse"], true)) {

        $message = "Invalid request.";
        $messageType = "error";

    } else {

        try {

            $pdo->beginTransaction();

            /* Verrouiller la réservation */
            $stmt = $pdo->prepare("
                SELECT
                    r.id,
                    r.livre_id,
                    r.statut
                FROM reservations r
                WHERE r.id = :id
                FOR UPDATE
            ");

            $stmt->execute(["id" => $reservationId]);
            $reservation = $stmt->fetch();

            if (!$reservation) {

                throw new Exception("Reservation not found.");

            }

            if ($reservation["statut"] !== "en_attente") {

                throw new Exception("This reservation has already been processed.");

            }

            if ($action === "approve") {

                /* Décrémenter une copie disponible */
                $stockStmt = $pdo->prepare("
                    UPDATE livres
                    SET nb_disponibles = nb_disponibles - 1
                    WHERE id = :livre_id
                    AND nb_disponibles > 0
                ");

                $stockStmt->execute([
                    "livre_id" => $reservation["livre_id"]
                ]);

                if ($stockStmt->rowCount() !== 1) {
                    throw new Exception("No available copies for this book.");
                }

                $newStatus = "validee";

            } else {

                $newStatus = "refusee";

            }

            /* Mettre à jour le statut */
            $updateStmt = $pdo->prepare("
                UPDATE reservations
                SET statut = :statut
                WHERE id = :id
                AND statut = 'en_attente'
            ");

            $updateStmt->execute([
                "statut" => $newStatus,
                "id" => $reservationId
            ]);

            if ($updateStmt->rowCount() !== 1) {
                throw new Exception("Unable to update this reservation.");
            }

            $pdo->commit();

            $message = $action === "approve"
                ? "Reservation approved successfully."
                : "Reservation refused successfully.";

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}

/* Recherche */
$search = trim($_GET["q"] ?? "");

/* Récupérer les réservations */
$sql = "
    SELECT
        r.id,
        r.date_reservation,
        r.statut,
        u.nom,
        u.prenom,
        l.titre
    FROM reservations r
    INNER JOIN utilisateurs u
        ON u.id = r.utilisateur_id
    INNER JOIN livres l
        ON l.id = r.livre_id
";

$params = [];

if ($search !== "") {

    $sql .= "
        WHERE
            u.nom LIKE :search
            OR u.prenom LIKE :search
            OR l.titre LIKE :search
            OR u.email LIKE :search
    ";

    $params["search"] = "%" . $search . "%";
}

$sql .= " ORDER BY r.date_reservation DESC, r.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

require __DIR__ . "/../includes/header.php";
?>

<main class="container page-main">

    <div class="page-intro admin-page-intro">
        <div>
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Reservations <em>management.</em></h1>
            <p>Review requests and approve or refuse reservations.</p>
        </div>
    </div>

    <?php if ($message !== ""): ?>
        <p class="form-feedback <?= $messageType ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </p>
    <?php endif; ?>

    <section class="content-card table-card">

        <div class="table-toolbar">

            <form method="GET" class="search-box compact-search">
                <span>⌕</span>
                <input
                    type="search"
                    name="q"
                    placeholder="Search student or book…"
                    value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>"
                >
            </form>

            <span class="muted">
                <?= count($reservations) ?> reservation(s)
            </span>

        </div>

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Book</th>
                        <th>Requested on</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($reservations)): ?>

                    <tr>
                        <td colspan="5">
                            No reservations found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($reservations as $reservation): ?>

                        <?php
                        $statusLabels = [
                            "en_attente" => "Pending",
                            "validee" => "Approved",
                            "refusee" => "Refused",
                            "annulee" => "Cancelled"
                        ];

                        $statusLabel = $statusLabels[$reservation["statut"]]
                            ?? $reservation["statut"];
                        ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $reservation["prenom"] . " " . $reservation["nom"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $reservation["titre"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= date(
                                    "d M Y",
                                    strtotime($reservation["date_reservation"])
                                ) ?>
                            </td>

                            <td>
                                <span class="book-status <?= $reservation["statut"] === "validee"
                                    ? "is-available"
                                    : ($reservation["statut"] === "en_attente"
                                        ? ""
                                        : "is-unavailable") ?>">
                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, "UTF-8") ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($reservation["statut"] === "en_attente"): ?>

                                    <form method="POST" style="display:inline;">
                                        <input
                                            type="hidden"
                                            name="reservation_id"
                                            value="<?= (int) $reservation["id"] ?>"
                                        >
                                        <button
                                            class="btn btn-primary"
                                            type="submit"
                                            name="action"
                                            value="approve"
                                        >
                                            Approve
                                        </button>
                                    </form>

                                    <form method="POST" style="display:inline;">
                                        <input
                                            type="hidden"
                                            name="reservation_id"
                                            value="<?= (int) $reservation["id"] ?>"
                                        >
                                        <button
                                            class="btn"
                                            type="submit"
                                            name="action"
                                            value="refuse"
                                        >
                                            Refuse
                                        </button>
                                    </form>

                                <?php else: ?>

                                    <span class="muted">Processed</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
