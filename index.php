<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Biblioteca</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
</head>
<body>
    <div class="minecraft-container">
        <header class="minecraft-header">
            <div class="header-block grass"></div>
            <div class="header-block wood"></div>
            <h1 class="minecraft-title">BIBLIOTECA</h1>
            <div class="header-block wood"></div>
            <div class="header-block grass"></div>
        </header>

        <main class="minecraft-main">
            <div class="inventory-grid">
                <div class="inventory-row">
                    <a href="libros.php" class="minecraft-block book-block">
                        <div class="block-icon">📖</div>
                        <div class="block-label">LIBROS</div>
                    </a>
                    
                    <a href="ejemplares.php" class="minecraft-block paper-block">
                        <div class="block-icon">📄</div>
                        <div class="block-label">EJEMPLARES</div>
                    </a>
                    
                    <a href="socios.php" class="minecraft-block player-block">
                        <div class="block-icon">👤</div>
                        <div class="block-label">SOCIO</div>
                    </a>
                    
                    <a href="prestamos.php" class="minecraft-block chest-block">
                        <div class="block-icon">📦</div>
                        <div class="block-label">PRÉSTAMOS</div>
                    </a>
                </div>
                
                <div class="inventory-row">
                    <a href="autores.php" class="minecraft-block writing-block">
                        <div class="block-icon">✍️</div>
                        <div class="block-label">AUTORES</div>
                    </a>
                    
                    <a href="editoriales.php" class="minecraft-block crafting-block">
                        <div class="block-icon">🏢</div>
                        <div class="block-label">EDITORIALES</div>
                    </a>
                    
                    <a href="multas.php" class="minecraft-block gold-block">
                        <div class="block-icon">💰</div>
                        <div class="block-label">MULTAS</div>
                    </a>
                    
                    <div class="minecraft-block stone-block">
                        <div class="block-icon">⚙️</div>
                        <div class="block-label">SISTEMA</div>
                    </div>
                </div>
            </div>
            
            <div class="minecraft-status">
                <div class="status-bar">
                    <div class="status-item">
                        <span class="status-label">CONECTADO:</span>
                        <span class="status-value">BIBLIOTECA_DB</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">USUARIO:</span>
                        <span class="status-value">ADMIN</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">VERSIÓN:</span>
                        <span class="status-value">1.0.0</span>
                    </div>
                </div>
            </div>
        </main>

        <footer class="minecraft-footer">
            <div class="footer-block dirt"></div>
            <div class="footer-block stone"></div>
            <p class="footer-text">© 2025 Sistema Biblioteca</p>
            <div class="footer-block stone"></div>
            <div class="footer-block dirt"></div>
        </footer>
    </div>
</body>
</html>