<?php
session_start();
include("conexion.php");

$error = "";

if (isset($_POST['login'])) {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email !== '' && $password !== '') {
        $stmt = $conex->prepare("SELECT nombre, email, `contraseña` FROM datos WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($usuario = $resultado->fetch_assoc()) {
            if (password_verify($password, $usuario['contraseña'])) {
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_email']  = $usuario['email'];

                header("Location: http://localhost/viajes/agencia_viajes.php");
                exit;
            } else {
                $error = "Correo o contraseña incorrectos.";
            }
        } else {
            $error = "Correo o contraseña incorrectos.";
        }
        $stmt->close();
    } else {
        $error = "Completa tu correo y contraseña.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <form method="post" autocomplete="off">
        <h2>Iniciar sesión</h2>
        <p>Ingresa con tu cuenta registrada</p>

        <?php if ($error !== ''): ?>
            <h3 class="error"><?= htmlspecialchars($error) ?></h3>
        <?php endif; ?>

        <div class="input-wrapper">
            <input type="email" name="email" placeholder="Correo" required>
        </div>

        <div class="input-wrapper">
            <input type="password" name="password" placeholder="Contraseña" required>
        </div>

        <input class="btn" type="submit" name="login" value="Entrar">
        <p><a href="index.php">¿No tienes cuenta? Regístrate</a></p>
    </form>
</body>
</html>