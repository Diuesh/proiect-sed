<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

// Verificare dacă utilizatorul este logat
$utilizator_logat = $_SESSION['logat'] ?? false;
$id_utilizator = $_SESSION['id_utilizator'] ?? null;

// Obținere ID rețetă din URL
$id_reteta = $_GET['id'] ?? null;

if (!$id_reteta || !is_numeric($id_reteta)) {
    header('Location: lista_retete.php');
    exit;
}

try {
    // Preluare date rețetă
    $sql = "SELECT r.* FROM lista_retete r WHERE r.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_reteta]);
    $reteta = $stmt->fetch();
    
    if (!$reteta) {
        header('Location: lista_retete.php');
        exit;
    }
    
    // Preluare date autor
    $sql_autor = "SELECT u.nume FROM utilizatori u WHERE u.id = ?";
    $stmt_autor = $pdo->prepare($sql_autor);
    $stmt_autor->execute([$reteta['id_utilizator']]);
    $autor = $stmt_autor->fetch();
    
    $reteta['autor'] = $autor['nume'] ?? 'Necunoscut';
    
    // Verificare dacă utilizatorul curent este autorul
    $este_autor = ($id_utilizator && $reteta['id_utilizator'] == $id_utilizator);
    
    // Verificare dacă rețeta este în favorite
    $este_favorita = false;
    if ($id_utilizator) {
        $sql_favorite = "SELECT COUNT(*) as count FROM favorite WHERE id_utilizator = ? AND id_reteta = ?";
        $stmt_favorite = $pdo->prepare($sql_favorite);
        $stmt_favorite->execute([$id_utilizator, $id_reteta]);
        $favorite_count = $stmt_favorite->fetch();
        $este_favorita = ($favorite_count['count'] > 0);
    }
    
} catch (\PDOException $e) {
    die('Eroare bază de date: ' . $e->getMessage());
}

// Procesare adăugare în favorite
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adauga_favorit') {
    if (!$utilizator_logat) {
        header('Location: login.php');
        exit;
    }
    
    try {
        if (!$este_favorita) {
            $sql = "INSERT INTO favorite (id_utilizator, id_reteta) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_utilizator, $id_reteta]);
            $este_favorita = true;
        } else {
            $sql = "DELETE FROM favorite WHERE id_utilizator = ? AND id_reteta = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_utilizator, $id_reteta]);
            $este_favorita = false;
        }
    } catch (\PDOException $e) {
        // Ignorare eroare
    }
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
    <title><?php echo htmlspecialchars($reteta['titlu']); ?> - RecipeHub</title>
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

        /* Container */
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Back button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            color: var(--accent);
            transform: translateX(-5px);
        }

        /* Recipe card */
        .recipe-card {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(26, 71, 42, 0.1);
            border: 1px solid var(--border-color);
        }

        .recipe-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            padding: 40px;
            color: var(--white);
            text-align: center;
            position: relative;
        }

        .recipe-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 42px;
            margin-bottom: 15px;
            font-weight: 800;
        }

        .recipe-meta-header {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid rgba(255, 255, 255, 0.2);
        }

        .meta-item {
            text-align: center;
        }

        .meta-icon {
            font-size: 24px;
            margin-bottom: 8px;
            color: var(--accent);
        }

        .meta-value {
            font-size: 18px;
            font-weight: 700;
        }

        .meta-label {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 4px;
        }

        .difficulty-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: var(--accent);
            color: var(--white);
            border-radius: 25px;
            font-weight: 700;
            font-size: 14px;
        }

        /* Recipe content */
        .recipe-content {
            padding: 40px;
        }

        .recipe-section {
            margin-bottom: 40px;
        }

        .recipe-section:last-child {
            margin-bottom: 0;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            margin-bottom: 20px;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--accent);
        }

        .section-title i {
            color: var(--accent);
        }

        .description {
            line-height: 1.8;
            color: var(--light-text);
            font-size: 16px;
            margin-bottom: 20px;
        }

        .ingredients-list {
            list-style: none;
        }

        .ingredients-list li {
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .ingredients-list li:last-child {
            border-bottom: none;
        }

        .ingredient-checkbox {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: var(--primary);
        }

        .ingredient-text {
            flex: 1;
            color: var(--light-text);
            font-size: 15px;
        }

        .ingredients-list li input:checked + .ingredient-text {
            text-decoration: line-through;
            color: #999;
        }

        .instructions-list {
            counter-reset: step-counter;
            list-style: none;
        }

        .instructions-list li {
            counter-increment: step-counter;
            padding: 20px;
            margin-bottom: 15px;
            background: var(--light-bg);
            border-radius: 10px;
            border-left: 4px solid var(--accent);
            position: relative;
            padding-left: 50px;
        }

        .instructions-list li::before {
            content: counter(step-counter);
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }

        .instructions-list li {
            color: var(--light-text);
            line-height: 1.6;
        }

        .recipe-footer {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid var(--border-color);
            flex-wrap: wrap;
        }

        .action-btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            min-width: 150px;
        }

        .action-btn.primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
        }

        .action-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
        }

        .action-btn.secondary {
            background: var(--light-bg);
            color: var(--primary);
            border: 2px solid var(--border-color);
        }

        .action-btn.secondary:hover {
            background: var(--border-color);
        }

        .action-btn.danger {
            background: #ff6b6b;
            color: var(--white);
        }

        .action-btn.danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 107, 107, 0.2);
        }

        .author-info {
            background: var(--light-bg);
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid var(--accent);
            margin-bottom: 30px;
        }

        .author-info strong {
            color: var(--primary);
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
            .recipe-header h1 {
                font-size: 28px;
            }

            .recipe-meta-header {
                gap: 15px;
            }

            .recipe-content {
                padding: 20px;
            }

            .recipe-footer {
                flex-direction: column;
            }

            .action-btn {
                width: 100%;
            }

            .difficulty-badge {
                top: 10px;
                right: 10px;
                font-size: 12px;
                padding: 8px 16px;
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
                <?php if ($utilizator_logat): ?>
                    <a href="favorite.php"><i class="fas fa-heart"></i> Favorite</a>
                    <a href="adauga_reteta.php">Adauga Rețeta</a>
                    <a href="profil.php">Profilul Meu</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Delogare</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <a href="lista_retete.php" class="back-btn"><i class="fas fa-arrow-left"></i> Înapoi la rețete</a>

        <div class="recipe-card">
            <!-- Recipe Header -->
            <div class="recipe-header">
                <h1><?php echo htmlspecialchars($reteta['titlu']); ?></h1>
                
                <div class="difficulty-badge" style="background-color: <?php echo getDificultateColor($reteta['dificultate']); ?>">
                    <i class="fas fa-star"></i> <?php echo ucfirst($reteta['dificultate']); ?>
                </div>

                <div class="recipe-meta-header">
                    <div class="meta-item">
                        <div class="meta-icon"><i class="fas fa-clock"></i></div>
                        <div class="meta-value"><?php echo htmlspecialchars($reteta['timp_preparare']); ?> min</div>
                        <div class="meta-label">Timp de preparare</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-icon"><i class="fas fa-users"></i></div>
                        <div class="meta-value"><?php echo htmlspecialchars($reteta['portii']); ?></div>
                        <div class="meta-label">Porții</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-icon"><i class="fas fa-user-circle"></i></div>
                        <div class="meta-value"><?php echo htmlspecialchars($reteta['autor']); ?></div>
                        <div class="meta-label">Autor</div>
                    </div>
                </div>
            </div>

            <!-- Recipe Content -->
            <div class="recipe-content">
                <!-- Descriere -->
                <div class="recipe-section">
                    <div class="description">
                        <strong><?php echo htmlspecialchars($reteta['descriere']); ?></strong>
                    </div>
                </div>

                <!-- Autor info -->
                <div class="author-info">
                    <i class="fas fa-info-circle"></i> Rețeta creată de <strong><?php echo htmlspecialchars($reteta['autor']); ?></strong> pe 
                    <strong><?php echo date('d M Y', strtotime($reteta['data_creare'])); ?></strong>
                </div>

                <!-- Ingrediente -->
                <?php if (!empty($reteta['ingrediente'])): ?>
                    <div class="recipe-section">
                        <h2 class="section-title"><i class="fas fa-list"></i> Ingrediente</h2>
                        <ul class="ingredients-list">
                            <?php 
                            $ingrediente_arr = explode("\n", $reteta['ingrediente']);
                            foreach ($ingrediente_arr as $ingredient): 
                                if (!empty(trim($ingredient))):
                            ?>
                                <li>
                                    <input type="checkbox" class="ingredient-checkbox">
                                    <span class="ingredient-text"><?php echo htmlspecialchars(trim($ingredient)); ?></span>
                                </li>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Instrucțiuni -->
                <?php if (!empty($reteta['mod_preparare'])): ?>
                    <div class="recipe-section">
                        <h2 class="section-title"><i class="fas fa-book"></i> Mod de Preparare</h2>
                        <ol class="instructions-list">
                            <?php 
                            $instructiuni = explode("\n", $reteta['mod_preparare']);
                            foreach ($instructiuni as $instructiune): 
                                if (!empty(trim($instructiune))):
                            ?>
                                <li><?php echo htmlspecialchars(trim($instructiune)); ?></li>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </ol>
                    </div>
                <?php endif; ?>

                <!-- Action buttons -->
                <div class="recipe-footer">
                    <?php if ($utilizator_logat): ?>
                        <form method="POST" style="flex: 1;">
                            <input type="hidden" name="action" value="adauga_favorit">
                            <button type="submit" class="action-btn secondary">
                                <i class="fas fa-<?php echo $este_favorita ? 'heart' : 'heart-o'; ?>"></i>
                                <?php echo $este_favorita ? 'Elimina din favorite' : 'Adauga la favorite'; ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="action-btn secondary">
                            <i class="fas fa-heart"></i> Adauga la favorite
                        </a>
                    <?php endif; ?>

                    <?php if ($este_autor): ?>
                        <a href="editeaza_reteta.php?id=<?php echo $reteta['id']; ?>" class="action-btn primary">
                            <i class="fas fa-edit"></i> Editare
                        </a>
                        <form method="POST" action="sterge_reteta.php" style="flex: 1;" onsubmit="return confirm('Ești sigur că vrei să ștergi această rețetă?');">
                            <input type="hidden" name="id_reteta" value="<?php echo $reteta['id']; ?>">
                            <button type="submit" class="action-btn danger">
                                <i class="fas fa-trash"></i> Șterge
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 RecipeHub - Partajează-ți rețetele preferate</p>
    </footer>
</body>
</html>
