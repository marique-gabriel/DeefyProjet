<?php
require_once 'vendor/autoload.php';
use iutnc\deefy\repository\DeefyRepository;

session_start();

DeefyRepository::setConfig(__DIR__ . '/Config.db.ini');
$repository = DeefyRepository::getInstance();

$displayContent = '';

if (!isset($_SESSION['user_id'])) {
    $displayContent = '<div class="access-denied">
        <h2>Accès refusé</h2>
        <p>Vous devez être connecté pour accéder à vos playlists.</p>
        <a href="login.php" class="btn-login">Se connecter</a>
    </div>';
} else {
    $currentUserId = (int)$_SESSION['user_id'];
    
    if (isset($_GET['id'])) {
        $selectedPlaylistId = (int)$_GET['id'];
        $_SESSION['current_playlist_id'] = $selectedPlaylistId;
        
        $displayContent = '<div class="selection-success">
            <p>✓ Playlist sélectionnée avec succès</p>
            <a href="view_playlist.php" class="btn-view">Afficher la playlist</a>
        </div>';
    } else {
        $userPlaylists = $repository->getUserPlaylists($currentUserId);
        
        if (empty($userPlaylists)) {
            $displayContent = '<div class="no-playlists">
                <p>Vous n\'avez pas encore de playlist.</p>
                <a href="create_playlist.php" class="btn-create">Créer ma première playlist</a>
            </div>';
        } else {
            $playlistHTML = '<ul class="playlists-container">';
            
            foreach ($userPlaylists as $playlist) {
                $safeName = htmlspecialchars($playlist['nom'], ENT_QUOTES, 'UTF-8');
                $playlistId = (int)$playlist['id'];
                
                $playlistHTML .= "<li class='playlist-card'>
                    <a href='?id={$playlistId}' class='playlist-name'>{$safeName}</a>
                </li>";
            }
            
            $playlistHTML .= '</ul>';
            
            $displayContent = "<h2>Mes Playlists</h2>
                {$playlistHTML}
                <div class='actions-bar'>
                    <a href='create_playlist.php' class='btn-new'>+ Nouvelle playlist</a>
                </div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Playlists - Deefy</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa; 
            margin: 0; 
            padding: 0; 
        }
        header { 
            background: linear-gradient(90deg, #1e3c72 0%, #2a5298 100%);
            color: white; 
            padding: 1.5rem; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        header h1 { margin: 0; font-size: 1.8rem; }
        nav { margin-top: 0.5rem; }
        nav a { 
            color: white; 
            text-decoration: none; 
            margin-right: 1.5rem; 
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background 0.3s;
        }
        nav a:hover { background: rgba(255,255,255,0.2); }
        main { 
            max-width: 1000px; 
            margin: 3rem auto; 
            padding: 0 2rem; 
        }
        h2 { color: #2c3e50; font-size: 2rem; margin-bottom: 2rem; }
        .access-denied {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
        }
        .btn-login {
            display: inline-block;
            background: #ffc107;
            color: #212529;
            padding: 0.75rem 2rem;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 1rem;
            font-weight: bold;
        }
        .selection-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
        }
        .btn-view {
            display: inline-block;
            background: #28a745;
            color: white;
            padding: 0.75rem 2rem;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 1rem;
        }
        .no-playlists {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .playlists-container {
            list-style: none;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        .playlist-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .playlist-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        }
        .playlist-name {
            color: #2a5298;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: 600;
        }
        .playlist-name:hover {
            text-decoration: underline;
        }
        .actions-bar {
            margin-top: 2rem;
            text-align: center;
        }
        .btn-new, .btn-create {
            display: inline-block;
            background: #28a745;
            color: white;
            padding: 1rem 2rem;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            transition: background 0.3s;
        }
        .btn-new:hover, .btn-create:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <header>
        <h1>Mes Playlists</h1>
        <nav>
            <a href="index.php">Accueil</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="logout.php">Déconnexion</a>
            <?php endif; ?>
        </nav>
    </header>
    
    <main>
        <?php echo $displayContent; ?>
    </main>
</body>
</html>