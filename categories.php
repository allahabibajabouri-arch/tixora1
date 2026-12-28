<?php
require_once "auth_check.php";
?>
<?php

$pageTitle = "TIXORA | Catégories";

$categories = [
    [
        "name" => "Festivals",
        "description" => "Musique et spectacles",
        "icon" => "♫",
        "link" => "festival"
    ],
    [
        "name" => "Sport",
        "description" => "Vivez la compétition",
        "icon" => "⚽",
        "link" => "sport"
    ],
    [
        "name" => "Cinéma",
        "description" => "Découvrez les films",
        "icon" => "🎬",
        "link" => "cinema"
    ],
    [
        "name" => "Théâtre",
        "description" => "Art et culture",
        "icon" => "🎭",
        "link" => "theatre"
    ]
];

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<header class="navbar">

    <a href="index.php" class="logo">
        ✦ TIXORA
    </a>

    <nav class="nav-links">
        <a href="index.php">Accueil</a>
        <a href="events.php">Événements</a>
        <a href="categories.php" class="active">Catégories</a>
        <a href="my-tickets.php">Mes billets</a>
    </nav>
<div class="nav-actions">
    <a href="/TIXORA/auth/login.php" class="login-btn">Se connecter</a>
</div>

</header>

<main class="categories-section">

    <div class="section-heading">
        <div>
            <span class="section-label">EXPLOREZ</span>
            <h2>Nos catégories</h2>
            <p>Découvrez les événements selon vos préférences.</p>
        </div>
    </div>

    <div class="categories">

        <?php foreach ($categories as $category): ?>

            <a href="events.php?cat=<?= urlencode($category['link']) ?>"
               class="category-card">

                <span class="category-icon">
                    <?= $category['icon'] ?>
                </span>

                <h3>
                    <?= htmlspecialchars($category['name']) ?>
                </h3>

                <p>
                    <?= htmlspecialchars($category['description']) ?>
                </p>

            </a>

        <?php endforeach; ?>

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
je veut dev cette par pour qu'il soit  d'un ingenieur