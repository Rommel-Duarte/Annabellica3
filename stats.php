<?php
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'annabellica';

try {
    $conexion = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $conexion->set_charset('utf8mb4');

    // 1. Estadísticas Generales
    $resGeneral = $conexion->query("SELECT COUNT(*) as total, SUM(escaneado) as entraron FROM boletos");
    $stats = $resGeneral->fetch_assoc();
    $total = $stats['total'];
    $entraron = $stats['entraron'] ?? 0;
    $pendientes = $total - $entraron;
    $porcentaje = ($total > 0) ? round(($entraron / $total) * 100, 1) : 0;

    // 2. Estadísticas por Vendedor
    $queryVendedores = "
        SELECT v.nombre, COUNT(b.id) as asignados, SUM(b.escaneado) as ingresados
        FROM vendedores v
        LEFT JOIN boletos b ON v.id = b.vendedor_id
        GROUP BY v.id
        ORDER BY ingresados DESC";
    $resVendedores = $conexion->query($queryVendedores);

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Estadísticas del Evento</title>
    <style>
        body { font-family: sans-serif; background: #121212; color: white; padding: 20px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background: #1e1e1e; padding: 20px; border-radius: 10px; text-align: center; border-bottom: 4px solid #27ae60; }
        .card h2 { margin: 0; font-size: 2.5rem; }
        table { width: 100%; border-collapse: collapse; background: #1e1e1e; border-radius: 10px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #333; }
        th { background: #2c3e50; }
        tr:hover { background: #252525; }
        .progress-bar { background: #333; border-radius: 10px; height: 20px; width: 100%; margin-top: 10px; }
        .progress-fill { background: #27ae60; height: 100%; border-radius: 10px; width: <?php echo $porcentaje; ?>%; transition: width 0.5s; }
    </style>
    <meta http-equiv="refresh" content="30">
</head>
<body>
    <h1>Panel de Control - Annavalentines Party</h1>
    
    <div class="grid">
        <div class="card">
            <p>Total Boletos</p>
            <h2><?php echo $total; ?></h2>
        </div>
        <div class="card">
            <p>Han Ingresado</p>
            <h2><?php echo $entraron; ?></h2>
        </div>
        <div class="card">
            <p>Porcentaje de Asistencia</p>
            <h2><?php echo $porcentaje; ?>%</h2>
            <div class="progress-bar"><div class="progress-fill"></div></div>
        </div>
    </div>

    <h3>Rendimiento por Vendedor</h3>
    <table>
        <thead>
            <tr>
                <th>Vendedor</th>
                <th>Asignados</th>
                <th>Ingresados</th>
                <th>Efectividad</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $resVendedores->fetch_assoc()): 
                $efec = ($row['asignados'] > 0) ? round(($row['ingresados'] / $row['asignados']) * 100) : 0;
            ?>
            <tr>
                <td><?php echo $row['nombre']; ?></td>
                <td><?php echo $row['asignados']; ?></td>
                <td><?php echo $row['ingresados']; ?></td>
                <td><?php echo $efec; ?>%</td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>