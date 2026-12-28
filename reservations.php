
<?php
require_once "auth_check.php";
require_once "config/db.php";

// Récupérer l'identifiant de l'événement
$event_id = $_GET['event'] ?? '';

if (!ctype_digit((string)$event_id)) {
    exit("Événement introuvable.");
}

// Récupérer l'événement
$sql = "
    SELECT
        e.id,
        e.title,
        e.description,
        e.city,
        e.event_date,
        e.price,
        e.image,
        e.capacity,
        e.booking_type,
        c.name AS category
    FROM events e
    LEFT JOIN categories c ON e.category_id = c.id
    WHERE e.id = ? AND e.status = 'active'
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$event_id]);

$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    exit("Événement introuvable ou indisponible.");
}

// Si l'événement utilise des sièges numérotés,
// rediriger vers la page de sélection des sièges.
if ($event['booking_type'] === 'numbered') {
    header("Location: seat-selection.php?event=" . (int)$event['id']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Réserver | TIXORA</title>

    <link rel="stylesheet" href="/TIXORA/assets/css/style.css?v=2">
</head>

<body>

<header class="booking-header">
    <a href="index.php" class="booking-logo">✦ TIXORA</a>
    <a href="events.php" class="booking-header-link">Événements</a>
</header>

<main class="booking-page">

    <div class="booking-heading">
        <span>VOTRE EXPÉRIENCE COMMENCE ICI</span>
        <h1>Réserver votre place</h1>
        <p>Choisissez le nombre de places pour votre événement.</p>
    </div>

    <article class="booking-card">

        <div class="booking-image">

            <?php if (!empty($event['image'])): ?>

                <img
                    src="assets/images/<?= htmlspecialchars($event['image']) ?>"
                    alt="<?= htmlspecialchars($event['title']) ?>"
                >

            <?php endif; ?>

        </div>

        <div class="booking-content">

            <span class="booking-category">
                <?= htmlspecialchars($event['category'] ?? 'Événement') ?>
            </span>

            <h2>
                <?= htmlspecialchars($event['title']) ?>
            </h2>

            <div class="booking-details">

                <p>📍 <?= htmlspecialchars($event['city']) ?></p>

                <p>
                    📅 <?= date('d/m/Y à H:i', strtotime($event['event_date'])) ?>
                </p>

            </div>

            <div class="booking-price">
                <?= number_format((float)$event['price'], 2, ',', ' ') ?>
                DH
                <small>/ personne</small>
            </div>

            <form action="reserve.php" method="POST" class="booking-form">

                <input
                    type="hidden"
                    name="event_id"
                    value="<?= (int)$event['id'] ?>"
                >

                <label for="quantity">Nombre de places</label>

                <input
                    type="number"
                    id="quantity"
                    name="quantity"
                    min="1"
                    max="<?= (int)$event['capacity'] ?>"
                    value="1"
                    required
                >

                <button type="submit">
                    Continuer la réservation →
                </button>

            </form>

            <a href="events.php" class="booking-back">
                ← Retour aux événements
            </a>

        </div>

    </article>

</main>

</body>
</html>
