

<?php
require_once __DIR__ . "/includes/db.php";

$pageTitle = "Welcome";
$activePage = "home";

/* Retrieve the 6 most recently added books */
$bookStmt = $pdo->query("
    SELECT
        l.id,
        l.titre,
        l.auteur,
        l.isbn,
        l.couverture,
        l.nb_disponibles,
        c.nom AS categorie
    FROM livres l
    LEFT JOIN categories c ON c.id = l.categorie_id
    ORDER BY l.date_ajout DESC, l.id DESC
    LIMIT 6
");

$books = $bookStmt->fetchAll();

/* Prepare books for the existing JavaScript renderer */
$catalogueBooks = [];

foreach ($books as $book) {
    $catalogueBooks[] = [
        "id" => (int) $book["id"],
        "title" => $book["titre"],
        "author" => $book["auteur"],
        "category" => $book["categorie"] ?? "Uncategorized",
        "isbn" => $book["isbn"] ?? "",
        "available" => (int) $book["nb_disponibles"] > 0,
        "cover" => $book["couverture"] ?? ""
    ];
}

require __DIR__ . "/includes/header.php";
?>

<main>

  <section class="hero container">
    <div class="hero-copy">
      <span class="eyebrow">YOUR UNIVERSITY LIBRARY</span>

      <h1>
        Discover knowledge.<br>
        <em>Open new worlds.</em>
      </h1>

      <p class="lead">
        Explore the university collection, find your next great read,
        and keep your academic journey moving.
      </p>

      <div class="hero-actions">
        <a class="btn btn-primary" href="catalogue.php">
          Explore catalogue <span>↗</span>
        </a>

        <a class="text-link" href="auth/register.php">
          Create an account
        </a>
      </div>

      <div class="hero-note">
        <span class="status-dot"></span>
        A quieter place to learn, discover and grow.
      </div>
    </div>

    <div class="hero-art">
      <div
        class="hero-image"
        role="img"
        aria-label="Warm university library reading room"
      ></div>

      <div class="floating-note">
        <span class="note-icon">✦</span>
        <div>
          <strong>Read. Learn. Repeat.</strong>
          <small>Your knowledge starts here.</small>
        </div>
      </div>

      <div class="hero-index">
        B / U <span>EST. 2026</span>
      </div>
    </div>
  </section>

  <section class="quick-strip">
    <div class="container quick-grid">

      <div>
        <span class="quick-number">01</span>
        <strong>Explore</strong>
        <small>Browse the collection</small>
      </div>

      <div>
        <span class="quick-number">02</span>
        <strong>Reserve</strong>
        <small>Save a book for later</small>
      </div>

      <div>
        <span class="quick-number">03</span>
        <strong>Discover</strong>
        <small>Build your knowledge</small>
      </div>

    </div>
  </section>

  <section class="section container">

    <div class="section-heading">
      <div>
        <span class="eyebrow">CURATED FOR YOU</span>
        <h2>Recently added <em>books</em></h2>
      </div>

      <a class="text-link" href="catalogue.php">
        View all books ↗
      </a>
    </div>

    <div
      class="book-grid"
      id="latestBooks"
      aria-live="polite"
    ></div>

  </section>

  <section class="hours-section">

    <div class="container hours-layout">

      <div>
        <span class="eyebrow light">
          MAKE TIME FOR KNOWLEDGE
        </span>

        <h2>
          A space to focus.<br>
          <em>A place to belong.</em>
        </h2>

        <p>
          Whether you are researching, studying or simply curious,
          the library is here to support every step.
        </p>

        <a class="btn btn-light" href="contact.php">
          Get in touch ↗
        </a>
      </div>

      <div class="hours-card">

        <span class="eyebrow">LIBRARY HOURS</span>
        <h3>Visit us</h3>

        <div class="hours-row">
          <span>Sunday – Thursday</span>
          <strong>08:00 – 16:00</strong>
        </div>

        <div class="hours-row">
          <span>Friday – Saturday</span>
          <strong>Closed</strong>
        </div>

        <p class="muted">
          Hours shown are illustrative and can be updated by the library.
        </p>

      </div>

    </div>

  </section>

</main>

<script>
window.catalogueBooks = <?= json_encode(
    $catalogueBooks,
    JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_HEX_TAG
    | JSON_HEX_APOS
    | JSON_HEX_AMP
    | JSON_HEX_QUOT
) ?>;
</script>

<?php require __DIR__ . "/includes/footer.php"; ?>
