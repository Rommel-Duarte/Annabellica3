<?php

// --- CONFIGURACIÓN DEL SORTEO Y DB ---
define('PROBABILIDAD', 200);
define('UMBRAL_DE_SEGURIDAD', 150);

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'annabellica';

// --- Nombres de archivos de estado ---
$file_config = 'sorteo_config.json';

// --- INICIO DE LA LÓGICA ---
header('Content-Type: text/html; charset=utf-8');
// Habilitar reportes de errores de MySQLi para depuración
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// --- Variables para la vista con valores por defecto ---
$color_fondo = 'red';
$mensaje_principal = 'BOLETO INVÁLIDO';
$mensaje_secundario = 'El código del boleto no fue proporcionado o no existe.';
$numero_boleto = 'N/A';
$hora_escaneo = '';
$confetti_script = ''; // No hay confeti por defecto

// 1. Obtener el código QR de la URL
$codigo_qr = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : null;

if ($codigo_qr) {
    $conexion = null; // Inicializar la variable de conexión
    try {
        // Conexión a la base de datos
        $conexion = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
        $conexion->set_charset('utf8mb4');

        // 2. Buscar el código QR y su estado en la base de datos
        $stmt = $conexion->prepare("SELECT id, escaneado, fecha_escaneo FROM boletos WHERE codigo_qr = ?");
        $stmt->bind_param("s", $codigo_qr);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            $boleto = $resultado->fetch_assoc();
            $ticket_id_numerico = $boleto['id'];
            $numero_boleto = $ticket_id_numerico;
            $ya_fue_escaneado = $boleto['escaneado'];
            $fecha_escaneo_db = $boleto['fecha_escaneo'];

            date_default_timezone_set('America/Mexico_City');

            // 3. Validación Anti-Fraude: Revisar si el boleto ya fue escaneado desde la DB
            if ($ya_fue_escaneado) {
                $color_fondo = 'red';
                $mensaje_principal = 'ACCESO DENEGADO';
                $mensaje_secundario = 'Este boleto ya fue utilizado.';
                $fecha_formateada = date("d/m/Y h:i:s A", strtotime($fecha_escaneo_db));
                $hora_escaneo = 'Escaneado previamente: ' . $fecha_formateada;
            } else {
                // 4. Marcar como escaneado en la DB ANTES de cualquier otra cosa
                $update_stmt = $conexion->prepare("UPDATE boletos SET escaneado = 1, fecha_escaneo = NOW() WHERE id = ?");
                $update_stmt->bind_param("i", $ticket_id_numerico);
                $update_stmt->execute();
                
                // Verificar si la actualización fue exitosa
                if ($update_stmt->affected_rows > 0) {
                    $hora_actual_display = date("d/m/Y h:i:s A");
                    $hora_escaneo = 'Escaneado: ' . $hora_actual_display;

                    // 5. Lógica Principal del Sorteo
                    $config = json_decode(file_get_contents($file_config), true);

                    if ($config['ganador_reclamado']) {
                        $color_fondo = 'green';
                        $mensaje_principal = 'ACCESO VÁLIDO';
                        $mensaje_secundario = '¡Que disfrutes el evento! (El premio ya fue reclamado)';
                    } else {
                        $config['contador_actual']++;
                        $current_scan_number = $config['contador_actual'];
                        $is_winner = ($current_scan_number >= UMBRAL_DE_SEGURIDAD || rand(1, PROBABILIDAD) == 1);

                        if ($is_winner) {
                            $config['ganador_reclamado'] = true;
                            $color_fondo = 'gold';
                            $mensaje_principal = '¡FELICIDADES!';
                            $mensaje_secundario = '¡Eres el ganador del Boleto Dorado!';
                            $confetti_script = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
<script>
    document.body.style.backgroundColor = '#ffd700';
    var duration = 60 * 1000, animationEnd = Date.now() + duration;
    var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 0 };
    function randomInRange(min, max) { return Math.random() * (max - min) + min; }
    var interval = setInterval(function() {
        var timeLeft = animationEnd - Date.now();
        if (timeLeft <= 0) return clearInterval(interval);
        var particleCount = 50 * (timeLeft / duration);
        confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
        confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
    }, 250);
</script>
HTML;
                        } else {
                            $color_fondo = 'green';
                            $mensaje_principal = 'ACCESO VÁLIDO';
                            $mensaje_secundario = '¡Que disfrutes el evento!';
                        }
                        file_put_contents($file_config, json_encode($config));
                    }
                } else {
                    // Si la actualización falla por alguna razón.
                    $color_fondo = 'red';
                    $mensaje_principal = 'ERROR DE SISTEMA';
                    $mensaje_secundario = 'No se pudo marcar el boleto como escaneado. Intente de nuevo.';
                }
                $update_stmt->close();
            }
        } // Si no hay resultados, se usan los mensajes de boleto inválido por defecto.
        
        $stmt->close();

    } catch (mysqli_sql_exception $e) {
        // Capturar errores de base de datos (conexión, consulta, etc.)
        $mensaje_principal = 'ERROR DE CONEXIÓN';
        $mensaje_secundario = 'No se pudo completar la operación. Verifique la base de datos.';
        // En un entorno real, registrar el error: error_log($e->getMessage());
    } finally {
        if ($conexion) {
            $conexion->close();
        }
    }
}
// Si no hay 'id' en la URL, se usan los valores por defecto iniciales.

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
            transition: background-color 0.5s ease;
        }
        .container {
            padding: 40px;
            border-radius: 20px;
            background-color: rgba(0, 0, 0, 0.25);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            max-width: 90%;
        }
        h1 {
            font-size: calc(2rem + 3vw);
            margin: 0;
            font-weight: bold;
            text-transform: uppercase;
        }
        p {
            font-size: calc(1rem + 1vw);
        }
        .info {
            font-size: calc(0.8rem + 0.8vw);
            margin-top: 30px;
            font-weight: lighter;
        }
        .info strong {
            font-weight: bold;
        }
        .green { background-color: #27ae60; }
        .red { background-color: #c0392b; }
        .gold { background-color: #ffd700; color: #333; }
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
    <?php echo $confetti_script; ?>
</body>
</html>
