
<?php
require_once "auth_check.php";
require_once "config/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Requête invalide.");
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

if ($userId <= 0 || !$eventId || $eventId <= 0) {
    exit("Informations de réservation invalides.");
}

// Vérifier les quantités reçues
$quantites = [
    'standard' => 0,
    'student' => 0,
    'under12' => 0
];

$qtePost = $_POST['qte'] ?? [];

if (!is_array($qtePost)) {
    exit("Quantités invalides.");
}

foreach ($quantites as $type => $valeur) {
    $brut = $qtePost[$type] ?? '0';

    if (!is_string($brut) && !is_int($brut)) {
        exit("Quantité invalide.");
    }

    $nombre = filter_var(
        $brut,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 10]]
    );

    if ($nombre === false) {
        exit("Quantité invalide.");
    }

    $quantites[$type] = $nombre;
}

$quantiteTotale = array_sum($quantites);

if ($quantiteTotale < 1 || $quantiteTotale > 10) {
    exit("Nombre de billets invalide.");
}

// Vérifier les sièges envoyés
$seatsPost = $_POST['seats'] ?? [];

if (!is_array($seatsPost) || count($seatsPost) !== $quantiteTotale) {
    exit("Le nombre de sièges doit correspondre au nombre de billets.");
}

$seats = [];

foreach ($seatsPost as $seatId) {
    $validId = filter_var($seatId, FILTER_VALIDATE_INT);

    if ($validId === false || $validId <= 0) {
        exit("Sélection de sièges invalide.");
    }

    $seats[] = (int)$validId;
}

if (count(array_unique($seats)) !== count($seats)) {
    exit("Un même siège ne peut pas être sélectionné plusieurs fois.");
}

try {
    $pdo->beginTransaction();

    // Verrouiller l'événement pendant la réservation
    $stmt = $pdo->prepare("
        SELECT id, title, price
        FROM events
        WHERE id = ?
          AND status = 'active'
          AND booking_type = 'numbered'
        FOR UPDATE
    ");

    $stmt->execute([$eventId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        throw new Exception("Événement indisponible.");
    }

    $prixNormal = (float)$event['price'];

    if ($prixNormal < 0) {
        throw new Exception("Prix de l'événement invalide.");
    }

    // Vérifier que tous les sièges appartiennent à cet événement
    $placeholders = implode(',', array_fill(0, count($seats), '?'));

    $stmt = $pdo->prepare("
        SELECT id, row_label, seat_number
        FROM seats
        WHERE event_id = ?
          AND id IN ($placeholders)
        ORDER BY id
        FOR UPDATE
    ");

    $stmt->execute(array_merge([$eventId], $seats));
    $selected = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($selected) !== $quantiteTotale) {
        throw new Exception("Certains sièges sont invalides.");
    }

    // Vérifier que les sièges ne sont pas déjà réservés
    $stmt = $pdo->prepare("
        SELECT rs.seat_id
        FROM reservation_seats rs
        INNER JOIN reservations r
            ON r.id = rs.reservation_id
        WHERE rs.seat_id IN ($placeholders)
          AND r.status IN ('confirmed', 'pending')
        LIMIT 1
    ");

    $stmt->execute($seats);

    if ($stmt->fetchColumn()) {
        throw new Exception("Un siège sélectionné est déjà réservé.");
    }

    // Compter les billets précédents de cet utilisateur pour cet événement
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM tickets t
        INNER JOIN reservations r
            ON r.id = t.reservation_id
        WHERE r.user_id = ?
          AND r.event_id = ?
          AND r.status = 'confirmed'
          AND t.status IN ('valid', 'used')
    ");

    $stmt->execute([$userId, $eventId]);
    $previousTickets = (int)$stmt->fetchColumn();

    // Construire la liste des catégories dans l'ordre choisi
    $typesBillets = array_merge(
        array_fill(0, $quantites['standard'], 'standard'),
        array_fill(0, $quantites['student'], 'student'),
        array_fill(0, $quantites['under12'], 'under12')
    );

    $multiplicateurs = [
        'standard' => 1.00,
        'student' => 0.80,
        'under12' => 0.70
    ];

    $nomsTypes = [
        'standard' => 'Standard',
        'student' => 'Étudiant',
        'under12' => 'Moins de 12 ans'
    ];

    $quantity = count($selected);
    $total = 0;
    $initialTotal = 0;
    $discountedTickets = 0;
    $reservationCode = strtoupper(bin2hex(random_bytes(5)));

    // Créer la réservation
    $stmt = $pdo->prepare("
        INSERT INTO reservations
        (user_id, event_id, quantity, total_amount,
         reservation_code, status, created_at)
        VALUES (?, ?, ?, 0, ?, 'confirmed', NOW())
    ");

    $stmt->execute([
        $userId,
        $eventId,
        $quantity,
        $reservationCode
    ]);

    $reservationId = (int)$pdo->lastInsertId();

    // Préparer les insertions des sièges et des billets
    $insertSeat = $pdo->prepare("
        INSERT INTO reservation_seats
        (reservation_id, seat_id)
        VALUES (?, ?)
    ");

    $insertTicket = $pdo->prepare("
        INSERT INTO tickets
        (reservation_id, seat_id, ticket_type, ticket_code,
         unit_price, discount_amount, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 'valid', NOW())
    ");

    // Associer automatiquement les catégories aux sièges
    foreach ($selected as $index => $seat) {

        $ticketType = $typesBillets[$index];

        // Calculer le prix selon la catégorie
        $unitPrice = round(
            $prixNormal * $multiplicateurs[$ticketType],
            2
        );

        $initialTotal += $unitPrice;

        // Réduction de 20 % sur chaque sixième billet
        $ticketNumber = $previousTickets + $index + 1;

        $discount = 0;

        if ($ticketNumber % 6 === 0) {
            $discount = round($unitPrice * 0.20, 2);
            $discountedTickets++;
        }

        $ticketFinal = round($unitPrice - $discount, 2);
        $total += $ticketFinal;

        // Enregistrer le siège
        $insertSeat->execute([
            $reservationId,
            $seat['id']
        ]);

        // Créer le billet avec sa catégorie et son prix
        $ticketCode = strtoupper(bin2hex(random_bytes(8)));

        $insertTicket->execute([
            $reservationId,
            $seat['id'],
            $ticketType,
            $ticketCode,
            $unitPrice,
            $discount
        ]);
    }

    $total = round($total, 2);
    $initialTotal = round($initialTotal, 2);

    // Mettre à jour le montant de la réservation
    $stmt = $pdo->prepare("
        UPDATE reservations
        SET total_amount = ?
        WHERE id = ?
    ");

    $stmt->execute([$total, $reservationId]);



    $pdo->commit();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    exit(
        "Réservation impossible : " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
    );
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réservation confirmée | TIXORA</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #10172e, #22234b, #39265d);
            min-height: 100vh;
            padding: 45px 20px;
            color: #1f2937;
        }

        .container {
            max-width: 680px;
            margin: auto;
        }

        .brand {
            color: white;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: 3px;
            text-align: center;
            margin-bottom: 25px;
        }

        .brand span {
            color: #a78bfa;
        }

        .confirmation-card {
            background: white;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 25px 70px rgba(0,0,0,0.3);
        }

        .success-header {
            background: linear-gradient(135deg, #16a34a, #059669);
            color: white;
            text-align: center;
            padding: 35px 20px;
        }

        .check-circle {
            width: 68px;
            height: 68px;
            border: 3px solid white;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 15px;
            font-size: 35px;
        }

        .success-header h1 {
            font-size: 27px;
            margin-bottom: 9px;
        }

        .success-header p {
            opacity: .9;
            font-size: 14px;
        }

        .content {
            padding: 30px;
        }

        .event-title {
            font-size: 23px;
            font-weight: 800;
            margin-bottom: 22px;
            color: #172033;
        }

        .reservation-code {
            background: #f3f0ff;
            border: 1px dashed #8b5cf6;
            padding: 18px;
            border-radius: 13px;
            text-align: center;
            margin-bottom: 25px;
        }

        .reservation-code small {
            color: #6b7280;
            display: block;
            margin-bottom: 8px;
        }

        .reservation-code strong {
            color: #6d28d9;
            font-size: 23px;
            letter-spacing: 2px;
        }

        .section-title {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 17px;
            color: #172033;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 13px 0;
            border-bottom: 1px solid #edf0f4;
            font-size: 14px;
        }

        .info-row span:first-child {
            color: #6b7280;
        }

        .info-row strong {
            text-align: right;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding: 19px;
            background: #f5f3ff;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 800;
            color: #6d28d9;
        }



        .discount-message {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            border-radius: 12px;
            padding: 15px;
            margin-top: 20px;
            font-weight: 600;
            font-size: 14px;
        }

        .seats {
            margin-top: 28px;
        }

        .seat-item {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            padding: 13px;
            border-radius: 10px;
            margin-bottom: 9px;
            font-size: 14px;
        }

        .buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 28px;
        }

        .btn {
            flex: 1;
            min-width: 180px;
            text-decoration: none;
            text-align: center;
            padding: 15px;
            border-radius: 11px;
            font-size: 14px;
            font-weight: 700;
            transition: .25s;
        }

        .btn-primary {
            background: #6d28d9;
            color: white;
        }

        .btn-primary:hover {
            background: #5b21b6;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }

        .btn-secondary:hover {
            background: #e5e7eb;
        }

        .footer {
            text-align: center;
            color: #c4b5fd;
            font-size: 12px;
            margin-top: 25px;
        }

        /* ===== CADEAU 3D ANIMÉ ===== */

        .gift-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(10, 8, 25, .88);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            backdrop-filter: blur(8px);
        }

        .gift-modal {
            position: relative;
            width: 100%;
            max-width: 430px;
            background: linear-gradient(145deg, #211638, #39245e);
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 24px;
            padding: 30px 20px;
            text-align: center;
            color: white;
            box-shadow: 0 25px 80px rgba(0,0,0,.5);
            animation: giftAppear .6s ease;
            overflow: hidden;
        }

        @keyframes giftAppear {
            from {
                opacity: 0;
                transform: scale(.7) translateY(30px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .gift-modal h2 {
            font-size: 23px;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #d8c8f5;
            font-size: 14px;
        }

        .gift-scene {
            height: 230px;
            display: flex;
            align-items: center;
            justify-content: center;
            perspective: 800px;
            margin: 15px 0;
        }

        .gift-box {
            position: relative;
            width: 145px;
            height: 125px;
            animation: giftFloat 2s ease-in-out infinite;
        }

        @keyframes giftFloat {
            0%, 100% {
                transform: translateY(0) rotate(-2deg);
            }
            50% {
                transform: translateY(-12px) rotate(2deg);
            }
        }

        .gift-body {
            position: absolute;
            bottom: 0;
            width: 145px;
            height: 100px;
            background: linear-gradient(135deg, #ff4b55, #b70e2c);
            border-radius: 8px 8px 13px 13px;
            box-shadow: 0 15px 25px rgba(0,0,0,.3);
            overflow: hidden;
        }

        .gift-body::before {
            content: "";
            position: absolute;
            left: 58px;
            width: 28px;
            height: 100%;
            background: linear-gradient(90deg, #f8d36a, #fff0a5, #d69a27);
        }

        .gift-body::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 12px;
            background: rgba(255,255,255,.15);
        }

        .gift-lid {
            position: absolute;
            top: 15px;
            left: -8px;
            width: 161px;
            height: 35px;
            border-radius: 8px;
            background: linear-gradient(135deg, #ff6570, #d51b3b);
            box-shadow: 0 7px 12px rgba(0,0,0,.25);
            z-index: 2;
            transition: transform .85s cubic-bezier(.2,.8,.2,1);
        }

        .gift-lid::after {
            content: "";
            position: absolute;
            left: 66px;
            width: 28px;
            height: 100%;
            background: linear-gradient(90deg, #f8d36a, #fff0a5, #d69a27);
        }

        .gift-bow {
            position: absolute;
            top: -10px;
            left: 51px;
            width: 43px;
            height: 28px;
            z-index: 3;
        }

        .gift-bow::before,
        .gift-bow::after {
            content: "";
            position: absolute;
            width: 28px;
            height: 20px;
            border: 7px solid #f8d36a;
            border-radius: 50% 50% 10% 50%;
        }

        .gift-bow::before {
            left: -10px;
            transform: rotate(25deg);
        }

        .gift-bow::after {
            right: -10px;
            transform: rotate(65deg);
        }

        .gift-box.opened .gift-lid {
            transform: translate(-25px, -85px) rotate(-25deg);
        }

        .gift-box.opened {
            animation: none;
        }

        .gift-reveal {
            display: none;
            animation: revealGift .8s ease;
        }

        .gift-reveal.show {
            display: block;
        }

        @keyframes revealGift {
            from {
                opacity: 0;
                transform: translateY(25px) scale(.8);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .discount-number {
            font-size: 55px;
            font-weight: 800;
            color: #ffdc79;
            margin: 10px 0;
            text-shadow: 0 0 25px rgba(255,220,121,.3);
        }

        .gift-reveal p {
            color: #eee5ff;
            font-size: 14px;
            line-height: 1.6;
        }

        .gift-action {
            margin-top: 22px;
            width: 100%;
            border: none;
            border-radius: 12px;
            padding: 15px;
            background: linear-gradient(135deg, #f9d976, #e9a928);
            color: #38234c;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            transition: .2s;
        }

        .gift-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(249,217,118,.25);
        }

        .gift-sparkle {
            position: absolute;
            color: #ffdf85;
            font-size: 22px;
            animation: sparkle 1.5s infinite alternate;
            pointer-events: none;
        }

        .gift-sparkle.one {
            top: 35px;
            left: 15%;
        }

        .gift-sparkle.two {
            top: 80px;
            right: 13%;
            animation-delay: .5s;
        }

        .gift-sparkle.three {
            bottom: 35px;
            left: 20%;
            animation-delay: .8s;
        }

        @keyframes sparkle {
            from {
                opacity: .3;
                transform: scale(.6) rotate(0);
            }
            to {
                opacity: 1;
                transform: scale(1.4) rotate(35deg);
            }
        }

        .gift-confetti {
            position: absolute;
            top: -15px;
            width: 8px;
            height: 13px;
            animation: confettiFall 2.5s linear forwards;
            pointer-events: none;
        }

        @keyframes confettiFall {
            to {
                transform: translateY(350px) rotate(720deg);
                opacity: 0;
            }
        }

        @media(max-width: 500px) {
            body {
                padding: 25px 12px;
            }

            .content {
                padding: 22px 17px;
            }

            .success-header h1 {
                font-size: 22px;
            }

            .event-title {
                font-size: 20px;
            }

            .reservation-code strong {
                font-size: 19px;
            }

            .gift-modal {
                padding: 25px 16px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="brand">TIX<span>ORA</span></div>

    <div class="confirmation-card">

        <div class="success-header">
            <div class="check-circle">✓</div>
            <h1>Réservation confirmée !</h1>
            <p>Votre réservation a été enregistrée avec succès.</p>
        </div>

        <div class="content">

            <div class="event-title">
                <?= htmlspecialchars($event['title']) ?>
            </div>

            <div class="reservation-code">
                <small>VOTRE CODE DE RÉSERVATION</small>
                <strong><?= htmlspecialchars($reservationCode) ?></strong>
            </div>

            <h3 class="section-title">Récapitulatif</h3>

            <div class="info-row">
                <span>Nombre de sièges</span>
                <strong><?= $quantity ?></strong>
            </div>

            <div class="info-row">
                <span>Prix initial</span>
                <strong>
                 <?= number_format($initialTotal, 2, ',', ' ') ?> DH
                </strong>
            </div>

            <div class="info-row">
                <span>Billets avec réduction</span>
                <strong><?= $discountedTickets ?></strong>
            </div>

            <div class="info-row">
    <span>Économies réalisées</span>
    <strong style="color:#059669">
        <?= number_format($initialTotal - $total, 2, ',', ' ') ?> DH
    </strong>
</div>

            <div class="total-row">
                <span>Total payé</span>
                <span><?= number_format($total, 2, ',', ' ') ?> DH</span>
            </div>



            <?php if ($discountedTickets > 0): ?>
                <div class="discount-message">
                    🎁 Félicitations ! Vous avez bénéficié de
                    20 % de réduction sur votre 6e billet.
                </div>
            <?php endif; ?>

            <div class="seats">
                <h3 class="section-title">Vos sièges réservés</h3>

                <?php foreach ($selected as $seat): ?>
                    <div class="seat-item">
                        <strong>
                            Rangée <?= htmlspecialchars($seat['row_label']) ?>
                        </strong>
                        — Siège <?= (int)$seat['seat_number'] ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="buttons">
                <a href="my-tickets.php" class="btn btn-primary">
                    Voir mes billets →
                </a>

                <a href="index.php" class="btn btn-secondary">
                    Retour à l'accueil
                </a>
            </div>

        </div>
    </div>

    <?php if ($discountedTickets > 0): ?>
    <!-- POPUP CADEAU -->
    <div class="gift-overlay" id="giftPopup">

        <div class="gift-modal" id="giftModal">

            <span class="gift-sparkle one">✦</span>
            <span class="gift-sparkle two">✧</span>
            <span class="gift-sparkle three">✦</span>

            <h2>🎉 Félicitations !</h2>
            <p class="subtitle">
                Vous avez gagné une surprise TIXORA !
            </p>

            <div class="gift-scene">
                <div class="gift-box" id="giftBox">
                    <div class="gift-lid">
                        <div class="gift-bow"></div>
                    </div>
                    <div class="gift-body"></div>
                </div>
            </div>

            <div id="giftBefore">
                <button
                    type="button"
                    class="gift-action"
                    onclick="openGift()">
                    🎁 Ouvrir mon cadeau
                </button>
            </div>

            <div class="gift-reveal" id="giftReveal">
                <h2>Votre cadeau est ouvert !</h2>

                <div class="discount-number">-20%</div>

                <p>
                    Bravo ! Vous avez obtenu une réduction de 20 %
                    sur votre 6e billet.
                    <br><br>
                    Cette réduction est déjà incluse dans le total payé.
                </p>

                <button
                    type="button"
                    class="gift-action"
                    onclick="closeGift()">
                    Continuer →
                </button>
            </div>

        </div>
    </div>
    <?php endif; ?>

    <div class="footer">
        © <?= date('Y') ?> TIXORA — Votre expérience événementielle.
    </div>

</div>

<script>
function openGift() {
    const giftBox = document.getElementById('giftBox');
    const giftBefore = document.getElementById('giftBefore');
    const giftReveal = document.getElementById('giftReveal');
    const giftModal = document.getElementById('giftModal');

    if (!giftBox || giftBox.classList.contains('opened')) {
        return;
    }

    giftBox.classList.add('opened');
    giftBefore.style.display = 'none';

    setTimeout(function() {
        giftReveal.classList.add('show');
        createConfetti(giftModal);
    }, 850);
}

function closeGift() {
    const popup = document.getElementById('giftPopup');

    if (popup) {
        popup.style.display = 'none';
    }
}

function createConfetti(container) {
    for (let i = 0; i < 45; i++) {
        const piece = document.createElement('span');

        piece.className = 'gift-confetti';
        piece.style.left = Math.random() * 100 + '%';
        piece.style.animationDelay = Math.random() * 1.2 + 's';

        piece.style.background = [
            '#ffdf85',
            '#ff5364',
            '#a78bfa',
            '#ffffff'
        ][Math.floor(Math.random() * 4)];

        container.appendChild(piece);

        setTimeout(function() {
            piece.remove();
        }, 4000);
    }
}
</script>

</body>
</html>
