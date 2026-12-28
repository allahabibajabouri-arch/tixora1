
<?php
require_once "auth_check.php";
require_once "config/db.php";

// Vérifier que le formulaire a été envoyé
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: events.php");
    exit;
}

// Récupérer les informations du formulaire
$event_id = $_POST['event_id'] ?? '';
$quantity = $_POST['quantity'] ?? '';

// Vérifier les données
if (
    !ctype_digit((string)$event_id) ||
    !ctype_digit((string)$quantity) ||
    (int)$event_id < 1 ||
    (int)$quantity < 1
) {
    exit("Informations de réservation invalides.");
}

$event_id = (int)$event_id;
$quantity = (int)$quantity;

$errorMessage = "";

try {

    // Démarrer une transaction
    $pdo->beginTransaction();

    // 1. Récupérer l'événement et sa catégorie
    $stmt = $pdo->prepare("
        SELECT
            e.id,
            e.title,
            e.price,
            e.capacity,
            e.category_id,
            c.name AS category_name
        FROM events e
        LEFT JOIN categories c ON e.category_id = c.id
        WHERE e.id = ?
        AND e.status = 'active'
        FOR UPDATE
    ");

    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        throw new Exception(
            "Événement introuvable ou indisponible."
        );
    }

    // Vérifier que l'événement possède une catégorie
    if ($event['category_id'] === null) {
        throw new Exception(
            "Cet événement n'a pas de catégorie définie."
        );
    }

    // 2. Vérifier les places disponibles
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantity), 0)
        FROM reservations
        WHERE event_id = ?
        AND status IN ('confirmed', 'pending')
    ");

    $stmt->execute([$event_id]);

    $reservedPlaces = (int)$stmt->fetchColumn();

    $availablePlaces =
        (int)$event['capacity'] - $reservedPlaces;

    if ($quantity > $availablePlaces) {
        throw new Exception(
            "Il ne reste que " .
            $availablePlaces .
            " place(s) disponible(s)."
        );
    }

    // 3. Verrouiller le compte du client
    // Cela évite deux calculs promotionnels simultanés
    // pour le même utilisateur.
    $stmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$_SESSION['user_id']]);

    if (!$stmt->fetch()) {
        throw new Exception("Utilisateur introuvable.");
    }

    // 4. Compter les billets déjà achetés
    // par ce client dans cette catégorie
    $stmt = $pdo->prepare("
        SELECT t.id
        FROM tickets t
        INNER JOIN reservations r
            ON t.reservation_id = r.id
        INNER JOIN events e
            ON r.event_id = e.id
        WHERE r.user_id = ?
        AND e.category_id = ?
        AND r.status IN ('confirmed', 'pending')
        AND t.status IN ('valid', 'used')
        FOR UPDATE
    ");

    $stmt->execute([
        $_SESSION['user_id'],
        $event['category_id']
    ]);

    $previousTickets = count(
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );

    // 5. Calculer les prix et les réductions
    $price = (float)$event['price'];

    $totalAmount = 0;
    $totalDiscount = 0;
    $ticketDetails = [];

    for ($i = 1; $i <= $quantity; $i++) {

        // Position du billet dans les achats
        // de cette catégorie
        $ticketNumber = $previousTickets + $i;

        $discount = 0;

        // Chaque 6e billet bénéficie de 20 %
        if ($ticketNumber % 6 === 0) {
            $discount = round($price * 0.20, 2);
        }

        $finalPrice = round($price - $discount, 2);

        $totalAmount += $finalPrice;
        $totalDiscount += $discount;

        $ticketDetails[] = [
            'unit_price' => $price,
            'discount_amount' => $discount
        ];
    }

    $totalAmount = round($totalAmount, 2);
    $totalDiscount = round($totalDiscount, 2);

    // 6. Générer un code de réservation unique
    $reservationCode =
        "TIX-" . strtoupper(bin2hex(random_bytes(5)));

    // 7. Enregistrer la réservation
    $stmt = $pdo->prepare("
        INSERT INTO reservations
        (
            user_id,
            event_id,
            quantity,
            total_amount,
            reservation_code,
            status
        )
        VALUES (?, ?, ?, ?, ?, 'confirmed')
    ");

    $stmt->execute([
        $_SESSION['user_id'],
        $event_id,
        $quantity,
        $totalAmount,
        $reservationCode
    ]);

    // Récupérer l'identifiant de la réservation
    $reservationId = $pdo->lastInsertId();

    // 8. Préparer la création des billets
    $ticketStmt = $pdo->prepare("
        INSERT INTO tickets
        (
            reservation_id,
            ticket_code,
            status,
            unit_price,
            discount_amount
        )
        VALUES (?, ?, 'valid', ?, ?)
    ");

    $ticketCodes = [];

    // 9. Créer les billets avec leurs réductions
    foreach ($ticketDetails as $ticket) {

        $ticketCode =
            "TIX-" . strtoupper(bin2hex(random_bytes(6)));

        $ticketStmt->execute([
            $reservationId,
            $ticketCode,
            $ticket['unit_price'],
            $ticket['discount_amount']
        ]);

        $ticketCodes[] = $ticketCode;
    }

    // 10. Valider toutes les opérations
    $pdo->commit();

} catch (Exception $e) {

    // Annuler les opérations en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $errorMessage = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Confirmation | TIXORA</title>

    <link rel="stylesheet" href="/TIXORA/assets/css/style.css?v=2">

    <style>
        .confirmation-container {
            max-width: 650px;
            margin: 70px auto;
            padding: 35px;
            background: #17172d;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 18px;
            color: white;
            text-align: center;
        }

        .confirmation-icon {
            font-size: 55px;
            margin-bottom: 15px;
        }

        .confirmation-container h1 {
            margin-bottom: 15px;
        }

        .confirmation-container p {
            color: #c4c4d6;
            margin: 12px 0;
        }

        .confirmation-code {
            background: #22223d;
            padding: 15px;
            border-radius: 10px;
            margin: 25px 0;
            font-weight: bold;
            letter-spacing: 1px;
            overflow-wrap: anywhere;
        }

        .ticket-code {
            background: #22223d;
            padding: 12px;
            margin: 10px 0;
            border-radius: 8px;
            color: #c9a7ff;
            overflow-wrap: anywhere;
        }

        .confirmation-button {
            display: inline-block;
            margin-top: 20px;
            padding: 13px 25px;
            background: #8054e8;
            color: white;
            text-decoration: none;
            border-radius: 9px;
        }

        .error-message {
            color: #ff8585;
        }

        .discount-info {
            background: #193c32;
            border: 1px solid #2d8063;
            padding: 14px;
            border-radius: 10px;
            margin: 18px 0;
        }

        .discount-info p {
            color: #8ff0c2;
        }

        .total-price {
            font-size: 24px;
            font-weight: bold;
            color: #c9a7ff;
        }
    </style>
</head>

<body>

<header class="booking-header">
    <a href="index.php" class="booking-logo">✦ TIXORA</a>
    <a href="events.php" class="booking-header-link">Événements</a>
</header>

<main class="booking-page">

    <div class="confirmation-container">

        <?php if ($errorMessage !== ""): ?>

            <div class="confirmation-icon">⚠️</div>

            <h1>Réservation impossible</h1>

            <p class="error-message">
                <?= htmlspecialchars($errorMessage) ?>
            </p>

            <a href="events.php" class="confirmation-button">
                Retour aux événements
            </a>

        <?php else: ?>

            <div class="confirmation-icon">✓</div>

            <h1>Réservation confirmée !</h1>

            <p>
                Votre réservation a été enregistrée avec succès.
            </p>

            <div class="confirmation-code">
                Code de réservation :
                <br><br>
                <?= htmlspecialchars($reservationCode) ?>
            </div>

            <p>
                <strong>Événement :</strong>
                <?= htmlspecialchars($event['title']) ?>
            </p>

            <p>
                <strong>Catégorie :</strong>
                <?= htmlspecialchars($event['category_name']) ?>
            </p>

            <p>
                <strong>Nombre de billets :</strong>
                <?= $quantity ?>
            </p>

            <p>
                <strong>Prix initial :</strong>
                <?= number_format(
                    $price * $quantity,
                    2,
                    ',',
                    ' '
                ) ?> DH
            </p>

            <?php if ($totalDiscount > 0): ?>

                <div class="discount-info">

                    <p>
                        🎉 Félicitations !
                    </p>

                    <p>
                        Vous bénéficiez de la promotion TIXORA.
                    </p>

                    <p>
                        <strong>Réduction totale :</strong>
                        -<?= number_format(
                            $totalDiscount,
                            2,
                            ',',
                            ' '
                        ) ?> DH
                    </p>

                    <p>
                        Chaque 6e billet de votre catégorie
                        bénéficie de 20 % de réduction.
                    </p>

                </div>

            <?php else: ?>

                <p>
                    Continuez vos achats dans cette catégorie
                    pour profiter de la promotion TIXORA !
                </p>

            <?php endif; ?>

            <p class="total-price">
                Total à payer :
                <?= number_format(
                    $totalAmount,
                    2,
                    ',',
                    ' '
                ) ?> DH
            </p>

            <h3>Vos codes de billets</h3>

            <?php foreach ($ticketCodes as $code): ?>

                <div class="ticket-code">
                    <?= htmlspecialchars($code) ?>
                </div>

            <?php endforeach; ?>

            <a href="index.php" class="confirmation-button">
                Retour à l'accueil
            </a>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
