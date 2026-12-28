
<?php
require_once "auth_check.php";
require_once "config/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Requête invalide.");
}

$ticket_id = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);

if (!$ticket_id) {
    exit("Billet invalide.");
}

try {
    $pdo->beginTransaction();

    // Vérifier que le billet appartient à l'utilisateur
    $stmt = $pdo->prepare("
        SELECT
        t.unit_price,
t.discount_amount,
            t.id,
            t.status,
            t.seat_id,
            r.id AS reservation_id,
            r.quantity,
            r.total_amount,
            r.user_id,
            e.price
        FROM tickets t
        INNER JOIN reservations r ON t.reservation_id = r.id
        INNER JOIN events e ON r.event_id = e.id
        WHERE t.id = ?
        AND r.user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([
        $ticket_id,
        $_SESSION['user_id']
    ]);

    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        throw new Exception("Billet introuvable.");
    }

    if ($ticket['status'] !== 'valid') {
        throw new Exception("Ce billet ne peut pas être annulé.");
    }

    // Annuler uniquement ce billet
    $stmt = $pdo->prepare("
        UPDATE tickets
        SET status = 'cancelled'
        WHERE id = ?
    ");

    $stmt->execute([$ticket_id]);

    // Libérer uniquement le siège associé
    if ($ticket['seat_id'] !== null) {
        $stmt = $pdo->prepare("
            DELETE FROM reservation_seats
            WHERE reservation_id = ?
            AND seat_id = ?
        ");

        $stmt->execute([
            $ticket['reservation_id'],
            $ticket['seat_id']
        ]);
    }

    // Mettre à jour la quantité et le montant
    $newQuantity = (int)$ticket['quantity'] - 1;
  $ticketPaid = (float)$ticket['unit_price']
            - (float)$ticket['discount_amount'];

$newTotal = max(
    0,
    (float)$ticket['total_amount'] - $ticketPaid
);

    if ($newQuantity <= 0) {
        $stmt = $pdo->prepare("
            UPDATE reservations
            SET quantity = 0,
                total_amount = 0,
                status = 'cancelled'
            WHERE id = ?
        ");
    } else {
        $stmt = $pdo->prepare("
            UPDATE reservations
            SET quantity = ?,
                total_amount = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $newQuantity,
            $newTotal,
            $ticket['reservation_id']
        ]);
    }

    if ($newQuantity <= 0) {
        $stmt->execute([$ticket['reservation_id']]);
    }

    $pdo->commit();

    header("Location: my-tickets.php?cancelled=1");
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    exit("Annulation impossible : " .
        htmlspecialchars($e->getMessage()));
}
