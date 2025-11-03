<?php
require_once 'vendor/autoload.php';
require_once 'MiseEnPage/rendu.php';

use iutnc\deefy\repository\DeefyRepository;
use iutnc\deefy\audio\lists\Playlist;

session_start();

DeefyRepository::setConfig(__DIR__ . '/Config.db.ini');
$repository = DeefyRepository::getInstance();

$pageContent = '';
$isUserAuthenticated = isset($_SESSION['user_id']);

if (!$isUserAuthenticated) {
    $pageContent = '<div class="alert-info">
        <h2>Authentification requise</h2>
        <p>Veuillez vous connecter pour accéder à vos playlists.</p>
        <a href="login.php" class="btn-primary">Se connecter</a>
    </div>';
} else {
    $userId = (int)$_SESSION['user_id'];
    $userPlaylists = $repository->getUserPlaylists($userId);
    
    $playlistItems = '';
    foreach ($userPlaylists as $playlistData) {
        $playlistName = htmlspecialchars($playlistData['nom'], ENT_QUOTES, 'UTF-8');
        $playlistId = $playlistData['id'];
        $playlistItems .= "<li class='playlist-item'>
            <a href='playlists.php?id={$playlistId}' class='playlist-link'>{$playlistName}</a>
        </li>";
    }
    
    $activePlaylistSection = '';
    $currentPlaylistId = $_SESSION['current_playlist_id'] ?? null;
    
    if ($currentPlaylistId !== null) {
        $activePlaylist = $repository->findPlaylistById($currentPlaylistId);
        $currentName = htmlspecialchars($activePlaylist->nom, ENT_QUOTES, 'UTF-8');
        
        $activePlaylistSection = "<div class='current-playlist'>
            <h3>Playlist active</h3>
            <p><strong>{$currentName}</strong></p>
            <div class='actions'>
                <a href='view_playlist.php' class='btn'>Afficher</a>
                <a href='add_track.php' class='btn'>Ajouter une piste</a>
            </div>
        </div>";
    }
    
    $pageContent = "<section class='welcome'>
        <h2>Bienvenue sur Deefy !</h2>
    </section>
    
    <section class='playlists'>
        <h3>Vos playlists</h3>
        <ul class='playlist-list'>{$playlistItems}</ul>
        <a href='create_playlist.php' class='btn-create'>Créer une nouvelle playlist</a>
    </section>
    
    {$activePlaylistSection}";
}

$renderer = new Rendu();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deefy - Accueil</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f5f5f5; }
        nav { background: #2c3e50; color: white; padding: 1rem; }
        nav a { color: white; text-decoration: none; margin: 0 1rem; }
        nav a:hover { text-decoration: underline; }
        main { max-width: 1200px; margin: 2rem auto; padding: 0 1rem; }
        .alert-info { background: #3498db; color: white; padding: 2rem; border-radius: 8px; text-align: center; }
        .btn-primary, .btn, .btn-create { 
            display: inline-block; 
            padding: 0.75rem 1.5rem; 
            background: #3498db; 
            color: white; 
            text-decoration: none; 
            border-radius: 4px; 
            margin: 0.5rem 0; 
        }
        .btn-create { background: #27ae60; }
        .playlist-list { list-style: none; padding: 0; }
        .playlist-item { margin: 0.5rem 0; }
        .playlist-link { color: #2980b9; font-size: 1.1rem; }
        .current-playlist { background: #ecf0f1; padding: 1.5rem; border-radius: 8px; margin-top: 2rem; }
        .actions { margin-top: 1rem; }
    </style>
</head>
<body>
    <nav>
        <h1>Deefy</h1>
        <a href="index.php">Accueil</a>
        <?php if ($isUserAuthenticated): ?>
            <a href="playlists.php">Mes Playlists</a>
            <a href="logout.php">Déconnexion</a>
        <?php else: ?>
            <a href="login.php">Connexion</a>
            <a href="register.php">Inscription</a>
        <?php endif; ?>
    </nav>
    
    <main>
        <?php echo $pageContent; ?>
    </main>
    
    <?php $renderer->footer(); ?>
</body>
</html>