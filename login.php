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
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(232, 116, 59, 0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
            z-index: 0;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .container-login {
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 1;
        }
        
        .card-login {
            background: var(--white);
            padding: 50px 40px;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(26, 71, 42, 0.15);
            border: 1px solid var(--border-color);
        }
        
        h1 {
            text-align: center;
            color: var(--dark-text);
            margin-bottom: 10px;
            font-size: 32px;
            font-family: 'Playfair Display', serif;
            font-weight: 800;
        }

        .subtitle {
            text-align: center;
            color: var(--light-text);
            margin-bottom: 30px;
            font-size: 14px;
            font-weight: 300;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark-text);
            font-weight: 600;
            font-size: 14px;
        }
        
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(232, 116, 59, 0.1);
        }
        
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-top: 10px;
            box-shadow: 0 8px 20px rgba(26, 71, 42, 0.2);
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(26, 71, 42, 0.3);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            font-size: 14px;
            border-left: 4px solid;
        }
        
        .alert-eroare {
            background-color: #fef1f0;
            color: #92260e;
            border-left-color: var(--accent);
        }
        
        .alert-succes {
            background-color: #f0f9f6;
            color: #1a472a;
            border-left-color: var(--primary);
        }
        
        .links {
            margin-top: 25px;
            text-align: center;
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .links a {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 8px 12px;
            border-radius: 6px;
        }
        
        .links a:hover {
            background-color: var(--light-bg);
            color: var(--accent);
        }

        .create-account {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
            font-size: 14px;
            color: var(--light-text);
        }

        .create-account a {
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
            margin-left: 5px;
        }

        .create-account a:hover {
            color: var(--accent);
        }
    </style>
</head>
<body>
    <div class="container-login">
        <div class="card-login">
            <h1><i class="fas fa-sign-in-alt"></i> Login</h1>
            <p class="subtitle">Intră în contul tău pentru a accesa rețete</p>
            
            <?php if (!empty($eroare)): ?>
                <div class="alert alert-eroare">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($eroare); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($succes)): ?>
                <div class="alert alert-succes">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($succes); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email:</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required 
                        placeholder="exemplu@domeniu.com"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="parola"><i class="fas fa-lock"></i> Parolă:</label>
                    <input 
                        type="password" 
                        id="parola" 
                        name="parola" 
                        required 
                        placeholder="Introduceți parola"
                    >
                </div>
                
                <button type="submit"><i class="fas fa-sign-in-alt"></i> Conectare</button>
            </form>
            
            <div class="links">
                <a href="resetare_parola.php"><i class="fas fa-key"></i> Parolă uitată?</a>
            </div>

            <div class="create-account">
                Nu ai cont? <a href="inregistrare.php">Crează-l acum</a>
            </div>
        </div>
    </div>
</body>
</html>
