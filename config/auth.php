<?php
class Auth {
    // Asegura que la sesión esté iniciada y el usuario esté logueado
    private function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Verifica la autenticación básica (cualquier usuario)
    public function checkAuth() {
        $this->startSession();

        if (!isset($_SESSION['user_id'])) {
            // Redirige al login si no está logueado
            header('Location: ../auth/login.php');
            exit();
        }
    }

    // Verifica si el usuario es un Administrador (rol_id = 1)
    public function checkAdmin() {
        $this->checkAuth();
        
        // Verifica si el rol existe en la sesión y si es diferente de 1 (Admin)
        if (!isset($_SESSION['role']) || $_SESSION['role'] != 1) {
            // Redirige al login o a una página de no autorizado
            header('Location: ../auth/login.php?error=unauthorized');
            exit();
        }
    }

    // Cierra la sesión
    public function logout() {
        $this->startSession();
        session_unset();
        session_destroy();
        // Redirige al login
        header('Location: ../auth/login.php');
        exit();
    }
}