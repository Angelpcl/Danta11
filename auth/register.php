<?php
session_start();
require_once '../config/database.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->connect();

    // Recoger y sanear datos
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    $nombre_completo = trim($_POST['nombre_completo']);

    // --- Validaciones ---
    if (strlen($username) < 4) {
        $errors[] = "El usuario debe tener al menos 4 caracteres.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Las contraseñas no coinciden.";
    }
    if (strlen($password) < 6) {
        $errors[] = "La contraseña debe tener al menos 6 caracteres.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "El email no es válido.";
    }
    
    // Verificar si el usuario o email ya existen
    if (empty($errors)) {
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE username = :username OR email = :email");
        $stmt_check->bindParam(':username', $username);
        $stmt_check->bindParam(':email', $email);
        $stmt_check->execute();
        if ($stmt_check->fetchColumn() > 0) {
            $errors[] = "El usuario o email ya está registrado.";
        }
    }

    // --- Inserción si no hay errores ---
    if (empty($errors)) {
        $password_hashed = password_hash($password, PASSWORD_BCRYPT);
        // rol_id = 2 es para Pacientes (por defecto)
        $query = "INSERT INTO usuarios (username, password, email, telefono, nombre_completo, rol_id) 
                  VALUES (:username, :password, :email, :telefono, :nombre_completo, 2)";

        $stmt = $conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $password_hashed);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':nombre_completo', $nombre_completo);

        if ($stmt->execute()) {
            $_SESSION['register_success'] = "¡Registro exitoso! Por favor, inicia sesión.";
            header('Location: login.php');
            exit();
        } else {
            $errors[] = "Error al registrar el usuario.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Danta 11</title>
    <link rel="stylesheet" href="../css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="../Imagens/logo/logo.png" type="image/x-icon">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-logo">
            <img src="../Imagens/logo/Imagotipo_Danta11_RGB (1) (1).png" alt="Danta 11">
        </div>

        <div class="auth-form">
            <h2>Crear Cuenta</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="nombre_completo" placeholder="Nombre Completo" required value="<?= htmlspecialchars($_POST['nombre_completo'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <i class="fas fa-id-card"></i>
                    <input type="text" name="username" placeholder="Usuario (Ej: pac001)" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <i class="fas fa-phone"></i>
                    <input type="tel" name="telefono" placeholder="Teléfono" required value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Contraseña" required>
                </div>

                <div class="form-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="confirm_password" placeholder="Confirmar Contraseña" required>
                </div>

                <button type="submit" class="btn-auth">Registrarse</button>

                <div class="auth-footer">
                    ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>