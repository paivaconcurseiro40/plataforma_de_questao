<?php
session_start();
session_unset();
session_destroy();

// Limpa o cookie de sessão para garantir
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

header('Location: login.php?msg=desconectado');
exit();