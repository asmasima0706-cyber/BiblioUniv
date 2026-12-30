
<?php
require_once __DIR__ . "/../includes/db.php";

$pageTitle = "Create account";

$erreur = "";

$nom = "";
$prenom = "";
$matricule = "";
$groupe = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom = trim($_POST["nom"] ?? "");
    $prenom = trim($_POST["prenom"] ?? "");
    $matricule = trim($_POST["matricule"] ?? "");
    $groupe = trim($_POST["groupe"] ?? "");
    $email = trim($_POST["email"] ?? "");

    $password = $_POST["password"] ?? "";
    $confirmation = $_POST["confirmation"] ?? "";

    if (
        empty($nom) ||
        empty($prenom) ||
        empty($matricule) ||
        empty($groupe) ||
        empty($email) ||
        empty($password) ||
        empty($confirmation)
    ) {

        $erreur = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $erreur = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $erreur = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirmation) {

        $erreur = "Passwords do not match.";

    } else {

        /* Vérifier email et matricule */
        $check = $pdo->prepare("
            SELECT id
            FROM utilisateurs
            WHERE email = :email
               OR matricule = :matricule
            LIMIT 1
        ");

        $check->execute([
            "email" => $email,
            "matricule" => $matricule
        ]);

        if ($check->fetch()) {

            $erreur = "This email address or student ID is already registered.";

        } else {

            try {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $insert = $pdo->prepare("
                    INSERT INTO utilisateurs
                    (
                        nom,
                        prenom,
                        matricule,
                        groupe,
                        email,
                        mot_de_passe,
                        role,
                        actif
                    )
                    VALUES
                    (
                        :nom,
                        :prenom,
                        :matricule,
                        :groupe,
                        :email,
                        :mot_de_passe,
                        'etudiant',
                        1
                    )
                ");

                $insert->execute([
                    "nom" => $nom,
                    "prenom" => $prenom,
                    "matricule" => $matricule,
                    "groupe" => $groupe,
                    "email" => $email,
                    "mot_de_passe" => $hashedPassword
                ]);

                header(
                    "Location: " . BASE_URL .
                    "auth/login.php?registered=1"
                );
                exit;

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $erreur = "Unable to create your account. Please try again.";
            }
        }
    }
}

require __DIR__ . "/../includes/header.php";
?>

<main class="auth-shell">

    <section class="auth-panel auth-panel-wide">

        <span class="eyebrow">BECOME A MEMBER</span>

        <h1>Your next chapter <em>starts here.</em></h1>

        <p>
            Create your student account to reserve books and follow your loans.
        </p>

        <form
            class="form-card register-grid"
            id="registerForm"
            method="POST"
            action=""
        >

            <label>
                Last name
                <input
                    name="nom"
                    required
                    placeholder="Last name"
                    value="<?= htmlspecialchars($nom, ENT_QUOTES, "UTF-8") ?>"
                >
            </label>

            <label>
                First name
                <input
                    name="prenom"
                    required
                    placeholder="First name"
                    value="<?= htmlspecialchars($prenom, ENT_QUOTES, "UTF-8") ?>"
                >
            </label>

            <label>
                Student ID / Matricule
                <input
                    name="matricule"
                    required
                    placeholder="Your matricule"
                    value="<?= htmlspecialchars($matricule, ENT_QUOTES, "UTF-8") ?>"
                    id="registerMatricule"
                    autocomplete="off"
                >
                <small class="field-feedback" id="matriculeFeedback" aria-live="polite"></small>
            </label>

            <label>
                Group
                <input
                    name="groupe"
                    required
                    placeholder="e.g. 3ISIL-G1"
                    value="<?= htmlspecialchars($groupe, ENT_QUOTES, "UTF-8") ?>"
                >
            </label>

            <label class="span-two">
                Email address
                <input
                    name="email"
                    type="email"
                    required
                    placeholder="name@example.com"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                    id="registerEmail"
                    autocomplete="email"
                >
                <small class="field-feedback" id="emailFeedback" aria-live="polite"></small>
            </label>

            <label>
                Password
                <input
                    name="password"
                    type="password"
                    minlength="8"
                    required
                    placeholder="At least 8 characters"
                >
            </label>

            <label>
                Confirm password
                <input
                    name="confirmation"
                    type="password"
                    minlength="8"
                    required
                    placeholder="Repeat password"
                >
            </label>

            <button
                class="btn btn-primary btn-wide span-two"
                type="submit"
            >
                Create my account ↗
            </button>

            <?php if ($erreur !== ""): ?>

                <p class="form-feedback error span-two" aria-live="polite">
                    <?= htmlspecialchars($erreur, ENT_QUOTES, "UTF-8") ?>
                </p>

            <?php endif; ?>

        </form>

        <p class="auth-switch">
            Already a member?
            <a href="login.php">Log in</a>
        </p>

    </section>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
