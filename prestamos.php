<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "Biblioteca";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$mensaje = "";
$error = "";
$mostrar_todos = isset($_GET['mostrar_todos']);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_prestamo'])) {
    $id_prestamo = $conn->real_escape_string($_POST['id_prestamo']);
    $fecha_prestamo = $conn->real_escape_string($_POST['fecha_prestamo']);
    $fecha_prevista = $conn->real_escape_string($_POST['fecha_prevista']);
    $id_ejemplar = $conn->real_escape_string($_POST['id_ejemplar']);
    $id_socio = $conn->real_escape_string($_POST['id_socio']);
    
    // Verificar que el ejemplar esté disponible
    $sql_check_ejemplar = "SELECT Estado_Ejemplar FROM Ejemplar WHERE ID_Ejemplar = '$id_ejemplar'";
    $result_check = $conn->query($sql_check_ejemplar);
    $ejemplar = $result_check->fetch_assoc();
    
    if ($ejemplar['Estado_Ejemplar'] != 'Disponible') {
        $error = "Error: El ejemplar no está disponible para préstamo";
    } else {
        $sql = "INSERT INTO Prestamo (ID_Prestamo, Fecha_Prestamo, Fecha_Prevista_Prestamo, FK_ID_Ejemplar, FK_ID_Socio) 
                VALUES ('$id_prestamo', '$fecha_prestamo', '$fecha_prevista', '$id_ejemplar', '$id_socio')";
        
        if ($conn->query($sql) === TRUE) {
            // Actualizar estado del ejemplar a "Prestado"
            $sql_update_ejemplar = "UPDATE Ejemplar SET Estado_Ejemplar = 'Prestado' WHERE ID_Ejemplar = '$id_ejemplar'";
            $conn->query($sql_update_ejemplar);
            
            $mensaje = "Préstamo registrado correctamente";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

if (isset($_GET['devolver'])) {
    $id_devolver = $conn->real_escape_string($_GET['devolver']);
    $fecha_devolucion = date('Y-m-d');
    
    // Obtener el ejemplar asociado al préstamo
    $sql_get_ejemplar = "SELECT FK_ID_Ejemplar FROM Prestamo WHERE ID_Prestamo = '$id_devolver'";
    $result_ejemplar = $conn->query($sql_get_ejemplar);
    $row_ejemplar = $result_ejemplar->fetch_assoc();
    $id_ejemplar_devolver = $row_ejemplar['FK_ID_Ejemplar'];
    
    // Actualizar préstamo y ejemplar en una transacción
    $conn->begin_transaction();
    
    try {
        // Marcar préstamo como devuelto
        $sql_update_prestamo = "UPDATE Prestamo SET Fecha_Real_Prestamo = '$fecha_devolucion' WHERE ID_Prestamo = '$id_devolver'";
        $conn->query($sql_update_prestamo);
        
        // Actualizar estado del ejemplar a "Disponible"
        $sql_update_ejemplar = "UPDATE Ejemplar SET Estado_Ejemplar = 'Disponible' WHERE ID_Ejemplar = '$id_ejemplar_devolver'";
        $conn->query($sql_update_ejemplar);
        
        $conn->commit();
        $mensaje = "Préstamo marcado como devuelto. Ejemplar disponible nuevamente.";
        
        // Verificar si hay multa por retraso
        $sql_check_retraso = "SELECT DATEDIFF('$fecha_devolucion', Fecha_Prevista_Prestamo) as dias_retraso 
                              FROM Prestamo WHERE ID_Prestamo = '$id_devolver'";
        $result_retraso = $conn->query($sql_check_retraso);
        $row_retraso = $result_retraso->fetch_assoc();
        
        if ($row_retraso['dias_retraso'] > 0) {
            $mensaje .= " ¡Atención! Hay " . $row_retraso['dias_retraso'] . " día(s) de retraso. Considera aplicar multa.";
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error al procesar la devolución: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Préstamos - Sistema Biblioteca</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
</head>
<body>
    <div class="minecraft-container">
        <header class="minecraft-header">
            <div class="header-block grass"></div>
            <div class="header-block wood"></div>
            <h1 class="minecraft-title">GESTION DE PRESTAMOS</h1>
            <div class="header-block wood"></div>
            <div class="header-block grass"></div>
        </header>

        <main class="minecraft-main">
            <div class="minecraft-panel">
                <div class="panel-header">
                    <h2><?php echo $mostrar_todos ? 'HISTORIAL COMPLETO DE PRÉSTAMOS' : 'PRÉSTAMOS ACTIVOS'; ?></h2>
                    <div>
                        <?php if (!$mostrar_todos): ?>
                            <a href="prestamos.php?mostrar_todos=1" class="minecraft-button history-btn">VER HISTORIAL</a>
                        <?php else: ?>
                            <a href="prestamos.php" class="minecraft-button active-btn">VER ACTIVOS</a>
                        <?php endif; ?>
                        <a href="index.php" class="minecraft-button back-button">← VOLVER</a>
                    </div>
                </div>
                
                <?php if ($mensaje): ?>
                    <div class="minecraft-alert success">
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="minecraft-alert error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <div class="minecraft-table-container">
                    <table class="minecraft-table">
                        <thead>
                            <tr>
                                <th>ID PRÉSTAMO</th>
                                <th>FECHA PRÉSTAMO</th>
                                <th>FECHA LÍMITE</th>
                                <th>FECHA DEVOLUCIÓN</th>
                                <th>EJEMPLAR</th>
                                <th>SOCIO</th>
                                <th>ESTADO</th>
                                <?php if (!$mostrar_todos): ?>
                                <th>ACCIONES</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($mostrar_todos) {
                                $sql = "SELECT p.*, e.ID_Ejemplar, l.Titulo, s.Nombre, s.Apellido 
                                        FROM Prestamo p
                                        LEFT JOIN Ejemplar e ON p.FK_ID_Ejemplar = e.ID_Ejemplar
                                        LEFT JOIN Libro l ON e.FK_ISBN = l.ISBN
                                        LEFT JOIN Socio s ON p.FK_ID_Socio = s.ID_Socio
                                        ORDER BY p.Fecha_Prestamo DESC";
                            } else {
                                $sql = "SELECT p.*, e.ID_Ejemplar, l.Titulo, s.Nombre, s.Apellido 
                                        FROM Prestamo p
                                        LEFT JOIN Ejemplar e ON p.FK_ID_Ejemplar = e.ID_Ejemplar
                                        LEFT JOIN Libro l ON e.FK_ISBN = l.ISBN
                                        LEFT JOIN Socio s ON p.FK_ID_Socio = s.ID_Socio
                                        WHERE p.Fecha_Real_Prestamo IS NULL
                                        ORDER BY p.Fecha_Prestamo DESC";
                            }
                            
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $estado = $row["Fecha_Real_Prestamo"] ? "DEVUELTO" : "PRESTADO";
                                    $color = $row["Fecha_Real_Prestamo"] ? "#32CD32" : "#FFD700";
                                    $dias_retraso = 0;
                                    
                                    if (!$row["Fecha_Real_Prestamo"]) {
                                        $fecha_limite = new DateTime($row["Fecha_Prevista_Prestamo"]);
                                        $hoy = new DateTime();
                                        if ($hoy > $fecha_limite) {
                                            $interval = $hoy->diff($fecha_limite);
                                            $dias_retraso = $interval->days;
                                            if ($dias_retraso > 0) {
                                                $estado = "RETRASADO";
                                                $color = "#FF0000";
                                            }
                                        }
                                    }
                                    
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row["ID_Prestamo"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Fecha_Prestamo"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Fecha_Prevista_Prestamo"]) . "</td>";
                                    echo "<td>" . ($row["Fecha_Real_Prestamo"] ? htmlspecialchars($row["Fecha_Real_Prestamo"]) : "PENDIENTE") . "</td>";
                                    echo "<td>" . htmlspecialchars($row["ID_Ejemplar"]) . "<br><small>" . htmlspecialchars($row["Titulo"]) . "</small></td>";
                                    echo "<td>" . htmlspecialchars($row["Nombre"] . " " . $row["Apellido"]) . "</td>";
                                    echo "<td style='color: $color; font-weight: bold;'>" . $estado;
                                    if ($dias_retraso > 0) {
                                        echo "<br><small>(" . $dias_retraso . " día(s) de retraso)</small>";
                                    }
                                    echo "</td>";
                                    
                                    // Solo mostrar columna ACCIONES cuando NO es historial
                                    if (!$mostrar_todos) {
                                        echo "<td>";
                                        if (!$row["Fecha_Real_Prestamo"]) {
                                            echo "<a href='prestamos.php?devolver=" . $row["ID_Prestamo"] . "' 
                                                   class='minecraft-btn small-btn return-btn'
                                                   onclick='return confirm(\"¿Marcar préstamo como devuelto?\")'>DEVOLVER</a>";
                                        }
                                        echo "</td>";
                                    }
                                    
                                    echo "</tr>";
                                }
                            } else {
                                if ($mostrar_todos) {
                                    echo "<tr><td colspan='7'>No hay préstamos en el historial</td></tr>";
                                } else {
                                    echo "<tr><td colspan='8'>No hay préstamos activos</td></tr>";
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (!$mostrar_todos): ?>
                <div class="minecraft-form">
                    <h3>NUEVO PRÉSTAMO</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <input type="text" name="id_prestamo" placeholder="ID Préstamo (6 caracteres)" class="minecraft-input" maxlength="6" required>
                            <input type="date" name="fecha_prestamo" class="minecraft-input" value="<?php echo date('Y-m-d'); ?>" required>
                            <input type="date" name="fecha_prevista" class="minecraft-input" value="<?php echo date('Y-m-d', strtotime('+15 days')); ?>" required>
                        </div>
                        <div class="form-row">
                            <select name="id_ejemplar" class="minecraft-input" required>
                                <option value="">Seleccionar ejemplar</option>
                                <?php
                                $sql_ejemplares = "SELECT e.*, l.Titulo FROM Ejemplar e 
                                                   JOIN Libro l ON e.FK_ISBN = l.ISBN 
                                                   WHERE e.Estado_Ejemplar = 'Disponible' 
                                                   ORDER BY l.Titulo";
                                $result_ejemplares = $conn->query($sql_ejemplares);
                                if ($result_ejemplares && $result_ejemplares->num_rows > 0) {
                                    while($ejemplar = $result_ejemplares->fetch_assoc()) {
                                        echo "<option value='" . $ejemplar["ID_Ejemplar"] . "'>" . 
                                             htmlspecialchars($ejemplar["Titulo"]) . " - " . $ejemplar["ID_Ejemplar"] . "</option>";
                                    }
                                } else {
                                    echo "<option value='' disabled>No hay ejemplares disponibles</option>";
                                }
                                ?>
                            </select>
                            <select name="id_socio" class="minecraft-input" required>
                                <option value="">Seleccionar socio</option>
                                <?php
                                $sql_socios = "SELECT * FROM Socio WHERE Estatus = 'Activo' ORDER BY Nombre, Apellido";
                                $result_socios = $conn->query($sql_socios);
                                if ($result_socios && $result_socios->num_rows > 0) {
                                    while($socio = $result_socios->fetch_assoc()) {
                                        echo "<option value='" . $socio["ID_Socio"] . "'>" . 
                                             htmlspecialchars($socio["Nombre"] . " " . $socio["Apellido"]) . " (" . $socio["ID_Socio"] . ")</option>";
                                    }
                                } else {
                                    echo "<option value='' disabled>No hay socios activos</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <button type="submit" class="minecraft-button submit-btn">REGISTRAR PRÉSTAMO</button>
                    </form>
                </div>
                <?php endif; ?>
                
                <div class="minecraft-stats">
                    <div class="stat-block">
                        <div class="stat-title">PRÉSTAMOS ACTIVOS</div>
                        <div class="stat-value"><?php
                            $sql_activos = "SELECT COUNT(*) as total FROM Prestamo WHERE Fecha_Real_Prestamo IS NULL";
                            $result_activos = $conn->query($sql_activos);
                            $row_activos = $result_activos->fetch_assoc();
                            echo $row_activos['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">PENDIENTES DEVOLUCIÓN</div>
                        <div class="stat-value"><?php
                            $sql_pendientes = "SELECT COUNT(*) as total FROM Prestamo WHERE Fecha_Real_Prestamo IS NULL AND Fecha_Prevista_Prestamo < CURDATE()";
                            $result_pendientes = $conn->query($sql_pendientes);
                            $row_pendientes = $result_pendientes->fetch_assoc();
                            echo $row_pendientes['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">TOTAL PRÉSTAMOS</div>
                        <div class="stat-value"><?php
                            $sql_total = "SELECT COUNT(*) as total FROM Prestamo";
                            $result_total = $conn->query($sql_total);
                            $row_total = $result_total->fetch_assoc();
                            echo $row_total['total'];
                        ?></div>
                    </div>
                </div>
            </div>
        </main>

        <footer class="minecraft-footer">
            <div class="footer-block dirt"></div>
            <div class="footer-block stone"></div>
            <p class="footer-text">Control de Préstamos Bibliotecarios</p>
            <div class="footer-block stone"></div>
            <div class="footer-block dirt"></div>
        </footer>
    </div>
    
    <style>
        .minecraft-alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 4px solid #000;
            font-size: 12px;
            text-align: center;
        }
        
        .minecraft-alert.success {
            background-color: #32CD32;
            color: #000;
        }
        
        .minecraft-alert.error {
            background-color: #8B0000;
            color: #FFF;
        }
        
        .minecraft-panel {
            background-color: #3A3A3A;
            border: 6px solid #000;
            padding: 20px;
        }
        
        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 4px solid #555;
        }
        
        .panel-header h2 {
            color: #FFD700;
            font-size: 18px;
        }
        
        .minecraft-table-container {
            overflow-x: auto;
            margin-bottom: 30px;
            border: 4px solid #000;
        }
        
        .minecraft-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #2A2A2A;
        }
        
        .minecraft-table th {
            background-color: #8B4513;
            color: #FFF;
            padding: 15px;
            border: 3px solid #000;
            text-align: left;
            font-size: 12px;
        }
        
        .minecraft-table td {
            padding: 12px;
            border: 2px solid #555;
            color: #FFF;
            font-size: 11px;
        }
        
        .minecraft-table tr:nth-child(even) {
            background-color: #353535;
        }
        
        .minecraft-table tr:hover {
            background-color: #454545;
        }
        
        .minecraft-table small {
            font-size: 9px;
            color: #CCC;
        }
        
        .minecraft-btn {
            background-color: #4B0082;
            color: white;
            border: 3px solid #000;
            padding: 8px 15px;
            font-family: 'Press Start 2P', cursive;
            font-size: 10px;
            cursor: pointer;
            margin: 0 5px;
            text-decoration: none;
            display: inline-block;
        }
        
        .small-btn {
            padding: 5px 10px;
            font-size: 9px;
        }
        
        .return-btn {
            background-color: #32CD32;
        }
        
        .history-btn {
            background-color: #696969;
            margin-right: 10px;
        }
        
        .active-btn {
            background-color: #228B22;
            margin-right: 10px;
        }
        
        .minecraft-form {
            background-color: #2A2A2A;
            border: 4px solid #000;
            padding: 20px;
            margin-top: 30px;
        }
        
        .minecraft-form h3 {
            color: #32CD32;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .minecraft-input {
            flex: 1;
            min-width: 200px;
            padding: 12px;
            background-color: #1A1A1A;
            border: 3px solid #555;
            color: #FFF;
            font-family: 'Press Start 2P', cursive;
            font-size: 11px;
        }
        
        .minecraft-input:focus {
            outline: none;
            border-color: #FFD700;
        }
        
        .minecraft-button {
            background-color: #228B22;
            color: white;
            border: 4px solid #000;
            padding: 12px 25px;
            font-family: 'Press Start 2P', cursive;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .back-button {
            background-color: #696969;
        }
        
        .submit-btn {
            background-color: #4B0082;
            width: 100%;
            margin-top: 10px;
        }
        
        .minecraft-button:hover {
            background-color: #32CD32;
            border-color: #FFD700;
        }
        
        .back-button:hover {
            background-color: #808080;
        }
        
        .submit-btn:hover {
            background-color: #6A0DAD;
        }
        
        .history-btn:hover {
            background-color: #808080;
        }
        
        .active-btn:hover {
            background-color: #32CD32;
        }
        
        .minecraft-stats {
            display: flex;
            justify-content: space-around;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        
        .stat-block {
            background-color: #2A2A2A;
            border: 4px solid #000;
            padding: 20px;
            text-align: center;
            flex: 1;
            min-width: 200px;
        }
        
        .stat-title {
            color: #FFD700;
            font-size: 12px;
            margin-bottom: 10px;
            border-bottom: 2px solid #555;
            padding-bottom: 5px;
        }
        
        .stat-value {
            color: #32CD32;
            font-size: 24px;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .panel-header {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .form-row {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>
<?php $conn->close(); ?>