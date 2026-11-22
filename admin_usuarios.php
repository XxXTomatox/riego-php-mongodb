<?php
session_start();
require 'db.php';

// 1. Seguridad: Solo los administradores pueden entrar aquí
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$mensaje = '';

// 2. Procesar el cambio de rol si se envía el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cambiar_rol'])) {
    $userId = new MongoDB\BSON\ObjectId($_POST['user_id']);
    $nuevoRol = $_POST['nuevo_rol'];

    // Evitar que el admin se quite su propio rol por accidente (opcional, pero recomendado)
    if ((string)$userId !== $_SESSION['user_id']) {
        $usersCollection->updateOne(
            ['_id' => $userId],
            ['$set' => ['role' => $nuevoRol]]
        );
        $mensaje = 'Rol actualizado correctamente.';
    } else {
        $mensaje = 'No puedes cambiar tu propio rol.';
    }
}

// 3. Traer todos los usuarios de MongoDB
$usuarios = $usersCollection->find([], ['sort' => ['created_at' => -1]]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios - Sistema de Riego</title>
    <style>
        body { font-family: sans-serif; background: #0f172a; color: #f8fafc; margin: 0; padding: 40px; }
        .container { max-width: 900px; margin: 0 auto; background: #1e293b; padding: 30px; border-radius: 12px; border: 1px solid #334155; }
        h1 { text-align: center; margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #334155; }
        th { color: #94a3b8; font-size: 0.9em; text-transform: uppercase; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.8em; font-weight: bold; }
        .badge-admin { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .badge-user { background: rgba(59, 130, 246, 0.2); color: #3b82f6; }
        select { padding: 6px; background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-radius: 6px; }
        button { padding: 6px 12px; background: #3b82f6; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        button:hover { background: #2563eb; }
        .msg { text-align: center; color: #10b981; margin-bottom: 20px; }
        .back { display: inline-block; margin-top: 20px; color: #94a3b8; text-decoration: none; }
        .back:hover { color: #f8fafc; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Gestión de Usuarios</h1>
        
        <?php if($mensaje): ?><div class="msg"><?= $mensaje ?></div><?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Correo Electrónico</th>
                    <th>Rol Actual</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $user): ?>
                <tr>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td>
                        <span class="badge <?= $user['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
                            <?= $user['role'] ?? 'user' ?>
                        </span>
                    </td>
                    <td>
                        <?php if ((string)$user['_id'] !== $_SESSION['user_id']): // No mostrar opción para uno mismo ?>
                        <form method="POST" style="display: flex; gap: 10px; margin: 0;">
                            <input type="hidden" name="user_id" value="<?= (string)$user['_id'] ?>">
                            <select name="nuevo_rol">
                                <option value="user" <?= ($user['role'] === 'user') ? 'selected' : '' ?>>Usuario</option>
                                <option value="admin" <?= ($user['role'] === 'admin') ? 'selected' : '' ?>>Admin</option>
                            </select>
                            <button type="submit" name="cambiar_rol">Cambiar</button>
                        </form>
                        <?php else: ?>
                            <span style="color: #94a3b8; font-size: 0.9em;">Tú (Admin)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <a href="index.php" class="back">← Volver al Panel</a>
    </div>
</body>
</html>