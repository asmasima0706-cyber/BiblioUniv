
<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "My profile";
$activePage = "profile";

// Student authentication
if (empty($_SESSION["user_id"])) {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

if (($_SESSION["user_role"] ?? "") !== "etudiant") {
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$success = "";
$error = "";

// CSRF token
if (empty($_SESSION["profile_token"])) {
    $_SESSION["profile_token"] = bin2hex(random_bytes(32));
}

// Get current student information
$stmt = $pdo->prepare("
    SELECT id, nom, prenom, matricule, groupe, email, mot_de_passe
    FROM utilisateurs
    WHERE id = :id AND role = 'etudiant'
    LIMIT 1
");

$stmt->execute(["id" => $userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["profile_token"], $token)
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $nom = trim($_POST["nom"] ?? "");
        $prenom = trim($_POST["prenom"] ?? "");
        $groupe = trim($_POST["groupe"] ?? "");
        $email = trim($_POST["email"] ?? "");

        $ancienPassword = $_POST["ancien_password"] ?? "";
        $nouveauPassword = $_POST["nouveau_password"] ?? "";

        if (
            $nom === "" ||
            $prenom === "" ||
            $groupe === "" ||
            $email === ""
        ) {
            $error = "Please fill in all required fields.";

        } elseif (
            mb_strlen($nom) > 100 ||
            mb_strlen($prenom) > 100 ||
            mb_strlen($groupe) > 30
        ) {
            $error = "One or more fields exceed the allowed length.";

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 190
        ) {
            $error = "Please enter a valid email address.";

        } else {

            // Check whether email belongs to another account
            $check = $pdo->prepare("
                SELECT id
                FROM utilisateurs
                WHERE email = :email
                  AND id <> :id
                LIMIT 1
            ");

            $check->execute([
                "email" => $email,
                "id" => $userId
            ]);

            if ($check->fetch()) {

                $error = "This email address is already used by another account.";

            } else {

                // Password change is optional
                $changePassword = (
                    $ancienPassword !== "" ||
                    $nouveauPassword !== ""
                );

                if ($changePassword) {

                    if (
                        $ancienPassword === "" ||
                        $nouveauPassword === ""
                    ) {
                        $error = "Enter both your current and new passwords.";

                    } elseif (
                        !password_verify(
                            $ancienPassword,
                            $user["mot_de_passe"]
                        )
                    ) {
                        $error = "Your current password is incorrect.";

                    } elseif (strlen($nouveauPassword) < 8) {
                        $error = "New password must contain at least 8 characters.";
                    }
                }

                if ($error === "") {

                    try {

                        if ($changePassword) {

                            $hashedPassword = password_hash(
                                $nouveauPassword,
                                PASSWORD_DEFAULT
                            );

                            $update = $pdo->prepare("
                                UPDATE utilisateurs
                                SET nom = :nom,
                                    prenom = :prenom,
                                    groupe = :groupe,
                                    email = :email,
                                    mot_de_passe = :password
                                WHERE id = :id
                                  AND role = 'etudiant'
                            ");

                            $update->execute([
                                "nom" => $nom,
                                "prenom" => $prenom,
                                "groupe" => $groupe,
                                "email" => $email,
                                "password" => $hashedPassword,
                                "id" => $userId
                            ]);

                        } else {

                            $update = $pdo->prepare("
                                UPDATE utilisateurs
                                SET nom = :nom,
                                    prenom = :prenom,
                                    groupe = :groupe,
                                    email = :email
                                WHERE id = :id
                                  AND role = 'etudiant'
                            ");

                            $update->execute([
                                "nom" => $nom,
                                "prenom" => $prenom,
                                "groupe" => $groupe,
                                "email" => $email,
                                "id" => $userId
                            ]);
                        }

                        // Refresh session information
                        $_SESSION["user_nom"] = $nom;
                        $_SESSION["user_prenom"] = $prenom;
                        $_SESSION["user_email"] = $email;

                        // Refresh displayed information
                        $stmt->execute(["id" => $userId]);
                        $user = $stmt->fetch();

                        $_SESSION["profile_token"] =
                            bin2hex(random_bytes(32));

                        $success = "Your profile has been updated successfully.";

                    } catch (PDOException $e) {

                        error_log("Profile update error: " . $e->getMessage());

                        $error = "Unable to update your profile. Please try again.";
                    }
                }
            }
        }
    }
}

require __DIR__ . "/../includes/header.php";

function profileEscape($value): string {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<main class="container page-main">

    <div class="page-intro">
        <span class="eyebrow">STUDENT SPACE</span>
        <h1>My <em>profile.</em></h1>
        <p>Manage your personal information and account security.</p>
    </div>

    <section class="content-card profile-card">

        <div class="card-heading">
            <h2>Personal information</h2>
        </div>

        <form
            class="form-card profile-form"
           id="profileUpdateForm"
            method="POST"
            action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>"
        >

            <input
                type="hidden"
                name="token"
                value="<?= profileEscape($_SESSION["profile_token"]) ?>"
            >

            <div class="register-grid">

                <label>
                    Last name
                    <input
                        type="text"
                        name="nom"
                        maxlength="100"
                        required
                        value="<?= profileEscape($user["nom"]) ?>"
                    >
                </label>

                <label>
                    First name
                    <input
                        type="text"
                        name="prenom"
                        maxlength="100"
                        required
                        value="<?= profileEscape($user["prenom"]) ?>"
                    >
                </label>

                <label>
                    Student ID / Matricule
                    <input
                        type="text"
                        value="<?= profileEscape($user["matricule"]) ?>"
                        disabled
                    >
                    <small>Student ID cannot be changed.</small>
                </label>

                <label>
                    Group
                    <input
                        type="text"
                        name="groupe"
                        maxlength="30"
                        required
                        value="<?= profileEscape($user["groupe"]) ?>"
                    >
                </label>

                <label class="span-two">
                    Email address
                    <input
                        type="email"
                        name="email"
                        maxlength="190"
                        required
                        value="<?= profileEscape($user["email"]) ?>"
                    >
                </label>

            </div>

            <div class="profile-password-section">

                <h3>Change password</h3>

                <p class="muted">
                    Leave these fields empty if you do not want to change your password.
                </p>

                <div class="register-grid">

                    <label>
                        Current password
                        <input
                            type="password"
                            name="ancien_password"
                            autocomplete="current-password"
                            placeholder="Enter current password"
                        >
                    </label>

                    <label>
                        New password
                        <input
                            type="password"
                            name="nouveau_password"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="At least 8 characters"
                        >
                    </label>

                </div>

            </div>

            <button
                class="btn btn-primary"
                type="submit"
            >
                Save changes
            </button>

            <?php if ($success !== ""): ?>
                <p class="form-feedback success" role="status">
                    <?= profileEscape($success) ?>
                </p>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <p class="form-feedback error" role="alert">
                    <?= profileEscape($error) ?>
                </p>
            <?php endif; ?>

        </form>

    </section>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
