
<?php
require_once __DIR__ . "/auth_check.php";
require_once __DIR__ . "/config/db.php";

$pageTitle = "TIXORA | Événements";

// Récupérer la catégorie sélectionnée
$category = $_GET['cat'] ?? '';

// Récupérer les événements et le nombre de places
$sql = "
    SELECT
        e.id,
        e.title,
        e.city,
        e.event_date,
        e.price,
        e.image,
        e.description,
        c.name AS category,

        (SELECT COUNT(*)
         FROM seats s
         WHERE s.event_id = e.id) AS total_seats,

        (SELECT COUNT(DISTINCT rs.seat_id)
         FROM reservation_seats rs
         INNER JOIN reservations r
             ON r.id = rs.reservation_id
         WHERE r.event_id = e.id
           AND r.status = 'confirmed') AS reserved_seats

    FROM events e
    LEFT JOIN categories c ON e.category_id = c.id
    WHERE e.status = 'active'
";

// Filtrer par catégorie
if (!empty($category)) {
    $sql .= " AND c.name = :category";
}

$sql .= " ORDER BY e.event_date ASC";

// Exécuter la requête
$query = $pdo->prepare($sql);

if (!empty($category)) {

    $categoryNames = [
        'theatre' => 'Théâtre',
        'cinema' => 'Cinéma',
        'festival' => 'Festival',
        'sport' => 'Sport'
    ];

    $selectedCategory = $categoryNames[$category] ?? $category;

    $query->execute([
        'category' => $selectedCategory
    ]);

} else {
    $query->execute();
}

$events = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="/TIXORA/assets/css/style.css">

    <style>
        /* IMAGE DE L'ÉVÉNEMENT */

        .event-image {
            position: relative;
            overflow: hidden;
        }

        .event-image img {
            width: 100%;
            display: block;
            transition: transform 0.6s ease, filter 0.5s ease;
        }

        .event-card:hover .event-image img {
            transform: scale(1.05);
        }

        /* OVERLAY SOLD OUT */

        .sold-out-overlay {
            position: absolute;
            inset: 0;
            z-index: 3;
            display: flex;
            justify-content: center;
            align-items: center;
            background: rgba(13, 10, 25, 0.55);
            backdrop-filter: blur(3px);
        }

        /* BADGE ÉLÉGANT */

        .sold-out-badge {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 9px;
            padding: 24px 30px;
            color: #f8e6b0;
            text-align: center;

            border: 1px solid #d6b66d;

            background: linear-gradient(
                135deg,
                rgba(35, 25, 49, 0.97),
                rgba(13, 10, 25, 0.97)
            );

            box-shadow:
                0 0 20px rgba(214, 182, 109, 0.3),
                inset 0 0 15px rgba(214, 182, 109, 0.08);

            transform: rotate(-6deg);
            animation: soldOutAppear 0.7s ease;
        }

        .sold-out-badge strong {
            font-size: 27px;
            letter-spacing: 4px;
            font-weight: 900;
        }

        .sold-out-badge small {
            font-size: 9px;
            letter-spacing: 1.5px;
        }

        .sold-out-icon {
            font-size: 26px;
            color: #e6c77e;
        }

        @keyframes soldOutAppear {
            from {
                opacity: 0;
                transform: rotate(-6deg) scale(0.7);
            }

            to {
                opacity: 1;
                transform: rotate(-6deg) scale(1);
            }
        }

        /* BOUTON ÉVÉNEMENT COMPLET */

        .details-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            pointer-events: none;
        }
    </style>

</head>

<body>

<header class="navbar">

    <a href="index.php" class="logo">✦ TIXORA</a>

    <nav class="nav-links">
        <a href="index.php">Accueil</a>
        <a href="events.php" class="active">Événements</a>
        <a href="categories.php">Catégories</a>
        <a href="my-tickets.php">Mes billets</a>
    </nav>

    <div class="nav-actions">

        <?php if (isset($_SESSION['user_id'])): ?>

            <?php
            $initial = strtoupper(
                mb_substr(trim($_SESSION['full_name']), 0, 1, 'UTF-8')
            );
            ?>

            <div class="user-avatar-container">

                <div class="user-avatar">
                    <?= htmlspecialchars($initial) ?>
                </div>

                <div class="user-tooltip">
                    <?= htmlspecialchars($_SESSION['full_name']) ?>
                </div>

            </div>

        <?php else: ?>

            <a href="auth/login.php" class="login-btn">
                Se connecter
            </a>

        <?php endif; ?>

    </div>

</header>

<main class="events-section">

    <div class="section-heading">
        <div>
            <span class="section-label">DÉCOUVREZ</span>
            <h2>Tous les événements</h2>
        </div>
    </div>

    <div class="events-container">

        <?php if (count($events) > 0): ?>

            <?php foreach ($events as $event): ?>

                <?php
                $isSoldOut = (
                    (int)$event['total_seats'] > 0 &&
                    (int)$event['reserved_seats'] >= (int)$event['total_seats']
                );
                ?>

                <article class="event-card">

                    <div class="event-image">

                        <?php if (!empty($event['image'])): ?>

                            <img
                                src="assets/images/<?= htmlspecialchars($event['image']) ?>"
                                alt="<?= htmlspecialchars($event['title']) ?>"
                            >

                        <?php endif; ?>

                        <span class="event-category">
                            <?= htmlspecialchars($event['category'] ?? 'Autre') ?>
                        </span>

                        <?php if ($isSoldOut): ?>

                            <div class="sold-out-overlay">

                                <div class="sold-out-badge">

                                    <span class="sold-out-icon">✦</span>

                                    <strong>SOLD OUT</strong>

                                    <small>
                                        TOUTES LES PLACES SONT RÉSERVÉES
                                    </small>

                                </div>

                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="event-info">

                        <h3>
                            <?= htmlspecialchars($event['title']) ?>
                        </h3>

                        <p>
                            📍 <?= htmlspecialchars($event['city']) ?>
                        </p>

                        <p>
                            📅 <?= date('d/m/Y H:i', strtotime($event['event_date'])) ?>
                        </p>

                        <div class="event-bottom">

                            <span class="event-price">
                                <?= htmlspecialchars((string)$event['price']) ?> DH
                            </span>

                            <?php if ($isSoldOut): ?>

                                <button class="details-btn" disabled>
                                    Complet
                                </button>

                            <?php else: ?>

                                <a
                                    href="event-details.php?id=<?= (int)$event['id'] ?>"
                                    class="details-btn"
                                >
                                    Réserver →
                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Aucun événement disponible pour le moment.</p>

        <?php endif; ?>

    </div>

</main>

<footer class="footer">

    <a href="index.php" class="logo">✦ TIXORA</a>

    <p>Découvrez, réservez et vivez vos événements préférés.</p>

    <p class="copyright">
        © 2026 TIXORA. Tous droits réservés.
    </p>

</footer>

</body>
</html>
```