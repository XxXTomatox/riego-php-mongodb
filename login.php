<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $user = $usersCollection->findOne(['email' => $email]);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = (string)$user['_id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'] ?? 'user'; 
        
        header("Location: index.php");
        exit;
    } else {
        $error = 'Correo o contraseña incorrectos';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Riego</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { 
            font-family: 'Segoe UI', system-ui, sans-serif; 
            background: #0f172a; 
            color: #f8fafc; 
            height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        .card-login { 
            background: #1e293b; 
            border-radius: 16px; 
            border: 1px solid #334155; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5); 
            padding: 40px; 
            width: 100%; 
            max-width: 400px; 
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
            border-color: #3b82f6; 
            box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25); 
        }
        .form-control::placeholder { color: #64748b; }
    </style>
</head>
<body>

    <div class="card-login">
        <div class="text-center mb-4">
            <i class="bi bi-flower1 text-success" style="font-size: 3rem;"></i>
            <h3 class="mt-2 fw-bold">Sistema de Riego</h3>
            <p class="text-secondary">Inicia sesión para continuar</p>
        </div>

        <?php if($error): ?>
            <div class="alert alert-danger text-center p-2"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label text-secondary small fw-bold">Correo Electrónico</label>
                <input type="email" name="email" class="form-control" placeholder="admin@riego.com" required>
            </div>
            
            <div class="mb-4">
                <label class="form-label text-secondary small fw-bold">Contraseña</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mb-3">Entrar</button>
        </form>
        
        <div class="text-center mt-3">
            <a href="register.php" class="text-decoration-none text-secondary small hover-white">¿No tienes cuenta? <span class="text-primary fw-bold">Regístrate aquí</span></a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>