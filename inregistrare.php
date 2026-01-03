<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

$eroare = '';
$succes = '';

// Procesare formular de înregistrare
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nume = $_POST['nume'] ?? '';
    $email = $_POST['email'] ?? '';
    $parola = $_POST['parola'] ?? '';
    $parola_confirmare = $_POST['parola_confirmare'] ?? '';
    
    // Validare date introduse
    if (empty($nume) || empty($email) || empty($parola) || empty($parola_confirmare)) {
        $eroare = 'Toate câmpurile sunt obligatorii!';
    } elseif (strlen($nume) < 3) {
        $eroare = 'Numele trebuie să conțină cel puțin 3 caractere!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $eroare = 'Email-ul nu este valid!';
    } elseif (strlen($parola) < 6) {
        $eroare = 'Parola trebuie să conțină cel puțin 6 caractere!';
    } elseif ($parola !== $parola_confirmare) {
        $eroare = 'Parolele nu coincid!';
    } else {
        try {
            // Verificare dacă email-ul există deja
            $sql_check = "SELECT id FROM utilizatori WHERE email = ?";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute([$email]);
            
            if ($stmt_check->rowCount() > 0) {
                $eroare = 'Email-ul este deja înregistrat!';
            } else {
                // Hash-are parolă
                $parola_hash = password_hash($parola, PASSWORD_BCRYPT);
                
                // Inserare utilizator nou
                $sql_insert = "INSERT INTO utilizatori (nume, email, parola) VALUES (?, ?, ?)";
                $stmt_insert = $pdo->prepare($sql_insert);
                $stmt_insert->execute([$nume, $email, $parola_hash]);
                
                $succes = 'Cont creat cu succes! Vă redirectez la login...';
                header('Refresh: 2; URL=login.php');
            }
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
    <title>Înregistrare - Creare Cont</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container-inregistrare {
            width: 100%;
            max-width: 450px;
        }
        
        .card-inregistrare {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        
        button {
            width: 100%;
            padding: 12px;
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
        
        .link-login {
            margin-top: 20px;
            text-align: center;
        }
        
        .link-login a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        
        .link-login a:hover {
            text-decoration: underline;
        }
        
        .cerinte {
            margin-top: 20px;
            padding: 15px;
            background-color: #f0f0f0;
            border-radius: 5px;
            font-size: 12px;
            color: #666;
        }
        
        .cerinte h4 {
            margin-bottom: 8px;
            color: #333;
        }
        
        .cerinte ul {
            list-style-position: inside;
        }
        
        .cerinte li {
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
    <div class="container-inregistrare">
        <div class="card-inregistrare">
            <h1>Creare Cont</h1>
            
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
            
            <form method="POST" action="inregistrare.php">
                <div class="form-group">
                    <label for="nume">Nume complet:</label>
                    <input 
                        type="text" 
                        id="nume" 
                        name="nume" 
                        required 
                        placeholder="Introduceți numele"
                        value="<?php echo htmlspecialchars($_POST['nume'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required 
                        placeholder="Introduceți email-ul"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="parola">Parolă:</label>
                    <input 
                        type="password" 
                        id="parola" 
                        name="parola" 
                        required 
                        placeholder="Introduceți parola (min. 6 caractere)"
                    >
                </div>
                
                <div class="form-group">
                    <label for="parola_confirmare">Confirmare Parolă:</label>
                    <input 
                        type="password" 
                        id="parola_confirmare" 
                        name="parola_confirmare" 
                        required 
                        placeholder="Reintroduceți parola"
                    >
                </div>
                
                <button type="submit">Creare Cont</button>
            </form>
            
            <div class="link-login">
                Aveți deja cont? <a href="login.php">Conectare</a>
            </div>
            
            <div class="cerinte">
                <h4>Cerințe:</h4>
                <ul>
                    <li>Nume: minim 3 caractere</li>
                    <li>Email: format valid</li>
                    <li>Parolă: minim 6 caractere</li>
                    <li>Parolele trebuie să coincidă</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
