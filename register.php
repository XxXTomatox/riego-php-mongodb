<?php
session_start();
require 'db.php';

// Si ya está logueado, redirigir al index
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validaciones
    if (empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Todos los campos son obligatorios.';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        // Verificar si el correo ya existe en MongoDB
        $usuarioExistente = $usersCollection->findOne(['email' => $email]);

        if ($usuarioExistente) {
            $error = 'Este correo ya está registrado.';
        } else {
            // 1. Verificar si es el primer usuario (para hacerlo admin)
            $esPrimerUsuario = ($usersCollection->countDocuments() === 0) ? 'admin' : 'user';

            // 2. Encriptar contraseña e insertar en MongoDB
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $resultado = $usersCollection->insertOne([
                'email' => $email,
                'password' => $hash,
                'role' => $esPrimerUsuario, // <-- NUEVO CAMPO DE ROL
                'created_at' => new MongoDB\BSON\UTCDateTime()
            ]);
            
            // 3. Iniciar la sesión automáticamente
            $_SESSION['user_id'] = (string)$resultado->getInsertedId();
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = $esPrimerUsuario; // <-- GUARDAR ROL EN SESIÓN
            
            header("Location: index.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro - Sistema de Riego</title>
    <style>
        body { font-family: sans-serif; background: #0f172a; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: #1e293b; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); width: 320px; color: #f8fafc; }
        h2 { text-align: center; margin-bottom: 20px; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #334155; border-radius: 6px; box-sizing: border-box; background: #0f172a; color: #f8fafc; }
        button { width: 100%; padding: 10px; background: #10b981; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin-top: 10px; }
        button:hover { background: #059669; }
        .error { color: #ef4444; font-size: 0.9em; margin-bottom: 10px; text-align: center; }
        .success { color: #10b981; font-size: 0.9em; margin-bottom: 10px; text-align: center; }
        .link { display: block; text-align: center; margin-top: 15px; color: #94a3b8; text-decoration: none; font-size: 0.9em; }
        .link:hover { color: #f8fafc; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Crear Cuenta</h2>
        <?php if($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        <?php if($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
        
        <form method="POST">
            <input type="email" name="email" placeholder="Correo electrónico" required>
            <input type="password" name="password" placeholder="Contraseña (mín. 6 caracteres)" required>
            <input type="password" name="confirm_password" placeholder="Confirmar Contraseña" required>
            <button type="submit">Registrarse</button>
        </form>
        
        <a href="login.php" class="link">¿Ya tienes cuenta? Inicia Sesión</a>
    </div>
</body>
</html>