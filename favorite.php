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
    <title>Rețete Favorite - RecipeHub</title>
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
            position: relative;
            z-index: 1;
        }

        /* Grid recipes */
        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .recipe-card {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(26, 71, 42, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .recipe-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(26, 71, 42, 0.15);
        }

        .recipe-card-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            padding: 24px;
            color: var(--white);
        }

        .recipe-card-header h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 6px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .recipe-card-header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .recipe-card-body {
            padding: 20px;
            flex-grow: 1;
        }

        .recipe-description {
            color: var(--light-text);
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 18px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .recipe-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 18px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--light-text);
        }

        .meta-icon {
            color: var(--accent);
            font-size: 16px;
        }

        .difficulty-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            color: white;
            font-size: 12px;
            font-weight: 700;
            text-transform: capitalize;
            margin-top: 12px;
        }

        .recipe-card-footer {
            padding: 16px 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 10px;
        }

        .action-btn {
            flex: 1;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.3s ease;
            text-align: center;
        }

        .action-btn.primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
        }

        .action-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(26, 71, 42, 0.2);
        }

        .action-btn.danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: var(--white);
        }

        .action-btn.danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(220, 53, 69, 0.2);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span {
            padding: 10px 14px;
            background: var(--white);
            color: var(--primary);
            border: 2px solid var(--primary);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .pagination a:hover {
            background: var(--primary);
            color: var(--white);
            transform: translateY(-2px);
        }

        .pagination .active {
            background: var(--primary);
            color: var(--white);
        }

        /* Empty message */
        .empty-state {
            background: var(--white);
            padding: 60px 30px;
            text-align: center;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(26, 71, 42, 0.08);
        }

        .empty-state h2 {
            color: var(--dark-text);
            font-size: 28px;
            margin-bottom: 12px;
            font-weight: 700;
        }

        .empty-state p {
            color: var(--light-text);
            font-size: 16px;
            margin-bottom: 24px;
        }

        .empty-state a {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .empty-state a:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
        }

        /* Footer */
        footer {
            background: var(--white);
            padding: 30px 20px;
            text-align: center;
            color: var(--light-text);
            margin-top: 40px;
            box-shadow: 0 -2px 10px rgba(26, 71, 42, 0.05);
            position: relative;
            z-index: 1;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 36px;
            }

            .recipes-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 20px;
            }

            .nav-links {
                gap: 20px;
            }

            .recipe-meta {
                grid-template-columns: 1fr;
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
        <h1><i class="fas fa-heart"></i> Rețetele Mele Favorite</h1>
        <p>Colecția ta de rețete preferate</p>
    </div>

    <!-- Container -->
    <div class="container">
        <?php if (count($favorite) > 0): ?>
            <div class="recipes-grid">
                <?php foreach ($favorite as $reteta): ?>
                    <div class="recipe-card">
                        <div class="recipe-card-header">
                            <h3><?php echo htmlspecialchars($reteta['titlu']); ?></h3>
                            <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($reteta['autor']); ?></p>
                        </div>
                        
                        <div class="recipe-card-body">
                            <p class="recipe-description"><?php echo htmlspecialchars(substr($reteta['descriere'], 0, 100)); ?>...</p>
                            
                            <div class="recipe-meta">
                                <div class="meta-item">
                                    <div class="meta-icon"><i class="fas fa-clock"></i></div>
                                    <div><?php echo $reteta['timp_preparare']; ?> min</div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-icon"><i class="fas fa-users"></i></div>
                                    <div><?php echo $reteta['portii']; ?> porții</div>
                                </div>
                            </div>
                            
                            <div class="difficulty-badge" style="background-color: <?php echo getDificultateColor($reteta['dificultate']); ?>">
                                <i class="fas fa-fire"></i> <?php echo ucfirst($reteta['dificultate']); ?>
                            </div>
                        </div>
                        
                        <div class="recipe-card-footer">
                            <a href="vizualizare_reteta.php?id=<?php echo $reteta['id']; ?>" class="action-btn primary">
                                <i class="fas fa-eye"></i> Vizualizează
                            </a>
                            <button class="action-btn danger" onclick="stergeFavorit(<?php echo $reteta['id']; ?>)">
                                <i class="fas fa-trash"></i> Șterge
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_pagini > 1): ?>
                <div class="pagination">
                    <?php if ($pagina > 1): ?>
                        <a href="favorite.php?pagina=1"><i class="fas fa-step-backward"></i></a>
                        <a href="favorite.php?pagina=<?php echo $pagina - 1; ?>"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pagini; $i++): ?>
                        <?php if ($i === (int)$pagina): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="favorite.php?pagina=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $total_pagini): ?>
                        <a href="favorite.php?pagina=<?php echo $pagina + 1; ?>"><i class="fas fa-chevron-right"></i></a>
                        <a href="favorite.php?pagina=<?php echo $total_pagini; ?>"><i class="fas fa-step-forward"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <h2><i class="fas fa-heart-o"></i> Nu ai rețete favorite</h2>
                <p>Adaugă rețete favorite din colecția noastră și ele vor apărea aici!</p>
                <a href="lista_retete.php"><i class="fas fa-search"></i> Explorez Rețete</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 RecipeHub - Partajează-ți rețetele preferate</p>
    </footer>
    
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
