<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

// Verificare dacă utilizatorul este logat
if (!($_SESSION['logat'] ?? false)) {
    header('Location: login.php');
    exit;
}

$eroare = '';
$succes = '';
$id_utilizator = $_SESSION['id_utilizator'];

// Procesare formular de adaugare rețete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titlu = $_POST['titlu'] ?? '';
    $descriere = $_POST['descriere'] ?? '';
    $ingrediente = $_POST['ingrediente'] ?? '';
    $mod_preparare = $_POST['mod_preparare'] ?? '';
    $timp_preparare = $_POST['timp_preparare'] ?? '';
    $portii = $_POST['portii'] ?? '';
    $dificultate = $_POST['dificultate'] ?? '';
    
    // Validare date introduse
    if (empty($titlu) || empty($descriere) || empty($ingrediente) || empty($mod_preparare)) {
        $eroare = 'Toate câmpurile sunt obligatorii!';
    } elseif (strlen($titlu) < 5) {
        $eroare = 'Titlul trebuie să conțină cel puțin 5 caractere!';
    } elseif (strlen($descriere) < 20) {
        $eroare = 'Descrierea trebuie să conțină cel puțin 20 caractere!';
    } elseif (!is_numeric($timp_preparare) || $timp_preparare < 1) {
        $eroare = 'Timp de preparare invalid!';
    } elseif (!is_numeric($portii) || $portii < 1) {
        $eroare = 'Număr de porții invalid!';
    } else {
        try {
            // Inserare rețetă nouă
            $sql = "INSERT INTO lista_retete (titlu, descriere, ingrediente, mod_preparare, timp_preparare, portii, dificultate, id_utilizator) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$titlu, $descriere, $ingrediente, $mod_preparare, $timp_preparare, $portii, $dificultate, $id_utilizator]);
            
            $succes = 'Rețetă adăugată cu succes! Vă redirectez...';
            header('Refresh: 2; URL=lista_retete.php');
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
    <title>Adaugă Rețetă - Creează o Rețetă Nouă</title>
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
        
        .container-form {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .card-form {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 26px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }
        
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="number"]:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        
        textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }
        
        .alert-eroare {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-succes {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .hint {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Adaugă Rețetă</h1>
        <a href="lista_retete.php">Înapoi la Rețete</a>
    </div>
    
    <div class="container-form">
        <div class="card-form">
            <h2>Creare Rețetă Nouă</h2>
            
            <?php if (!empty($eroare)): ?>
                <div class="alert alert-eroare">
                    <?php echo htmlspecialchars($eroare); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($succes)): ?>
                <div class="alert alert-succes">
                    <?php echo htmlspecialchars($succes); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="adauga_reteta.php">
                <div class="form-group">
                    <label for="titlu">Titlu Rețete:</label>
                    <input 
                        type="text" 
                        id="titlu" 
                        name="titlu" 
                        required 
                        placeholder="Ex: Prăjitură Mousse cu Ciocolată"
                        value="<?php echo htmlspecialchars($_POST['titlu'] ?? ''); ?>"
                    >
                    <div class="hint">Minim 5 caractere</div>
                </div>
                
                <div class="form-group">
                    <label for="descriere">Descriere:</label>
                    <textarea 
                        id="descriere" 
                        name="descriere" 
                        required 
                        placeholder="Descriere detaliată a rețetei..."
                    ><?php echo htmlspecialchars($_POST['descriere'] ?? ''); ?></textarea>
                    <div class="hint">Minim 20 caractere</div>
                </div>
                
                <div class="form-group">
                    <label for="ingrediente">Ingrediente:</label>
                    <textarea 
                        id="ingrediente" 
                        name="ingrediente" 
                        required 
                        placeholder="Fiecare ingredient pe o linie nouă&#10;Ex:&#10;- 200g brânză Philadelphia&#10;- 100g ciocolată neagră&#10;- 3 ouă"
                    ><?php echo htmlspecialchars($_POST['ingrediente'] ?? ''); ?></textarea>
                    <div class="hint">Lista ingredientelor (fiecare pe o linie nouă)</div>
                </div>
                
                <div class="form-group">
                    <label for="mod_preparare">Mod de Preparare:</label>
                    <textarea 
                        id="mod_preparare" 
                        name="mod_preparare" 
                        required 
                        placeholder="Pași de preparare (fiecare pas pe o linie nouă)&#10;Ex:&#10;1. Topim ciocolata la baie de apă&#10;2. Montăm albușurile&#10;3. Combinăm ingredientele"
                    ><?php echo htmlspecialchars($_POST['mod_preparare'] ?? ''); ?></textarea>
                    <div class="hint">Descrierea pașilor de preparare</div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="timp_preparare">Timp de Preparare (minute):</label>
                        <input 
                            type="number" 
                            id="timp_preparare" 
                            name="timp_preparare" 
                            required 
                            min="1"
                            placeholder="Ex: 30"
                            value="<?php echo htmlspecialchars($_POST['timp_preparare'] ?? ''); ?>"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="portii">Numărul de Porții:</label>
                        <input 
                            type="number" 
                            id="portii" 
                            name="portii" 
                            required 
                            min="1"
                            placeholder="Ex: 4"
                            value="<?php echo htmlspecialchars($_POST['portii'] ?? ''); ?>"
                        >
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="dificultate">Nivel de Dificultate:</label>
                    <select id="dificultate" name="dificultate" required>
                        <option value="">-- Selectează dificultatea --</option>
                        <option value="usoara" <?php echo ($_POST['dificultate'] ?? '') === 'usoara' ? 'selected' : ''; ?>>Ușoară</option>
                        <option value="medie" <?php echo ($_POST['dificultate'] ?? '') === 'medie' ? 'selected' : ''; ?>>Medie</option>
                        <option value="grea" <?php echo ($_POST['dificultate'] ?? '') === 'grea' ? 'selected' : ''; ?>>Grea</option>
                    </select>
                </div>
                
                <button type="submit">Adaugă Rețetă</button>
            </form>
        </div>
    </div>
</body>
</html>
