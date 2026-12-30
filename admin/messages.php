
<?php
require_once __DIR__ . "/../includes/db.php";

// Admin protection
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

// CSRF token
if (empty($_SESSION["message_token"])) {
    $_SESSION["message_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Handle actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        if (
            !isset($_POST["token"]) ||
            !hash_equals($_SESSION["message_token"], $_POST["token"])
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $action = $_POST["action"] ?? "";
        $id = (int)($_POST["id"] ?? 0);

        if ($id <= 0) {
            throw new Exception("Invalid message.");
        }

        // MARK AS READ
        if ($action === "read") {

            $stmt = $pdo->prepare("
                UPDATE messages
                SET lu = 1
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            $message = "Message marked as read.";
        }

        // MARK AS UNREAD
        elseif ($action === "unread") {

            $stmt = $pdo->prepare("
                UPDATE messages
                SET lu = 0
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            $message = "Message marked as unread.";
        }

        // DELETE MESSAGE
        elseif ($action === "delete") {

            $stmt = $pdo->prepare("
                DELETE FROM messages
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Message not found.");
            }

            $message = "Message deleted successfully.";
        }

        else {
            throw new Exception("Unknown action.");
        }

    } catch (Throwable $e) {

        $message = $e->getMessage();
        $messageType = "error";
    }

    $_SESSION["message_flash"] = [
        "message" => $message,
        "type" => $messageType
    ];

    header("Location: " . BASE_URL . "admin/messages.php");
    exit;
}

// Flash message
if (isset($_SESSION["message_flash"])) {

    $message = $_SESSION["message_flash"]["message"];
    $messageType = $_SESSION["message_flash"]["type"];

    unset($_SESSION["message_flash"]);
}

// Retrieve messages
$stmt = $pdo->query("
    SELECT
        id,
        nom,
        email,
        sujet,
        message,
        date_envoi,
        lu
    FROM messages
    ORDER BY lu ASC, date_envoi DESC
");

$messages = $stmt->fetchAll();

$totalMessages = count($messages);
$unreadMessages = 0;
$readMessages = 0;

foreach ($messages as $msg) {

    if ((int)$msg["lu"] === 0) {
        $unreadMessages++;
    } else {
        $readMessages++;
    }
}

$pageTitle = "Messages";
$activePage = "messages";

require __DIR__ . "/../includes/header.php";
?>

<main class="container page-main">

    <div class="page-intro admin-page-intro">
        <div>
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Messages <em>management.</em></h1>
            <p>Messages received through the contact form.</p>
        </div>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert <?php echo $messageType === "error" ? "alert-error" : "alert-success"; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- STATISTICS -->
    <section class="stats-grid">

        <article class="stat-card">
            <span class="stat-label">Total Messages</span>
            <strong><?php echo $totalMessages; ?></strong>
        </article>

        <article class="stat-card">
            <span class="stat-label">Unread Messages</span>
            <strong><?php echo $unreadMessages; ?></strong>
        </article>

        <article class="stat-card">
            <span class="stat-label">Read Messages</span>
            <strong><?php echo $readMessages; ?></strong>
        </article>

    </section>

    <!-- MESSAGES TABLE -->
    <section class="content-card table-card">

        <div class="table-toolbar">

            <label class="search-box compact-search">
                <span>⌕</span>

                <input
                    type="search"
                    id="messageSearch"
                    placeholder="Search messages..."
                >
            </label>

            <span class="muted">
                <?php echo $totalMessages; ?> messages
            </span>

        </div>

        <div class="table-scroll">

            <table id="messagesTable">

                <thead>
                    <tr>
                        <th>Sender</th>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($messages)): ?>

                    <tr>
                        <td colspan="5">
                            No messages received yet.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($messages as $msg): ?>

                        <?php
                        $isRead = (int)$msg["lu"] === 1;
                        ?>

                        <tr>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($msg["nom"]); ?>
                                </strong>

                                <br>

                                <small class="muted">
                                    <?php echo htmlspecialchars($msg["email"]); ?>
                                </small>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($msg["sujet"]); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date(
                                        "d M Y",
                                        strtotime($msg["date_envoi"])
                                    )
                                );
                                ?>
                            </td>

                            <td>

                                <?php if ($isRead): ?>

                                    <span class="status-badge status-success">
                                        Read
                                    </span>

                                <?php else: ?>

                                    <span class="status-badge status-warning">
                                        Unread
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <div class="table-actions">

                                    <button
                                        type="button"
                                        class="btn btn-small btn-outline"
                                        onclick="toggleMessage(<?php echo (int)$msg['id']; ?>)"
                                    >
                                        View
                                    </button>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="token"
                                            value="<?php echo htmlspecialchars($_SESSION["message_token"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo (int)$msg["id"]; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="<?php echo $isRead ? "unread" : "read"; ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-small btn-primary"
                                        >
                                            <?php echo $isRead ? "Mark unread" : "Mark as read"; ?>
                                        </button>

                                    </form>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this message?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="token"
                                            value="<?php echo htmlspecialchars($_SESSION["message_token"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo (int)$msg["id"]; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-small btn-danger"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                        <!-- MESSAGE DETAILS -->
                        <tr
                            id="message-details-<?php echo (int)$msg["id"]; ?>"
                            style="display:none;"
                        >

                            <td colspan="5">

                                <div class="content-card" style="margin:10px 0;">

                                    <h3>
                                        <?php echo htmlspecialchars($msg["sujet"]); ?>
                                    </h3>

                                    <p>
                                        <strong>From:</strong>
                                        <?php echo htmlspecialchars($msg["nom"]); ?>
                                    </p>

                                    <p>
                                        <strong>Email:</strong>
                                        <?php echo htmlspecialchars($msg["email"]); ?>
                                    </p>

                                    <p>
                                        <strong>Message:</strong>
                                    </p>

                                    <p style="white-space:pre-wrap;"><?php
                                        echo htmlspecialchars($msg["message"]);
                                    ?></p>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script>
function toggleMessage(id) {

    const details = document.getElementById("message-details-" + id);

    if (!details) {
        return;
    }

    details.style.display =
        details.style.display === "none" ? "table-row" : "none";
}

document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("messageSearch");
    const rows = document.querySelectorAll(
        "#messagesTable tbody tr:not([id^='message-details-'])"
    );

    searchInput.addEventListener("input", function () {

        const search = this.value.toLowerCase().trim();

        rows.forEach(function (row) {

            const text = row.textContent.toLowerCase();

            const visible = text.includes(search);

            row.style.display = visible ? "" : "none";

            const detailsId = row.nextElementSibling;

            if (
                detailsId &&
                detailsId.id.startsWith("message-details-")
            ) {
                detailsId.style.display = "none";
            }

        });

    });

});
</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>
