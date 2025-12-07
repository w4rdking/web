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

// Procesar formulario de libro
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['isbn'])) {
        // Formulario de libro
        $isbn = $conn->real_escape_string($_POST['isbn']);
        $titulo = $conn->real_escape_string($_POST['titulo']);
        $anio = $conn->real_escape_string($_POST['anio']);
        $ubicacion = $conn->real_escape_string($_POST['ubicacion']);
        $editorial = $conn->real_escape_string($_POST['editorial']);
        
        // Validar que el año tenga 4 dígitos
        if (!preg_match('/^\d{4}$/', $anio)) {
            $error = "Error: El año debe tener exactamente 4 dígitos (ej: 2023)";
        } else {
            // Validar rango del año (1000-2100)
            if ($anio < 1000 || $anio > 2100) {
                $error = "Error: El año debe estar entre 1000 y 2100";
            } else {
                // Verificar si la editorial existe
                $sql_check = "SELECT ID_Editorial FROM Editorial WHERE ID_Editorial = '$editorial'";
                $result_check = $conn->query($sql_check);
                
                if ($result_check && $result_check->num_rows > 0) {
                    // La editorial existe, insertar el libro
                    $sql = "INSERT INTO Libro (ISBN, Titulo, Anio_Publicacion, Ubicacion_General, FK_ID_Editorial) 
                            VALUES ('$isbn', '$titulo', '$anio', '$ubicacion', '$editorial')";
                    
                    if ($conn->query($sql) === TRUE) {
                        $mensaje = "Libro agregado correctamente";
                    } else {
                        $error = "Error al agregar libro: " . $conn->error;
                    }
                } else {
                    $error = "Error: La editorial '$editorial' no existe. Primero debes registrar la editorial.";
                }
            }
        }
    }
    
    // Procesar formulario de nueva editorial (si se envió)
    if (isset($_POST['id_editorial'])) {
        $id_editorial = $conn->real_escape_string($_POST['id_editorial']);
        $nombre_editorial = $conn->real_escape_string($_POST['nombre_editorial']);
        
        $sql_editorial = "INSERT INTO Editorial (ID_Editorial, Nombre_Editorial) 
                         VALUES ('$id_editorial', '$nombre_editorial') 
                         ON DUPLICATE KEY UPDATE Nombre_Editorial = '$nombre_editorial'";
        
        if ($conn->query($sql_editorial) === TRUE) {
            $mensaje = "Editorial registrada/actualizada correctamente";
        } else {
            $error = "Error al registrar editorial: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Libros - Sistema Biblioteca</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
</head>
<body>
    <div class="minecraft-container">
        <header class="minecraft-header">
            <div class="header-block grass"></div>
            <div class="header-block wood"></div>
            <h1 class="minecraft-title">GESTION DE LIBROS</h1>
            <div class="header-block wood"></div>
            <div class="header-block grass"></div>
        </header>

        <main class="minecraft-main">
            <div class="minecraft-panel">
                <div class="panel-header">
                    <h2>LISTA DE LIBROS</h2>
                    <a href="index.php" class="minecraft-button back-button">← VOLVER</a>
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
                                <th>ISBN</th>
                                <th>TÍTULO</th>
                                <th>AÑO</th>
                                <th>UBICACIÓN</th>
                                <th>EDITORIAL</th>
                                <th>ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT l.*, e.Nombre_Editorial FROM Libro l 
                                    LEFT JOIN Editorial e ON l.FK_ID_Editorial = e.ID_Editorial
                                    ORDER BY l.Titulo";
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row["ISBN"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Titulo"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Anio_Publicacion"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Ubicacion_General"]) . "</td>";
                                    echo "<td>" . htmlspecialchars($row["Nombre_Editorial"] ?? 'Sin editorial') . "</td>";
                                    echo "<td>
                                            <a href='libros.php?eliminar=" . $row["ISBN"] . "' 
                                               class='minecraft-btn small-btn delete-btn'
                                               onclick='return confirm(\"¿Estás seguro de eliminar este libro?\")'>DEL</a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='6'>No hay libros registrados</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="minecraft-forms-container">
                    <!-- Formulario para agregar nueva editorial -->
                    <div class="minecraft-form">
                        <h3>REGISTRAR NUEVA EDITORIAL</h3>
                        <form method="POST" action="">
                            <div class="form-row">
                                <input type="text" name="id_editorial" placeholder="ID Editorial (4 caracteres)" class="minecraft-input" maxlength="4" required>
                                <input type="text" name="nombre_editorial" placeholder="Nombre de la editorial" class="minecraft-input" required>
                            </div>
                            <button type="submit" class="minecraft-button editorial-btn">REGISTRAR EDITORIAL</button>
                        </form>
                    </div>
                    
                    <!-- Formulario para agregar nuevo libro -->
                    <div class="minecraft-form">
                        <h3>📚 AGREGAR NUEVO LIBRO</h3>
                        <form method="POST" action="" onsubmit="return validarAnio()">
                            <div class="form-row">
                                <input type="text" name="isbn" placeholder="ISBN (13 caracteres)" class="minecraft-input" maxlength="13" required>
                                <input type="text" name="titulo" placeholder="Título del libro" class="minecraft-input" required>
                            </div>
                            <div class="form-row">
                                <input type="text" name="anio" id="anio" placeholder="Año (4 dígitos)" class="minecraft-input" 
                                       maxlength="4" minlength="4" pattern="\d{4}" required
                                       oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,4)"
                                       title="Debe tener exactamente 4 dígitos (ej: 2023)">
                                <input type="text" name="ubicacion" placeholder="Ubicación (Ej: Estante A-5)" class="minecraft-input" required>
                                <select name="editorial" class="minecraft-input" required>
                                    <option value="">Seleccionar editorial</option>
                                    <?php
                                    $sql_editoriales = "SELECT * FROM Editorial ORDER BY Nombre_Editorial";
                                    $result_editoriales = $conn->query($sql_editoriales);
                                    if ($result_editoriales && $result_editoriales->num_rows > 0) {
                                        while($editorial = $result_editoriales->fetch_assoc()) {
                                            echo "<option value='" . $editorial["ID_Editorial"] . "'>" . 
                                                 htmlspecialchars($editorial["ID_Editorial"] . " - " . $editorial["Nombre_Editorial"]) . 
                                                 "</option>";
                                        }
                                    } else {
                                        echo "<option value='' disabled>No hay editoriales registradas</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <button type="submit" class="minecraft-button submit-btn">AGREGAR LIBRO</button>
                        </form>
                    </div>
                </div>
                
                <div class="minecraft-stats">
                    <div class="stat-block">
                        <div class="stat-title">TOTAL LIBROS</div>
                        <div class="stat-value"><?php
                            $sql_total = "SELECT COUNT(*) as total FROM Libro";
                            $result_total = $conn->query($sql_total);
                            $row_total = $result_total->fetch_assoc();
                            echo $row_total['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">EDITORIALES</div>
                        <div class="stat-value"><?php
                            $sql_editoriales_total = "SELECT COUNT(*) as total FROM Editorial";
                            $result_editoriales_total = $conn->query($sql_editoriales_total);
                            $row_editoriales_total = $result_editoriales_total->fetch_assoc();
                            echo $row_editoriales_total['total'];
                        ?></div>
                    </div>
                    <div class="stat-block">
                        <div class="stat-title">EJEMPLARES</div>
                        <div class="stat-value"><?php
                            $sql_ejemplares = "SELECT COUNT(*) as total FROM Ejemplar";
                            $result_ejemplares = $conn->query($sql_ejemplares);
                            $row_ejemplares = $result_ejemplares->fetch_assoc();
                            echo $row_ejemplares['total'];
                        ?></div>
                    </div>
                </div>
            </div>
        </main>

        <footer class="minecraft-footer">
            <div class="footer-block dirt"></div>
            <div class="footer-block stone"></div>
            <p class="footer-text">Sistema de Gestión de Libros</p>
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
            background-color: #8B0000;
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
        
        .minecraft-forms-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 30px;
        }
        
        .minecraft-form {
            background-color: #2A2A2A;
            border: 4px solid #000;
            padding: 20px;
            flex: 1;
            min-width: 300px;
        }
        
        .minecraft-form h3 {
            color: #32CD32;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: center;
        }
        
        .form-row {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .minecraft-input {
            padding: 12px;
            background-color: #1A1A1A;
            border: 3px solid #555;
            color: #FFF;
            font-family: 'Press Start 2P', cursive;
            font-size: 11px;
            width: 100%;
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
            display: block;
            width: 100%;
            text-align: center;
        }
        
        .back-button {
            background-color: #696969;
            width: auto;
            display: inline-block;
        }
        
        .submit-btn {
            background-color: #4B0082;
        }
        
        .editorial-btn {
            background-color: #696969;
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
        
        .editorial-btn:hover {
            background-color: #808080;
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
        
        .stat_value {
            color: #32CD32;
            font-size: 24px;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .minecraft-forms-container {
                flex-direction: column;
            }
        }
    </style>
    
    <script>
        function validarAnio() {
            var anioInput = document.getElementById('anio');
            var anio = anioInput.value;
            
            // Validar que tenga exactamente 4 dígitos
            if (!/^\d{4}$/.test(anio)) {
                alert('El año debe tener exactamente 4 dígitos (ej: 2023)');
                anioInput.focus();
                return false;
            }
            
            // Convertir a número y validar rango
            var anioNum = parseInt(anio);
            if (anioNum < 1000 || anioNum > 2100) {
                alert('El año debe estar entre 1000 y 2100');
                anioInput.focus();
                return false;
            }
            
            // Validar año no futuro (opcional)
            var añoActual = new Date().getFullYear();
            if (anioNum > añoActual) {
                var confirmar = confirm('El año ingresado es mayor al año actual (' + añoActual + '). ¿Deseas continuar?');
                if (!confirmar) {
                    anioInput.focus();
                    return false;
                }
            }
            
            return true;
        }
        
        // Auto-formato para el campo de año
        document.getElementById('anio').addEventListener('input', function(e) {
            // Solo permitir números
            this.value = this.value.replace(/[^0-9]/g, '');
            
            // Limitar a 4 dígitos
            if (this.value.length > 4) {
                this.value = this.value.slice(0, 4);
            }
            
            // Validar en tiempo real
            if (this.value.length === 4) {
                var anio = parseInt(this.value);
                if (anio < 1000 || anio > 2100) {
                    this.style.borderColor = '#FF0000';
                } else {
                    this.style.borderColor = '#32CD32';
                }
            } else {
                this.style.borderColor = '#555';
            }
        });
        
        // También aplicar a otros formularios si existen
        document.addEventListener('DOMContentLoaded', function() {
            // Buscar todos los campos de año en la página
            var anioFields = document.querySelectorAll('input[name="anio"]');
            anioFields.forEach(function(field) {
                if (field.id !== 'anio') {
                    field.id = 'anio_' + Math.random().toString(36).substr(2, 9);
                }
                
                field.addEventListener('input', function(e) {
                    this.value = this.value.replace(/[^0-9]/g, '');
                    if (this.value.length > 4) {
                        this.value = this.value.slice(0, 4);
                    }
                });
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>