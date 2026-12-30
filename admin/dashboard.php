
<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "Admin dashboard";
$activePage = "dashboard";

/* Vérifier les droits administrateur */
if (
    empty($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../auth/login.php");
    exit;
}

/* Mettre à jour automatiquement les emprunts en retard */
$pdo->exec("
    UPDATE emprunts
    SET statut = 'en_retard'
    WHERE statut = 'en_cours'
      AND date_retour_prevue < CURDATE()
      AND date_retour_effective IS NULL
");

/* Statistiques de la bibliothèque */

/* Nombre de livres dans le catalogue */
$totalBooks = (int) $pdo->query("
    SELECT COUNT(*)
    FROM livres
")->fetchColumn();

/* Nombre d'étudiants */
$totalStudents = (int) $pdo->query("
    SELECT COUNT(*)
    FROM utilisateurs
    WHERE role = 'etudiant'
")->fetchColumn();

/* Emprunts actifs */
$activeLoans = (int) $pdo->query("
    SELECT COUNT(*)
    FROM emprunts
    WHERE statut = 'en_cours'
")->fetchColumn();

/* Emprunts en retard */
$overdueLoans = (int) $pdo->query("
    SELECT COUNT(*)
    FROM emprunts
    WHERE statut = 'en_retard'
")->fetchColumn();

/* Réservations en attente */
$pendingReservations = (int) $pdo->query("
    SELECT COUNT(*)
    FROM reservations
    WHERE statut = 'en_attente'
")->fetchColumn();


/* Statistiques des emprunts des 6 derniers mois */

$startDate = new DateTime("first day of this month");
$startDate->modify("-5 months");

$endDate = new DateTime("first day of next month");

$chartStart = $startDate->format("Y-m-d");
$chartEnd = $endDate->format("Y-m-d");

$monthLabels = [];
$loanCounts = [];

$period = new DatePeriod(
    $startDate,
    new DateInterval("P1M"),
    $endDate
);

foreach ($period as $month) {
    $key = $month->format("Y-m");

    $monthLabels[$key] = $month->format("M");
    $loanCounts[$key] = 0;
}

/* Charger les données depuis la base */
$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(date_emprunt, '%Y-%m') AS month_key,
        COUNT(*) AS total
    FROM emprunts
    WHERE date_emprunt >= :start_date
      AND date_emprunt < :end_date
    GROUP BY DATE_FORMAT(date_emprunt, '%Y-%m')
    ORDER BY month_key ASC
");

$stmt->execute([
    "start_date" => $chartStart,
    "end_date" => $chartEnd
]);

$monthlyData = $stmt->fetchAll();

foreach ($monthlyData as $data) {
    if (isset($loanCounts[$data["month_key"]])) {
        $loanCounts[$data["month_key"]] = (int) $data["total"];
    }
}

$maxLoans = max($loanCounts ?: [0]);

/* Calculer la hauteur des barres */
$chartBars = [];

foreach ($loanCounts as $key => $count) {

    $height = $maxLoans > 0
        ? max(3, ($count / $maxLoans) * 100)
        : 3;

    $chartBars[] = [
        "label" => $monthLabels[$key],
        "count" => $count,
        "height" => $height
    ];
}

function dashboardEscape($value) {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

require __DIR__ . "/../includes/header.php";
?>

<main class="container page-main">

    <div class="dashboard-welcome">

        <div>
            <span class="eyebrow">LIBRARIAN SPACE</span>

            <h1>
                Library <em>overview.</em>
            </h1>

            <p>
                Manage the collection and keep daily operations in view.
            </p>
        </div>

        <span class="user-chip">
            ✦ Administrator
        </span>

    </div>


    <!-- Statistiques réelles -->

    <div class="stats-grid admin-stats">

        <article class="stat-card">

            <span>TOTAL BOOKS</span>

            <strong>
                <?= number_format($totalBooks) ?>
            </strong>

            <small>Registered book titles</small>

        </article>


        <article class="stat-card">

            <span>STUDENTS</span>

            <strong>
                <?= number_format($totalStudents) ?>
            </strong>

            <small>Registered accounts</small>

        </article>


        <article class="stat-card">

            <span>ACTIVE LOANS</span>

            <strong>
                <?= number_format($activeLoans) ?>
            </strong>

            <small>Currently borrowed</small>

        </article>


        <article class="stat-card">

            <span>OVERDUE</span>

            <strong class="danger-text">
                <?= str_pad((string) $overdueLoans, 2, "0", STR_PAD_LEFT) ?>
            </strong>

            <small>Need follow-up</small>

        </article>


        <article class="stat-card">

            <span>PENDING RESERVATIONS</span>

            <strong>
                <?= str_pad((string) $pendingReservations, 2, "0", STR_PAD_LEFT) ?>
            </strong>

            <small>Awaiting review</small>

        </article>

    </div>


    <!-- Outils de gestion et graphique -->

    <div class="dashboard-columns">

        <section class="content-card">

            <div class="card-heading">
                <h2>
                    Management <em>tools</em>
                </h2>
            </div>

            <a class="dashboard-link" href="livres.php">
                Manage books <span>↗</span>
            </a>

            <a class="dashboard-link" href="categories.php">
                Manage categories <span>↗</span>
            </a>

            <a class="dashboard-link" href="etudiants.php">
                Manage students <span>↗</span>
            </a>

            <a class="dashboard-link" href="reservations.php">
                Manage reservations <span>↗</span>
            </a>

            <a class="dashboard-link" href="emprunts.php">
                Manage loans <span>↗</span>
            </a>

            <a class="dashboard-link" href="messages.php">
                Contact messages <span>↗</span>
            </a>

        </section>


        <!-- Graphique réel -->

        <section class="content-card chart-card">

            <div class="card-heading">

                <h2>
                    Loans by <em>month</em>
                </h2>

                <span class="muted">
                    Last 6 months
                </span>

            </div>

            <div class="chart-placeholder">

                <?php foreach ($chartBars as $bar): ?>

                    <div
                        style="height: <?= (float) $bar["height"] ?>%;"
                        title="<?= dashboardEscape($bar["count"]) ?> loans"
                    >

                        <span>
                            <?= dashboardEscape($bar["label"]) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

            <p class="muted">
                Total loans recorded during the last six months:
                <strong>
                    <?= number_format(array_sum($loanCounts)) ?>
                </strong>
            </p>

        </section>

    </div>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
