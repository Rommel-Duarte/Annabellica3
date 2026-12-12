<?php

// --- CONFIGURACIÓN DE LA DB ---
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'annabellica';

// --- INICIO DE LA LÓGICA ---
header('Content-Type: text/html; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// --- Variables para la vista con valores por defecto ---
$color_fondo = 'red';
$mensaje_principal = 'BOLETO INVÁLIDO';
$mensaje_secundario = 'El código del boleto no fue proporcionado o no existe.';
$numero_boleto = 'N/A';
$vendedor_nombre = 'Desconocido'; // Nueva variable para el vendedor
$hora_escaneo = '';
$confetti_script = ''; 

// 1. Obtener el código QR de la URL
$codigo_qr = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : null;

if ($codigo_qr) {
    $conexion = null; 
    try {
        $conexion = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
        $conexion->set_charset('utf8mb4');

        // 2. Buscar el código QR con el nombre del vendedor usando JOIN
        $query = "SELECT b.id, b.escaneado, b.fecha_escaneo, v.nombre AS vendedor_nombre 
                  FROM boletos b 
                  LEFT JOIN vendedores v ON b.vendedor_id = v.id 
                  WHERE b.codigo_qr = ?";
        
        $stmt = $conexion->prepare($query);
        $stmt->bind_param("s", $codigo_qr);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            $boleto = $resultado->fetch_assoc();
            $ticket_id_numerico = $boleto['id'];
            $numero_boleto = $ticket_id_numerico;
            $ya_fue_escaneado = $boleto['escaneado'];
            $fecha_escaneo_db = $boleto['fecha_escaneo'];
            $vendedor_nombre = $boleto['vendedor_nombre'] ?? 'Sin asignar';

            date_default_timezone_set('America/Mexico_City');

            // 3. Validación Anti-Fraude
            if ($ya_fue_escaneado) {
                $color_fondo = 'red';
                $mensaje_principal = 'ACCESO DENEGADO';
                $mensaje_secundario = 'Este boleto ya fue utilizado.';
                $fecha_formateada = date("d/m/Y h:i:s A", strtotime($fecha_escaneo_db));
                $hora_escaneo = 'Escaneado previamente: ' . $fecha_formateada;
            } else {
                // 4. Marcar como escaneado
                $update_stmt = $conexion->prepare("UPDATE boletos SET escaneado = 1, fecha_escaneo = NOW() WHERE id = ?");
                $update_stmt->bind_param("i", $ticket_id_numerico);
                $update_stmt->execute();
                
                if ($update_stmt->affected_rows > 0) {
                    $hora_actual_display = date("d/m/Y h:i:s A");
                    $hora_escaneo = 'Escaneado: ' . $hora_actual_display;

                    $color_fondo = 'green';
                    $mensaje_principal = 'ACCESO VÁLIDO';
                    $mensaje_secundario = '¡Que disfrutes el evento!';
                } else {
                    $color_fondo = 'red';
                    $mensaje_principal = 'ERROR DE SISTEMA';
                    $mensaje_secundario = 'No se pudo marcar el boleto como escaneado.';
                }
                $update_stmt->close();
            }
        } 
        $stmt->close();

    } catch (mysqli_sql_exception $e) {
        $mensaje_principal = 'ERROR DE CONEXIÓN';
        $mensaje_secundario = 'Error de base de datos.';
    } finally {
        if ($conexion) { $conexion->close(); }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validador de Boletos - <?php echo htmlspecialchars($mensaje_principal); ?></title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: white;
            text-align: center;
            transition: background-color 0.5s ease;
        }
        .container {
            padding: 40px;
            border-radius: 25px;
            background-color: rgba(0, 0, 0, 0.4);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            max-width: 450px;
            width: 90%;
        }
        h1 {
            font-size: 3rem;
            margin: 0;
            font-weight: 800;
            letter-spacing: -1px;
        }
        p { font-size: 1.2rem; margin: 15px 0; opacity: 0.9; }
        .info {
            font-size: 1rem;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.2);
            line-height: 1.6;
        }
        .green { background-color: #1b5e20; } /* Verde más profundo y profesional */
        .red { background-color: #b71c1c; }   /* Rojo más elegante */
    </style>
</head>
<body class="<?php echo htmlspecialchars($color_fondo); ?>">
    <div class="container">
        <h1><?php echo htmlspecialchars($mensaje_principal); ?></h1>
        <p><?php echo htmlspecialchars($mensaje_secundario); ?></p>
        
        <div class="info">
            <strong>Boleto:</strong> #<?php echo htmlspecialchars($numero_boleto); ?><br>
            <strong>Vendedor:</strong> <?php echo htmlspecialchars($vendedor_nombre); ?><br>
            <em><?php echo htmlspecialchars($hora_escaneo); ?></em>
        </div>
    </div>
</body>
</html>