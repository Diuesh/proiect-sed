<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

// Verificare dacă utilizatorul este logat
if (!($_SESSION['logat'] ?? false)) {
    header('Location: login.php');
    exit;
}

$id_utilizator = $_SESSION['id_utilizator'];
$pagina = $_GET['pagina'] ?? 1;
$per_pagina = 6;

try {
    // Contare rețete favorite
    $sql_count = "SELECT COUNT(*) as total FROM favorite WHERE id_utilizator = ?";
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute([$id_utilizator]);
    $total_favorite = $stmt_count->fetch()['total'];
    $total_pagini = ceil($total_favorite / $per_pagina);
    
    // Preluare rețete favorite cu paginare
    $offset = ($pagina - 1) * $per_pagina;
    $sql = "SELECT r.*, u.nume as autor FROM lista_retete r 
            JOIN favorite f ON r.id = f.id_reteta 
            JOIN utilizatori u ON r.id_utilizator = u.id 
            WHERE f.id_utilizator = ? 
            ORDER BY f.data_adaugarii DESC 
            LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_utilizator, $per_pagina, $offset]);
    $favorite = $stmt->fetchAll();
    
} catch (\PDOException $e) {
    die('Eroare bază de date: ' . $e->getMessage());
}

// Funcție pentru formatare dificultate
function getDificultateColor($dificultate) {
    $culori = [
        'usoara' => '#28a745',
        'medie' => '#ffc107',
        'grea' => '#dc3545'
    ];
    return $culori[$dificultate] ?? '#6c757d';
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rețete Favorite</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #333;
            font-size: 24px;
        }
        
        .header a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .grid-favorite {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card-favorite {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            flex-direction: column;
        }
        
        .card-favorite:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            color: white;
        }
        
        .card-header h3 {
            font-size: 18px;
            margin-bottom: 8px;
            text-overflow: ellipsis;
            overflow: hidden;
            white-space: nowrap;
        }
        
        .card-header p {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .card-body {
            padding: 15px;
            flex-grow: 1;
        }
        
        .card-body p {
            color: #666;
            font-size: 13px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 15px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 13px;
        }
        
        .info-label {
            color: #999;
            font-weight: 600;
        }
        
        .info-value {
            color: #333;
        }
        
        .badge-dificultate {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            color: white;
            font-size: 12px;
            font-weight: 600;
        }
        
        .card-footer {
            padding: 15px;
            border-top: 1px solid #eee;
            display: flex;
            gap: 10px;
        }
        
        .btn {
            flex: 1;
            padding: 8px 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 12px;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-sterge {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        
        .paginare {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .paginare a,
        .paginare span {
            padding: 8px 12px;
            background: white;
            color: #667eea;
            border: 1px solid #667eea;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .paginare a:hover {
            background: #667eea;
            color: white;
        }
        
        .paginare .activa {
            background: #667eea;
            color: white;
        }
        
        .mesaj-gol {
            background: white;
            padding: 40px;
            text-align: center;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            color: #666;
        }
        
        .mesaj-gol h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .mesaj-gol a {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rețete Favorite</h1>
        <div>
            <a href="lista_retete.php" style="margin-right: 20px;">Înapoi la Rețete</a>
            <a href="profil.php">Profilul Meu</a>
        </div>
    </div>
    
    <div class="container">
        <?php if (count($favorite) > 0): ?>
            <div class="grid-favorite">
                <?php foreach ($favorite as $reteta): ?>
                    <div class="card-favorite">
                        <div class="card-header">
                            <h3><?php echo htmlspecialchars($reteta['titlu']); ?></h3>
                            <p><?php echo htmlspecialchars($reteta['autor']); ?></p>
                        </div>
                        
                        <div class="card-body">
                            <p><?php echo htmlspecialchars(substr($reteta['descriere'], 0, 80)) . '...'; ?></p>
                            
                            <div class="info-item">
                                <span class="info-label">Timp:</span>
                                <span class="info-value"><?php echo $reteta['timp_preparare']; ?> min</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Porții:</span>
                                <span class="info-value"><?php echo $reteta['portii']; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Dificultate:</span>
                                <span class="badge-dificultate" style="background-color: <?php echo getDificultateColor($reteta['dificultate']); ?>">
                                    <?php echo ucfirst($reteta['dificultate']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="card-footer">
                            <a href="vizualizare_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn">Vizualizează</a>
                            <button class="btn btn-sterge" onclick="stergeFavorit(<?php echo $reteta['id']; ?>)">Sterge</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_pagini > 1): ?>
                <div class="paginare">
                    <?php if ($pagina > 1): ?>
                        <a href="favorite.php?pagina=1">Primul</a>
                        <a href="favorite.php?pagina=<?php echo $pagina - 1; ?>">Anterior</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pagini; $i++): ?>
                        <?php if ($i === (int)$pagina): ?>
                            <span class="activa"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="favorite.php?pagina=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $total_pagini): ?>
                        <a href="favorite.php?pagina=<?php echo $pagina + 1; ?>">Următor</a>
                        <a href="favorite.php?pagina=<?php echo $total_pagini; ?>">Ultimul</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="mesaj-gol">
                <h2>Nu ai rețete favorite încă</h2>
                <p>Adaugă rețete favorite din lista de rețete și ele vor apărea aici!</p>
                <a href="lista_retete.php">Explorez Rețete</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function stergeFavorit(idReteta) {
            if (confirm('Sigur ștergi din favorite?')) {
                const formData = new FormData();
                formData.append('id_reteta', idReteta);
                formData.append('actiune', 'sterge');
                
                fetch('manage_favorite.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }
    </script>
</body>
</html>
