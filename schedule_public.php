<?php 
$page_title = 'Agenda tu Diagnóstico Gratuito | Danta 11';
include 'config/database.php';
// Nota: No se requiere config/auth.php ni session_start() aquí, ya que es público.

$message = '';
$error = '';

// --- Lógica de Agendamiento Público ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->connect();

    // Sanear datos
    $nombre_completo = trim($_POST['nombre_completo']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $tratamiento = 'consulta'; // Usamos 'consulta' para el Diagnóstico

    $user_id = null;
    $username = null;
    
    try {
        // 1. Buscar usuario existente por email (solo Pacientes)
        $stmt_check = $conn->prepare("SELECT id, username FROM usuarios WHERE email = :email AND rol_id = 2");
        $stmt_check->bindParam(':email', $email);
        $stmt_check->execute();
        $existing_user = $stmt_check->fetch();

        if ($existing_user) {
            // Usuario encontrado, usar ID existente
            $user_id = $existing_user['id'];
            $username = $existing_user['username'];
        } else {
            // 2. Usuario NO encontrado, proceder con auto-registro (rol_id = 2)
            
            // Crear un nombre de usuario basado en el email + un número aleatorio para unicidad
            $base_username = strtolower(explode('@', $email)[0]);
            $username = substr($base_username, 0, 8) . '_' . rand(100, 999);
            
            // Contraseña temporal o ficticia (un hash seguro que debe ser cambiado por el usuario)
            // Usamos un hash aleatorio seguro para cumplir con la columna NOT NULL
            $dummy_password = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT); 

            $stmt_register = $conn->prepare("
                INSERT INTO usuarios (username, password, email, telefono, nombre_completo, rol_id)
                VALUES (:username, :password, :email, :telefono, :nombre_completo, 2)
            ");
            
            if ($stmt_register->execute([
                ':username' => $username,
                ':password' => $dummy_password,
                ':email' => $email,
                ':telefono' => $telefono,
                ':nombre_completo' => $nombre_completo,
            ])) {
                $user_id = $conn->lastInsertId();
            } else {
                throw new Exception("Error al auto-registrar al usuario.");
            }
        }

        // 3. Agendar la cita
        $stmt_schedule = $conn->prepare("
            INSERT INTO citas (paciente_id, nombre_paciente, telefono, email, fecha, hora, tratamiento)
            VALUES (:paciente_id, :nombre_completo, :telefono, :email, :fecha, :hora, :tratamiento)
        ");
        
        if ($stmt_schedule->execute([
            ':paciente_id' => $user_id,
            ':nombre_completo' => $nombre_completo,
            ':telefono' => $telefono,
            ':email' => $email,
            ':fecha' => $fecha,
            ':hora' => $hora,
            ':tratamiento' => $tratamiento,
        ])) {
            $message = "¡Diagnóstico solicitado con éxito! Recibirás un correo/llamada de confirmación pronto. Si eres un nuevo paciente, tu usuario es: <strong>{$username}</strong>";
            $_POST = []; // Limpiar para evitar reenvío
        } else {
            throw new Exception("Error al agendar la cita.");
        }
        
    } catch (Exception $e) {
        $error = "Error en la solicitud: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="Imagens/logo/logo.png" type="image/x-icon">
    <style>
        /* Ajuste de diseño para el formulario de cita */
        .auth-container {
            max-width: 550px;
            padding: 40px;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-logo">
            <a href="index.php"><img src="Imagens/logo/Imagotipo_Danta11_RGB (1) (1).png" alt="Danta 11"></a>
        </div>

        <div class="auth-form">
            <h2>Solicitud de Diagnóstico (Consulta)</h2>
            <p style="margin-bottom: 25px; color: var(--color_text-light);">Proporciona tus datos para solicitar una fecha. Te contactaremos para confirmar y, si es necesario, completar tu registro.</p>

            <?php if ($message): ?>
                <div class="alert success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form action="schedule_public.php" method="POST">
                
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="nombre_completo" placeholder="Nombre Completo" required value="<?php echo htmlspecialchars($_POST['nombre_completo'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email (Identificación)" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <i class="fas fa-phone"></i>
                    <input type="tel" name="telefono" placeholder="Teléfono" required value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>">
                </div>
                
                <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                    <div style="flex: 1;">
                        <label for="fecha" style="display: block; font-weight: 600; font-size: 0.9em; margin-bottom: 5px;">Fecha Preferida:</label>
                        <input type="date" id="fecha" name="fecha" required min="<?php echo date('Y-m-d'); ?>" style="padding: 10px; border: 1px solid #ccc; border-radius: 5px; width: 100%;">
                    </div>
                    <div style="flex: 1;">
                        <label for="hora" style="display: block; font-weight: 600; font-size: 0.9em; margin-bottom: 5px;">Hora Preferida:</label>
                        <input type="time" id="hora" name="hora" required style="padding: 10px; border: 1px solid #ccc; border-radius: 5px; width: 100%;">
                    </div>
                </div>

                <input type="hidden" name="tratamiento" value="consulta">

                <button type="submit" class="btn-auth">Solicitar Diagnóstico</button>

                <div class="auth-footer">
                    ¿Ya tienes cuenta? <a href="auth/login.php">Inicia sesión</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>