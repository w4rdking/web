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

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_ejemplar'])) {
    $id_ejemplar = $conn->real_escape_string($_POST['id_ejemplar']);
    $estado = $conn->real_escape_string($_POST['estado']);
    $isbn = $conn->real_escape_string($_POST['isbn']);
    
    $sql = "INSERT INTO Ejemplar (ID_Ejemplar, Estado_Ejemplar, FK_ISBN) 
            VALUES ('$id_ejemplar', '$estado', '$isbn')";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Ejemplar agregado correctamente";
    } else {
        $error = "Error: " . $conn->error;
    }
}

if (isset($_GET['eliminar'])) {
    $id_eliminar = $conn->real_escape_string($_GET['eliminar']);
    
    // Verificar si el ejemplar tiene préstamos ACTIVOS (no devueltos)
    $sql_check = "SELECT COUNT(*) as total_prestamos_activos FROM Prestamo 
                  WHERE FK_ID_Ejemplar = '$id_eliminar' AND Fecha_Real_Prestamo IS NULL";
    $result_check = $conn->query($sql_check);
    $row_check = $result_check->fetch_assoc();
    
    if ($row_check['total_prestamos_activos'] > 0) {
        $error = "No se puede eliminar el ejemplar porque tiene " . $row_check['total_prestamos_activos'] . " préstamo(s) ACTIVO(S). Primero completa los préstamos.";
    } else {
        // Primero eliminar préstamos COMPLETADOS del historial (si los hay)
        $sql_eliminar_prestamos = "DELETE FROM Prestamo WHERE FK_ID_Ejemplar = '$id_eliminar' AND Fecha_Real_Prestamo IS NOT NULL";
        $conn->query($sql_eliminar_prestamos);
        
        // Verificar si hay multas asociadas a esos préstamos
        $sql_check_multas = "SELECT COUNT(*) as total_multas FROM Multa m
                            JOIN Prestamo p ON m.FK_ID_Prestamo = p.ID_Prestamo
                            WHERE p.FK_ID_Ejemplar = '$id_eliminar'";
        $result_multas = $conn->query($sql_check_multas);
        $row_multas = $result_multas->fetch_assoc();
        
        if ($row_multas['total_multas'] > 0) {
            // Eliminar multas asociadas primero
            $sql_eliminar_multas = "DELETE m FROM Multa m
                                   JOIN Prestamo p ON m.FK_ID_Prestamo = p.ID_Prestamo
                                   WHERE p.FK_ID_Ejemplar = '$id_eliminar'";
            $conn->query($sql_eliminar_multas);
        }
        
        // Ahora eliminar el ejemplar
        $sql = "DELETE FROM Ejemplar WHERE ID_Ejemplar = '$id_eliminar'";
        
        if ($conn->query($sql) === TRUE) {
            $mensaje = "Ejemplar eliminado correctamente. Se limpió el historial de préstamos completados.";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ejemplares - Sistema Biblioteca</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
</head>
<body>
    <div class="minecraft-container">
        <header class="minecraft-header">
            <div class="header-block grass"></div>
            <div class="header-block wood"></div>
            <h1 class="minecraft-title">GESTION DE EJEMPLARES</h1>
            <div class="header-block wood"></div>
            <div class="header-block grass"></div>
        </header>

        <main class="minecraft-main">
            <div class="minecraft-panel">
                <div class="panel-header">
                    <h2>INVENTARIO DE EJEMPLARES</h2>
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
                                <th>ID EJEMPLAR</th>
                                <th>ESTADO</th>
                                <th>ISBN LIBRO</th>
                                <th>TÍTULO LIBRO</th>
                                <th>PRÉSTAMOS ACTIVOS</th>
                                <th>HISTORIAL</th>
                                <th>ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT e.*, l.Titulo, 
                                   (SELECT COUNT(*) FROM Prestamo p WHERE p.FK_ID_Ejemplar = e.ID_Ejemplar AND p.Fecha_Real_Prestamo IS NULL) as prestamos_activos,
                                   (SELECT COUNT(*) FROM Prestamo p WHERE p.FK_ID_Ejemplar = e.ID_Ejemplar AND p.Fecha_Real_Prestamo IS NOT NULL) as prestamos_completados
                                   FROM Ejemplar e 
                                   LEFT JOIN Libro l ON e.FK_ISBN = l.ISBN
                                   ORDER BY e.ID_Ejemplar";
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $color = "#32CD32";
                                    if($row["Estado_Ejemplar"] == "Prestado") $color = "#FFD700";
                                    if($row["Estado_Ejemplar"] == "Danado") $color = "#8B0000";
                                    
                                    $prestamos_activos = $row["prestamos_activos"];
                                    $prestamos_completados = $row["prestamos_completados"];
                                    $puede_eliminar = ($prestamos_activos == 0);
                                    
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row["ID_Ejemplar"]) . "</td>";
                                    echo "<td style='color: $color;'>" . htmlspecialchars($row["Estado_Ejemplar"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["FK_ISBN"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Titulo"]) . "</td>";
                                    echo "<td style='color: " . ($prestamos_activos > 0 ? "#FFD700" : "#32CD32") . ";'>" . $prestamos_activos . "</td>";
                                    echo "<td style='color: #999;'>" . $prestamos_completados . " completado(s)</td>";
                                    echo "<td>";
                                    
                                    if ($puede_eliminar) {
                                        $mensaje_confirmacion = "¿Estás seguro de eliminar este ejemplar?\n";
                                        if ($prestamos_completados > 0) {
                                            $mensaje_confirmacion .= "Se eliminarán " . $prestamos_completados . " préstamo(s) del historial.";
                                        }
                                        
                                        echo "<a href='ejemplares.php?eliminar=" . $row["ID_Ejemplar"] . "' 
                                               class='minecraft-btn small-btn delete-btn'
                                               onclick='return confirm(\"" . $mensaje_confirmacion . "\")'>DEL</a>";
                                    } else {
                                        echo "<button class='minecraft-btn small-btn delete-btn-disabled' disabled title='No se puede eliminar: tiene " . $prestamos_activos . " préstamo(s) activo(s)'>DEL</button>";
                                    }
                                    
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7'>No hay ejemplares registrados</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="minecraft-form">
                    <h3>AGREGAR EJEMPLAR</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <input type="text" name="id_ejemplar" placeholder="ID Ejemplar (6 caracteres)" class="minecraft-input" maxlength="6" required>
                            <select name="estado" class="minecraft-input" required>
                                <option value="Disponible">DISPONIBLE</option>
                                <option value="Prestado">PRESTADO</option>
                                <option value="Danado">DAÑADO</option>
                            </select>
                            <select name="isbn" class="minecraft-input" required>
                                <option value="">Seleccionar libro</option>
                                <?php
                                $sql_libros = "SELECT * FROM Libro ORDER BY Titulo";
                                $result_libros = $conn->query($sql_libros);
                                if ($result_libros && $result_libros->num_rows > 0) {
                                    while($libro = $result_libros->fetch_assoc()) {
                                        echo "<option value='" . $libro["ISBN"] . "'>" . htmlspecialchars($libro["Titulo"]) . " (" . $libro["ISBN"] . ")</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <button type="submit" class="minecraft-button submit-btn">AGREGAR EJEMPLAR</button>
                    </form>
                </div>
                
                <div class="minecraft-stats">
                    <div class="stat-block">
                        <div class="stat-title">TOTAL EJEMPLARES</div>
                        <div class="stat-value"><?php
                            $sql_total = "SELECT COUNT(*) as total FROM Ejemplar";
                            $result_total = $conn->query($sql_total);
                            $row_total = $result_total->fetch_assoc();
                            echo $row_total['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">DISPONIBLES</div>
                        <div class="stat-value"><?php
                            $sql_disponibles = "SELECT COUNT(*) as total FROM Ejemplar WHERE Estado_Ejemplar = 'Disponible'";
                            $result_disponibles = $conn->query($sql_disponibles);
                            $row_disponibles = $result_disponibles->fetch_assoc();
                            echo $row_disponibles['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">CON HISTORIAL</div>
                        <div class="stat-value"><?php
                            $sql_con_historial = "SELECT COUNT(DISTINCT p.FK_ID_Ejemplar) as total 
                                                 FROM Prestamo p 
                                                 WHERE p.Fecha_Real_Prestamo IS NOT NULL";
                            $result_con_historial = $conn->query($sql_con_historial);
                            $row_con_historial = $result_con_historial->fetch_assoc();
                            echo $row_con_historial['total'];
                        ?></div>
                    </div>
                </div>
            </div>
        </main>

        <footer class="minecraft-footer">
            <div class="footer-block dirt"></div>
            <div class="footer-block stone"></div>
            <p class="footer-text">Control de Ejemplares Físicos</p>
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
            background-color: #F5F5DC;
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
        
        .delete-btn {
            background-color: #8B0000;
        }
        
        .delete-btn-disabled {
            background-color: #696969;
            color: #999;
            cursor: not-allowed;
            opacity: 0.6;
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
            font-size: 24px;
            font-weight: bold;
        }
    </style>
</body>
</html>
<?php $conn->close(); ?>