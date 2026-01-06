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
$sortare = $_GET['sortare'] ?? 'recent';
$pagina = (int)($_GET['pagina'] ?? 1);
$per_pagina = 9;

// Construire interogare SQL
$sql = "SELECT r.*, u.nume as autor FROM lista_retete r 
        JOIN utilizatori u ON r.id_utilizator = u.id 
        WHERE 1=1";
$parametri = [];

// Filtrare după căutare
if (!empty($cautare)) {
    $sql .= " AND (r.titlu LIKE ? OR r.descriere LIKE ?)";
    $parametri[] = "%$cautare%";
    $parametri[] = "%$cautare%";
}

// Filtrare după dificultate
if (!empty($dificultate)) {
    $sql .= " AND r.dificultate = ?";
    $parametri[] = $dificultate;
}

// Sortare
switch ($sortare) {
    case 'timp':
        $sql .= " ORDER BY r.timp_preparare ASC";
        break;
    case 'evaluare':
        $sql .= " ORDER BY r.evaluare DESC";
        break;
    default:
        $sql .= " ORDER BY r.data_creare DESC";
}

try {
    // Contare total rețete
    $sql_count = "SELECT COUNT(*) as total FROM lista_retete r 
                  JOIN utilizatori u ON r.id_utilizator = u.id 
                  WHERE 1=1";
    
    if (!empty($cautare)) {
        $sql_count .= " AND (r.titlu LIKE ? OR r.descriere LIKE ?)";
    }
    if (!empty($dificultate)) {
        $sql_count .= " AND r.dificultate = ?";
    }
    
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute($parametri);
    $total_retete = $stmt_count->fetch()['total'];
    $total_pagini = ceil($total_retete / $per_pagina);

    // Paginare
    $offset = ($pagina - 1) * $per_pagina;
    $sql .= " LIMIT $per_pagina OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametri);
    $retete = $stmt->fetchAll();
    
} catch (\PDOException $e) {
    $retete = [];
    $total_retete = 0;
    $total_pagini = 1;
}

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
    <title>Lista Rețete - RecipeHub</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #1a472a;
            --primary-light: #2d5a3d;
            --accent: #e8743b;
            --accent-light: #f5a96d;
            --light-bg: #faf8f3;
            --white: #ffffff;
            --dark-text: #1a1a1a;
            --light-text: #6b7280;
            --border-color: #e5ddd0;
        }

        @keyframes gradientShift {
            0% {
                background: linear-gradient(135deg, #fef5e7 0%, #f9e4c8 50%, #f5dbb8 100%);
                background-position: 0% 0%;
            }
            50% {
                background: linear-gradient(225deg, #fef5e7 0%, #f9e4c8 50%, #f5dbb8 100%);
                background-position: 100% 100%;
            }
            100% {
                background: linear-gradient(135deg, #fef5e7 0%, #f9e4c8 50%, #f5dbb8 100%);
                background-position: 0% 0%;
            }
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #fef5e7 0%, #f9e4c8 50%, #f5dbb8 100%);
            background-size: 200% 200%;
            background-attachment: fixed;
            animation: gradientShift 15s ease-in-out infinite;
            color: var(--dark-text);
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(232, 116, 59, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(26, 71, 42, 0.05) 0%, transparent 50%);
            animation: floatingLights 12s ease-in-out infinite;
            pointer-events: none;
            z-index: 0;
        }

        @keyframes floatingLights {
            0%, 100% {
                background-image: 
                    radial-gradient(circle at 20% 30%, rgba(232, 116, 59, 0.08) 0%, transparent 50%),
                    radial-gradient(circle at 80% 70%, rgba(26, 71, 42, 0.05) 0%, transparent 50%);
            }
            50% {
                background-image: 
                    radial-gradient(circle at 25% 35%, rgba(232, 116, 59, 0.12) 0%, transparent 50%),
                    radial-gradient(circle at 75% 65%, rgba(26, 71, 42, 0.08) 0%, transparent 50%);
            }
        }

        html {
            scroll-behavior: smooth;
        }

        /* Header */
        header {
            background: var(--white);
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(26, 71, 42, 0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .nav-links a {
            color: var(--dark-text);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .nav-links a:hover {
            color: var(--accent);
        }

        .logout-btn {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
        }

        /* Hero */
        .hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            padding: 60px 20px;
            text-align: center;
            color: var(--white);
            margin-bottom: 40px;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 48px;
            margin-bottom: 10px;
            font-weight: 800;
        }

        .hero p {
            font-size: 18px;
            font-weight: 300;
            opacity: 0.9;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px 40px;
        }

        /* Filtri și căutare */
        .filters {
            background: var(--white);
            padding: 30px;
            border-radius: 16px;
            margin-bottom: 40px;
            box-shadow: 0 4px 15px rgba(26, 71, 42, 0.08);
            border: 1px solid var(--border-color);
        }

        .filter-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .filter-group:last-child {
            margin-bottom: 0;
        }

        .filter-item label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-text);
        }

        input[type="text"],
        select {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        input[type="text"]:focus,
        select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(232, 116, 59, 0.1);
        }

        .button-group {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s ease;
            flex: 1;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
        }

        .btn-secondary {
            background: var(--light-bg);
            color: var(--primary);
            border: 2px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--border-color);
        }

        /* Recipe Grid */
        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .recipe-card {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(26, 71, 42, 0.08);
            border: 1px solid var(--border-color);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
        }

        .recipe-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 50px rgba(26, 71, 42, 0.15);
        }

        .recipe-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            padding: 20px;
            color: var(--white);
            position: relative;
        }

        .recipe-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .recipe-author {
            font-size: 12px;
            opacity: 0.9;
        }

        .difficulty-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 6px 12px;
            background: var(--accent);
            color: var(--white);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .recipe-body {
            padding: 20px;
        }

        .recipe-body p {
            color: var(--light-text);
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .recipe-meta {
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            border-top: 1px solid var(--border-color);
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 15px;
        }

        .meta-item {
            text-align: center;
            flex: 1;
        }

        .meta-icon {
            color: var(--accent);
            margin-bottom: 5px;
        }

        .meta-value {
            font-weight: 700;
            font-size: 14px;
            color: var(--dark-text);
        }

        .meta-label {
            font-size: 12px;
            color: var(--light-text);
        }

        .recipe-action {
            display: flex;
            gap: 10px;
        }

        .recipe-action a,
        .recipe-action button {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 13px;
        }

        .recipe-action .btn-view {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
        }

        .recipe-action .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26, 71, 42, 0.2);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: var(--white);
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }

        .empty-state i {
            font-size: 48px;
            color: var(--accent);
            margin-bottom: 20px;
        }

        .empty-state h2 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            margin-bottom: 10px;
            color: var(--dark-text);
        }

        .empty-state p {
            color: var(--light-text);
            margin-bottom: 20px;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span {
            padding: 10px 15px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            color: var(--primary);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .pagination a:hover {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            border-color: var(--primary);
        }

        .pagination .active {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            border-color: var(--primary);
        }

        /* Footer */
        footer {
            background: var(--primary);
            color: var(--white);
            text-align: center;
            padding: 30px 20px;
            margin-top: 60px;
        }

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 32px;
            }

            .recipes-grid {
                grid-template-columns: 1fr;
            }

            .filter-group {
                grid-template-columns: 1fr;
            }

            .nav-links {
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-content">
            <a href="index.php" class="logo"><i class="fas fa-utensils"></i> RecipeHub</a>
            <nav class="nav-links">
                <a href="index.php">Acasă</a>
                <a href="lista_retete.php">Rețete</a>
                <a href="favorite.php"><i class="fas fa-heart"></i> Favorite</a>
                <a href="adauga_reteta.php">Adauga Rețeta</a>
                <a href="profil.php">Profilul Meu</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Delogare</a>
            </nav>
        </div>
    </header>

    <!-- Hero -->
    <div class="hero">
        <h1><i class="fas fa-book"></i> Colecția Mea de Rețete</h1>
        <p>Descoperiți rețetele preferate și creați-vă propria colecție culinară</p>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Filtri -->
        <div class="filters">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <div class="filter-item">
                        <label><i class="fas fa-search"></i> Căutare:</label>
                        <input type="text" name="cautare" placeholder="Cauta rețete..." value="<?php echo htmlspecialchars($cautare); ?>">
                    </div>
                    <div class="filter-item">
                        <label><i class="fas fa-tachometer-alt"></i> Dificultate:</label>
                        <select name="dificultate">
                            <option value="">Toate dificultățile</option>
                            <option value="usoara" <?php echo $dificultate === 'usoara' ? 'selected' : ''; ?>>Ușoară</option>
                            <option value="medie" <?php echo $dificultate === 'medie' ? 'selected' : ''; ?>>Medie</option>
                            <option value="grea" <?php echo $dificultate === 'grea' ? 'selected' : ''; ?>>Grea</option>
                        </select>
                    </div>
                    <div class="filter-item">
                        <label><i class="fas fa-sort"></i> Sortare:</label>
                        <select name="sortare">
                            <option value="recent" <?php echo $sortare === 'recent' ? 'selected' : ''; ?>>Cele mai recente</option>
                            <option value="timp" <?php echo $sortare === 'timp' ? 'selected' : ''; ?>>După timp de preparare</option>
                        </select>
                    </div>
                </div>
                <div class="button-group">
                    <button type="submit" class="btn"><i class="fas fa-filter"></i> Filtrează</button>
                    <a href="lista_retete.php" class="btn btn-secondary"><i class="fas fa-redo"></i> Resetează</a>
                </div>
            </form>
        </div>

        <!-- Grid rețete -->
        <?php if (!empty($retete)): ?>
            <div class="recipes-grid">
                <?php foreach ($retete as $reteta): ?>
                    <div class="recipe-card">
                        <div class="recipe-header">
                            <h3><?php echo htmlspecialchars($reteta['titlu']); ?></h3>
                            <div class="recipe-author"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($reteta['autor']); ?></div>
                            <div class="difficulty-badge" style="background-color: <?php echo getDificultateColor($reteta['dificultate']); ?>">
                                <?php echo ucfirst($reteta['dificultate']); ?>
                            </div>
                        </div>
                        <div class="recipe-body">
                            <p><?php echo htmlspecialchars(substr($reteta['descriere'], 0, 100)); ?>...</p>
                            <div class="recipe-meta">
                                <div class="meta-item">
                                    <div class="meta-icon"><i class="fas fa-clock"></i></div>
                                    <div class="meta-value"><?php echo htmlspecialchars($reteta['timp_preparare']); ?> min</div>
                                    <div class="meta-label">Timp</div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-icon"><i class="fas fa-users"></i></div>
                                    <div class="meta-value"><?php echo htmlspecialchars($reteta['portii']); ?></div>
                                    <div class="meta-label">Porții</div>
                                </div>
                            </div>
                            <div class="recipe-action">
                                <a href="vizualizare_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn-view"><i class="fas fa-eye"></i> Vezi detalii</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pagini > 1): ?>
                <div class="pagination">
                    <?php if ($pagina > 1): ?>
                        <a href="?pagina=1&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>&sortare=<?php echo urlencode($sortare); ?>"><i class="fas fa-chevron-left"></i> Primul</a>
                        <a href="?pagina=<?php echo $pagina - 1; ?>&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>&sortare=<?php echo urlencode($sortare); ?>"><i class="fas fa-chevron-left"></i> Anterior</a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $pagina - 2);
                    $end = min($total_pagini, $pagina + 2);
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <?php if ($i === $pagina): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?pagina=<?php echo $i; ?>&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>&sortare=<?php echo urlencode($sortare); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($pagina < $total_pagini): ?>
                        <a href="?pagina=<?php echo $pagina + 1; ?>&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>&sortare=<?php echo urlencode($sortare); ?>">Următorul <i class="fas fa-chevron-right"></i></a>
                        <a href="?pagina=<?php echo $total_pagini; ?>&cautare=<?php echo urlencode($cautare); ?>&dificultate=<?php echo urlencode($dificultate); ?>&sortare=<?php echo urlencode($sortare); ?>">Ultimul <i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h2>Nu au fost găsite rețete</h2>
                <p>Încearcă cu alți termeni de căutare sau filtri diferite.</p>
                <a href="lista_retete.php" class="btn"><i class="fas fa-redo"></i> Resetează</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 RecipeHub - Partajează-ți rețetele preferate</p>
    </footer>
</body>
</html>
