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
$pagina = (int)($_GET['pagina'] ?? 1);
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
    
    // Contare favorite
    $sql_fav = "SELECT COUNT(*) as total FROM favorite WHERE id_utilizator = ?";
    $stmt_fav = $pdo->prepare($sql_fav);
    $stmt_fav->execute([$id_utilizator]);
    $total_favorite = $stmt_fav->fetch()['total'];
    
} catch (\PDOException $e) {
    die('Eroare bază de date: ' . $e->getMessage());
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
    <title>Profilul Meu - RecipeHub</title>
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
            padding: 40px 20px;
            text-align: center;
            color: var(--white);
            margin-bottom: 40px;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 42px;
            margin-bottom: 10px;
            font-weight: 800;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px 40px;
        }

        /* Profile section */
        .profile-section {
            background: var(--white);
            border-radius: 16px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 4px 15px rgba(26, 71, 42, 0.08);
            border: 1px solid var(--border-color);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 2px solid var(--border-color);
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 48px;
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
        }

        .profile-info h2 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            margin-bottom: 8px;
            color: var(--dark-text);
        }

        .profile-info p {
            color: var(--light-text);
            font-size: 14px;
            margin-bottom: 5px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .stat-box {
            background: var(--light-bg);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            border: 2px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .stat-box:hover {
            border-color: var(--accent);
            transform: translateY(-3px);
        }

        .stat-number {
            font-size: 32px;
            font-weight: 800;
            color: var(--accent);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--light-text);
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Recipes grid */
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            margin-bottom: 30px;
            color: var(--dark-text);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            color: var(--accent);
        }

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
            font-size: 20px;
            margin-bottom: 8px;
            font-weight: 700;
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
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 15px;
        }

        .recipe-meta {
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            border-top: 1px solid var(--border-color);
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 15px;
            font-size: 13px;
        }

        .meta-item {
            text-align: center;
            flex: 1;
        }

        .meta-icon {
            color: var(--accent);
            margin-bottom: 4px;
        }

        .meta-value {
            font-weight: 700;
            color: var(--dark-text);
        }

        .meta-label {
            font-size: 11px;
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
            font-size: 12px;
        }

        .action-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
        }

        .action-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26, 71, 42, 0.2);
        }

        .action-secondary {
            background: var(--light-bg);
            color: var(--primary);
            border: 1px solid var(--border-color);
        }

        .action-secondary:hover {
            background: var(--border-color);
        }

        .action-danger {
            background: #ff6b6b;
            color: var(--white);
        }

        .action-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.2);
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

        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            margin-bottom: 10px;
            color: var(--dark-text);
        }

        .empty-state p {
            color: var(--light-text);
            margin-bottom: 20px;
        }

        .add-recipe-btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .add-recipe-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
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
                font-size: 28px;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .recipes-grid {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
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
                <a href="adauga_reteta.php">Adauga Rețeta</a>
                <a href="profil.php">Profilul Meu</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Delogare</a>
            </nav>
        </div>
    </header>

    <!-- Hero -->
    <div class="hero">
        <h1><i class="fas fa-user-circle"></i> Profilul Meu</h1>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Profile Section -->
        <div class="profile-section">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($utilizator['nume']); ?></h2>
                    <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($utilizator['email']); ?></p>
                    <p><i class="fas fa-calendar"></i> Membru din <?php echo date('d M Y', strtotime($utilizator['data_inregistrare'] ?? date('Y-m-d'))); ?></p>
                </div>
            </div>

            <!-- Statistics -->
            <div class="stats">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $total_retete; ?></div>
                    <div class="stat-label"><i class="fas fa-book"></i> Rețete</div>
                </div>
                <div class="stat-box">
                    <a href="favorite.php" style="text-decoration: none; color: inherit; display: flex; flex-direction: column; height: 100%; justify-content: center;">
                        <div class="stat-number"><?php echo $total_favorite; ?></div>
                        <div class="stat-label" style="cursor: pointer;"><i class="fas fa-heart"></i> Favorite</div>
                    </a>
                </div>
                <div class="stat-box">
                    <a href="resetare_parola.php" style="text-decoration: none; color: inherit; display: flex; flex-direction: column; height: 100%; justify-content: center;">
                        <div><i class="fas fa-key" style="color: var(--accent); font-size: 20px;"></i></div>
                        <div class="stat-label" style="cursor: pointer;">Schimbă Parola</div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Recipes Section -->
        <h2 class="section-title"><i class="fas fa-scroll"></i> Rețetele Mele</h2>

        <?php if (!empty($retete)): ?>
            <div class="recipes-grid">
                <?php foreach ($retete as $reteta): ?>
                    <div class="recipe-card">
                        <div class="recipe-header">
                            <h3><?php echo htmlspecialchars($reteta['titlu']); ?></h3>
                            <div class="difficulty-badge" style="background-color: <?php echo getDificultateColor($reteta['dificultate']); ?>">
                                <?php echo ucfirst($reteta['dificultate']); ?>
                            </div>
                        </div>
                        <div class="recipe-body">
                            <p><?php echo htmlspecialchars(substr($reteta['descriere'], 0, 80)); ?>...</p>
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
                                <a href="vizualizare_reteta.php?id=<?php echo $reteta['id']; ?>" class="action-primary"><i class="fas fa-eye"></i> Vezi</a>
                                <a href="editeaza_reteta.php?id=<?php echo $reteta['id']; ?>" class="action-secondary"><i class="fas fa-edit"></i> Edit</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pagini > 1): ?>
                <div class="pagination">
                    <?php if ($pagina > 1): ?>
                        <a href="?pagina=1"><i class="fas fa-chevron-left"></i> Primul</a>
                        <a href="?pagina=<?php echo $pagina - 1; ?>"><i class="fas fa-chevron-left"></i> Anterior</a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $pagina - 2);
                    $end = min($total_pagini, $pagina + 2);
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <?php if ($i === $pagina): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?pagina=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($pagina < $total_pagini): ?>
                        <a href="?pagina=<?php echo $pagina + 1; ?>">Următorul <i class="fas fa-chevron-right"></i></a>
                        <a href="?pagina=<?php echo $total_pagini; ?>">Ultimul <i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Nu ai nicio rețetă încă</h3>
                <p>Începe să-ți partajezi rețetele preferate cu comunitatea!</p>
                <a href="adauga_reteta.php" class="add-recipe-btn"><i class="fas fa-plus"></i> Adauga Prima Rețetă</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 RecipeHub - Partajează-ți rețetele preferate</p>
    </footer>
</body>
</html>
