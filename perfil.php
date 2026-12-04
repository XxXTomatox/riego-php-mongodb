<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$mensaje = '';
$error = '';

$usuarioId = new MongoDB\BSON\ObjectId($_SESSION['user_id']);
$usuario = $usersCollection->findOne(['_id' => $usuarioId]);

if (!$usuario) {
    header("Location: logout.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nuevo_email = trim($_POST['email'] ?? '');
    $password_actual = $_POST['password_actual'] ?? '';
    $nueva_password = $_POST['nueva_password'] ?? '';

    if (empty($nuevo_email)) {
        $error = 'El correo electrónico no puede estar vacío.';
    } 
    elseif (!empty($nueva_password)) {
        if (!password_verify($password_actual, $usuario['password'])) {
            $error = 'La contraseña actual es incorrecta.';
        } elseif (strlen($nueva_password) < 6) {
            $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } else {
            $nuevaHash = password_hash($nueva_password, PASSWORD_DEFAULT);
            $usersCollection->updateOne(
                ['_id' => $usuarioId],
                ['$set' => ['email' => $nuevo_email, 'password' => $nuevaHash]]
            );
            $_SESSION['user_email'] = $nuevo_email;
            $mensaje = 'Perfil y contraseña actualizados correctamente.';
        }
    } 
    else {
        $usersCollection->updateOne(
            ['_id' => $usuarioId],
            ['$set' => ['email' => $nuevo_email]]
        );
        $_SESSION['user_email'] = $nuevo_email;
        $mensaje = 'Correo electrónico actualizado correctamente.';
    }
    
    $usuario = $usersCollection->findOne(['_id' => $usuarioId]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Sistema de Riego</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #0f172a; color: #f8fafc; padding: 20px; }
        .card-custom { background: #1e293b; border-radius: 16px; border: 1px solid #334155; color: #f8fafc; padding: 30px; box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        .form-control { background: #0f172a; border: 1px solid #334155; color: #f8fafc; }
        .form-control:focus { background: #0f172a; color: #f8fafc; border-color: #3b82f6; box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25); }
        .form-label { color: #94a3b8; }
    </style>
</head>
<body>

<div class="container-fluid">
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 rounded-3 shadow-sm border border-secondary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-flower1 text-success me-2"></i>Sistema de Riego
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-3">
                        <span class="nav-link text-secondary">
                            <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['user_email'] ?? 'Usuario') ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-primary fw-bold" href="perfil.php">Mi Perfil</a>
                    </li>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link text-success fw-bold" href="admin_usuarios.php">Usuarios</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <a class="btn btn-outline-danger btn-sm fw-bold" href="logout.php">Cerrar Sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- CONTENIDO -->
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card-custom">
                <h2 class="text-center mb-4"><i class="bi bi-person-gear me-2"></i>Mi Perfil</h2>
                
                <?php if($error): ?><div class="alert alert-danger text-center"><?= $error ?></div><?php endif; ?>
                <?php if($mensaje): ?><div class="alert alert-success text-center"><?= $mensaje ?></div><?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($usuario['email']) ?>" required>
                    </div>
                    
                    <hr class="border-secondary my-4">
                    <p class="text-secondary text-center small mb-4">Deja estos campos en blanco si no deseas cambiar tu contraseña.</p>

                    <div class="mb-3">
                        <label class="form-label">Contraseña Actual</label>
                        <input type="password" name="password_actual" class="form-control" placeholder="Tu contraseña actual">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Nueva Contraseña</label>
                        <input type="password" name="nueva_password" class="form-control" placeholder="Nueva contraseña (mín. 6 caracteres)">
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Actualizar Datos</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>