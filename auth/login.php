<?php
require_once '../config/database.php';
require_once '../config/auth.php'; // Incluimos Auth para el manejo de sesiones y roles.
session_start();

$error = null;
$success_message = $_SESSION['register_success'] ?? null;
unset($_SESSION['register_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->connect();

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    try {
        $stmt = $conn->prepare("SELECT id, username, password, rol_id FROM usuarios WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
    } catch (PDOException $e) {
        // En un entorno de producción, solo mostrar un error genérico.
        $error = "Ocurrió un error en el sistema. Intente de nuevo.";
        // error_log("Error en la consulta: " . $e->getMessage()); 
    }

    if (isset($stmt) && $stmt->rowCount() === 1) {
        $user = $stmt->fetch();

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['rol_id'];

            // Redirección según rol
            if ($user['rol_id'] == 1) { // Admin/Doctor
                header('Location: ../dashboard/admin/index.php');
            } else { // Usuario normal (Paciente)
                header('Location: ../dashboard/user/index.php');
            }
            exit();
        }
    }

    $error = "Usuario o contraseña incorrectos.";
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Danta 11</title>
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
            <h2>Iniciar Sesión</h2>

            <?php if ($success_message): ?>
                <div class="alert success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input type="text" id="username" name="username" placeholder="Usuario" required>
                </div>

                <div class="form-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Contraseña" required>
                </div>

                <button type="submit" class="btn-auth">Ingresar</button>

                <div class="footer-links">
                    <a href="register.php">Crear cuenta</a>
                    <a href="#">¿Olvidaste tu contraseña?</a>
                </div>
            </form>
        </div>
    </div>
</body>

</html>