<?php
// 
// SCRIPT DE UTILIDAD PARA CREAR EL USUARIO ADMINISTRADOR
// 
// ⚠️ ¡IMPORTANTE! 
// 1. CAMBIA EL VALOR de 'plain_password' a una contraseña segura.
// 2. Ejecuta este archivo una sola vez en tu navegador.
// 3. ELIMINA este archivo inmediatamente después de usarlo por seguridad.
//

require_once 'config/database.php';

// --- CREDENCIALES DEL ADMINISTRADOR ---
$admin_data = [
    'username' => 'admin_danta11',
    'plain_password' => 'draisa1245', // 🛑 ¡CAMBIA ESTO AHORA! 🛑
    'email' => 'dra.isa@danta11.com',
    'telefono' => '522228012469',
    'nombre_completo' => 'Dra. Isa (Administradora)',
    'rol_id' => 1 // 1 = Administrador
];

echo "<!DOCTYPE html><html><head><title>Creación de Admin</title><style>body{font-family: Poppins, sans-serif; padding: 50px; background: #f4f6f9;} .success{color: #155724; background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px;} .error{color: #721c24; background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px;}</style></head><body>";


try {
    $db = new Database();
    $conn = $db->connect();

    // 1. Hashear la contraseña
    $hashed_password = password_hash($admin_data['plain_password'], PASSWORD_BCRYPT);

    // 2. Verificar si el usuario ya existe
    $stmt_check = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE username = :username");
    $stmt_check->bindParam(':username', $admin_data['username']);
    $stmt_check->execute();
    
    if ($stmt_check->fetchColumn() > 0) {
        echo "<div class='error'>❌ Error: El usuario Administrador ({$admin_data['username']}) ya existe en la base de datos. No se creó ninguna nueva entrada.</div>";
        exit;
    }

    // 3. Insertar el usuario con rol_id = 1
    $query = "INSERT INTO usuarios (username, password, email, telefono, nombre_completo, rol_id) 
              VALUES (:username, :password, :email, :telefono, :nombre_completo, :rol_id)";

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':username', $admin_data['username']);
    $stmt->bindParam(':password', $hashed_password);
    $stmt->bindParam(':email', $admin_data['email']);
    $stmt->bindParam(':telefono', $admin_data['telefono']);
    $stmt->bindParam(':nombre_completo', $admin_data['nombre_completo']);
    $stmt->bindParam(':rol_id', $admin_data['rol_id']);

    if ($stmt->execute()) {
        echo "<div class='success'>";
        echo "<h1>✅ ¡Administrador Creado con Éxito!</h1>";
        echo "<p><strong>Usuario:</strong> {$admin_data['username']}</p>";
        echo "<p><strong>Contraseña:</strong> (La que definiste: **{$admin_data['plain_password']}**)</p>";
        echo "<p style='color: red; font-weight: bold; margin-top: 15px;'>⚠️ PASO FINAL: ELIMINA INMEDIATAMENTE este archivo (create_admin.php) de tu servidor por seguridad.</p>";
        echo "</div>";
    } else {
        echo "<div class='error'><h1>❌ Error al crear el Administrador.</h1><p>Por favor, revisa la conexión a la base de datos y los permisos.</p></div>";
    }

} catch (PDOException $e) {
    echo "<div class='error'><h1>❌ Error de Conexión a la BD o Consulta.</h1><p>Mensaje: " . $e->getMessage() . "</p></div>";
}

echo "</body></html>";