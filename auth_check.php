<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: /TIXORA/auth/login.php");
    exit;
}

// Empêcher un administrateur d'accéder à l'espace participant
if ($_SESSION['role'] === 'admin') {
    header("Location: /TIXORA/admin/dashboard.php");
    exit;
}
