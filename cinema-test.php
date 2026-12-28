
<?php
require_once "auth_check.php";

$eventId = filter_input(INPUT_GET, 'event', FILTER_VALIDATE_INT);

if (!$eventId || $eventId <= 0) {
    $eventId = 2;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TIXORA 3D Cinema</title>

    <style>
        body {
            margin: 0;
            background: #11131d;
            color: white;
            font-family: Arial, sans-serif;
        }

        h1 {
            text-align: center;
            padding: 15px;
        }

        #cinema-3d {
            width: 95%;
            height: 700px;
            margin: auto;
            border: 1px solid #555;
            border-radius: 16px;
            overflow: hidden;
        }

        .controls {
            text-align: center;
            padding: 20px;
        }

        button {
            padding: 12px 20px;
            border: 0;
            border-radius: 8px;
            background: #6845d5;
            color: white;
            cursor: pointer;
        }

        #seat-status, #selection, #selected-count {
            color: #ddd;
            margin: 12px;
        }
    </style>
</head>

<body>

<h1>🎬 TIXORA 3D CINEMA</h1>
<div id="cinema-3d" data-event="<?= (int)$eventId ?>"></div>

<div class="controls">
    <p id="seat-status">Chargement...</p>

    <button id="recommend-button" type="button">
        ⭐ Recommander les meilleures places
    </button>

    <p id="selected-count">0 siège sélectionné</p>
    <p id="selection">Aucun siège sélectionné</p>
</div>
    <p>
        Souris : tourner la salle · Molette : zoomer · Clic : choisir un fauteuil
    </p>
</div>

<script type="importmap">
{
    "imports": {
        "three": "./node_modules/three/build/three.module.js",
        "three/addons/": "./node_modules/three/examples/jsm/"
    }
}
</script>

<script type="module" src="./assets/js/cinema-3d.js"></script>

</body>
</html>
