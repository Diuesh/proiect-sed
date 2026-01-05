<?php
session_start();

// Ștergere sesiune
session_destroy();

// Redirecționare la home
header('Location: index.php');
exit;
?>
