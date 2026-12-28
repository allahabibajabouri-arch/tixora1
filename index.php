
<?php
require_once "auth_check.php";
require_once "config/db.php";

$pageTitle = "TIXORA | Discover Events";

// Récupérer les 4 derniers événements actifs
$sql = "
    SELECT
        e.id,
        e.title,
        e.city,
        e.event_date,
        e.price,
        e.image,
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
    ORDER BY e.id DESC
    LIMIT 4
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* =====================================
           TIXORA - ELEGANT SOLD OUT DESIGN
        ===================================== */

        .event-image {
            position: relative;
            overflow: hidden;
        }

        /* Image claire */
        .event-image img {
            width: 100%;
            display: block;
            filter: none !important;
            transition: transform 0.6s ease;
        }

        .event-card:hover .event-image img {
            transform: scale(1.04);
        }

        /* Overlay transparent */
        .sold-out-overlay {
            position: absolute;
            inset: 0;
            z-index: 5;

            display: flex;
            align-items: center;
            justify-content: center;

            background: transparent;
            backdrop-filter: none;
        }

        /* Panneau SOLD OUT */
        .sold-out-badge {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;

            width: 72%;
            padding: 13px 10px;

            color: #f5e8b8;
            text-align: center;

            background: rgba(19, 16, 31, 0.72);

            border: 1px solid rgba(226, 199, 125, 0.85);

            box-shadow:
                0 3px 18px rgba(0, 0, 0, 0.25),
                0 0 12px rgba(226, 199, 125, 0.12);

            transform: rotate(-5deg);

            animation: soldOutAppear 0.6s ease;
        }

        .sold-out-icon {
            font-size: 17px;
            color: #e8ce8b;
        }

        .sold-out-badge strong {
            font-size: 20px;
            font-weight: 900;
            letter-spacing: 4px;
        }

        .sold-out-badge small {
            font-size: 8px;
            letter-spacing: 1px;
            color: #e8dfc4;
        }

        @keyframes soldOutAppear {
            from {
                opacity: 0;
                transform: rotate(-5deg) scale(0.8);
            }

            to {
                opacity: 1;
                transform: rotate(-5deg) scale(1);
            }
        }

        /* Bouton complet */
        .sold-button {
            opacity: 0.6;
            cursor: not-allowed;
            pointer-events: none;
        }

        .sold-button:disabled {
            cursor: not-allowed;
        }

    </style>

</head>

<body>

    <!-- ========== NAVIGATION ========== -->

    <header class="navbar">

        <a href="index.php" class="logo">
            <span class="logo-icon">✦</span>
            TIXORA
        </a>

        <nav class="nav-links">

            <a href="index.php" class="active">
                Accueil
            </a>

            <a href="events.php">
                Événements
            </a>

            <a href="categories.php">
                Catégories
            </a>

            <a href="my-tickets.php">
                Mes billets
            </a>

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

    <!-- ========== HERO SECTION ========== -->

    <main>

        <section class="hero">

            <div class="hero-content">

                <span class="hero-label">
                    VIVEZ DES MOMENTS UNIQUES
                </span>

                <h1>
                    <span>Live Moments.</span>
                </h1>

                <p>
                    Découvrez les meilleurs événements
                    près de chez vous et réservez vos billets
                    en quelques clics.
                </p>

                <div class="hero-buttons">

                    <a href="events.php" class="explore-btn">
                        Explorer les événements →
                    </a>

                    <a href="categories.php" class="secondary-btn">
                        Découvrir les catégories
                    </a>

                </div>

            </div>

        </section>

        <!-- ========== CATEGORIES ========== -->

        <section class="categories-section">

            <div class="section-heading">

                <div>
                    <span class="section-label">
                        EXPLOREZ
                    </span>

                    <h2>Nos catégories</h2>
                </div>

                <a href="categories.php" class="see-all">
                    Voir toutes →
                </a>

            </div>

            <div class="categories">

                <a href="events.php?cat=festival"
                   class="category-card">

                    <span class="category-icon">♫</span>
                    <h3>Festivals</h3>
                    <p>Musique et spectacles</p>

                </a>

                <a href="events.php?cat=sport"
                   class="category-card">

                    <span class="category-icon">⚽</span>
                    <h3>Sport</h3>
                    <p>Vivez la compétition</p>

                </a>

                <a href="events.php?cat=cinema"
                   class="category-card">

                    <span class="category-icon">🎬</span>
                    <h3>Cinéma</h3>
                    <p>Découvrez les films</p>

                </a>

                <a href="events.php?cat=theatre"
                   class="category-card">

                    <span class="category-icon">🎭</span>
                    <h3>Théâtre</h3>
                    <p>Art et culture</p>

                </a>

            </div>

        </section>

        <!-- ========== EVENEMENTS POPULAIRES ========== -->

        <section class="events-section">

            <div class="section-heading">

                <div>
                    <span class="section-label">
                        À NE PAS MANQUER
                    </span>

                    <h2>Événements populaires</h2>
                </div>

                <a href="events.php" class="see-all">
                    Voir tous les événements →
                </a>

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
                                    <?= htmlspecialchars($event['category'] ?? 'Événement') ?>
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
                                    📅 <?= date('d/m/Y à H:i', strtotime($event['event_date'])) ?>
                                </p>

                                <div class="event-bottom">

                                    <span class="event-price">
                                        <?= htmlspecialchars((string)$event['price']) ?> DH
                                    </span>

                                    <?php if ($isSoldOut): ?>

                                        <button
                                            type="button"
                                            class="details-btn sold-button"
                                            disabled
                                        >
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

        </section>

    </main>

    <!-- ========== FOOTER ========== -->

    <footer class="footer">

        <a href="index.php" class="logo">
            ✦ TIXORA
        </a>

        <p>
            Découvrez, réservez et vivez vos événements préférés.
        </p>

        <p class="copyright">
            © 2026 TIXORA. Tous droits réservés.
        </p>

    </footer>

</body>
</html>
```