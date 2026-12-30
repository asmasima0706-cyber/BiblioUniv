
<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "My reservations";
$activePage = "reservations";

if (empty($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION["user_role"] ?? "") !== "etudiant") {
    header("Location: ../index.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$message = $_SESSION["reservation_message"] ?? "";
$messageType = $_SESSION["reservation_type"] ?? "";

unset(
    $_SESSION["reservation_message"],
    $_SESSION["reservation_type"]
);

/* CSRF token */
if (empty($_SESSION["cancel_reservation_token"])) {
    $_SESSION["cancel_reservation_token"] = bin2hex(random_bytes(32));
}

/* Annuler une réservation */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_reservation"])) {

    $reservationId = filter_input(
        INPUT_POST,
        "reservation_id",
        FILTER_VALIDATE_INT
    );

    $token = $_POST["csrf_token"] ?? "";

    if (
        !$reservationId ||
        !is_string($token) ||
        !hash_equals($_SESSION["cancel_reservation_token"], $token)
    ) {
        $message = "Invalid request. Please try again.";
        $messageType = "error";

    } else {

        try {
            $stmt = $pdo->prepare("
                UPDATE reservations
                SET statut = 'annulee'
                WHERE id = :id
                  AND utilisateur_id = :user_id
                  AND statut = 'en_attente'
            ");

            $stmt->execute([
                "id" => $reservationId,
                "user_id" => $userId
            ]);

            if ($stmt->rowCount() > 0) {
                $message = "Your reservation has been cancelled successfully.";
                $messageType = "success";
            } else {
                $message = "This reservation cannot be cancelled.";
                $messageType = "error";
            }

        } catch (PDOException $e) {
            $message = "An error occurred. Please try again.";
            $messageType = "error";
        }
    }

    $_SESSION["reservation_message"] = $message;
    $_SESSION["reservation_type"] = $messageType;

    header("Location: reservations.php");
    exit;
}

/* Récupérer les réservations de l'étudiant connecté */
$stmt = $pdo->prepare("
    SELECT
        r.id,
        r.date_reservation,
        r.statut,
        l.titre,
        l.auteur,
        l.couverture
    FROM reservations r
    INNER JOIN livres l
        ON l.id = r.livre_id
    WHERE r.utilisateur_id = :user_id
    ORDER BY r.date_reservation DESC, r.id DESC
");

$stmt->execute(["user_id" => $userId]);
$reservations = $stmt->fetchAll();

function reservationEscape($value) {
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
        <h1>My <em>reservations.</em></h1>
        <p>Review the status of the books you have requested.</p>
    </div>

    <?php if ($message !== ""): ?>
        <p
            class="form-feedback"
            role="status"
            style="<?= $messageType === "success"
                ? "color:#287a50;"
                : "color:#b04444;" ?>"
        >
            <?= reservationEscape($message) ?>
        </p>
    <?php endif; ?>

    <section class="content-card table-card">

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Requested on</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($reservations)): ?>

                        <tr>
                            <td colspan="4">
                                You have no reservations yet.
                                <a href="../catalogue.php">Explore the catalogue</a>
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

                            $statusClasses = [
                                "en_attente" => "pending",
                                "validee" => "approved",
                                "refusee" => "refused",
                                "annulee" => "cancelled"
                            ];

                            $status = $reservation["statut"];
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= reservationEscape($reservation["titre"]) ?>
                                    </strong>
                                    <br>
                                    <small>
                                        <?= reservationEscape($reservation["auteur"]) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= date(
                                        "d M Y",
                                        strtotime($reservation["date_reservation"])
                                    ) ?>
                                </td>

                                <td>
                                    <span class="table-status <?= reservationEscape(
                                        $statusClasses[$status] ?? "pending"
                                    ) ?>">
                                        <?= reservationEscape(
                                            $statusLabels[$status] ?? $status
                                        ) ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if ($status === "en_attente"): ?>

                                        <form method="POST" action="reservations.php">

                                            <input
                                                type="hidden"
                                                name="reservation_id"
                                                value="<?= (int) $reservation["id"] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= reservationEscape(
                                                    $_SESSION["cancel_reservation_token"]
                                                ) ?>"
                                            >

                                            <button
                                                class="btn btn-outline btn-xs"
                                                type="submit"
                                                name="cancel_reservation"
                                                value="1"
                                                onclick="return confirm('Are you sure you want to cancel this reservation?');"
                                            >
                                                Cancel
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
            Your reservation history is updated automatically.
        </p>

    </section>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
