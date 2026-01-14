<?php
require_once '../../config/database.php';
require_once '../../config/auth.php';

session_start();
$auth = new Auth();
$auth->checkAdmin(); // Verifica rol admin

$db = new Database();
$conn = $db->connect();

$patient_id = filter_var($_GET['id'] ?? 0, FILTER_SANITIZE_NUMBER_INT);
$message = '';
$error = '';

if (!$patient_id) {
    header('Location: patients.php');
    exit();
}

// --- CONFIGURACIÓN DE CARGA DE ARCHIVOS ---
$upload_dir = '../../uploads/'; 

// Asegurar que la carpeta de carga del paciente exista
$patient_upload_dir = $upload_dir . 'paciente_' . $patient_id . '/';
if (!is_dir($patient_upload_dir)) {
    mkdir($patient_upload_dir, 0777, true);
}

// --- Lógica de Carga de Fotos ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_photo') {
    $description = filter_var($_POST['description'], FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    
    if (isset($_FILES['patient_photo']) && $_FILES['patient_photo']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_path = $_FILES['patient_photo']['tmp_name'];
        $file_name = basename($_FILES['patient_photo']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_ext, $allowed_ext)) {
            // Generar nombre de archivo único
            $new_file_name = uniqid('foto_') . '.' . $file_ext;
            $dest_path = $patient_upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp_path, $dest_path)) {
                try {
                    // Guardar ruta en la base de datos
                    // Nota: Si no creaste la tabla fotos_pacientes, esto fallará. 
                    // Usaremos la tabla conceptual.
                    $stmt_photo = $conn->prepare("
                        INSERT INTO fotos_pacientes (paciente_id, ruta_archivo, descripcion)
                        VALUES (:paciente_id, :ruta, :desc)
                    ");
                    $stmt_photo->execute([
                        ':paciente_id' => $patient_id,
                        ':ruta' => 'uploads/paciente_' . $patient_id . '/' . $new_file_name,
                        ':desc' => $description
                    ]);
                    $message = "Foto subida exitosamente.";
                } catch (PDOException $e) {
                    $error = "Error al registrar la foto en la base de datos. Asegúrese de que la tabla 'fotos_pacientes' exista. " . $e->getMessage();
                }
            } else {
                $error = "Error al mover el archivo de carga.";
            }
        } else {
            $error = "Tipo de archivo no permitido. Solo se aceptan JPG, PNG, WEBP.";
        }
    } else {
        $error = "Error al cargar el archivo.";
    }
}


// --- Obtener Datos del Paciente ---
$patient = [];
try {
    $stmt_patient = $conn->prepare("SELECT id, nombre_completo, email, telefono FROM usuarios WHERE id = ? AND rol_id != 1");
    $stmt_patient->execute([$patient_id]);
    $patient = $stmt_patient->fetch();

    if (!$patient) {
        $error = "Paciente no encontrado.";
        $patient_id = 0;
    }
} catch (PDOException $e) {
    $error = "Error al obtener datos del paciente: " . $e->getMessage();
}

// --- Obtener Historial de Citas ---
$citas = [];
if ($patient_id) {
    try {
        $stmt_citas = $conn->prepare("SELECT * FROM citas WHERE paciente_id = ? ORDER BY fecha DESC, hora DESC");
        $stmt_citas->execute([$patient_id]);
        $citas = $stmt_citas->fetchAll();
    } catch (PDOException $e) {
        $error = "Error al cargar historial de citas: " . $e->getMessage();
    }
}

// --- Obtener Historial de Fotos ---
$photos = [];
if ($patient_id) {
    try {
        $stmt_photos = $conn->prepare("SELECT * FROM fotos_pacientes WHERE paciente_id = ? ORDER BY fecha_subida DESC");
        $stmt_photos->execute([$patient_id]);
        $photos = $stmt_photos->fetchAll();
    } catch (PDOException $e) {
        // Solo para debug si la tabla no existe
        $photos_error = "Advertencia: La tabla 'fotos_pacientes' no existe o la consulta falló. " . $e->getMessage();
    }
}


// Mapeo de tratamientos y estados (reutilizado)
function getTreatmentName($key) {
    $treatments = [
        'brackets' => 'Ortodoncia con Brackets', 'alineadores' => 'Alineadores Transparentes', 'limpieza' => 'Limpieza Dental (Profilaxis)', 
        'caries' => 'Tratamiento de Caries', 'rehabilitacion' => 'Rehabilitación Oral', 'endodoncia' => 'Endodoncia', 
        'extracciones' => 'Extracciones Dentales', 'odontopediatria' => 'Odontopediatría', 'consulta' => 'Consulta' 
    ];
    return $treatments[$key] ?? $key;
}
$status_map = ['programada' => 'Programada', 'cancelada' => 'Cancelada', 'completada' => 'Completada'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de <?php echo htmlspecialchars($patient['nombre_completo'] ?? 'Paciente'); ?></title>
    <link rel="stylesheet" href="../../css/user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="../../Imagens/logo/logo.png" type="image/x-icon">
    <style>
        .photo-gallery { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 15px; }
        .photo-item { border: 1px solid #ddd; border-radius: 8px; padding: 10px; width: 180px; text-align: center; }
        .photo-item img { max-width: 100%; height: auto; border-radius: 6px; margin-bottom: 5px; cursor: zoom-in; }
        .photo-item p { font-size: 0.8rem; color: var(--color_text-light); }
        .patient-info-card { display: flex; justify-content: space-between; align-items: flex-start; gap: 30px;}
        @media (max-width: 768px) { .patient-info-card { flex-direction: column; } }
    </style>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header"><h2>Danta 11</h2><p>Panel de Administración</p></div>
            <nav><ul>
                <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="active"><a href="patients.php"><i class="fas fa-users"></i> Pacientes</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar-alt"></i> Citas</a></li>
                <li><a href="#"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul></nav>
        </aside>

        <main class="main-content">
            <header>
                <h1>Historial Detallado de Paciente</h1>
                <p><a href="patients.php" style="color: #3498db;"><i class="fas fa-arrow-left"></i> Volver a Lista</a></p>
            </header>

            <?php if ($message): ?>
                <div class="alert-dash alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-dash alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if (isset($photos_error)): ?>
                <div class="alert-dash alert-error"><?php echo htmlspecialchars($photos_error); ?></div>
            <?php endif; ?>
            
            <?php if ($patient): ?>
            <div class="patient-info-card">
                <section class="content-section" style="flex: 1;">
                    <h2>Datos del Paciente</h2>
                    <table>
                        <tr><th>Nombre</th><td><?php echo htmlspecialchars($patient['nombre_completo']); ?></td></tr>
                        <tr><th>Email</th><td><?php echo htmlspecialchars($patient['email']); ?></td></tr>
                        <tr><th>Teléfono</th><td><?php echo htmlspecialchars($patient['telefono']); ?></td></tr>
                        <tr><th>ID de Usuario</th><td><?php echo $patient['id']; ?></td></tr>
                    </table>
                </section>
            
                <section class="content-section" style="flex: 1;">
                    <h2>Cargar Foto Clínica</h2>
                    <form action="view_patient.php?id=<?php echo $patient['id']; ?>" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_photo">
                        <div class="form-group-dash">
                            <label for="patient_photo">Seleccionar Archivo (JPG/PNG):</label>
                            <input type="file" name="patient_photo" id="patient_photo" required>
                        </div>
                        <div class="form-group-dash">
                            <label for="description">Descripción:</label>
                            <input type="text" name="description" id="description" placeholder="Ej: Pre-tratamiento, vista lateral" required>
                        </div>
                        <button type="submit" class="btn-action">Subir Foto</button>
                    </form>
                </section>
            </div>
            
            <section class="content-section">
                <h2>Historial de Citas</h2>
                <?php if (count($citas) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Tratamiento</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas as $cita): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></td>
                                    <td><?php echo date('H:i A', strtotime($cita['hora'])); ?></td>
                                    <td><?php echo htmlspecialchars(getTreatmentName($cita['tratamiento'])); ?></td>
                                    <td><span class="status-<?php echo htmlspecialchars($cita['estado']); ?>">
                                        <?php echo htmlspecialchars($status_map[$cita['estado']]); ?>
                                    </span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>Este paciente no tiene citas registradas.</p>
                <?php endif; ?>
            </section>
            
            <section class="content-section">
                <h2>Galería de Fotos Clínicas</h2>
                <?php if (count($photos) > 0): ?>
                    <div class="photo-gallery">
                        <?php foreach ($photos as $photo): ?>
                            <div class="photo-item">
                                <img src="../../<?php echo htmlspecialchars($photo['ruta_archivo']); ?>" alt="<?php echo htmlspecialchars($photo['descripcion']); ?>" onclick="window.open(this.src)">
                                <p><?php echo htmlspecialchars($photo['descripcion']); ?></p>
                                <p style="font-size: 0.7rem; color: gray;">Subida: <?php echo date('d/m/Y', strtotime($photo['fecha_subida'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>No hay fotos clínicas cargadas para este paciente.</p>
                <?php endif; ?>
            </section>
            
            <?php endif; ?>
        </main>
    </div>
</body>
</html>