
<?php
require_once "auth_check.php";
require_once "config/db.php";

$event_id = $_GET['event'] ?? '';

if (!ctype_digit((string)$event_id) || (int)$event_id <= 0) {
    exit("Événement introuvable.");
}

// Quantités de billets
$quantites = [
    'standard' => 0,
    'student' => 0,
    'under12' => 0
];

$donneesQte = $_GET['qte'] ?? [];

if (!is_array($donneesQte)) {
    exit("Quantités invalides.");
}

foreach ($quantites as $type => $valeur) {
    $brut = $donneesQte[$type] ?? '0';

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
    exit("Veuillez choisir entre 1 et 10 billets.");
}

// Récupérer l'événement
$stmt = $pdo->prepare("
    SELECT e.*, c.name AS category_name
    FROM events e
    INNER JOIN categories c ON e.category_id = c.id
    WHERE e.id = ?
    AND e.status = 'active'
    AND e.booking_type = 'numbered'
    LIMIT 1
");

$stmt->execute([(int)$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    exit("Événement introuvable.");
}

$category = strtolower(trim($event['category_name']));

$isCinema = (stripos($category, 'cin') === 0);
$isSport = str_contains($category, 'sport');

// Récupérer les sièges réservés
$stmt = $pdo->prepare("
    SELECT s.id
    FROM seats s
    INNER JOIN reservation_seats rs ON rs.seat_id = s.id
    INNER JOIN reservations r ON r.id = rs.reservation_id
    WHERE s.event_id = ?
    AND r.status IN ('confirmed', 'pending')
");

$stmt->execute([$event_id]);
$reservedSeats = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Récupérer tous les sièges
$stmt = $pdo->prepare("
    SELECT *
    FROM seats
    WHERE event_id = ?
    ORDER BY row_label, seat_number
");

$stmt->execute([$event_id]);
$seats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Répartition des sièges pour les tribunes sportives
$groups = array_chunk(
    $seats,
    max(1, (int)ceil(count($seats) / 4))
);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Réservation | TIXORA</title>

    <link rel="stylesheet" href="/TIXORA/assets/css/style.css">
<style>
 
:root {
    --primary: #8b5cf6;
    --primary-dark: #7042dc;
    --background: #0b0d16;
    --panel: #151927;
    --panel-light: #1c2232;
    --text: #f5f5fa;
    --muted: #a1a8bb;
    --border: rgba(255,255,255,.09);
    --gold: #d9b56d;
    --available: #20a46b;
    --selected: #3978e8;
    --reserved: #d95365;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background:
        radial-gradient(ellipse at 50% 0%, #24203c 0%, transparent 48%),
        var(--background);
    color: var(--text);
    font-family: "Inter", "Segoe UI", Arial, sans-serif;
    min-height: 100vh;
}

.seat-page {
    max-width: 1180px;
    margin: 0 auto;
    padding: 55px 24px 70px;
    text-align: center;
}

.event-category {
    display: inline-block;
    padding: 8px 17px;
    background: rgba(139,92,246,.12);
    color: #bba3ff;
    border: 1px solid rgba(139,92,246,.3);
    border-radius: 30px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}

.seat-page h1 {
    margin: 20px 0 12px;
    color: #fff;
    font-size: clamp(28px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1.2px;
}

.event-info {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 35px;
}

.booking-area {
    max-width: 1080px;
    margin: auto;
    padding: 35px;
    background: linear-gradient(145deg, #191e2e, #121623);
    border: 1px solid var(--border);
    border-radius: 20px;
    box-shadow: 0 25px 70px rgba(0,0,0,.3);
}

.booking-area h2 {
    color: #fff;
    font-size: 24px;
    font-weight: 750;
    margin: 10px 0 25px;
}

.booking-area h3 {
    color: #e8e7f2;
    font-size: 18px;
    margin: 25px 0;
}

/* FESTIVAL */

.festival-stage {
    max-width: 700px;
    margin: 0 auto 35px;
    padding: 35px 20px;
    color: white;
    font-size: 21px;
    font-weight: 800;
    letter-spacing: 2px;
    border-radius: 14px;
    background: linear-gradient(110deg, #7042dc, #9b6af0);
    box-shadow: 0 12px 35px rgba(112,66,220,.2);
}

/* THEATRE */

.theatre-stage {
    max-width: 650px;
    margin: 10px auto 55px;
    padding: 30px;
    color: white;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: 2px;
    background: linear-gradient(110deg, #642d49, #a94f70);
    border-radius: 50% 50% 8px 8px;
}

/* SPORT */

.sport-title {
    color: #fff;
    margin-bottom: 25px;
    font-size: 22px;
}

.stadium-layout {
    display: grid;
    grid-template-columns: minmax(100px,1fr) minmax(280px,2fr) minmax(100px,1fr);
    grid-template-rows: auto 300px auto;
    grid-template-areas:
        "north north north"
        "west field east"
        "south south south";
    gap: 12px;
    max-width: 950px;
    margin: 30px auto;
    padding: 18px;
    background: #101827;
    border: 1px solid var(--border);
    border-radius: 18px;
}

.stand {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
    padding: 14px;
    background: #1c2433;
    border: 1px solid var(--border);
    border-radius: 12px;
}

.stand-north { grid-area: north; }
.stand-south { grid-area: south; }
.stand-west {
    grid-area: west;
    flex-direction: column;
}
.stand-east {
    grid-area: east;
    flex-direction: column;
}

.stadium-center {
    grid-area: field;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    color: white;
    font-size: 24px;
    font-weight: 800;
    background: repeating-linear-gradient(
        90deg, #21834d, #21834d 45px,
        #269455 45px, #269455 90px
    );
    border: 4px solid white;
}

.stadium-center::before {
    content: "";
    position: absolute;
    width: 100px;
    height: 100px;
    border: 2px solid white;
    border-radius: 50%;
}

.stadium-center::after {
    content: "";
    position: absolute;
    width: 2px;
    height: 100%;
    background: white;
}

.stadium-center span {
    position: relative;
    z-index: 2;
    padding: 10px 16px;
    background: rgba(0,0,0,.25);
    border-radius: 8px;
}

.stand-north .seat { transform: rotate(180deg); }
.stand-south .seat { transform: rotate(0deg); }
.stand-west .seat { transform: rotate(90deg); }
.stand-east .seat { transform: rotate(-90deg); }

/* PLACES HORS CINEMA */

.seat-grid {
    display: grid;
    grid-template-columns: repeat(10,minmax(0,1fr));
    gap: 12px;
    max-width: 780px;
    margin: 25px auto;
    padding: 22px;
    background: #111827;
    border: 1px solid var(--border);
    border-radius: 15px;
}

.seat {
    min-height: 42px;
    padding: 5px 3px;
    border: 1px solid transparent;
    border-radius: 8px;
    color: white;
    font-size: 12px;
    font-weight: 750;
    cursor: pointer;
    transition: .2s ease;
}

.stand .seat {
    width: 35px;
    min-height: 35px;
    padding: 3px;
    font-size: 10px;
}

.available {
    background: var(--available);
}

.available:hover {
    filter: brightness(1.2);
    transform: translateY(-2px);
}

.selected {
    background: var(--selected);
    border-color: #78a6ff;
}

.reserved {
    background: var(--reserved);
    cursor: not-allowed;
    opacity: .6;
}

/* LEGENDE */

.legend {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 25px;
    flex-wrap: wrap;
    margin: 28px 0;
    padding: 17px;
    background: #111827;
    border: 1px solid var(--border);
    border-radius: 12px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 9px;
    color: var(--muted);
    font-size: 13px;
    font-weight: 600;
}

.legend-color {
    width: 13px;
    height: 13px;
    border-radius: 4px;
}

/* CINEMA 3D : rendu intérieur conservé */

#cinema-3d {
    width: 100%;
    height: 700px;
    margin: 25px auto;
    background: #100d17;
    border: 1px solid #393344;
    border-radius: 16px;
    overflow: hidden;
}

#cinema-3d canvas {
    display: block;
}

/* INFORMATIONS DE SELECTION */

#seat-status,
#selection {
    color: var(--muted);
    margin: 15px;
    font-size: 14px;
}

#selected-count {
    display: inline-block;
    margin: 25px 0 18px;
    padding: 10px 18px;
    color: #d6c5ff;
    background: rgba(139,92,246,.12);
    border: 1px solid rgba(139,92,246,.25);
    border-radius: 10px;
    font-size: 14px;
    font-weight: 750;
}

/* BOUTONS */

.booking-submit {
    padding: 15px 38px;
    color: white;
    background: linear-gradient(120deg, #8b5cf6, #7042dc);
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 750;
    cursor: pointer;
    transition: .25s ease;
}

.booking-submit:hover {
    background: linear-gradient(120deg, #9b72ff, #8054eb);
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(139,92,246,.22);
}

.booking-submit:disabled {
    opacity: .45;
    cursor: not-allowed;
    transform: none;
}

.empty-seats {
    padding: 25px;
    color: #ff8c9b;
    font-weight: 700;
    background: rgba(217,83,101,.1);
    border: 1px solid rgba(217,83,101,.2);
    border-radius: 12px;
}

/* RESPONSIVE */

@media(max-width:700px) {
    .seat-page {
        padding: 25px 12px;
        margin: 15px auto;
    }

    .seat-page h1 {
        font-size: 27px;
    }

    .booking-area {
        padding: 18px 10px;
    }

    #cinema-3d {
        height: 550px;
    }

    .seat-grid {
        gap: 5px;
        padding: 10px;
    }

    .seat {
        min-height: 34px;
        font-size: 10px;
    }

    .stadium-layout {
        grid-template-columns: minmax(65px,1fr) minmax(130px,2fr) minmax(65px,1fr);
        grid-template-rows: auto 220px auto;
        gap: 5px;
        padding: 7px;
    }

    .stand {
        gap: 4px;
        padding: 5px;
    }

    .stand .seat {
        width: 27px;
        min-height: 28px;
        font-size: 8px;
    }

    .stadium-center {
        font-size: 16px;
    }

    .legend {
        gap: 14px;
    }
}
</style>
</head>

<body>

<main class="seat-page">

    <span class="event-category">
        <?= htmlspecialchars($event['category_name']) ?>
    </span>

    <h1>
        <?= htmlspecialchars($event['title']) ?>
    </h1>

    <p class="event-info">
        <?= htmlspecialchars($event['city']) ?>
        |
        <?= date('d/m/Y H:i', strtotime($event['event_date'])) ?>
    </p>

    <div class="booking-area">

        <?php if (count($seats) > 0): ?>

            <form action="reserve-seats.php" method="POST" id="reservation-form">

                <input
                    type="hidden"
                    name="event_id"
                    value="<?= (int)$event['id'] ?>"
                >

                <input
                    type="hidden"
                    name="qte[standard]"
                    value="<?= $quantites['standard'] ?>"
                >

                <input
                    type="hidden"
                    name="qte[student]"
                    value="<?= $quantites['student'] ?>"
                >

                <input
                    type="hidden"
                    name="qte[under12]"
                    value="<?= $quantites['under12'] ?>"
                >

                <?php if ($isCinema): ?>

                    <!-- CINEMA 3D -->

                    <h2>🎬 Choisissez vos fauteuils</h2>

                    <div
                        id="cinema-3d"
                        data-event="<?= (int)$event['id'] ?>"
                        data-max-seats="<?= (int)$quantiteTotale ?>"
                    ></div>

                    <p id="seat-status">
                        Chargement du cinéma 3D...
                    </p>

                    <p id="selection">
                        Aucun siège sélectionné
                    </p>

                <?php else: ?>

                    <!-- FESTIVAL -->

                    <?php if (str_contains($category, 'festival')): ?>

                        <div class="festival-stage">
                            🎵 SCÈNE DU FESTIVAL
                        </div>

                        <h3>Choisissez votre place</h3>

                    <!-- SPORT -->

                    <?php elseif ($isSport): ?>

                        <h2 class="sport-title">
                            🏟️ PLAN DU STADE
                        </h2>

                        <div class="stadium-layout">

                            <div class="stand stand-north">

                                <?php foreach (($groups[0] ?? []) as $seat): ?>

                                    <?php $isReserved = in_array($seat['id'], $reservedSeats); ?>

                                    <button
                                        type="button"
                                        class="seat <?= $isReserved ? 'reserved' : 'available' ?>"
                                        <?= $isReserved ? 'disabled' : '' ?>
                                        data-id="<?= (int)$seat['id'] ?>"
                                        onclick="selectSeat(this)"
                                    >
                                        <?= htmlspecialchars($seat['row_label']) ?><?= (int)$seat['seat_number'] ?>
                                    </button>

                                <?php endforeach; ?>

                            </div>

                            <div class="stand stand-west">

                                <?php foreach (($groups[1] ?? []) as $seat): ?>

                                    <?php $isReserved = in_array($seat['id'], $reservedSeats); ?>

                                    <button
                                        type="button"
                                        class="seat <?= $isReserved ? 'reserved' : 'available' ?>"
                                        <?= $isReserved ? 'disabled' : '' ?>
                                        data-id="<?= (int)$seat['id'] ?>"
                                        onclick="selectSeat(this)"
                                    >
                                        <?= htmlspecialchars($seat['row_label']) ?><?= (int)$seat['seat_number'] ?>
                                    </button>

                                <?php endforeach; ?>

                            </div>

                            <div class="stadium-center">
                                <span>⚽ TERRAIN</span>
                            </div>

                            <div class="stand stand-east">

                                <?php foreach (($groups[2] ?? []) as $seat): ?>

                                    <?php $isReserved = in_array($seat['id'], $reservedSeats); ?>

                                    <button
                                        type="button"
                                        class="seat <?= $isReserved ? 'reserved' : 'available' ?>"
                                        <?= $isReserved ? 'disabled' : '' ?>
                                        data-id="<?= (int)$seat['id'] ?>"
                                        onclick="selectSeat(this)"
                                    >
                                        <?= htmlspecialchars($seat['row_label']) ?><?= (int)$seat['seat_number'] ?>
                                    </button>

                                <?php endforeach; ?>

                            </div>

                            <div class="stand stand-south">

                                <?php foreach (($groups[3] ?? []) as $seat): ?>

                                    <?php $isReserved = in_array($seat['id'], $reservedSeats); ?>

                                    <button
                                        type="button"
                                        class="seat <?= $isReserved ? 'reserved' : 'available' ?>"
                                        <?= $isReserved ? 'disabled' : '' ?>
                                        data-id="<?= (int)$seat['id'] ?>"
                                        onclick="selectSeat(this)"
                                    >
                                        <?= htmlspecialchars($seat['row_label']) ?><?= (int)$seat['seat_number'] ?>
                                    </button>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <!-- THEATRE -->

                    <?php elseif (str_contains($category, 'theatre')): ?>

                        <div class="theatre-stage">
                            🎭 SCÈNE DU THÉÂTRE
                        </div>

                        <h3>Choisissez votre place</h3>

                    <?php else: ?>

                        <h3>Choisissez votre place</h3>

                    <?php endif; ?>

                    <!-- SEATS FOR OTHER EVENTS -->

                    <?php if (!$isSport): ?>

                        <div class="seat-grid">

                            <?php foreach ($seats as $seat): ?>

                                <?php $isReserved = in_array($seat['id'], $reservedSeats); ?>

                                <button
                                    type="button"
                                    class="seat <?= $isReserved ? 'reserved' : 'available' ?>"
                                    <?= $isReserved ? 'disabled' : '' ?>
                                    data-id="<?= (int)$seat['id'] ?>"
                                    onclick="selectSeat(this)"
                                >
                                    <?= htmlspecialchars($seat['row_label']) ?><?= (int)$seat['seat_number'] ?>
                                </button>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <!-- LEGEND FOR 2D SEATS -->

                    <div class="legend">

                        <div class="legend-item">
                            <span class="legend-color" style="background:#20a46b"></span>
                            Disponible
                        </div>

                        <div class="legend-item">
                            <span class="legend-color" style="background:#3978e8"></span>
                            Sélectionné
                        </div>

                        <div class="legend-item">
                            <span class="legend-color" style="background:#d95365"></span>
                            Réservé
                        </div>

                    </div>

                <?php endif; ?>

                <!-- SELECTED SEATS -->

                <p id="selected-count">
                    0 / <?= (int)$quantiteTotale ?> siège(s) sélectionné(s)
                </p>

                <div id="selected-inputs"></div>

                <button
                    type="submit"
                    class="booking-submit"
                    id="confirm-button"
                    disabled
                >
                    Confirmer mes sièges
                </button>

            </form>

        <?php else: ?>

            <div class="empty-seats">
                Aucune place n'est disponible pour cet événement.
            </div>

        <?php endif; ?>

    </div>

</main>

<?php if ($isCinema): ?>

    <!-- THREE.JS FOR CINEMA ONLY -->

    <script type="importmap">
    {
        "imports": {
            "three": "./node_modules/three/build/three.module.js",
            "three/addons/": "./node_modules/three/examples/jsm/"
        }
    }
    </script>

    <script type="module" src="./assets/js/cinema-3d.js"></script>

<?php else: ?>

    <!-- OLD SELECTION SYSTEM FOR OTHER CATEGORIES -->

    <script>
        const maxSeats = <?= (int)$quantiteTotale ?>;

        let selectedSeats = [];

        const countDisplay = document.getElementById('selected-count');
        const confirmButton = document.getElementById('confirm-button');
        const inputsContainer = document.getElementById('selected-inputs');

        function selectSeat(button) {

            const id = button.dataset.id;

            if (selectedSeats.includes(id)) {

                selectedSeats = selectedSeats.filter(
                    seat => seat !== id
                );

                button.classList.remove('selected');
                button.classList.add('available');

            } else {

                if (selectedSeats.length >= maxSeats) {
                    countDisplay.textContent =
                        "Vous avez déjà sélectionné le nombre maximum de sièges.";
                    return;
                }

                selectedSeats.push(id);

                button.classList.remove('available');
                button.classList.add('selected');
            }

            countDisplay.textContent =
                selectedSeats.length + " / " + maxSeats +
                " siège(s) sélectionné(s)";

            confirmButton.disabled =
                selectedSeats.length !== maxSeats;

            inputsContainer.innerHTML = '';

            selectedSeats.forEach(id => {

                const input = document.createElement('input');

                input.type = 'hidden';
                input.name = 'seats[]';
                input.value = id;

                inputsContainer.appendChild(input);
            });
        }

        confirmButton.disabled = true;
    </script>

<?php endif; ?>

</body>
</html>
