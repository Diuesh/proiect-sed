<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

// Verificare dacă utilizatorul este logat
$utilizator_logat = $_SESSION['logat'] ?? false;

// Preluare dificultate din URL
$dificultate_filtru = $_GET['dificultate'] ?? '';

// Preluare rețete recomandate (toate)
try {
    $sql = "SELECT r.id, r.titlu, r.descriere, r.timp_preparare, r.dificultate, r.portii, r.data_creare, u.nume as autor 
            FROM lista_retete r 
            JOIN utilizatori u ON r.id_utilizator = u.id 
            WHERE 1=1";
    
    // Adaug filtrare după dificultate dacă este selectată
    if (!empty($dificultate_filtru)) {
        $sql .= " AND r.dificultate = '" . addslashes($dificultate_filtru) . "'";
    }
    
    $sql .= " ORDER BY r.data_creare DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $retete_featured = $stmt->fetchAll();
} catch (\PDOException $e) {
    $retete_featured = [];
    // Adaug error pentru debugging
    error_log('Eroare bază de date: ' . $e->getMessage());
}

// Funcție pentru culoare dificultate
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
    <title>Rețete Delicioase - Acasă</title>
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

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            color: var(--dark-text);
            line-height: 1.6;
        }

        /* Header */
        header {
            background: var(--white);
            color: var(--dark-text);
            padding: 1.2rem 0;
            box-shadow: 0 2px 20px rgba(26, 71, 42, 0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
            letter-spacing: -0.5px;
            color: var(--primary);
            font-family: 'Playfair Display', serif;
        }

        .auth-buttons {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .btn {
            padding: 10px 22px;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-block;
        }

        .btn-login {
            background-color: var(--light-bg);
            color: var(--primary);
            border: 2px solid var(--border-color);
        }

        .btn-login:hover {
            background-color: var(--primary);
            color: var(--white);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .btn-logout {
            background-color: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-logout:hover {
            background-color: var(--primary);
            color: var(--white);
            transform: translateY(-2px);
        }

        .user-info {
            color: var(--primary);
            font-size: 14px;
            font-weight: 600;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            padding: 120px 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(232, 116, 59, 0.15) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero h1 {
            font-size: 64px;
            margin-bottom: 15px;
            font-weight: 800;
            letter-spacing: -2px;
            animation: slideDown 0.8s ease;
            font-family: 'Playfair Display', serif;
        }

        .hero p {
            font-size: 18px;
            margin-bottom: 30px;
            opacity: 0.95;
            animation: slideUp 0.8s ease 0.2s backwards;
            font-weight: 300;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .btn-primary {
            background-color: var(--accent);
            color: var(--white);
            padding: 14px 40px;
            display: inline-block;
            margin-top: 10px;
            font-weight: 700;
            box-shadow: 0 8px 20px rgba(232, 116, 59, 0.3);
        }

        .btn-primary:hover {
            background-color: var(--accent-light);
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(232, 116, 59, 0.4);
        }

        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Section */
        .section {
            padding: 100px 20px;
        }

        .section h2 {
            text-align: center;
            font-size: 48px;
            margin-bottom: 15px;
            color: var(--dark-text);
            font-weight: 800;
            font-family: 'Playfair Display', serif;
        }

        .section-subtitle {
            text-align: center;
            color: var(--light-text);
            font-size: 16px;
            margin-bottom: 60px;
            font-weight: 300;
        }

        /* Grid Rețete */
        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        .recipe-card {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(26, 71, 42, 0.08);
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            border: 1px solid var(--border-color);
            position: relative;
        }

        .recipe-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 40px rgba(26, 71, 42, 0.12);
            border-color: var(--accent);
        }

        .recipe-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--accent) 100%);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.5s ease;
        }

        .recipe-card:hover::before {
            transform: scaleX(1);
        }

        .recipe-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            padding: 28px;
            color: var(--white);
            position: relative;
            overflow: hidden;
        }

        .recipe-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(232, 116, 59, 0.1) 0%, transparent 70%);
        }

        .recipe-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
            line-height: 1.3;
            font-family: 'Playfair Display', serif;
        }

        .recipe-author {
            font-size: 13px;
            opacity: 0.85;
            position: relative;
            z-index: 1;
            font-weight: 500;
        }

        .recipe-body {
            padding: 28px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .recipe-description {
            color: var(--light-text);
            margin-bottom: 20px;
            font-size: 15px;
            line-height: 1.7;
            font-weight: 300;
        }

        .recipe-meta {
            display: flex;
            gap: 12px;
            margin: 20px 0;
            flex-wrap: wrap;
            font-size: 14px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background-color: var(--light-bg);
            border-radius: 20px;
            font-weight: 500;
            color: var(--primary);
        }

        .meta-item i {
            color: var(--accent);
        }

        .dificultate-badge {
            padding: 8px 18px;
            border-radius: 20px;
            color: white;
            font-size: 13px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .recipe-footer {
            margin-top: auto;
            padding-top: 24px;
            border-top: 1px solid var(--border-color);
        }

        .btn-view {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            padding: 13px 24px;
            text-align: center;
            display: block;
            width: 100%;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
        }

        /* Butoane Filtrare */
        .filter-buttons {
            text-align: center;
            margin-bottom: 50px;
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-filter {
            background-color: var(--white);
            color: var(--primary);
            border: 2px solid var(--border-color);
            margin: 0;
            transition: all 0.3s ease;
        }

        .btn-filter:hover {
            background-color: var(--light-bg);
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        .btn-active {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            border: 2px solid var(--primary);
            margin: 0;
        }

        .btn-active:hover {
            box-shadow: 0 6px 20px rgba(26, 71, 42, 0.2);
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 40px;
            color: var(--light-text);
            background: var(--white);
            border-radius: 16px;
            border: 2px dashed var(--border-color);
        }

        .empty-state-icon {
            font-size: 72px;
            margin-bottom: 20px;
            opacity: 0.2;
        }

        .empty-state p {
            font-size: 18px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        /* Footer */
        footer {
            background: var(--primary);
            color: var(--white);
            text-align: center;
            padding: 50px 20px;
            margin-top: 80px;
        }

        footer p {
            font-weight: 400;
            opacity: 0.9;
        }

        footer i {
            color: var(--accent);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 15px;
            }

            .hero {
                padding: 80px 20px;
            }

            .hero h1 {
                font-size: 42px;
            }

            .hero p {
                font-size: 16px;
            }

            .section h2 {
                font-size: 36px;
            }

            .recipes-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .auth-buttons {
                flex-direction: column;
                width: 100%;
            }

            .btn {
                width: 100%;
                text-align: center;
            }
        }

        /* Animations */
        .recipe-card {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-container">
            <div class="logo">
                <i class="fas fa-utensils"></i>
                Rețete Delicioase
            </div>
            <div class="auth-buttons">
                <?php if ($utilizator_logat): ?>
                    <div class="user-info">👋 Bun venit, <?php echo htmlspecialchars($_SESSION['nume_utilizator']); ?>!</div>
                    <a href="lista_retete.php" class="btn btn-primary">Toate Rețetele</a>
                    <a href="profil.php" class="btn btn-logout"><i class="fas fa-user-circle"></i> Profilul Meu</a>
                    <a href="login.php?logout=1" class="btn btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-login"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="inregistrare.php" class="btn btn-primary"><i class="fas fa-user-plus"></i> Înregistrare</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>🍳 Gătitul Devine Ușor!</h1>
            <p>Descoperă sute de rețete delicioase și gătește ca un profesionist</p>
            <?php if (!$utilizator_logat): ?>
                <a href="login.php" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Intră în Cont</a>
            <?php else: ?>
                <a href="adauga_reteta.php" class="btn btn-primary"><i class="fas fa-plus"></i> Adaugă o Rețetă</a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Rețete Recomandate -->
    <section class="section">
        <div class="container">
            <h2>✨ Rețete Delicioase</h2>
            <p class="section-subtitle">Alege din sute de rețete testate și aprobate de alți bucătari</p>
            
            <!-- Butoane de filtrare după dificultate -->
            <div class="filter-buttons">
                <a href="index.php" class="btn <?php echo empty($dificultate_filtru) ? 'btn-active' : 'btn-filter'; ?>">
                    <i class="fas fa-star"></i> Toate
                </a>
                <a href="index.php?dificultate=usoara" class="btn <?php echo $dificultate_filtru === 'usoara' ? 'btn-active' : 'btn-filter'; ?>">
                    <i class="fas fa-dove"></i> Ușoare
                </a>
                <a href="index.php?dificultate=medie" class="btn <?php echo $dificultate_filtru === 'medie' ? 'btn-active' : 'btn-filter'; ?>">
                    <i class="fas fa-fire-alt"></i> Medii
                </a>
                <a href="index.php?dificultate=grea" class="btn <?php echo $dificultate_filtru === 'grea' ? 'btn-active' : 'btn-filter'; ?>">
                    <i class="fas fa-crown"></i> Grele
                </a>
            </div>
            
            <?php if (!empty($retete_featured)): ?>
                <div class="recipes-grid">
                    <?php foreach ($retete_featured as $reteta): ?>
                        <div class="recipe-card">
                            <div class="recipe-header">
                                <div class="recipe-title">
                                    <i class="fas fa-book"></i> <?php echo htmlspecialchars($reteta['titlu']); ?>
                                </div>
                                <div class="recipe-author">
                                    <i class="fas fa-user-chef"></i> <?php echo htmlspecialchars($reteta['autor']); ?>
                                </div>
                            </div>
                            <div class="recipe-body">
                                <div class="recipe-description">
                                    <?php echo htmlspecialchars(substr($reteta['descriere'], 0, 100)); ?>...
                                </div>
                                <div class="recipe-meta">
                                    <div class="meta-item">
                                        <i class="fas fa-clock"></i> <?php echo $reteta['timp_preparare']; ?> min
                                    </div>
                                    <div class="meta-item">
                                        <i class="fas fa-utensils"></i> <?php echo $reteta['portii']; ?> porții
                                    </div>
                                    <div class="dificultate-badge" style="background-color: <?php echo getDificultateColor($reteta['dificultate']); ?>">
                                        <?php echo ucfirst($reteta['dificultate']); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="recipe-footer">
                                <a href="vizualizare_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn btn-view">
                                    <i class="fas fa-eye"></i> Vezi Rețeta Completă
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-search"></i></div>
                    <p>Nu sunt rețete în această categorie.</p>
                    <?php if ($utilizator_logat): ?>
                        <a href="adauga_reteta.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Fii Primul care Adaugă o Rețetă
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <p>
            <i class="fas fa-heart" style="color: #ff6b6b;"></i>
            Făcut cu dragoste de bucătari autentici | &copy; 2026 Rețete Delicioase
        </p>
    </footer>
</body>
</html>
