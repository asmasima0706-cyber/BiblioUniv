
<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "Students management";
$activePage = "etudiants";

/* Vérifier les droits administrateur */
if (
    empty($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../auth/login.php");
    exit;
}

$message = $_SESSION["student_message"] ?? "";
$messageType = $_SESSION["student_message_type"] ?? "";

unset(
    $_SESSION["student_message"],
    $_SESSION["student_message_type"]
);

/* CSRF token */
if (empty($_SESSION["student_token"])) {
    $_SESSION["student_token"] = bin2hex(random_bytes(32));
}

/* Activer / Désactiver un étudiant */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_student"])) {

    $studentId = filter_input(
        INPUT_POST,
        "student_id",
        FILTER_VALIDATE_INT
    );

    $token = $_POST["csrf_token"] ?? "";

    if (
        !$studentId ||
        $studentId <= 0 ||
        !is_string($token) ||
        !hash_equals($_SESSION["student_token"], $token)
    ) {

        $message = "Invalid request. Please try again.";
        $messageType = "error";

    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT id, actif
                FROM utilisateurs
                WHERE id = :id
                  AND role = 'etudiant'
                LIMIT 1
            ");

            $stmt->execute(["id" => $studentId]);
            $student = $stmt->fetch();

            if (!$student) {

                $message = "Student account not found.";
                $messageType = "error";

            } else {

                $newStatus = (int) $student["actif"] === 1 ? 0 : 1;

                $update = $pdo->prepare("
                    UPDATE utilisateurs
                    SET actif = :status
                    WHERE id = :id
                      AND role = 'etudiant'
                ");

                $update->execute([
                    "status" => $newStatus,
                    "id" => $studentId
                ]);

                $message = $newStatus === 1
                    ? "Student account activated successfully."
                    : "Student account deactivated successfully.";

                $messageType = "success";
            }

        } catch (PDOException $e) {

            $message = "A database error occurred. Please try again.";
            $messageType = "error";
        }
    }

    $_SESSION["student_message"] = $message;
    $_SESSION["student_message_type"] = $messageType;

    header("Location: etudiants.php");
    exit;
}

/* Récupérer les étudiants */
$stmt = $pdo->query("
    SELECT
        id,
        nom,
        prenom,
        matricule,
        groupe,
        email,
        actif,
        date_inscription
    FROM utilisateurs
    WHERE role = 'etudiant'
    ORDER BY date_inscription DESC, id DESC
");

$students = $stmt->fetchAll();

/* Statistiques */
$totalStudents = count($students);

$activeStudents = 0;
$inactiveStudents = 0;

foreach ($students as $student) {
    if ((int) $student["actif"] === 1) {
        $activeStudents++;
    } else {
        $inactiveStudents++;
    }
}

function studentEscape($value) {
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
                Students <em>management.</em>
            </h1>

            <p>
                Review student accounts and access status.
            </p>
        </div>

    </div>


    <!-- Statistiques étudiants -->

    <div class="stats-grid">

        <article class="stat-card">
            <span>TOTAL STUDENTS</span>
            <strong><?= number_format($totalStudents) ?></strong>
            <small>Registered accounts</small>
        </article>

        <article class="stat-card">
            <span>ACTIVE STUDENTS</span>
            <strong><?= number_format($activeStudents) ?></strong>
            <small>Accounts with access</small>
        </article>

        <article class="stat-card">
            <span>INACTIVE STUDENTS</span>
            <strong><?= number_format($inactiveStudents) ?></strong>
            <small>Deactivated accounts</small>
        </article>

    </div>


    <?php if ($message !== ""): ?>

        <p
            class="form-feedback"
            role="status"
            style="<?= $messageType === "success"
                ? "color:#287a50;"
                : "color:#b04444;" ?>"
        >
            <?= studentEscape($message) ?>
        </p>

    <?php endif; ?>


    <!-- Liste des étudiants -->

    <section class="content-card table-card">

        <div class="table-toolbar">

            <label class="search-box compact-search">

                <span>⌕</span>

                <input
                    type="search"
                    id="studentSearch"
                    placeholder="Search by name, matricule or email..."
                >

            </label>

            <span class="muted">
                <?= number_format($totalStudents) ?> student(s)
            </span>

        </div>


        <div class="table-scroll">

            <table id="studentsTable">

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Matricule</th>
                        <th>Group</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Registration date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($students)): ?>

                        <tr>
                            <td colspan="7">
                                No students registered yet.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($students as $student): ?>

                            <?php
                            $isActive = (int) $student["actif"] === 1;
                            ?>

                            <tr class="student-row">

                                <td>
                                    <strong>
                                        <?= studentEscape(
                                            $student["prenom"] . " " . $student["nom"]
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= studentEscape($student["matricule"]) ?>
                                </td>

                                <td>
                                    <?= studentEscape($student["groupe"] ?: "—") ?>
                                </td>

                                <td>
                                    <?= studentEscape($student["email"]) ?>
                                </td>

                                <td>

                                    <?php if ($isActive): ?>

                                        <span class="table-status current">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="table-status overdue">
                                            Inactive
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= !empty($student["date_inscription"])
                                        ? date(
                                            "d M Y",
                                            strtotime($student["date_inscription"])
                                        )
                                        : "—"
                                    ?>
                                </td>

                                <td>

                                    <form method="POST" action="etudiants.php">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= studentEscape($_SESSION["student_token"]) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="student_id"
                                            value="<?= (int) $student["id"] ?>"
                                        >

                                        <button
                                            class="btn btn-outline btn-xs"
                                            type="submit"
                                            name="toggle_student"
                                            value="1"
                                            onclick="return confirm('Are you sure you want to <?= $isActive ? "deactivate" : "activate" ?> this student account?');"
                                        >

                                            <?= $isActive
                                                ? "Deactivate"
                                                : "Activate"
                                            ?>

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="muted table-note">
            Student accounts are managed directly from the library database.
        </p>

    </section>

</main>


<script>
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("studentSearch");
    const rows = document.querySelectorAll(".student-row");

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
