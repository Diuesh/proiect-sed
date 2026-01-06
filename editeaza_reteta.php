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
$eroare = '';
$succes = '';

// Obținere ID rețetă din URL
$id_reteta = $_GET['id'] ?? null;

if (!$id_reteta || !is_numeric($id_reteta)) {
    header('Location: lista_retete.php');
    exit;
}

try {
    // Preluare rețetă
    $sql = "SELECT * FROM lista_retete WHERE id = ? AND id_utilizator = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_reteta, $id_utilizator]);
    $reteta = $stmt->fetch();
    
    if (!$reteta) {
        header('Location: lista_retete.php');
        exit;
    }
} catch (\PDOException $e) {
    die('Eroare bază de date: ' . $e->getMessage());
}

// Procesare formular
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titlu = $_POST['titlu'] ?? '';
    $descriere = $_POST['descriere'] ?? '';
    $ingrediente = $_POST['ingrediente'] ?? '';
    $mod_preparare = $_POST['mod_preparare'] ?? '';
    $timp_preparare = $_POST['timp_preparare'] ?? '';
    $portii = $_POST['portii'] ?? '';
    $dificultate = $_POST['dificultate'] ?? '';
    
    // Validare
    if (empty($titlu)) {
        $eroare = 'Titlul rețetei este obligatoriu!';
    } elseif (empty($descriere)) {
        $eroare = 'Descrierea este obligatorie!';
    } elseif (empty($ingrediente)) {
        $eroare = 'Ingredientele sunt obligatorii!';
    } elseif (empty($mod_preparare)) {
        $eroare = 'Modul de preparare este obligatoriu!';
    } elseif (empty($timp_preparare) || !is_numeric($timp_preparare)) {
        $eroare = 'Timpul de preparare trebuie să fie un număr!';
    } elseif (empty($portii) || !is_numeric($portii)) {
        $eroare = 'Numărul de porții trebuie să fie un număr!';
    } elseif (empty($dificultate) || !in_array($dificultate, ['usoara', 'medie', 'grea'])) {
        $eroare = 'Dificultate nevalidă!';
    } else {
        try {
            // Actualizare rețetă
            $sql = "UPDATE lista_retete 
                    SET titlu = ?, descriere = ?, ingrediente = ?, mod_preparare = ?, 
                        timp_preparare = ?, portii = ?, dificultate = ? 
                    WHERE id = ? AND id_utilizator = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$titlu, $descriere, $ingrediente, $mod_preparare, $timp_preparare, $portii, $dificultate, $id_reteta, $id_utilizator]);
            
            $succes = 'Rețeta a fost actualizată cu succes!';
            header('Refresh: 2; URL=vizualizare_reteta.php?id=' . $id_reteta);
        } catch (\PDOException $e) {
            $eroare = 'Eroare bază de date: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editare Rețetă - RecipeHub</title>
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
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px 40px;
        }

        /* Form */
        .form-card {
            background: var(--white);
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 4px 15px rgba(26, 71, 42, 0.08);
            border: 1px solid var(--border-color);
            margin-bottom: 40px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group:last-child {
            margin-bottom: 0;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark-text);
            font-weight: 600;
            font-size: 14px;
        }

        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
            resize: vertical;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(232, 116, 59, 0.1);
        }

        textarea {
            min-height: 120px;
            line-height: 1.5;
        }

        .textarea-info {
            font-size: 12px;
            color: var(--light-text);
            margin-top: 8px;
            font-style: italic;
        }

        .error {
            background-color: #fef1f0;
            color: #92260e;
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid var(--accent);
            font-size: 14px;
            font-weight: 500;
        }

        .success {
            background-color: #f0f9f6;
            color: #1a472a;
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary);
            font-size: 14px;
            font-weight: 500;
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        button,
        .btn-back {
            flex: 1;
            min-width: 150px;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        button[type="submit"] {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
        }

        button[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(26, 71, 42, 0.3);
        }

        button[type="submit"]:active {
            transform: translateY(0);
        }

        .btn-back {
            background: var(--light-bg);
            color: var(--primary);
            border: 2px solid var(--border-color);
        }

        .btn-back:hover {
            background: var(--border-color);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .form-row .form-group {
            margin-bottom: 0;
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

            .form-card {
                padding: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .button-group {
                flex-direction: column;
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
                <a href="adauga_reteta.php">Adauga Rețetă</a>
                <a href="profil.php">Profilul Meu</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Delogare</a>
            </nav>
        </div>
    </header>

    <!-- Hero -->
    <div class="hero">
        <h1><i class="fas fa-edit"></i> Editare Rețetă</h1>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="form-card">
            <!-- Afișare eroare -->
            <?php if (!empty($eroare)): ?>
                <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $eroare; ?></div>
            <?php endif; ?>

            <!-- Afișare succes -->
            <?php if (!empty($succes)): ?>
                <div class="success"><i class="fas fa-check-circle"></i> <?php echo $succes; ?></div>
            <?php endif; ?>

            <!-- Formular -->
            <form method="POST">
                <div class="form-group">
                    <label for="titlu"><i class="fas fa-heading"></i> Titlul Rețetei *</label>
                    <input 
                        type="text" 
                        id="titlu" 
                        name="titlu" 
                        required 
                        placeholder="ex: Salată Cezar"
                        value="<?php echo htmlspecialchars($_POST['titlu'] ?? $reteta['titlu']); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="descriere"><i class="fas fa-file-alt"></i> Descriere *</label>
                    <textarea 
                        id="descriere" 
                        name="descriere" 
                        required 
                        placeholder="Descrie rețeta ta..."
                    ><?php echo htmlspecialchars($_POST['descriere'] ?? $reteta['descriere']); ?></textarea>
                    <div class="textarea-info">Descrie pe scurt rețeta și ce o face specială.</div>
                </div>

                <div class="form-group">
                    <label for="ingrediente"><i class="fas fa-list"></i> Ingrediente *</label>
                    <textarea 
                        id="ingrediente" 
                        name="ingrediente" 
                        required 
                        placeholder="Adauga ingrediente (câte una pe linie)"
                    ><?php echo htmlspecialchars($_POST['ingrediente'] ?? $reteta['ingrediente']); ?></textarea>
                    <div class="textarea-info">Adauga fiecare ingredient pe o linie nouă.</div>
                </div>

                <div class="form-group">
                    <label for="mod_preparare"><i class="fas fa-book"></i> Mod de Preparare *</label>
                    <textarea 
                        id="mod_preparare" 
                        name="mod_preparare" 
                        required 
                        placeholder="Adauga pașii de preparare (câte unu pe linie)"
                    ><?php echo htmlspecialchars($_POST['mod_preparare'] ?? $reteta['mod_preparare']); ?></textarea>
                    <div class="textarea-info">Descrie fiecare pas al preparării pe o linie nouă.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="timp_preparare"><i class="fas fa-hourglass-end"></i> Timp de Preparare (min) *</label>
                        <input 
                            type="number" 
                            id="timp_preparare" 
                            name="timp_preparare" 
                            required 
                            placeholder="30"
                            min="1"
                            value="<?php echo htmlspecialchars($_POST['timp_preparare'] ?? $reteta['timp_preparare']); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="portii"><i class="fas fa-users"></i> Numărul de Porții *</label>
                        <input 
                            type="number" 
                            id="portii" 
                            name="portii" 
                            required 
                            placeholder="4"
                            min="1"
                            value="<?php echo htmlspecialchars($_POST['portii'] ?? $reteta['portii']); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="dificultate"><i class="fas fa-chart-line"></i> Dificultate *</label>
                        <select id="dificultate" name="dificultate" required>
                            <option value="">Selectează dificultate</option>
                            <option value="usoara" <?php echo (($_POST['dificultate'] ?? $reteta['dificultate']) === 'usoara') ? 'selected' : ''; ?>>Ușoară</option>
                            <option value="medie" <?php echo (($_POST['dificultate'] ?? $reteta['dificultate']) === 'medie') ? 'selected' : ''; ?>>Medie</option>
                            <option value="grea" <?php echo (($_POST['dificultate'] ?? $reteta['dificultate']) === 'grea') ? 'selected' : ''; ?>>Grea</option>
                        </select>
                    </div>
                </div>

                <div class="button-group">
                    <button type="submit"><i class="fas fa-save"></i> Salveaza Modificări</button>
                    <a href="vizualizare_reteta.php?id=<?php echo $id_reteta; ?>" class="btn-back"><i class="fas fa-arrow-left"></i> Anulează</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 RecipeHub - Partajează-ți rețetele preferate</p>
    </footer>
</body>
</html>
