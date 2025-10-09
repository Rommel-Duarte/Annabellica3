<?php
/*
 * -----------------------------------------------------------------
 * CONFIGURACIÓN DE LA BASE DE DATOS
 * -----------------------------------------------------------------
 */
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'annabellica';

// Conexión
$conexion = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conexion->connect_error) {
    // En un sistema real, no mostrarías el error detallado por seguridad.
    die("Error de conexión: " . $conexion->connect_error);
}

// Valores por defecto para la página (estado inválido)
$color_fondo = 'red';
$mensaje_principal = 'BOLETO INVÁLIDO';
$mensaje_secundario = 'El código del boleto no fue proporcionado o no es válido.';
$numero_boleto = 'N/A';
$hora_escaneo = '';

// 1. Verificar si se recibió un 'id' en la URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id_recibido = $_GET['id'];

    // 2. Preparar la consulta para buscar el boleto de forma segura
    $stmt = $conexion->prepare("SELECT id, escaneado, fecha_escaneo FROM boletos WHERE codigo_qr = ?");
    $stmt->bind_param("s", $id_recibido);
    $stmt->execute();
    $resultado = $stmt->get_result();

    // 3. Comprobar si el boleto existe en la base de datos
    if ($resultado->num_rows > 0) {
        $boleto = $resultado->fetch_assoc();
        $numero_boleto = $boleto['id'];

        // 4. Verificar si el boleto ya fue escaneado
        if ($boleto['escaneado']) {
            // -- CASO: BOLETO YA UTILIZADO --
            $color_fondo = 'red';
            $mensaje_principal = 'ACCESO DENEGADO';
            $mensaje_secundario = 'Este boleto ya fue utilizado.';
            // Formateamos la fecha guardada para mostrarla amigablemente
            $hora_escaneo = 'Escaneado previamente el: ' . date("d/m/Y h:i:s A", strtotime($boleto['fecha_escaneo']));
        } else {
            // -- CASO: ¡ACCESO VÁLIDO! ES EL PRIMER ESCANEO --
            $color_fondo = 'green';
            $mensaje_principal = 'ACCESO VÁLIDO';
            $mensaje_secundario = '¡Que disfrutes el evento!';
            
            // Establecer la zona horaria correcta (ej. para México)
            date_default_timezone_set('America/Mexico_City');
            $hora_actual_db = date("Y-m-d H:i:s");
            $hora_actual_display = date("d/m/Y h:i:s A");
            $hora_escaneo = 'Escaneado ahora: ' . $hora_actual_display;

            // 5. ¡Importante! Actualizar la base de datos para marcar el boleto como usado
            $update_stmt = $conexion->prepare("UPDATE boletos SET escaneado = TRUE, fecha_escaneo = ? WHERE codigo_qr = ?");
            $update_stmt->bind_param("ss", $hora_actual_db, $id_recibido);
            $update_stmt->execute();
            $update_stmt->close();
        }
    }
    // Si el boleto no existe, se queda con los mensajes de error por defecto.
    
    $stmt->close();
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validador de Boletos</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: white;
            text-align: center;
            transition: background-color 0.3s ease;
        }
        .container {
            padding: 50px;
            border-radius: 20px;
            background-color: rgba(0, 0, 0, 0.25);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        h1 {
            font-size: 6vw; /* Se ajusta al ancho de la pantalla */
            margin: 0;
            font-weight: bold;
            text-transform: uppercase;
        }
        p {
            font-size: 2vw;
        }
        .info {
            font-size: 1.8vw;
            margin-top: 40px;
            font-weight: lighter;
        }
        .info strong {
            font-weight: bold;
        }
        /* Colores de fondo dinámicos */
        .green { background-color: #27ae60; } /* Verde éxito */
        .red { background-color: #c0392b; } /* Rojo denegado */
    </style>
</head>
<body class="<?php echo htmlspecialchars($color_fondo); ?>">
    <div class="container">
        <h1><?php echo htmlspecialchars($mensaje_principal); ?></h1>
        <p><?php echo htmlspecialchars($mensaje_secundario); ?></p>
        <div class="info">
            <strong>Número de Boleto:</strong> <?php echo htmlspecialchars($numero_boleto); ?><br>
            <em><?php echo htmlspecialchars($hora_escaneo); ?></em>
        </div>
    </div>
</body>
</html>