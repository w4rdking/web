<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "Biblioteca";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['id_autor'])) {
        $id_autor = $conn->real_escape_string($_POST['id_autor']);
        $nombre_autor = $conn->real_escape_string($_POST['nombre_autor']);
        
        $sql = "INSERT INTO Autor (ID_Autor, Nombre_Autor) 
                VALUES ('$id_autor', '$nombre_autor')";
        
        if ($conn->query($sql) === TRUE) {
            $mensaje = "Autor agregado correctamente";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
    
    if (isset($_POST['autor_id']) && isset($_POST['libro_isbn'])) {
        $autor_id = $conn->real_escape_string($_POST['autor_id']);
        $libro_isbn = $conn->real_escape_string($_POST['libro_isbn']);
        
        $sql = "INSERT INTO Libro_Autor (FK_ISBN, FK_ID_Autor) 
                VALUES ('$libro_isbn', '$autor_id')";
        
        if ($conn->query($sql) === TRUE) {
            $mensaje2 = "Autor asignado al libro correctamente";
        } else {
            $error2 = "Error: " . $conn->error;
        }
    }
}

if (isset($_GET['eliminar'])) {
    $id_eliminar = $conn->real_escape_string($_GET['eliminar']);
    $sql = "DELETE FROM Autor WHERE ID_Autor = '$id_eliminar'";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Autor eliminado correctamente";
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
    <title>Autores - Sistema Biblioteca</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
</head>
<body>
    <div class="minecraft-container">
        <header class="minecraft-header">
            <div class="header-block grass"></div>
            <div class="header-block wood"></div>
            <h1 class="minecraft-title">GESTION DE AUTORES</h1>
            <div class="header-block wood"></div>
            <div class="header-block grass"></div>
        </header>

        <main class="minecraft-main">
            <div class="minecraft-panel">
                <div class="panel-header">
                    <h2>REGISTRO DE AUTORES</h2>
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
                
                <?php if (isset($mensaje2)): ?>
                    <div class="minecraft-alert success">
                        <?php echo $mensaje2; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error2)): ?>
                    <div class="minecraft-alert error">
                        <?php echo $error2; ?>
                    </div>
                <?php endif; ?>
                
                <div class="minecraft-table-container">
                    <table class="minecraft-table">
                        <thead>
                            <tr>
                                <th>ID AUTOR</th>
                                <th>NOMBRE AUTOR</th>
                                <th>LIBROS ASIGNADOS</th>
                                <th>ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT a.*, COUNT(la.FK_ISBN) as total_libros 
                                    FROM Autor a 
                                    LEFT JOIN Libro_Autor la ON a.ID_Autor = la.FK_ID_Autor 
                                    GROUP BY a.ID_Autor";
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row["ID_Autor"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Nombre_Autor"]) . "</td>";
                                    echo "<td style='color: #FFD700;'>" . $row["total_libros"] . "</td>";
                                    echo "<td>
                                            <a href='autores.php?eliminar=" . $row["ID_Autor"] . "' 
                                               class='minecraft-btn small-btn delete-btn'
                                               onclick='return confirm(\"¿Estás seguro de eliminar este autor?\")'>DEL</a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4'>No hay autores registrados</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="minecraft-form">
                    <h3>NUEVO AUTOR</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <input type="text" name="id_autor" placeholder="ID Autor (4 caracteres)" class="minecraft-input" maxlength="4" required>
                            <input type="text" name="nombre_autor" placeholder="Nombre completo del autor" class="minecraft-input" required>
                        </div>
                        <button type="submit" class="minecraft-button submit-btn">REGISTRAR AUTOR</button>
                    </form>
                </div>
                
                <div class="minecraft-relation">
                    <h3>ASIGNAR AUTOR A LIBRO</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <select name="autor_id" class="minecraft-input" required>
                                <option value="">SELECCIONAR AUTOR</option>
                                <?php
                                $sql_autores = "SELECT * FROM Autor ORDER BY Nombre_Autor";
                                $result_autores = $conn->query($sql_autores);
                                while($autor = $result_autores->fetch_assoc()) {
                                    echo "<option value='" . $autor["ID_Autor"] . "'>" . htmlspecialchars($autor["Nombre_Autor"]) . "</option>";
                                }
                                ?>
                            </select>
                            <select name="libro_isbn" class="minecraft-input" required>
                                <option value="">SELECCIONAR LIBRO</option>
                                <?php
                                $sql_libros = "SELECT * FROM Libro ORDER BY Titulo";
                                $result_libros = $conn->query($sql_libros);
                                while($libro = $result_libros->fetch_assoc()) {
                                    echo "<option value='" . $libro["ISBN"] . "'>" . htmlspecialchars($libro["Titulo"]) . " (" . $libro["ISBN"] . ")</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <button type="submit" class="minecraft-button relation-btn">ASIGNAR AUTOR</button>
                    </form>
                </div>
            </div>
        </main>

        <footer class="minecraft-footer">
            <div class="footer-block dirt"></div>
            <div class="footer-block stone"></div>
            <p class="footer-text">Catálogo de Autores Literarios</p>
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
            background-color: #2F4F4F;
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
        
        .minecraft-relation {
            background-color: #2A2A2A;
            border: 4px solid #000;
            padding: 20px;
            margin-top: 20px;
        }
        
        .minecraft-form h3, .minecraft-relation h3 {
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
        
        .relation-btn {
            background-color: #8B4513;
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
        
        .relation-btn:hover {
            background-color: #A0522D;
        }
    </style>
</body>
</html>
<?php $conn->close(); ?>