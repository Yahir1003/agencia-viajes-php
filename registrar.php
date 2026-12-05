<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("conexion.php");

if (isset($_POST['register'])) {
    if (
        strlen(trim($_POST['name'])) >= 1 &&
        strlen(trim($_POST['email'])) >= 1 &&
        strlen(trim($_POST['direction'])) >= 1 &&
        strlen(trim($_POST['phone'])) >= 1 &&
        strlen(trim($_POST['password'])) >= 1
    ) {
        $name      = trim($_POST['name']);
        $email     = trim($_POST['email']);
        $direction = trim($_POST['direction']);
        $phone     = trim($_POST['phone']);
        $password  = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
        $fecha     = date("d/m/y");

        $stmt = $conex->prepare(
            "INSERT INTO datos(nombre, email, direccion, telefono, `contraseña`, fecha) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssssss", $name, $email, $direction, $phone, $password, $fecha);

        if ($stmt->execute()) {
            // Inicia sesión de inmediato tras registrarse
            $_SESSION['usuario_id']     = $conex->insert_id;
            $_SESSION['usuario_nombre'] = $name;
            $_SESSION['usuario_email']  = $email;

            $stmt->close();

            // Usa "agencia_viajes.php" cuando ya tenga extensión .php
            header("Location: http://localhost/viajes/agencia_viajes.php");
            exit;
        } else {
            ?>
            <h3 class="error">Ocurrio un error</h3>
            <?php
            $stmt->close();
        }
    } else {
        ?>
        <h3 class="error">Llena todos los campos</h3>
        <?php
    }
}
?>