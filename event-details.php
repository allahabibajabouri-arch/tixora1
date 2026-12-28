
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/config/db.php';

// Récupérer l'événement
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare("
    SELECT id, title, event_date, city, image, price
    FROM events
    WHERE id = ?
    AND status = 'active'
");
$stmt->execute([$id ?: 0]);

$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    http_response_code(404);
    exit('Événement introuvable. <a href="events.php">Retour aux événements</a>');
}

// Calcul des tarifs à partir du prix normal
$prixNormal = (float) $event['price'];

$tarifs = [
    'standard' => [
        'nom' => 'Tarif standard',
        'prix' => $prixNormal
    ],
    'student' => [
        'nom' => 'Tarif étudiant',
        'prix' => round($prixNormal * 0.80, 2)
    ],
    'under12' => [
        'nom' => 'Moins de 12 ans',
        'prix' => round($prixNormal * 0.70, 2)
    ]
];

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($event['title']) ?> | TIXORA</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #14121f;
            color: white;
            font-family: "Trebuchet MS", sans-serif;
        }

        main {
            max-width: 760px;
            margin: auto;
            padding: 20px;
        }

        a {
            color: #7ee0d2;
            text-decoration: none;
        }

        header {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            align-items: center;
            background: #2a2540;
            padding: 20px;
            border-radius: 12px;
            margin: 16px 0 28px;
        }

        header img {
            width: 140px;
            height: 140px;
            border-radius: 8px;
            object-fit: cover;
        }

        h1 {
            margin: 0 0 8px;
        }

        .ligne {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 16px 0;
            border-bottom: 1px solid #3b3558;
        }

        .prix {
            color: #7ee0d2;
            font-weight: bold;
            margin-top: 6px;
        }

        .qte {
            display: flex;
            align-items: center;
        }

        .qte button,
        .qte input {
            width: 45px;
            height: 45px;
            border: 0;
            background: #2a2540;
            color: white;
            font-size: 20px;
            text-align: center;
        }

        .qte button {
            color: #7ee0d2;
            cursor: pointer;
        }

        .total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
            font-size: 19px;
        }

        #suite {
            padding: 14px 22px;
            border: 0;
            border-radius: 8px;
            background: #7ee0d2;
            color: #14121f;
            font-weight: bold;
            cursor: pointer;
        }

        #suite:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .information {
            color: #c7c1d8;
            font-size: 13px;
            margin-top: 18px;
        }

        @media(max-width: 480px) {
            header img {
                width: 100%;
                height: 180px;
            }

            .ligne {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<main>

    <a href="events.php">← Retour aux événements</a>

    <header>
        <img
            src="assets/images/<?= e($event['image']) ?>"
            alt="<?= e($event['title']) ?>"
        >

        <div>
            <h1><?= e($event['title']) ?></h1>

            <p>
                <?= e(date('d/m/Y à H\hi', strtotime($event['event_date']))) ?>
            </p>

            <p><?= e($event['city']) ?></p>
        </div>
    </header>

    <form method="GET" action="seat-selection.php">

        <!-- Identifiant compatible avec seat-selection.php -->
        <input
            type="hidden"
            name="event"
            value="<?= (int) $event['id'] ?>"
        >

        <h2>Choisissez vos billets</h2>

        <?php foreach ($tarifs as $code => $tarif): ?>

            <div class="ligne">

                <div>
                    <strong><?= e($tarif['nom']) ?></strong>

                    <div class="prix">
                        <?= number_format($tarif['prix'], 2, ',', ' ') ?> DH
                    </div>
                </div>

                <div class="qte">

                    <button
                        type="button"
                        data-pas="-1"
                        aria-label="Retirer un billet"
                    >−</button>

                    <input
                        type="number"
                        name="qte[<?= e($code) ?>]"
                        value="0"
                        min="0"
                        readonly
                        data-prix="<?= e($tarif['prix']) ?>"
                        aria-label="<?= e($tarif['nom']) ?>"
                    >

                    <button
                        type="button"
                        data-pas="1"
                        aria-label="Ajouter un billet"
                    >+</button>

                </div>

            </div>

        <?php endforeach; ?>

        <div class="total">
            <span>
                Total :
                <strong id="total">0,00 DH</strong>
            </span>

            <button id="suite" type="submit" disabled>
                Choisir les places →
            </button>
        </div>

        <p class="information">
            Maximum 10 billets par réservation.
            Les tarifs seront vérifiés lors de la réservation.
        </p>

    </form>

</main>

<script>
const champs = [...document.querySelectorAll('[data-prix]')];
const boutonSuite = document.getElementById('suite');
const affichageTotal = document.getElementById('total');

function actualiserTotal() {
    let total = 0;
    let quantiteTotale = 0;

    champs.forEach(champ => {
        const quantite = Number(champ.value);
        const prix = Number(champ.dataset.prix);

        total += quantite * prix;
        quantiteTotale += quantite;
    });

    affichageTotal.textContent =
        total.toFixed(2).replace('.', ',') + ' DH';

    boutonSuite.disabled = quantiteTotale === 0;
}

document.querySelectorAll('[data-pas]').forEach(bouton => {

    bouton.addEventListener('click', () => {

        const champ = bouton.parentElement.querySelector('input');

        const totalAutres = champs.reduce((somme, element) => {
            return somme + Number(element.value);
        }, 0) - Number(champ.value);

        const nouvelleValeur = Number(champ.value)
            + Number(bouton.dataset.pas);

        champ.value = Math.max(
            0,
            Math.min(10 - totalAutres, nouvelleValeur)
        );

        actualiserTotal();
    });

});

actualiserTotal();
</script>

</body>
</html>
