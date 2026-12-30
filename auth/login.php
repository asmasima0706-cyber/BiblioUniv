
<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "Log in";

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {

        $erreur = "Please fill in all fields.";

    } else {

        $stmt = $pdo->prepare("
            SELECT
                id,
                nom,
                prenom,
                email,
                mot_de_passe,
                role,
                actif
            FROM utilisateurs
            WHERE email = :email
            LIMIT 1
        ");

        $stmt->execute([
            "email" => $email
        ]);

        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user["mot_de_passe"])) {

            $erreur = "Incorrect email or password.";

        } elseif (!(int) $user["actif"]) {

            $erreur = "Your account is currently disabled.";

        } else {

            session_regenerate_id(true);

            $_SESSION["user_id"] = (int) $user["id"];
            $_SESSION["user_nom"] = $user["nom"];
            $_SESSION["user_prenom"] = $user["prenom"];
            $_SESSION["user_email"] = $user["email"];
            $_SESSION["user_role"] = $user["role"];

            if ($user["role"] === "admin") {

                header("Location: " . BASE_URL . "admin/dashboard.php");
                exit;

            } else {

                header("Location: " . BASE_URL . "etudiant/dashboard.php");
                exit;

            }
        }
    }
}

require __DIR__ . "/../includes/header.php";
?>

<main class="auth-shell">

    <section class="auth-panel">

        <span class="eyebrow">WELCOME BACK</span>

        <h1>Good to see <em>you.</em></h1>

        <p>Sign in to access your personal library space.</p>

        <form
            class="form-card auth-form"
            id="loginForm"
            method="POST"
            action=""
        >

            <label>
                Email address

                <input
                    type="email"
                    name="email"
                    required
                    placeholder="name@example.com"
                    value="<?= htmlspecialchars($_POST["email"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                >
            </label>

            <label>
                Password

                <input
                    type="password"
                    name="password"
                    required
                    placeholder="Enter your password"
                >
            </label>

            <button
                class="btn btn-primary btn-wide"
                type="submit"
            >
                Log in
            </button>

            <?php if ($erreur !== ""): ?>

                <p class="form-feedback error" aria-live="polite">
                    <?= htmlspecialchars($erreur, ENT_QUOTES, "UTF-8") ?>
                </p>

            <?php endif; ?>

        </form>

        <p class="auth-switch">
            New to BiblioUniv?
            <a href="register.php">Create an account</a>
        </p>

    </section>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
