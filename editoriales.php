<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "Biblioteca";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_editorial'])) {
    $id_editorial = $conn->real_escape_string($_POST['id_editorial']);
    $nombre_editorial = $conn->real_escape_string($_POST['nombre_editorial']);
    
    $sql = "INSERT INTO Editorial (ID_Editorial, Nombre_Editorial) 
            VALUES ('$id_editorial', '$nombre_editorial')";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Editorial agregada correctamente";
    } else {
        $error = "Error: " . $conn->error;
    }
}

if (isset($_GET['eliminar'])) {
    $id_eliminar = $conn->real_escape_string($_GET['eliminar']);
    $sql = "DELETE FROM Editorial WHERE ID_Editorial = '$id_eliminar'";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Editorial eliminada correctamente";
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
    <title>Editoriales - Sistema Biblioteca</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
</head>
<body>
    <div class="minecraft-container">
        <header class="minecraft-header">
            <div class="header-block grass"></div>
            <div class="header-block wood"></div>
            <h1 class="minecraft-title">GESTION DE EDITORIALES</h1>
            <div class="header-block wood"></div>
            <div class="header-block grass"></div>
        </header>

        <main class="minecraft-main">
            <div class="minecraft-panel">
                <div class="panel-header">
                    <h2>CATÁLOGO DE EDITORIALES</h2>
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
                                <th>ID EDITORIAL</th>
                                <th>NOMBRE EDITORIAL</th>
                                <th>LIBROS PUBLICADOS</th>
                                <th>ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT e.*, COUNT(l.ISBN) as total_libros 
                                    FROM Editorial e 
                                    LEFT JOIN Libro l ON e.ID_Editorial = l.FK_ID_Editorial 
                                    GROUP BY e.ID_Editorial";
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row["ID_Editorial"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Nombre_Editorial"]) . "</td>";
                                    echo "<td style='color: #FFD700;'>" . $row["total_libros"] . "</td>";
                                    echo "<td>
                                            <a href='editoriales.php?eliminar=" . $row["ID_Editorial"] . "' 
                                               class='minecraft-btn small-btn delete-btn'
                                               onclick='return confirm(\"¿Estás seguro de eliminar esta editorial?\")'>DEL</a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4'>No hay editoriales registradas</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="minecraft-form">
                    <h3>NUEVA EDITORIAL</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <input type="text" name="id_editorial" placeholder="ID Editorial (4 caracteres)" class="minecraft-input" maxlength="4" required>
                            <input type="text" name="nombre_editorial" placeholder="Nombre de la editorial" class="minecraft-input" required>
                        </div>
                        <button type="submit" class="minecraft-button submit-btn">REGISTRAR EDITORIAL</button>
                    </form>
                </div>
                
                <div class="minecraft-stats">
                    <div class="stat-block">
                        <div class="stat-title">TOTAL EDITORIALES</div>
                        <div class="stat-value"><?php
                            $sql_total = "SELECT COUNT(*) as total FROM Editorial";
                            $result_total = $conn->query($sql_total);
                            $row_total = $result_total->fetch_assoc();
                            echo $row_total['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">LIBROS TOTALES</div>
                        <div class="stat-value"><?php
                            $sql_libros = "SELECT COUNT(*) as total FROM Libro";
                            $result_libros = $conn->query($sql_libros);
                            $row_libros = $result_libros->fetch_assoc();
                            echo $row_libros['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">EDITORIAL ACTIVA</div>
                        <div class="stat-value"><?php
                            $sql_activa = "SELECT e.Nombre_Editorial, COUNT(l.ISBN) as total 
                                          FROM Editorial e 
                                          JOIN Libro l ON e.ID_Editorial = l.FK_ID_Editorial 
                                          GROUP BY e.ID_Editorial 
                                          ORDER BY total DESC 
                                          LIMIT 1";
                            $result_activa = $conn->query($sql_activa);
                            if ($result_activa && $result_activa->num_rows > 0) {
                                $row_activa = $result_activa->fetch_assoc();
                                echo htmlspecialchars($row_activa['Nombre_Editorial']);
                            } else {
                                echo "N/A";
                            }
                        ?></div>
                    </div>
                </div>
            </div>
        </main>

        <footer class="minecraft-footer">
            <div class="footer-block dirt"></div>
            <div class="footer-block stone"></div>
            <p class="footer-text">Registro de Editoriales Asociadas</p>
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
            background-color: #696969;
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
            min-height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</body>
</html>
<?php $conn->close(); ?>