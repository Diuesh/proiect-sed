<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

$eroare = '';
$succes = '';
$etapa = 1; // Etapa 1: introducere email, Etapa 2: introducere cod și noua parolă

// Procesare formular etapa 1 - Trimitere cod la email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['etapa1'])) {
    $email = $_POST['email'] ?? '';
    
    if (empty($email)) {
        $eroare = 'Email-ul este obligatoriu!';
    } else {
        try {
            // Verificare dacă email-ul există în baza de date
            $sql = "SELECT id FROM utilizatori WHERE email = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email]);
            $utilizator = $stmt->fetch();
            
            if ($utilizator) {
                // Genrare cod de resetare (6 caractere aleatoare)
                $cod_resetare = strtoupper(bin2hex(random_bytes(3)));
                $expirare = date('Y-m-d H:i:s', strtotime('+30 minutes'));
                
                // Salvare cod în sesiune (pentru demo, fără email real)
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_cod'] = $cod_resetare;
                $_SESSION['reset_expirare'] = $expirare;
                $_SESSION['reset_user_id'] = $utilizator['id'];
                
                $succes = "Un cod de resetare a fost generat: <strong>$cod_resetare</strong><br>";
                $succes .= "Codul este valid pentru 30 de minute. Introduceti codul mai jos.";
                $etapa = 2;
            } else {
                $eroare = 'Email-ul nu a fost găsit în sistem!';
            }
        } catch (\PDOException $e) {
            $eroare = 'Eroare bază de date: ' . $e->getMessage();
        }
    }
}

// Procesare formular etapa 2 - Resetare parolă
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['etapa2'])) {
    $cod = $_POST['cod'] ?? '';
    $parola_noua = $_POST['parola_noua'] ?? '';
    $parola_confirmare = $_POST['parola_confirmare'] ?? '';
    
    // Verificare dacă avem datele de resetare în sesiune
    if (!isset($_SESSION['reset_cod']) || !isset($_SESSION['reset_user_id'])) {
        $eroare = 'Sesiune expirat. Vă rugăm să reincepeti procesul.';
        $etapa = 1;
    } else {
        // Validare date
        if (empty($cod) || empty($parola_noua) || empty($parola_confirmare)) {
            $eroare = 'Toate câmpurile sunt obligatorii!';
            $etapa = 2;
        } elseif ($cod !== $_SESSION['reset_cod']) {
            $eroare = 'Cod incorect!';
            $etapa = 2;
        } elseif (strlen($parola_noua) < 6) {
            $eroare = 'Parola trebuie să aibă cel puțin 6 caractere!';
            $etapa = 2;
        } elseif ($parola_noua !== $parola_confirmare) {
            $eroare = 'Parolele nu se potrivesc!';
            $etapa = 2;
        } else {
            // Verificare expirare cod
            $acum = date('Y-m-d H:i:s');
            if ($acum > $_SESSION['reset_expirare']) {
                $eroare = 'Codul a expirat. Vă rugăm să reincepeti procesul.';
                // Curățare sesiune
                unset($_SESSION['reset_cod']);
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_expirare']);
                unset($_SESSION['reset_user_id']);
                $etapa = 1;
            } else {
                try {
                    // Actualizare parolă
                    $parola_hash = password_hash($parola_noua, PASSWORD_DEFAULT);
                    $sql = "UPDATE utilizatori SET parola = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$parola_hash, $_SESSION['reset_user_id']]);
                    
                    // Curățare sesiune
                    unset($_SESSION['reset_cod']);
                    unset($_SESSION['reset_email']);
                    unset($_SESSION['reset_expirare']);
                    unset($_SESSION['reset_user_id']);
                    
                    $succes = 'Parola a fost resetată cu succes! Vă redirectez la login...';
                    header('Refresh: 2; URL=login.php');
                } catch (\PDOException $e) {
                    $eroare = 'Eroare bază de date: ' . $e->getMessage();
                    $etapa = 2;
                }
            }
        }
    }
}

// Determinare etapa în funcție de sesiune
if (isset($_SESSION['reset_cod'])) {
    $etapa = 2;
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resetare Parolă</title>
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

        .container {
            background: var(--white);
            padding: 50px 40px;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(26, 71, 42, 0.15);
            max-width: 420px;
            width: 100%;
            position: relative;
            z-index: 1;
            border: 1px solid var(--border-color);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: var(--dark-text);
            font-size: 32px;
            margin-bottom: 8px;
            font-family: 'Playfair Display', serif;
            font-weight: 800;
        }

        .header p {
            color: var(--light-text);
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

        input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        input:focus {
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

        .info-box {
            background-color: #f0f4ff;
            border-left: 4px solid var(--primary);
            padding: 12px 16px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 13px;
            color: var(--primary);
            font-weight: 500;
        }

        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            gap: 10px;
        }

        .step {
            flex: 1;
            text-align: center;
            padding: 12px;
            background-color: var(--light-bg);
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: var(--light-text);
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .step.active {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: var(--white);
            border-color: var(--primary);
        }

        .links {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        .links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .links a:hover {
            color: var(--accent);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-key"></i> Resetare Parolă</h1>
            <p>Recuperează-ți accesul la cont</p>
        </div>

        <!-- Indicator etape -->
        <div class="step-indicator">
            <div class="step <?php echo $etapa === 1 ? 'active' : ''; ?>">
                <i class="fas fa-envelope"></i> Email
            </div>
            <div class="step <?php echo $etapa === 2 ? 'active' : ''; ?>">
                <i class="fas fa-lock"></i> Cod & Parolă
            </div>
        </div>

        <!-- Afișare eroare -->
        <?php if (!empty($eroare)): ?>
            <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $eroare; ?></div>
        <?php endif; ?>

        <!-- Afișare succes -->
        <?php if (!empty($succes)): ?>
            <div class="success"><i class="fas fa-check-circle"></i> <?php echo $succes; ?></div>
        <?php endif; ?>

        <!-- ETAPA 1: Introducere Email -->
        <?php if ($etapa === 1): ?>
            <form method="POST">
                <div class="info-box">
                    <i class="fas fa-info-circle"></i> Introdu email-ul tău și vom genera un cod de resetare.
                </div>

                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Adresa de Email:</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required 
                        placeholder="exemplu@domeniu.com"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>

                <button type="submit" name="etapa1"><i class="fas fa-arrow-right"></i> Generează Cod</button>

                <div class="links">
                    <a href="login.php"><i class="fas fa-arrow-left"></i> Înapoi la Login</a>
                </div>
            </form>
        <?php endif; ?>

        <!-- ETAPA 2: Introducere Cod și Noua Parolă -->
        <?php if ($etapa === 2): ?>
            <form method="POST">
                <div class="info-box">
                    <i class="fas fa-info-circle"></i> Am generat un cod. Introdu codul și noua parolă mai jos.
                </div>

                <div class="form-group">
                    <label for="cod"><i class="fas fa-hashtag"></i> Cod de Resetare:</label>
                    <input 
                        type="text" 
                        id="cod" 
                        name="cod" 
                        required 
                        placeholder="Codul primit"
                        autocomplete="off"
                    >
                </div>

                <div class="form-group">
                    <label for="parola_noua"><i class="fas fa-lock"></i> Parolă Nouă:</label>
                    <input 
                        type="password" 
                        id="parola_noua" 
                        name="parola_noua" 
                        required 
                        placeholder="Min. 6 caractere"
                    >
                </div>

                <div class="form-group">
                    <label for="parola_confirmare"><i class="fas fa-lock"></i> Confirmare Parolă:</label>
                    <input 
                        type="password" 
                        id="parola_confirmare" 
                        name="parola_confirmare" 
                        required 
                        placeholder="Confirmă parola"
                    >
                </div>

                <button type="submit" name="etapa2"><i class="fas fa-check"></i> Resetează Parolă</button>

                <div class="links">
                    <a href="login.php"><i class="fas fa-arrow-left"></i> Înapoi la Login</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
