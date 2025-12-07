<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "Biblioteca";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_multa'])) {
    $id_multa = $conn->real_escape_string($_POST['id_multa']);
    $monto = $conn->real_escape_string($_POST['monto']);
    $fecha = $conn->real_escape_string($_POST['fecha']);
    $estado = $conn->real_escape_string($_POST['estado']);
    $id_prestamo = $conn->real_escape_string($_POST['id_prestamo']);
    $id_socio = $conn->real_escape_string($_POST['id_socio']);
    
    $sql = "INSERT INTO Multa (ID_Multa, Monto, Fecha_Emision, Estado, FK_ID_Prestamo, FK_ID_Socio) 
            VALUES ('$id_multa', '$monto', '$fecha', '$estado', '$id_prestamo', '$id_socio')";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Multa agregada correctamente";
    } else {
        $error = "Error: " . $conn->error;
    }
}

if (isset($_GET['pagar'])) {
    $id_pagar = $conn->real_escape_string($_GET['pagar']);
    $sql = "UPDATE Multa SET Estado = 1 WHERE ID_Multa = '$id_pagar'";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Multa marcada como pagada";
    } else {
        $error = "Error: " . $conn->error;
    }
}

if (isset($_GET['eliminar'])) {
    $id_eliminar = $conn->real_escape_string($_GET['eliminar']);
    $sql = "DELETE FROM Multa WHERE ID_Multa = '$id_eliminar'";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Multa eliminada correctamente";
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multas - Sistema Biblioteca</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
</head>
<body>
    <div class="minecraft-container">
        <header class="minecraft-header">
            <div class="header-block grass"></div>
            <div class="header-block wood"></div>
            <h1 class="minecraft-title">GESTION DE MULTAS</h1>
            <div class="header-block wood"></div>
            <div class="header-block grass"></div>
        </header>

        <main class="minecraft-main">
            <div class="minecraft-panel">
                <div class="panel-header">
                    <h2>REGISTRO DE MULTAS</h2>
                    <a href="index.php" class="minecraft-button back-button">← VOLVER</a>
                </div>
                
                <?php if (isset($mensaje)): ?>
                    <div class="minecraft-alert success">
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="minecraft-alert error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <div class="minecraft-table-container">
                    <table class="minecraft-table">
                        <thead>
                            <tr>
                                <th>ID MULTA</th>
                                <th>MONTO</th>
                                <th>FECHA EMISIÓN</th>
                                <th>ESTADO</th>
                                <th>PRÉSTAMO</th>
                                <th>SOCIO</th>
                                <th>ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT m.*, s.Nombre, s.Apellido, p.ID_Prestamo 
                                    FROM Multa m
                                    LEFT JOIN Socio s ON m.FK_ID_Socio = s.ID_Socio
                                    LEFT JOIN Prestamo p ON m.FK_ID_Prestamo = p.ID_Prestamo
                                    ORDER BY m.Fecha_Emision DESC";
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $estado = $row["Estado"] == 1 ? "PAGADA" : "PENDIENTE";
                                    $color = $row["Estado"] == 1 ? "#32CD32" : "#FF0000";
                                    $nombre_socio = $row["Nombre"] . " " . $row["Apellido"];
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row["ID_Multa"]) . "</td>";
                                    echo "<td style='color: #FFD700;'>$" . number_format($row["Monto"], 2) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Fecha_Emision"]) . "</td>";
                                    echo "<td style='color: $color;'>" . $estado . "</td>";
                                    echo "<td>" . htmlspecialchars($row["ID_Prestamo"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($nombre_socio) . "</td>";
                                    echo "<td>";
                                    if ($row["Estado"] == 0) {
                                        echo "<a href='multas.php?pagar=" . $row["ID_Multa"] . "' 
                                               class='minecraft-btn small-btn pay-btn'
                                               onclick='return confirm(\"¿Marcar multa como pagada?\")'>PAGAR</a>";
                                    }
                                    echo "<a href='multas.php?eliminar=" . $row["ID_Multa"] . "' 
                                           class='minecraft-btn small-btn delete-btn'
                                           onclick='return confirm(\"¿Estás seguro de eliminar esta multa?\")'>DEL</a>";
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7'>No hay multas registradas</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="minecraft-form">
                    <h3>REGISTRAR NUEVA MULTA</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <input type="text" name="id_multa" placeholder="ID Multa (4 caracteres)" class="minecraft-input" maxlength="4" required>
                            <input type="number" name="monto" placeholder="Monto" class="minecraft-input" step="0.01" min="0" required>
                            <input type="date" name="fecha" class="minecraft-input" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-row">
                            <select name="estado" class="minecraft-input" required>
                                <option value="0">PENDIENTE</option>
                                <option value="1">PAGADA</option>
                            </select>
                            <select name="id_prestamo" class="minecraft-input" required>
                                <option value="">Seleccionar préstamo</option>
                                <?php
                                $sql_prestamos = "SELECT * FROM Prestamo ORDER BY ID_Prestamo";
                                $result_prestamos = $conn->query($sql_prestamos);
                                while($prestamo = $result_prestamos->fetch_assoc()) {
                                    echo "<option value='" . $prestamo["ID_Prestamo"] . "'>" . htmlspecialchars($prestamo["ID_Prestamo"]) . "</option>";
                                }
                                ?>
                            </select>
                            <select name="id_socio" class="minecraft-input" required>
                                <option value="">Seleccionar socio</option>
                                <?php
                                $sql_socios = "SELECT * FROM Socio ORDER BY Nombre";
                                $result_socios = $conn->query($sql_socios);
                                while($socio = $result_socios->fetch_assoc()) {
                                    echo "<option value='" . $socio["ID_Socio"] . "'>" . htmlspecialchars($socio["Nombre"] . " " . $socio["Apellido"]) . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <button type="submit" class="minecraft-button submit-btn">REGISTRAR MULTA</button>
                    </form>
                </div>
                
                <div class="minecraft-stats">
                    <div class="stat-block">
                        <div class="stat-title">MULTAS TOTALES</div>
                        <div class="stat-value"><?php
                            $sql_total = "SELECT COUNT(*) as total FROM Multa";
                            $result_total = $conn->query($sql_total);
                            $row_total = $result_total->fetch_assoc();
                            echo $row_total['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">TOTAL PENDIENTE</div>
                        <div class="stat-value"><?php
                            $sql_pendiente = "SELECT SUM(Monto) as total FROM Multa WHERE Estado = 0";
                            $result_pendiente = $conn->query($sql_pendiente);
                            $row_pendiente = $result_pendiente->fetch_assoc();
                            echo "$" . number_format($row_pendiente['total'] ? $row_pendiente['total'] : 0, 2);
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">MULTAS PENDIENTES</div>
                        <div class="stat-value"><?php
                            $sql_pendientes = "SELECT COUNT(*) as total FROM Multa WHERE Estado = 0";
                            $result_pendientes = $conn->query($sql_pendientes);
                            $row_pendientes = $result_pendientes->fetch_assoc();
                            echo $row_pendientes['total'];
                        ?></div>
                    </div>
                </div>
            </div>
        </main>

        <footer class="minecraft-footer">
            <div class="footer-block dirt"></div>
            <div class="footer-block stone"></div>
            <p class="footer-text">Sistema de Gestión de Multas</p>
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
            background-color: #FFD700;
            color: #000;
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
        
        .pay-btn {
            background-color: #32CD32;
        }
        
        .delete-btn {
            background-color: #8B0000;
        }
        
        .minecraft-form {
            background-color: #2A2A2A;
            border: 4px solid #000;
            padding: 20px;
            margin-top: 20px;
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
        
        select.minecraft-input {
            cursor: pointer;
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
            font-size: 18px;
            font-weight: bold;
        }
    </style>
</body>
</html>
<?php $conn->close(); ?>