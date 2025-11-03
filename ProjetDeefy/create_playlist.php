<?php
require_once 'vendor/autoload.php';
use iutnc\deefy\repository\DeefyRepository;
use iutnc\deefy\audio\lists\Playlist;

session_start();

DeefyRepository::setConfig(__DIR__ . '/Config.db.ini');
$repository = DeefyRepository::getInstance();

$errorMessage = '';
$pageContent = '';

if (!isset($_SESSION['user_id'])) {
    $pageContent = '<div class="auth-required">
        <h2>Authentification requise</h2>
        <p>Vous devez être connecté pour créer une playlist.</p>
        <a href="login.php" class="btn">Se connecter</a>
    </div>';
} else {
    $authenticatedUserId = (int)$_SESSION['user_id'];
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $playlistName = isset($_POST['nom']) ? trim($_POST['nom']) : '';
        
        if (empty($playlistName)) {
            $errorMessage = 'Le nom de la playlist ne peut pas être vide.';
        } else {
            $newPlaylist = new Playlist($playlistName);
            $repository->saveEmptyPlaylist($newPlaylist, $authenticatedUserId);
            
            $createdPlaylistId = $newPlaylist->getID();
            $_SESSION['current_playlist_id'] = $createdPlaylistId;
            
            $safeName = htmlspecialchars($playlistName, ENT_QUOTES, 'UTF-8');
            $pageContent = "<div class='success-creation'>
                <h2>✓ Playlist créée !</h2>
                <p>La playlist <strong>{$safeName}</strong> a été créée avec succès.</p>
                <div class='next-actions'>
                    <a href='view_playlist.php' class='btn-view'>Voir la playlist</a>
                    <a href='add_track.php' class='btn-add'>Ajouter des pistes</a>
                </div>
            </div>";
        }
    }
    
    if (empty($pageContent)) {
        $errorDisplay = !empty($errorMessage) 
            ? "<div class='error-alert'>{$errorMessage}</div>" 
            : '';
        
        $pageContent = "{$errorDisplay}
        <form method='post' action='create_playlist.php' class='creation-form'>
            <div class='form-group'>
                <label for='nom'>Nom de la playlist :</label>
                <input type='text' 
                       id='nom' 
                       name='nom' 
                       required 
                       placeholder='Ex: Mes morceaux préférés' 
                       autofocus 
                       maxlength='100'
                       value='" . (isset($_POST['nom']) ? htmlspecialchars($_POST['nom'], ENT_QUOTES, 'UTF-8') : '') . "'>
                <small>Maximum 100 caractères</small>
            </div>
            
            <div class='form-buttons'>
                <button type='submit' class='btn-create'>Créer la playlist</button>
                <a href='playlists.php' class='btn-cancel'>Annuler</a>
            </div>
        </form>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une Playlist - Deefy</title>
    <style>
        * { box-sizing: border-box; }
        body { 
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0; 
            padding: 0;
            min-height: 100vh;
        }
        header { 
            background: rgba(0,0,0,0.2);
            color: white; 
            padding: 1.5rem 2rem;
        }
        header h1 { margin: 0; font-size: 1.8rem; }
        nav { margin-top: 0.5rem; }
        nav a { 
            color: #fff; 
            text-decoration: none; 
            margin-right: 1.5rem;
            opacity: 0.9;
        }
        nav a:hover { opacity: 1; text-decoration: underline; }
        main { 
            max-width: 600px; 
            margin: 3rem auto; 
            padding: 0 2rem;
        }
        .auth-required {
            background: white;
            padding: 3rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .auth-required h2 { color: #e74c3c; margin-top: 0; }
        .btn {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 0.75rem 2rem;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 1rem;
        }
        .success-creation {
            background: white;
            padding: 3rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .success-creation h2 { color: #27ae60; margin-top: 0; }
        .next-actions {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        .btn-view {
            background: #3498db;
            color: white;
            padding: 0.85rem 2rem;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
        }
        .btn-add {
            background: #27ae60;
            color: white;
            padding: 0.85rem 2rem;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
        }
        .error-alert {
            background: #fee;
            border-left: 4px solid #e74c3c;
            color: #c0392b;
            padding: 1rem;
            margin-bottom: 2rem;
            border-radius: 4px;
        }
        .creation-form {
            background: white;
            padding: 3rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .form-group {
            margin-bottom: 2rem;
        }
        label {
            display: block;
            margin-bottom: 0.75rem;
            color: #2c3e50;
            font-weight: 600;
            font-size: 1.1rem;
        }
        input[type="text"] {
            width: 100%;
            padding: 1rem;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        small {
            display: block;
            margin-top: 0.5rem;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        .form-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        .btn-create {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .btn-create:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        .btn-cancel {
            background: #95a5a6;
            color: white;
            padding: 1rem 2.5rem;
            text-decoration: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            transition: background 0.3s;
        }
        .btn-cancel:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <header>
        <h1>Créer une Playlist</h1>
        <nav>
            <a href="index.php">Accueil</a>
            <a href="playlists.php">Mes Playlists</a>
        </nav>
    </header>
    
    <main>
        <?php echo $pageContent; ?>
    </main>
</body>
</html>