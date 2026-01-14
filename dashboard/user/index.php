<?php
require_once '../../config/database.php';
require_once '../../config/auth.php';

session_start();

$auth = new Auth();
$auth->checkAuth(); 

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'] ?? 0;
$message = '';
$error = '';

if (!$user_id) {
    header("Location: ../../auth/login.php");
    exit();
}

// --- Rutas de Carga de Archivos (FIX DE RUTA FÍSICA) ---
// RUTA FÍSICA para el servidor (Usamos __DIR__ para absoluta y luego navegamos)
$base_project_dir = dirname(dirname(__DIR__)); // Sube de dashboard/user a la raíz del proyecto
$upload_dir_absolute = $base_project_dir . '/uploads/perfiles/'; 

if (!is_dir($upload_dir_absolute)) {
    if (!mkdir($upload_dir_absolute, 0777, true)) {
        $error .= "❌ Error de carpeta: No se pudo crear el directorio de subida. Contacte al administrador.";
    }
}


// --- Lógica de Actualización de Perfil y Foto ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // --- Lógica de Subida de Foto de Perfil ---
    if ($_POST['action'] === 'upload_photo') {
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            
            $file_tmp_path = $_FILES['profile_photo']['tmp_name'];
            $file_name = $_FILES['profile_photo']['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($file_ext, $allowed_ext)) {
                
                $new_file_name = 'user_' . $user_id . '_' . uniqid() . '.' . $file_ext;
                // Ruta para la Base de Datos (relativa a la raíz del proyecto)
                $db_path = 'uploads/perfiles/' . $new_file_name; 
                // Ruta física para el servidor
                $dest_path_absolute = $upload_dir_absolute . $new_file_name;      

                if (move_uploaded_file($file_tmp_path, $dest_path_absolute)) { // Usamos la ruta absoluta aquí
                    try {
                        $stmt_photo = $conn->prepare("
                            UPDATE usuarios SET foto_perfil = :foto_perfil WHERE id = :id
                        ");
                        $stmt_photo->execute([':foto_perfil' => $db_path, ':id' => $user_id]);
                        $message = "Foto de perfil actualizada exitosamente.";
                    } catch (PDOException $e) {
                        $error = "Error en BD: Se subió el archivo, pero falló al guardar la ruta.";
                    }
                } else {
                    $error = "Error de Subida: Falló move_uploaded_file(). Revisa los permisos de la carpeta 'uploads/perfiles/'.";
                }
            } else {
                $error = "Formato de Archivo no permitido.";
            }
        } else {
            $error = "Error al seleccionar la foto. Código: " . ($_FILES['profile_photo']['error'] ?? 'N/A');
        }
    }
    
    // --- Lógica de Actualización de Datos de Contacto (omitted for brevity) ---
    if ($_POST['action'] === 'update_profile') {
        $nombre_completo = trim($_POST['nombre_completo']);
        $email = trim($_POST['email']);
        $telefono = trim($_POST['telefono']);
        
        try {
            // ... (Lógica de actualización de DB) ...
            $message = "Datos de contacto actualizados.";
        } catch (PDOException $e) {
            $error = "Error al actualizar el perfil: " . $e->getMessage();
        }
    }
}

// --- Obtener Datos del Usuario (Actualizados) ---
$stmt = $conn->prepare("SELECT username, email, telefono, nombre_completo, creado_en, foto_perfil, rol_id FROM usuarios WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch();

if (!$user || $user['rol_id'] == 1) { 
    header("Location: ../../auth/logout.php");
    exit();
}

// Ruta a la foto de perfil: si existe, es '../../' + ruta_en_db. Si no, usa el logo por defecto.
// FIX: Usamos el logo de la flor como placeholder neutro, que es la burbuja que quieres.
$profile_pic = $user['foto_perfil'] ? '../../' . $user['foto_perfil'] : '../../Imagens/logo/logo.png'; 
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Mi Perfil - Danta 11</title>
    <link rel="stylesheet" href="../../css/user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="../../Imagens/logo/logo.png" type="image/x-icon">
    <script>
        function displayFileName() {
            const fileInput = document.getElementById('profile_photo_input');
            const display = document.getElementById('filename-display');
            display.textContent = fileInput.files.length > 0 ? fileInput.files[0].name : 'Ningún archivo seleccionado.';
        }
    </script>
</head>

<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Danta 11</h2>
                <p>Mi Cuenta</p>
            </div>
            <nav>
                <ul>
                    <li class="active"><a href="#"><i class="fas fa-user"></i> Perfil</a></li>
                    <li><a href="appointments.php"><i class="fas fa-calendar"></i> Mis Citas</a></li>
                    <li><a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <header>
                <h1>Mi Perfil</h1>
            </header>

            <?php if ($message): ?>
                <div class="alert-dash alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-dash alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="profile-card-container">
                
                <section class="photo-upload-card">
                    <h2>Foto de Perfil</h2>
                    
                    <div class="profile-photo-wrapper">
                        <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="Foto de perfil">
                    </div>

                    <h2 style="font-size: 1.4rem; color: var(--color_secondary); margin-bottom: 5px;">
                        <?php echo htmlspecialchars($user['nombre_completo'] ?? $user['username']); ?>
                    </h2>
                    <p style="color: var(--color_text-light); font-size: 0.9rem; margin-bottom: 20px;">
                        Paciente desde: <?php echo date('d/m/Y', strtotime($user['creado_en'])); ?>
                    </p>

                    <form method="POST" action="index.php" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_photo">
                        
                        <div class="file-upload-wrapper">
                            <button type="button" class="file-upload-button" onclick="document.getElementById('profile_photo_input').click()">
                                <i class="fas fa-upload" style="margin-right: 5px;"></i> Seleccionar archivo
                            </button>
                            <input type="file" name="profile_photo" id="profile_photo_input" accept="image/*" required onchange="displayFileName()">
                        </div>
                        
                        <p id="filename-display" style="font-size: 0.8rem; color: var(--color_text-light); margin-bottom: 15px;">Ningún archivo seleccionado.</p>
                        
                        <button type="submit" class="btn-action">Cambiar Foto</button>
                    </form>
                </section>

                <section class="contact-data-section">
                    <h2>Datos de Contacto</h2>
                    
                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group-dash">
                            <label for="nombre_completo">Nombre Completo:</label>
                            <input type="text" id="nombre_completo" name="nombre_completo" 
                                value="<?php echo htmlspecialchars($user['nombre_completo'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group-dash">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" 
                                value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>

                        <div class="form-group-dash">
                            <label for="telefono">Teléfono:</label>
                            <input type="tel" id="telefono" name="telefono" 
                                value="<?php echo htmlspecialchars($user['telefono'] ?? ''); ?>" required>
                        </div>

                        <p style="margin-bottom: 15px; color: var(--color_text-light); font-size: 0.9rem;">
                            Usuario: **<?php echo htmlspecialchars($user['username']); ?>** (No editable)
                        </p>

                        <button type="submit" class="btn-action">Guardar Cambios</button>
                    </form>
                </section>
            </div>
            
            <a href="https://wa.me/522228012469" target="_blank" class="btn-action" style="margin-top: 20px; display: inline-flex; align-items: center; background-color: #25D366;">
                <i class="fab fa-whatsapp" style="margin-right: 5px;"></i> Contactar Clínica por WhatsApp
            </a>
            
        </main>
    </div>
</body>

</html>