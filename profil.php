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
    // Preluare date utilizator
    $sql_user = "SELECT * FROM utilizatori WHERE id = ?";
    $stmt_user = $pdo->prepare($sql_user);
    $stmt_user->execute([$id_utilizator]);
    $utilizator = $stmt_user->fetch();
    
    if (!$utilizator) {
        header('Location: login.php');
        exit;
    }
    
    // Contare rețete ale utilizatorului
    $sql_count = "SELECT COUNT(*) as total FROM lista_retete WHERE id_utilizator = ?";
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute([$id_utilizator]);
    $total_retete = $stmt_count->fetch()['total'];
    $total_pagini = ceil($total_retete / $per_pagina);
    
    // Preluare rețete ale utilizatorului cu paginare
    $offset = ($pagina - 1) * $per_pagina;
    $sql_retete = "SELECT * FROM lista_retete WHERE id_utilizator = ? ORDER BY data_creare DESC LIMIT ? OFFSET ?";
    $stmt_retete = $pdo->prepare($sql_retete);
    $stmt_retete->execute([$id_utilizator, $per_pagina, $offset]);
    $retete = $stmt_retete->fetchAll();
    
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

// Funcție pentru formatare status
function getStatusBadge($status) {
    if ($status === 'publicata') {
        return '<span style="background-color: #28a745; color: white; padding: 4px 8px; border-radius: 15px; font-size: 12px;">Publicata</span>';
    } else {
        return '<span style="background-color: #ffc107; color: #333; padding: 4px 8px; border-radius: 15px; font-size: 12px;">Nepublicata</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profilul Meu - Rețetele Mele</title>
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
        
        .profil-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            margin-bottom: 30px;
        }
        
        .profil-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 30px;
        }
        
        .avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
            font-weight: bold;
        }
        
        .profil-info h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 8px;
        }
        
        .profil-info p {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
            text-transform: uppercase;
        }
        
        .retete-section h3 {
            color: #333;
            font-size: 22px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        
        .grid-retete {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card-reteta {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            flex-direction: column;
        }
        
        .card-reteta:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            color: white;
        }
        
        .card-header h4 {
            font-size: 16px;
            margin-bottom: 10px;
            text-overflow: ellipsis;
            overflow: hidden;
            white-space: nowrap;
        }
        
        .card-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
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
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 13px;
        }
        
        .info-label {
            color: #999;
            font-weight: 600;
        }
        
        .info-value {
            color: #333;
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
        
        .btn-edit {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        }
        
        .btn-delete {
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
        
        .mesaj-gol h3 {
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
        
        @media (max-width: 768px) {
            .profil-header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .stats {
                grid-template-columns: 1fr;
            }
            
            .grid-retete {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Profilul Meu</h1>
        <div>
            <a href="favorite.php" style="margin-right: 20px;">Rețete Favorite</a>
            <a href="lista_retete.php" style="margin-right: 20px;">Înapoi la Rețete</a>
            <a href="login.php?logout=1" style="color: #dc3545;">Deconectare</a>
        </div>
    </div>
    
    <div class="container">
        <div class="profil-card">
            <div class="profil-header">
                <div class="avatar">
                    <?php echo strtoupper(substr($utilizator['nume'], 0, 1)); ?>
                </div>
                <div class="profil-info">
                    <h2><?php echo htmlspecialchars($utilizator['nume']); ?></h2>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($utilizator['email']); ?></p>
                    <p><strong>Membru din:</strong> <?php echo date('d.m.Y', strtotime($utilizator['data_creare'])); ?></p>
                    
                    <div class="stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $total_retete; ?></div>
                            <div class="stat-label">Rețete</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo count(array_filter($retete, function($r) { return $r['status'] === 'publicata'; })); ?></div>
                            <div class="stat-label">Publicate</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo count(array_filter($retete, function($r) { return $r['status'] === 'nepublicata'; })); ?></div>
                            <div class="stat-label">Nepublicate</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="profil-card">
            <div class="retete-section">
                <h3>Rețetele Mele</h3>
                
                <?php if (count($retete) > 0): ?>
                    <div class="grid-retete">
                        <?php foreach ($retete as $reteta): ?>
                            <div class="card-reteta">
                                <div class="card-header">
                                    <h4><?php echo htmlspecialchars($reteta['titlu']); ?></h4>
                                    <div class="card-info">
                                        <span style="font-size: 11px; opacity: 0.8;">
                                            <?php echo date('d.m.Y', strtotime($reteta['data_creare'])); ?>
                                        </span>
                                        <?php echo getStatusBadge($reteta['status']); ?>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <p><?php echo htmlspecialchars(substr($reteta['descriere'], 0, 80)) . '...'; ?></p>
                                    
                                    <div class="info-row">
                                        <span class="info-label">Timp:</span>
                                        <span class="info-value"><?php echo $reteta['timp_preparare']; ?> min</span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label">Porții:</span>
                                        <span class="info-value"><?php echo $reteta['portii']; ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="info-label">Dificultate:</span>
                                        <span class="info-value" style="color: <?php echo getDificultateColor($reteta['dificultate']); ?>; font-weight: bold;">
                                            <?php echo ucfirst($reteta['dificultate']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="card-footer">
                                    <a href="vizualizare_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn">Vizualizează</a>
                                    <a href="editeaza_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn btn-edit">Editează</a>
                                    <a href="sterge_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn btn-delete" onclick="return confirm('Sigur ștergi rețeta?');">Șterge</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if ($total_pagini > 1): ?>
                        <div class="paginare">
                            <?php if ($pagina > 1): ?>
                                <a href="profil.php?pagina=1">Primul</a>
                                <a href="profil.php?pagina=<?php echo $pagina - 1; ?>">Anterior</a>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pagini; $i++): ?>
                                <?php if ($i === (int)$pagina): ?>
                                    <span class="activa"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="profil.php?pagina=<?php echo $i; ?>"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($pagina < $total_pagini): ?>
                                <a href="profil.php?pagina=<?php echo $pagina + 1; ?>">Următor</a>
                                <a href="profil.php?pagina=<?php echo $total_pagini; ?>">Ultimul</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="mesaj-gol">
                        <h3>Nu ai adăugat rețete încă</h3>
                        <p>Încearcă să adaugi prima ta rețetă și apare aici!</p>
                        <a href="adauga_reteta.php">Adaugă Rețetă</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
