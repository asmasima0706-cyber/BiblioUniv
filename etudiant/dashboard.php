

<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/db.php";

// Student authentication
if (!isset($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "etudiant") {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

try {
    // Active loans
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM emprunts
        WHERE utilisateur_id = ?
        AND statut = 'en_cours'
    ");
    $stmt->execute([$userId]);
    $activeLoans = (int) $stmt->fetchColumn();

    // Pending reservations
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM reservations
        WHERE utilisateur_id = ?
        AND statut = 'en_attente'
    ");
    $stmt->execute([$userId]);
    $pendingReservations = (int) $stmt->fetchColumn();

    // Overdue loans
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM emprunts
        WHERE utilisateur_id = ?
        AND statut = 'en_retard'
    ");
    $stmt->execute([$userId]);
    $overdueLoans = (int) $stmt->fetchColumn();

} catch (PDOException $e) {
    $activeLoans = 0;
    $pendingReservations = 0;
    $overdueLoans = 0;
}

$firstName = $_SESSION["user_prenom"] ?? "Student";
$pageTitle = "Student dashboard";

require __DIR__ . "/../includes/header.php";
?>

<main class="container page-main">

    <div class="dashboard-welcome">
        <div>
            <span class="eyebrow">STUDENT SPACE</span>

            <h1>
                Welcome back,
                <em><?= htmlspecialchars($firstName) ?>.</em>
            </h1>

            <p>
                Here is a snapshot of your library activity.
            </p>
        </div>

        <span class="user-chip">✦ Student account</span>
    </div>

    <div class="stats-grid">

        <article class="stat-card">
            <span>ACTIVE LOANS</span>
            <strong><?= $activeLoans ?></strong>
            <small>Books currently borrowed</small>
        </article>

        <article class="stat-card">
            <span>PENDING RESERVATIONS</span>
            <strong><?= $pendingReservations ?></strong>
            <small>Awaiting librarian approval</small>
        </article>

        <article class="stat-card">
            <span>OVERDUE LOANS</span>
            <strong><?= $overdueLoans ?></strong>
            <small>Keep your reading on track</small>
        </article>

    </div>

    <div class="dashboard-columns">

        <section class="content-card">

            <div class="card-heading">
                <h2>Quick <em>access</em></h2>
            </div>

            <a class="dashboard-link" href="emprunts.php">
                My loans <span>↗</span>
            </a>

            <a class="dashboard-link" href="reservations.php">
                My reservations <span>↗</span>
            </a>

            <a class="dashboard-link" href="historique.php">
                My history <span>↗</span>
            </a>

            <a class="dashboard-link" href="profil.php">
                My profile <span>↗</span>
            </a>

            <a class="dashboard-link" href="../catalogue.php">
                Explore catalogue <span>↗</span>
            </a>

            <a class="dashboard-link" href="../contact.php">
                Contact the library <span>↗</span>
            </a>

        </section>

        <section class="content-card">

            <div class="card-heading">
                <h2>Library <em>reminder</em></h2>
            </div>

            <p class="muted">
                The standard loan period is 14 days.
                Please return borrowed books on time so other
                students can enjoy them too.
            </p>

            <a class="text-link" href="../catalogue.php">
                Discover more books ↗
            </a>

        </section>

    </div>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
