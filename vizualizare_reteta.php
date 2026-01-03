<?php
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

// Verificare dacă utilizatorul este logat
if (!($_SESSION['logat'] ?? false)) {
    header('Location: login.php');
    exit;
}

// Obținere ID rețetă din URL
$id_reteta = $_GET['id'] ?? null;

if (!$id_reteta || !is_numeric($id_reteta)) {
    header('Location: lista_retete.php');
    exit;
}

try {
    // Preluare date rețetă
    $sql = "SELECT r.* FROM lista_retete r 
            WHERE r.id = ? AND r.status = 'publicata'";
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
    
    $reteta['autor'] = $autor['nume'];
    
    // Verificare dacă utilizatorul curent este autorul
    $este_autor = ($reteta['id_utilizator'] == $_SESSION['id_utilizator']);
    
    // Verificare dacă rețeta este în favorite
    $sql_favorite = "SELECT COUNT(*) as count FROM favorite WHERE id_utilizator = ? AND id_reteta = ?";
    $stmt_favorite = $pdo->prepare($sql_favorite);
    $stmt_favorite->execute([$_SESSION['id_utilizator'], $id_reteta]);
    $favorite_count = $stmt_favorite->fetch();
    $este_favorita = ($favorite_count['count'] > 0);
} catch (\PDOException $e) {
    die('Eroare bază de date: ' . $e->getMessage());
}

// Funcție pentru formatare dificultate cu culoare
function getDificultateColor($dificultate) {
    $culori = [
        'usoara' => '#28a745',
        'medie' => '#ffc107',
        'grea' => '#dc3545'
    ];
    return $culori[$dificultate] ?? '#6c757d';
}

// Funcție pentru formatare dificultate text
function getDificultateText($dificultate) {
    $texte = [
        'usoara' => 'Ușoară',
        'medie' => 'Medie',
        'grea' => 'Grea'
    ];
    return $texte[$dificultate] ?? $dificultate;
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($reteta['titlu']); ?> - Rețete</title>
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
            transition: color 0.2s;
        }
        
        .header a:hover {
            color: #764ba2;
        }
        
        .container-reteta {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .card-reteta {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        .header-reteta {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px;
            color: white;
        }
        
        .header-reteta h1 {
            font-size: 36px;
            margin-bottom: 15px;
        }
        
        .info-header {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .info-label {
            font-size: 12px;
            opacity: 0.8;
            text-transform: uppercase;
        }
        
        .info-value {
            font-size: 18px;
            font-weight: 600;
        }
        
        .badge-dificultate {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            color: white;
            font-size: 14px;
            font-weight: 600;
            width: fit-content;
        }
        
        .autor-info {
            background: rgba(0, 0, 0, 0.1);
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 14px;
        }
        
        .body-reteta {
            padding: 40px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        
        .descriere {
            font-size: 16px;
            line-height: 1.8;
            color: #555;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .ingrediente-list {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            line-height: 2;
        }
        
        .ingrediente-list div {
            color: #555;
            font-size: 15px;
            padding: 5px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .ingrediente-list div:last-child {
            border-bottom: none;
        }
        
        .ingrediente-list div:before {
            content: "✓ ";
            color: #667eea;
            font-weight: bold;
            margin-right: 10px;
        }
        
        .mod-preparare {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
        }
        
        .pas {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .pas:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .pas-numar {
            display: inline-block;
            background: #667eea;
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            text-align: center;
            line-height: 35px;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .pas-text {
            color: #555;
            font-size: 15px;
            line-height: 1.6;
        }
        
        .pas-content {
            display: flex;
            align-items: flex-start;
        }
        
        .buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
            display: inline-block;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-back {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
        }
        
        .btn-edit {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        
        .btn-favorite {
            background: linear-gradient(135deg, #e91e63 0%, #c2185b 100%);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-favorite.active {
            background: linear-gradient(135deg, #ff6f00 0%, #e65100 100%);
        }
        
        .favorite-icon {
            font-size: 18px;
        }
        
        /* Comentarii și Review */
        .rating-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .rating-stats {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
        }
        
        .rating-mediu {
            font-size: 48px;
            font-weight: bold;
            color: #667eea;
        }
        
        .rating-count {
            font-size: 14px;
            color: #666;
        }
        
        .add-comment-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .add-comment-form h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 18px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .rating-input {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .rating-input input[type="radio"] {
            display: none;
        }
        
        .rating-input label {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background: white;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 0;
        }
        
        .rating-input input[type="radio"]:checked + label {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        #textComentariu {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            resize: vertical;
            min-height: 100px;
            font-size: 14px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .comentarii-list {
            margin-top: 30px;
        }
        
        .comentariu-item {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .comentariu-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .comentariu-autor {
            font-weight: 600;
            color: #333;
        }
        
        .comentariu-rating {
            color: #ffc107;
            font-size: 14px;
        }
        
        .comentariu-data {
            font-size: 12px;
            color: #999;
        }
        
        .comentariu-text {
            color: #555;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        
        .comentariu-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn-delete-comment {
            background: #dc3545;
            padding: 6px 12px;
            font-size: 12px;
            border: none;
            color: white;
            border-radius: 3px;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .btn-delete-comment:hover {
            background: #c82333;
        }
        
        .mesaj-gol {
            text-align: center;
            color: #999;
            padding: 20px;
            font-style: italic;
        }
        
        .loading {
            text-align: center;
            color: #999;
        }
        
        @media (max-width: 768px) {
            .header-reteta {
                padding: 25px;
            }
            
            .header-reteta h1 {
                font-size: 28px;
            }
            
            .info-header {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .body-reteta {
                padding: 20px;
            }
            
            .section h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rețete</h1>
        <div>
            <a href="favorite.php" style="margin-right: 20px;">Favorite</a>
            <a href="profil.php" style="margin-right: 20px;">Profilul Meu</a>
            <a href="logout.php">Deconectare</a>
        </div>
    </div>
    
    <div class="container-reteta">
        <div class="card-reteta">
            <div class="header-reteta">
                <h1><?php echo htmlspecialchars($reteta['titlu']); ?></h1>
                
                <div class="info-header">
                    <div class="info-item">
                        <span class="info-label">Timp Preparare</span>
                        <span class="info-value"><?php echo $reteta['timp_preparare']; ?> minute</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Porții</span>
                        <span class="info-value"><?php echo $reteta['portii']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Dificultate</span>
                        <span class="badge-dificultate" style="background-color: <?php echo getDificultateColor($reteta['dificultate']); ?>">
                            <?php echo getDificultateText($reteta['dificultate']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="autor-info">
                    Autor: <strong><?php echo htmlspecialchars($reteta['autor']); ?></strong>
                    <br>
                    Publicat: <?php echo date('d.m.Y', strtotime($reteta['data_creare'])); ?>
                </div>
            </div>
            
            <div class="body-reteta">
                <div class="section">
                    <h2>Descriere</h2>
                    <div class="descriere">
                        <?php echo nl2br(htmlspecialchars($reteta['descriere'])); ?>
                    </div>
                </div>
                
                <div class="section">
                    <h2>Ingrediente</h2>
                    <div class="ingrediente-list">
                        <?php
                        $ingrediente_arr = array_filter(array_map('trim', explode("\n", $reteta['ingrediente'])));
                        foreach ($ingrediente_arr as $ingrediente):
                        ?>
                            <div><?php echo htmlspecialchars($ingrediente); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="section">
                    <h2>Mod de Preparare</h2>
                    <div class="mod-preparare">
                        <?php
                        $pasi_arr = array_filter(array_map('trim', explode("\n", $reteta['mod_preparare'])));
                        $pas_numar = 1;
                        foreach ($pasi_arr as $pas):
                        ?>
                            <div class="pas">
                                <div class="pas-content">
                                    <span class="pas-numar"><?php echo $pas_numar; ?></span>
                                    <span class="pas-text"><?php echo htmlspecialchars($pas); ?></span>
                                </div>
                            </div>
                        <?php
                            $pas_numar++;
                        endforeach;
                        ?>
                    </div>
                </div>
                
                <div class="section">
                    <h2>Comentarii și Review-uri</h2>
                    
                    <div class="rating-section">
                        <div class="rating-stats">
                            <span class="rating-mediu" id="ratingMediu">-</span>
                            <span class="rating-count" id="totalRating">0 review-uri</span>
                        </div>
                    </div>
                    
                    <div class="add-comment-form">
                        <h3>Adauga un review</h3>
                        <form id="formComentariu" onsubmit="adaugaComentariu(event, <?php echo $id_reteta; ?>)">
                            <div class="form-group">
                                <label>Rating:</label>
                                <div class="rating-input">
                                    <input type="radio" name="rating" value="5" id="star5" required>
                                    <label for="star5">★★★★★ Excelent</label>
                                    
                                    <input type="radio" name="rating" value="4" id="star4">
                                    <label for="star4">★★★★ Bun</label>
                                    
                                    <input type="radio" name="rating" value="3" id="star3">
                                    <label for="star3">★★★ Mediu</label>
                                    
                                    <input type="radio" name="rating" value="2" id="star2">
                                    <label for="star2">★★ Slab</label>
                                    
                                    <input type="radio" name="rating" value="1" id="star1">
                                    <label for="star1">★ Foarte Slab</label>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="textComentariu">Comentariu:</label>
                                <textarea id="textComentariu" name="text" placeholder="Spune-ne parerea ta despre rețetă..." required minlength="5" maxlength="500"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-submit">Trimite Review</button>
                        </form>
                    </div>
                    
                    <div id="comentariiContainer" class="comentarii-list">
                        <p class="loading">Se încarcă comentarii...</p>
                    </div>
                </div>
                
                <div class="buttons">
                    <a href="lista_retete.php" class="btn btn-back">Înapoi la Lista</a>
                    <button type="button" id="btnFavorite" class="btn btn-favorite <?php echo $este_favorita ? 'active' : ''; ?>" onclick="toggleFavorite(<?php echo $id_reteta; ?>)">
                        <span class="favorite-icon">♥</span>
                        <span id="favoriteText"><?php echo $este_favorita ? 'Șters din Favorite' : 'Adauga la Favorite'; ?></span>
                    </button>
                    <?php if ($este_autor): ?>
                        <a href="editeaza_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn btn-edit">Editează</a>
                        <a href="sterge_reteta.php?id=<?php echo $reteta['id']; ?>" class="btn btn-delete" onclick="return confirm('Sigur ștergi rețeta?');">Șterge</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
<script>
function toggleFavorite(idReteta) {
    const btn = document.getElementById('btnFavorite');
    const isFavorite = btn.classList.contains('active');
    const actiune = isFavorite ? 'sterge' : 'adauga';
    
    fetch('manage_favorite.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id_reteta=' + idReteta + '&actiune=' + actiune
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            btn.classList.toggle('active');
            const text = btn.classList.contains('active') ? 'Șters din Favorite' : 'Adauga la Favorite';
            document.getElementById('favoriteText').textContent = text;
        } else {
            alert('Eroare: ' + (data.message || 'Nu s-a putut actualiza favoritul'));
        }
    })
    .catch(error => {
        console.error('Eroare:', error);
        alert('Eroare la conectare');
    });
}

// Încarcă comentarii la pagină load
document.addEventListener('DOMContentLoaded', function() {
    incarcarComentarii(<?php echo $id_reteta; ?>);
});

// Adauga comentariu
function adaugaComentariu(event, idReteta) {
    event.preventDefault();
    
    const rating = document.querySelector('input[name="rating"]:checked').value;
    const text = document.getElementById('textComentariu').value;
    
    const formData = new FormData();
    formData.append('id_reteta', idReteta);
    formData.append('actiune', 'adauga');
    formData.append('rating', rating);
    formData.append('text', text);
    
    fetch('manage_comments.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Review adăugat cu succes!');
            document.getElementById('formComentariu').reset();
            incarcarComentarii(idReteta);
        } else {
            alert('Eroare: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Eroare:', error);
        alert('Eroare la conectare');
    });
}

// Încarcă comentarii
function incarcarComentarii(idReteta) {
    const formData = new FormData();
    formData.append('id_reteta', idReteta);
    formData.append('actiune', 'incarca');
    
    fetch('manage_comments.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const container = document.getElementById('comentariiContainer');
        
        if (data.success) {
            // Actualizează rating-ul mediu
            const ratingMediu = data.rating_mediu > 0 ? data.rating_mediu + '/5' : '-';
            document.getElementById('ratingMediu').textContent = ratingMediu;
            document.getElementById('totalRating').textContent = data.total_rating + ' review-uri';
            
            if (data.comentarii.length === 0) {
                container.innerHTML = '<p class="mesaj-gol">Nu sunt comentarii încă. Fii primul care să comenteze!</p>';
                return;
            }
            
            let html = '';
            data.comentarii.forEach(comentariu => {
                const stele = '★'.repeat(comentariu.rating) + '☆'.repeat(5 - comentariu.rating);
                const data_creare = new Date(comentariu.data_creare).toLocaleDateString('ro-RO');
                
                html += `
                    <div class="comentariu-item">
                        <div class="comentariu-header">
                            <div>
                                <div class="comentariu-autor">${comentariu.nume}</div>
                                <div class="comentariu-rating">${stele}</div>
                                <div class="comentariu-data">${data_creare}</div>
                            </div>
                        </div>
                        <div class="comentariu-text">${comentariu.text}</div>
                        <div class="comentariu-actions">
                            <button class="btn-delete-comment" onclick="stergeComentariu(${comentariu.id}, ${idReteta})">Șterge</button>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        } else {
            container.innerHTML = '<p class="mesaj-gol">Eroare la încărcarea comentariilor</p>';
        }
    })
    .catch(error => {
        console.error('Eroare:', error);
    });
}

// Șterge comentariu
function stergeComentariu(idComentariu, idReteta) {
    if (!confirm('Sigur ștergi comentariul?')) return;
    
    const formData = new FormData();
    formData.append('id_reteta', idReteta);
    formData.append('actiune', 'sterge');
    formData.append('id_comentariu', idComentariu);
    
    fetch('manage_comments.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            incarcarComentarii(idReteta);
        } else {
            alert('Eroare: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Eroare:', error);
        alert('Eroare la conectare');
    });
}
</script>
</html>
