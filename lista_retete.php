<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

// Verificare dacă utilizatorul este logat
$utilizator_logat = $_SESSION['logat'] ?? false;

// Redirecționare la login dacă nu este logat
if (!$utilizator_logat) {
    header('Location: login.php');
    exit;
}

// Procesare căutare și filtrare
$cautare = $_GET['cautare'] ?? '';
$dificultate = $_GET['dificultate'] ?? '';
$ingrediente = $_GET['ingrediente'] ?? '';
$sortare = $_GET['sortare'] ?? 'recent';
$pagina = $_GET['pagina'] ?? 1;
$per_pagina = 9;

// Construire interogare SQL
$sql = "SELECT r.*, u.nume as autor FROM lista_retete r JOIN utilizatori u ON r.id_utilizator = u.id WHERE r.status = 'publicata'";
$parametri = [];

// Filtrare după căutare
if (!empty($cautare)) {
    $sql .= " AND (r.titlu LIKE ? OR r.descriere LIKE ? OR r.ingrediente LIKE ?)";
    $parametri[] = "%$cautare%";
    $parametri[] = "%$cautare%";
    $parametri[] = "%$cautare%";
}

// Filtrare după dificultate
if (!empty($dificultate)) {
    $sql .= " AND r.dificultate = ?";
    $parametri[] = $dificultate;
}

// Filtrare după ingrediente
if (!empty($ingrediente)) {
    $sql .= " AND r.ingrediente LIKE ?";
    $parametri[] = "%$ingrediente%";
}

// Sortare
switch ($sortare) {
    case 'timp':
        $sql .= " ORDER BY r.timp_preparare ASC";
        break;
    case 'dificultate':
        $sql .= " ORDER BY FIELD(r.dificultate, 'usoara', 'medie', 'grea')";
        break;
    case 'recent':
    default:
        $sql .= " ORDER BY r.data_creare DESC";
        break;
}

try {
    // Contare total rețete
    $sql_count = str_replace("SELECT r.*, u.nume as autor", "SELECT COUNT(*) as total", $sql);
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute($parametri);
    $total_retete = $stmt_count->fetch()['total'];
    $total_pagini = ceil($total_retete / $per_pagina);
    
    // Paginare
    $offset = ($pagina - 1) * $per_pagina;
    $sql .= " LIMIT ? OFFSET ?";
    $parametri[] = $per_pagina;
    $parametri[] = $offset;
    
    // Executa interogare
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametri);
    $retete = $stmt->fetchAll();
    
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
    <title>Rețete - Lista Rețete Delicioase</title>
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
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .header h1 {
            color: #333;
            font-size: 28px;
        }
        
        .header-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
            display: inline-block;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-logout {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        
        .container-retete {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .filtru-cautare {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .filtru-cautare form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .form-group-filtru {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group-filtru label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }
        
        .form-group-filtru input,
        .form-group-filtru select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn-cautare {
            padding: 10px 25px;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.2s;
        }
        
        .btn-cautare:hover {
            transform: translateY(-2px);
        }
        
        .grid-retete {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 15px;
        }
        
        .info-reteta {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .info-label {
            font-size: 11px;
            color: #999;
            text-transform: uppercase;
        }
        
        .info-value {
            font-size: 14px;
            font-weight: 600;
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
        
        .btn-citire {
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
            transition: transform 0.2s;
        }
        
        .btn-citire:hover {
            transform: translateY(-2px);
        }
        
        .paginare {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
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
            margin-bottom: 10px;
            color: #333;
        }
        
        .user-info {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container-retete">
        <div class="header">
            <h1>Rețete Delicioase</h1>
            <div class="header-buttons">
                <?php if ($utilizator_logat): ?>
                    <div class="user-info">
                        Bun venit, <?php echo htmlspecialchars($_SESSION['nume_utilizator']); ?>!
                    </div>
                    <a href="adauga_reteta.php" class="btn">Adaugă Rețetă</a>
                    <a href="profil.php" class="btn">Profilul Meu</a>
                    <a href="login.php?logout=1" class="btn btn-logout">Deconectare</a>
                <?php else: ?>
                    <a href="login.php" class="btn">Conectare</a>
                    <a href="inregistrare.php" class="btn">Înregistrare</a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="filtru-cautare">
            <form method="GET" action="lista_retete.php">
                <div class="form-group-filtru">
                    <label for="cautare">Caută rețetă:</label>
                    <input 
                        type="text" 
                        id="cautare" 
                        name="cautare" 
                        placeholder="Titlu, descriere sau ingrediente..."
                        value="<?php echo htmlspecialchars($cautare); ?>"
                    >
                </div>
                
                <div class="form-group-filtru">
                    <label for="dificultate">Dificultate:</label>
                    <select id="dificultate" name="dificultate">
                        <option value="">Toate</option>
                        <option value="usoara" <?php echo $dificultate === 'usoara' ? 'selected' : ''; ?>>Ușoară</option>
                        <option value="medie" <?php echo $dificultate === 'medie' ? 'selected' : ''; ?>>Medie</option>
                        <option value="grea" <?php echo $dificultate === 'grea' ? 'selected' : ''; ?>>Grea</option>
                    </select>
                </div>
                
                <div class="form-group-filtru">
                    <label for="ingrediente">Ingrediente:</label>
                    <input 
                        type="text" 
                        id="ingrediente" 
                        name="ingrediente" 
                        placeholder="Ex: ciocolată, alune..."
                        value="<?php echo htmlspecialchars($ingrediente); ?>"
                    >
                </div>
                
                <div class="form-group-filtru">
                    <label for="sortare">Sortare:</label>
                    <select id="sortare" name="sortare">
                        <option value="recent" <?php echo $sortare === 'recent' ? 'selected' : ''; ?>>Cele mai recente</option>
                        <option value="timp" <?php echo $sortare === 'timp' ? 'selected' : ''; ?>>Timp scurt</option>
                        <option value="dificultate" <?php echo $sortare === 'dificultate' ? 'selected' : ''; ?>>Dificultate (Ușor -> Greu)</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-cautare">Caută</button>
            </form>
        </div>
        
        <?php if (count($retete) > 0): ?>
            <div class="grid-retete">
                <?php foreach ($retete as $reteta): ?>
                    <div class="card-reteta">
                        <div class="card-header">
                            <h3><?php echo htmlspecialchars($reteta['titlu']); ?></h3>
                            <p><?php echo htmlspecialchars($reteta['autor']); ?></p>
                        </div>
                        
                        <div class="card-body">
                            <p><?php echo htmlspecialchars(substr($reteta['descriere'], 0, 100)) . '...'; ?></p>
                            
                            <div class="info-reteta">
                                <div class="info-item">
                                    <span class="info-label">Timp</span>
                                    <span class="info-value"><?php echo $reteta['timp_preparare']; ?> min</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Porții</span>
                                    <span class="info-value"><?php echo $reteta['portii']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Dificultate</span>
                                    <span class="badge-dificultate" style="background-color: <?php echo getDificultateColor($reteta['dificultate']); ?>">
                                        <?php echo ucfirst($reteta['dificultate']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-footer">
                            <a href="vizualizare_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn-citire">Citește Rețeta</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_pagini > 1): ?>
                <div class="paginare">
                    <?php if ($pagina > 1): ?>
                        <a href="lista_retete.php?pagina=1&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>">Primul</a>
                        <a href="lista_retete.php?pagina=<?php echo $pagina - 1; ?>&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>">Anterior</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pagini; $i++): ?>
                        <?php if ($i === (int)$pagina): ?>
                            <span class="activa"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="lista_retete.php?pagina=<?php echo $i; ?>&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $total_pagini): ?>
                        <a href="lista_retete.php?pagina=<?php echo $pagina + 1; ?>&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>">Următor</a>
                        <a href="lista_retete.php?pagina=<?php echo $total_pagini; ?>&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>">Ultimul</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="mesaj-gol">
                <h2>Nu au fost găsite rețete</h2>
                <p>Încearcă o altă căutare sau adaugă o rețetă nouă!</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
