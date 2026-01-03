<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

$eroare = '';
$succes = '';

// Procesare formular de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $parola = $_POST['parola'] ?? '';
    
    // Validare date introduse
    if (empty($email) || empty($parola)) {
        $eroare = 'Email și parolă sunt obligatorii!';
    } else {
        try {
            // Cautare utilizator în baza de date
            $sql = "SELECT id, nume, email, parola FROM utilizatori WHERE email = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email]);
            $utilizator = $stmt->fetch();
            
            // Verificare parolă
            if ($utilizator && password_verify($parola, $utilizator['parola'])) {
                // Login reușit - setare sesiune
                $_SESSION['id_utilizator'] = $utilizator['id'];
                $_SESSION['nume_utilizator'] = $utilizator['nume'];
                $_SESSION['email_utilizator'] = $utilizator['email'];
                $_SESSION['logat'] = true;
                
                $succes = 'Login reușit! Vă redirectez...';
                header('Refresh: 2; URL=lista_retete.php');
            } else {
                $eroare = 'Email sau parolă incorectă!';
            }
        } catch (\PDOException $e) {
            $eroare = 'Eroare bază de date: ' . $e->getMessage();
        }
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pagina de Autentificare</title>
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
        }
        
        .container-login {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }
        
        .card-login {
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
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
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
        
        .links {
            margin-top: 20px;
            text-align: center;
        }
        
        .links a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            margin: 0 10px;
        }
        
        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container-login">
        <div class="card-login">
            <h1>Login</h1>
            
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
            
            <form method="POST" action="login.php">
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
                        placeholder="Introduceți parola"
                    >
                </div>
                
                <button type="submit">Conectare</button>
            </form>
            
            <div class="links">
                <a href="inregistrare.php">Creare cont</a>
                <a href="resetare_parola.php">Parolă uitată?</a>
            </div>
        </div>
    </div>
</body>
</html>
