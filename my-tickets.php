<?php
require_once __DIR__ . "/auth_check.php";

$pageTitle = "TIXORA | Mes billets";

require_once __DIR__ . "/config/db.php";

// Récupérer les billets du participant connecté
$sql = "
    SELECT
        t.id AS ticket_id,
        t.ticket_code,
        t.ticket_type,
        t.unit_price,
        t.discount_amount,
        t.status AS ticket_status,
        e.title,
        e.category_id,
        e.city,
        e.event_date,
        e.image,
        c.name AS category
    FROM tickets t
    INNER JOIN reservations r ON t.reservation_id = r.id
    INNER JOIN events e ON r.event_id = e.id
    LEFT JOIN categories c ON e.category_id = c.id
    WHERE r.user_id = :user_id
      AND r.status = 'confirmed'
      AND t.status IN ('valid', 'used')
    ORDER BY t.id DESC
";

$query = $pdo->prepare($sql);

$query->execute([
    'user_id' => $_SESSION['user_id']
]);
$tickets = $query->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="/TIXORA/assets/css/style.css?v=3">
<style>
.ticket-action {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}
.ticket-action .ticket-button {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;

    width: 180px;
    max-width: 100%;
    min-height: 42px;

    background: linear-gradient(100deg, #8138f5, #b04cff) !important;
    color: white !important;

    border: none !important;
    border-radius: 8px;
    padding: 7px 10px;

    font-size: 7px;
    font-weight: 600;
    line-height: 1.3;
    text-align: center;
    white-space: normal !important;
    cursor: pointer;
}
/* Effet au survol */
.ticket-action button.ticket-button:hover {
    background: linear-gradient(100deg, #702ce0, #9638ed) !important;
}

/* Formulaire Annuler */
.cancel-ticket-form {
    margin: 0;
}

/* Bouton Corbeille : rouge */
.cancel-ticket-button {
    background: #fff0f0;
    color: #dc2626;
    border: 1px solid #fecaca;
    border-radius: 6px;
    padding: 6px 10px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
}

.cancel-ticket-button:hover {
    background: #dc2626;
    color: white;
}
/* Carte de fidélité TIXORA */
.loyalty-card {
    max-width: 850px;
    margin: 0 auto 45px;
    padding: 30px;
    border-radius: 20px;
    background: linear-gradient(135deg, #211044, #6333bd, #a34df5);
    color: white;
    box-shadow: 0 12px 35px rgba(91, 43, 170, 0.25);
    position: relative;
    overflow: hidden;
}

.loyalty-card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.loyalty-card h2 {
    color: white;
    font-size: 25px;
}

.loyalty-card .club-label {
    letter-spacing: 3px;
    font-size: 12px;
    opacity: 0.8;
}

.loyalty-points {
    margin: 25px 0;
}

.loyalty-points strong {
    display: block;
    font-size: 42px;
    margin-top: 8px;
}

.loyalty-card-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.loyalty-card a {
    display: inline-block;
    background: white;
    color: #6333bd;
    text-decoration: none;
    padding: 11px 20px;
    border-radius: 9px;
    font-weight: bold;
}

.loyalty-card a:hover {
    background: #eee5ff;
}
</style>
</head>

<body>

<header class="navbar">

    <a href="index.php" class="logo">
        <span class="logo-icon">✦</span> TIXORA
    </a>

    <nav class="nav-links">

        <a href="index.php">Accueil</a>
        <a href="events.php">Événements</a>
        <a href="categories.php">Catégories</a>
        <a href="my-tickets.php" class="active">Mes billets</a>

    </nav>

    <div class="nav-actions">

        <a href="/TIXORA/auth/logout.php" class="login-btn">
            Déconnexion
        </a>

    </div>

</header>


<main class="tickets-page">

    <section class="tickets-header">

        <span class="section-label">MON ESPACE</span>

        <h1>Mes <span>billets</span></h1>

        <p>
            Retrouvez vos billets confirmés et préparez-vous
            à vivre vos prochains événements.
        </p>

    </section>


    <section class="tickets-section">

        <div class="section-heading">

            <h2>Mes billets confirmés</h2>

            <span class="tickets-count">
                <?= count($tickets) ?> billet(s)
            </span>

        </div>


        <?php if (isset($_GET['cancelled'])): ?>

            <p style="
                background:#dcfce7;
                color:#166534;
                padding:12px;
                border-radius:8px;
                margin-bottom:20px;
            ">
                ✓ Votre billet a été annulé avec succès.
            </p>

        <?php endif; ?>


        <?php if(count($tickets) > 0): ?>

            <div class="tickets-container">

                <?php foreach ($tickets as $ticket): ?>

                    <div class="ticket-card">

                        <div class="ticket-main">

                            <div class="ticket-image">

                                <?php if (!empty($ticket['image'])): ?>

                                    <img
                                        src="assets/images/<?= htmlspecialchars($ticket['image']) ?>"
                                        alt="<?= htmlspecialchars($ticket['title']) ?>"
                                    >

                                <?php else: ?>

                                    <span>🎟️</span>

                                <?php endif; ?>

                            </div>


                            <div class="ticket-info">

                                <span class="ticket-category">
                                    <?= htmlspecialchars($ticket['category'] ?? 'Événement') ?>
                                </span>

                                <h3>
                                    <?= htmlspecialchars($ticket['title']) ?>
                                </h3>

                                <p>
                                    📅
                                    <?= date('d/m/Y H:i', strtotime($ticket['event_date'])) ?>
                                </p>

                                <p>
                                    📍 <?= htmlspecialchars($ticket['city']) ?>
                                </p>

                            </div>

                        </div>


                        <div class="ticket-details">
<div>
    <span>Type de billet</span>
    <strong>
        <?php
        $types = [
            'standard' => 'Standard',
            'student' => 'Étudiant',
            'under12' => 'Moins de 12 ans'
        ];

        echo htmlspecialchars(
            $types[$ticket['ticket_type']] ?? 'Standard'
        );
        ?>
    </strong>
</div>

                            <div>

                                <span>Code du billet</span>

                                <strong>
                                    <?= htmlspecialchars($ticket['ticket_code']) ?>
                                </strong>

                            </div>


                          <div>
    <span>Prix</span>
    <strong>
        <?= number_format((float)$ticket['unit_price'], 2, ',', ' ') ?> DH
    </strong>
</div>


                            <div>

                                <span>Statut</span>

                                <strong class="ticket-status">

                                    <?php
                                    if ($ticket['ticket_status'] === 'valid') {
                                        echo 'Valide';
                                    } elseif ($ticket['ticket_status'] === 'used') {
                                        echo 'Utilisé';
                                    }
                                    ?>

                                </strong>

                            </div>

                        </div>


                        <div class="ticket-action">

                            <!-- Télécharger le billet PDF -->
                            <button
                                type="button"
                                class="ticket-button download-ticket"
                                data-code="<?= htmlspecialchars($ticket['ticket_code'], ENT_QUOTES) ?>"
                                data-title="<?= htmlspecialchars($ticket['title'], ENT_QUOTES) ?>"
                                data-city="<?= htmlspecialchars($ticket['city'], ENT_QUOTES) ?>"
                                data-date="<?= date('d/m/Y H:i', strtotime($ticket['event_date'])) ?>"
                      data-price="<?= number_format((float)$ticket['unit_price'] - (float)$ticket['discount_amount'], 2, ',', ' ') ?> DH"
                            data-type="<?= htmlspecialchars($types[$ticket['ticket_type']] ?? 'Standard', ENT_QUOTES, 'UTF-8') ?>"
                      >
                                ⬇ Télécharger mon billet PDF
                            </button>


                            <!-- Annuler individuellement le billet -->
                            <?php if ($ticket['ticket_status'] === 'valid'): ?>

                                <form
                                    action="cancel-ticket.php"
                                    method="POST"
                                    class="cancel-ticket-form"
                                    onsubmit="return confirm('Voulez-vous vraiment annuler ce billet ?');"
                                >

                                    <input
                                        type="hidden"
                                        name="ticket_id"
                                        value="<?= (int)$ticket['ticket_id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="cancel-ticket-button"
                                        title="Annuler ce billet"
                                    >
                                        🗑 Annuler
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


        <?php else: ?>

            <div class="empty-tickets">

                <span>🎟️</span>

                <h3>Aucun billet pour le moment</h3>

                <p>
                    Vous n'avez pas encore de billet confirmé.
                    Découvrez nos événements et réservez votre première place.
                </p>

                <a href="events.php" class="explore-btn">
                    Découvrir les événements
                </a>

            </div>

        <?php endif; ?>

    </section>

</main>


<footer class="footer">

    <a href="index.php" class="logo">
        <span class="logo-icon">✦</span> TIXORA
    </a>

    <p>
        Découvrez, réservez et vivez vos événements préférés.
    </p>

    <p class="copyright">
        © 2026 TIXORA. Tous droits réservés.
    </p>

</footer>


<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>

document.querySelectorAll(".download-ticket").forEach(button => {

    button.addEventListener("click", function () {

        try {

            const code = this.dataset.code;
            const title = this.dataset.title;
            const city = this.dataset.city;
            const date = this.dataset.date;
            const price = this.dataset.price;
const ticketType = this.dataset.type;
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF("p", "mm", "a4");

            // Couleurs TIXORA
            const violet = [124, 58, 237];
            const dark = [19, 16, 35];
            const grey = [110, 110, 125];

            // Fond sombre
            pdf.setFillColor(...dark);
            pdf.rect(0, 0, 210, 297, "F");

            // Bande violette supérieure
            pdf.setFillColor(...violet);
            pdf.rect(0, 0, 210, 48, "F");

            // Logo et titre
            pdf.setTextColor(255, 255, 255);
            pdf.setFont("helvetica", "bold");
            pdf.setFontSize(27);
            pdf.text("TIXORA", 20, 23);

            pdf.setFontSize(10);
            pdf.setFont("helvetica", "normal");
            pdf.text("YOUR EVENT. YOUR EXPERIENCE.", 20, 31);

            pdf.setFont("helvetica", "bold");
            pdf.text("E-TICKET", 190, 23, { align: "right" });

            // Carte principale
            pdf.setFillColor(255, 255, 255);
            pdf.roundedRect(15, 58, 180, 211, 5, 5, "F");

            // Petit titre
            pdf.setTextColor(...violet);
            pdf.setFont("helvetica", "bold");
            pdf.setFontSize(11);
            pdf.text("VOTRE BILLET OFFICIEL", 25, 75);

            // Nom de l'événement
            pdf.setTextColor(...dark);
            pdf.setFontSize(21);

            const titleLines = pdf.splitTextToSize(title, 155);
            pdf.text(titleLines, 25, 91);

            // Séparateur
            pdf.setDrawColor(225, 225, 235);
            pdf.line(25, 111, 185, 111);

            // Informations événement
            let y = 126;

            function info(label, value) {

                pdf.setFont("helvetica", "bold");
                pdf.setFontSize(10);
                pdf.setTextColor(...grey);
                pdf.text(label.toUpperCase(), 25, y);

                pdf.setFont("helvetica", "bold");
                pdf.setFontSize(13);
                pdf.setTextColor(...dark);
                pdf.text(String(value), 25, y + 8);

                y += 27;
            }
info("DATE ET HEURE", date);
info("LIEU", city);
info("TYPE DE BILLET", ticketType);
info("PRIX PAYÉ", price);

            // QR Code
            const qrContainer = document.createElement("div");
            qrContainer.style.position = "absolute";
            qrContainer.style.left = "-9999px";

            document.body.appendChild(qrContainer);

            new QRCode(qrContainer, {
                text: code,
                width: 300,
                height: 300,
                correctLevel: QRCode.CorrectLevel.H
            }); const canvas = qrContainer.querySelector("canvas");

            if (!canvas) {
                throw new Error("Impossible de générer le QR code.");
            }

            const qrImage = canvas.toDataURL("image/png");

            // Cadre QR
            pdf.setDrawColor(...violet);
            pdf.setLineWidth(0.8);
            pdf.roundedRect(130, 145, 45, 45, 3, 3, "S");
            pdf.addImage(qrImage, "PNG", 133, 148, 39, 39);

            document.body.removeChild(qrContainer);

            // Code billet
            pdf.setTextColor(...grey);
            pdf.setFont("helvetica", "bold");
            pdf.setFontSize(9);
            pdf.text("CODE DU BILLET", 25, 222);

            pdf.setTextColor(...violet);
            pdf.setFontSize(14);
            pdf.text(code, 25, 231);

            // Message QR
            pdf.setTextColor(...grey);
            pdf.setFont("helvetica", "normal");
            pdf.setFontSize(8);
            pdf.text("Presentez ce QR code a l'entree", 152.5, 199, {
                align: "center"
            });

            // Bas de carte
            pdf.setDrawColor(225, 225, 235);
            pdf.line(25, 243, 185, 243);

            pdf.setTextColor(...violet);
            pdf.setFont("helvetica", "bold");
            pdf.setFontSize(10);
            pdf.text("MERCI D'AVOIR CHOISI TIXORA !", 105, 256, {
                align: "center"
            });

            // Pied de page
            pdf.setTextColor(210, 205, 225);
            pdf.setFont("helvetica", "normal");
            pdf.setFontSize(9);
            pdf.text(
                "Billet electronique - A conserver jusqu'a l'evenement",
                105,
                284,
                { align: "center" }
            );

            // Téléchargement
            const blob = pdf.output("blob");
            const url = URL.createObjectURL(blob);

            const link = document.createElement("a");

            link.href = url;
            link.download = "TIXORA-Billet-" + code + ".pdf";

            document.body.appendChild(link);
            link.click();
            link.remove();

            setTimeout(() => URL.revokeObjectURL(url), 3000);

        } catch (error) {

            alert("Erreur : " + error.message);
            console.error(error);

        }

    });

});

</script>

</body>
</html>