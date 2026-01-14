<?php
// Usamos la clase Auth que ya definimos
require_once '../config/auth.php';

$auth = new Auth();
$auth->logout(); // Llama al método que cierra la sesión y redirige al login
?>