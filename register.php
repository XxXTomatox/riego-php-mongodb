<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Todos los campos son obligatorios.';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        $usuarioExistente = $usersCollection->findOne(['email' => $email]);

        if ($usuarioExistente) {
            $error = 'Este correo ya está registrado.';
        } else {
            $esPrimerUsuario = ($usersCollection->countDocuments() === 0) ? 'admin' : 'user';
            $hash = password_hash($password, PASSWORD_DEFAULT);
            
            $resultado = $usersCollection->insertOne([
                'email' => $email,
                'password' => $hash,
                'role' => $esPrimerUsuario,
                'created_at' => new MongoDB\BSON\UTCDateTime()
            ]);
            
            $_SESSION['user_id'] = (string)$resultado->getInsertedId();
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = $esPrimerUsuario; 
            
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Sistema de Riego</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { 
            font-family: 'Segoe UI', system-ui, sans-serif; 
            background: #0f172a; 
            color: #f8fafc; 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            padding: 20px;
        }
        .card-register { 
            background: #1e293b; 
            border-radius: 16px; 
            border: 1px solid #334155; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5); 
            padding: 40px; 
            width: 100%; 
            max-width: 450px; 
        }
        .form-control { 
            background: #0f172a; 
            border: 1px solid #334155; 
            color: #f8fafc; 
            padding: 12px;
        }
        .form-control:focus { 
            background: #0f172a; 
            color: #f8fafc; 
            border-color: #10b981; 
            box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.25); 
        }
        .form-control::placeholder { color: #64748b; }
    </style>
</head>
<body>

    <div class="card-register">
        <div class="text-center mb-4">
            <i class="bi bi-person-plus-fill text-primary" style="font-size: 3rem;"></i>
            <h3 class="mt-2 fw-bold">Crear Cuenta</h3>
            <p class="text-secondary">Regístrate para acceder al sistema</p>
        </div>

        <?php if($error): ?>
            <div class="alert alert-danger text-center p-2"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label text-secondary small fw-bold">Correo Electrónico</label>
                <input type="email" name="email" class="form-control" placeholder="tucorreo@ejemplo.com" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label text-secondary small fw-bold">Contraseña</label>
                <input type="password" name="password" class="form-control" placeholder="Mínimo 6 caracteres" required>
            </div>
            
            <div class="mb-4">
                <label class="form-label text-secondary small fw-bold">Confirmar Contraseña</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Repite tu contraseña" required>
            </div>
            
            <button type="submit" class="btn btn-success w-100 fw-bold py-2 mb-3">Registrarse</button>
        </form>
        
        <div class="text-center mt-3">
            <a href="login.php" class="text-decoration-none text-secondary small hover-white">¿Ya tienes cuenta? <span class="text-primary fw-bold">Inicia Sesión</span></a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>