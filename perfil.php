<?php
session_start();
require 'db.php';

// Proteger la página
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$mensaje = '';
$error = '';

// Buscar los datos actuales del usuario en MongoDB
$usuarioId = new MongoDB\BSON\ObjectId($_SESSION['user_id']);
$usuario = $usersCollection->findOne(['_id' => $usuarioId]);

if (!$usuario) {
    // Si por alguna razón el usuario no existe, cerramos sesión
    header("Location: logout.php");
    exit;
}

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nuevo_email = trim($_POST['email'] ?? '');
    $password_actual = $_POST['password_actual'] ?? '';
    $nueva_password = $_POST['nueva_password'] ?? '';

    // 1. Validar que el correo no esté vacío
    if (empty($nuevo_email)) {
        $error = 'El correo electrónico no puede estar vacío.';
    } 
    // 2. Si el usuario quiere cambiar la contraseña, verificar la actual
    elseif (!empty($nueva_password)) {
        if (!password_verify($password_actual, $usuario['password'])) {
            $error = 'La contraseña actual es incorrecta.';
        } elseif (strlen($nueva_password) < 6) {
            $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } else {
            // Actualizar correo y contraseña
            $nuevaHash = password_hash($nueva_password, PASSWORD_DEFAULT);
            $usersCollection->updateOne(
                ['_id' => $usuarioId],
                ['$set' => [
                    'email' => $nuevo_email,
                    'password' => $nuevaHash
                ]]
            );
            $_SESSION['user_email'] = $nuevo_email; // Actualizar la sesión
            $mensaje = 'Perfil y contraseña actualizados correctamente.';
        }
    } 
    // 3. Si solo quiere cambiar el correo (dejó la contraseña vacía)
    else {
        $usersCollection->updateOne(
            ['_id' => $usuarioId],
            ['$set' => ['email' => $nuevo_email]]
        );
        $_SESSION['user_email'] = $nuevo_email;
        $mensaje = 'Correo electrónico actualizado correctamente.';
    }
    
    // Recargar los datos del usuario después de la actualización
    $usuario = $usersCollection->findOne(['_id' => $usuarioId]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi Perfil - Sistema de Riego</title>
    <style>
        body { font-family: sans-serif; background: #0f172a; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: #1e293b; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); width: 350px; color: #f8fafc; }
        h2 { text-align: center; margin-bottom: 20px; }
        label { display: block; margin-top: 10px; color: #94a3b8; font-size: 0.9em; }
        input { width: 100%; padding: 10px; margin: 5px 0 15px 0; border: 1px solid #334155; border-radius: 6px; box-sizing: border-box; background: #0f172a; color: #f8fafc; }
        button { width: 100%; padding: 10px; background: #3b82f6; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin-top: 10px; }
        button:hover { background: #2563eb; }
        .error { color: #ef4444; font-size: 0.9em; margin-bottom: 10px; text-align: center; }
        .success { color: #10b981; font-size: 0.9em; margin-bottom: 10px; text-align: center; }
        .link { display: block; text-align: center; margin-top: 15px; color: #94a3b8; text-decoration: none; font-size: 0.9em; }
        .link:hover { color: #f8fafc; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Mi Perfil</h2>
        <?php if($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        <?php if($mensaje): ?><div class="success"><?= $mensaje ?></div><?php endif; ?>
        
        <form method="POST">
            <label>Correo Electrónico</label>
            <input type="email" name="email" value="<?= htmlspecialchars($usuario['email']) ?>" required>
            
            <hr style="border-color: #334155; margin: 20px 0;">
            <p style="color: #94a3b8; font-size: 0.8em; text-align: center; margin-bottom: 10px;">Deja estos campos en blanco si no deseas cambiar tu contraseña.</p>

            <label>Contraseña Actual</label>
            <input type="password" name="password_actual" placeholder="Tu contraseña actual">
            
            <label>Nueva Contraseña</label>
            <input type="password" name="nueva_password" placeholder="Nueva contraseña (mín. 6 caracteres)">
            
            <button type="submit">Actualizar Datos</button>
        </form>
        
        <a href="index.php" class="link">← Volver al Panel Principal</a>
    </div>
</body>
</html>