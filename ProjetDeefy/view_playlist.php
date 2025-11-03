<?php
require_once 'vendor/autoload.php';
use iutnc\deefy\repository\DeefyRepository;

session_start();

DeefyRepository::setConfig(__DIR__ . '/Config.db.ini');
$repository = DeefyRepository::getInstance();

$pageContent = '';

$isAuthenticated = isset($_SESSION['user_id']);
$hasCurrentPlaylist = isset($_SESSION['current_playlist_id']);

if (!$isAuthenticated) {
    $pageContent = '<div class="error-box">
        <h2>Accès non autorisé</h2>
        <p>Vous devez être connecté pour voir une playlist.</p>
        <a href="login.php" class="btn">Se connecter</a>
    </div>';
} elseif (!$hasCurrentPlaylist) {
    $pageContent = '<div class="warning-box">
        <h2>Aucune playlist sélectionnée</h2>
        <p>Veuillez d\'abord sélectionner une playlist à afficher.</p>
        <a href="playlists.php" class="btn">Voir mes playlists</a>
    </div>';
} else {
    $playlistId = (int)$_SESSION['current_playlist_id'];
    $userId = (int)$_SESSION['user_id'];
    
    // Vérification des droits
    $isOwner = $repository->checkPlaylistOwner($playlistId, $userId);
    
    if (!$isOwner) {
        $pageContent = '<div class="error-box">
            <h2>Accès refusé</h2>
            <p>Vous n\'êtes pas autorisé à voir cette playlist.</p>
            <a href="playlists.php" class="btn">Retour à mes playlists</a>
        </div>';
    } else {
        $playlist = $repository->findPlaylistById($playlistId);
        $tracks = $repository->getPlaylistTracks($playlistId);
        
        $playlistName = htmlspecialchars($playlist->nom, ENT_QUOTES, 'UTF-8');
        $trackCount = count($tracks);
        
        $totalDuration = 0;
        $tracksHTML = '';
        
        if ($trackCount === 0) {
            $tracksHTML = '<div class="empty-tracks">
                <p>Cette playlist ne contient aucune piste.</p>
                <a href="add_track.php" class="btn-add">Ajouter des pistes</a>
            </div>';
        } else {
            $tracksHTML = '<ol class="tracks-list">';
            
            foreach ($tracks as $track) {
                $totalDuration += $track['duree'];
                
                $trackTitle = htmlspecialchars($track['titre'], ENT_QUOTES, 'UTF-8');
                $trackArtist = !empty($track['artist']) ? htmlspecialchars($track['artist'], ENT_QUOTES, 'UTF-8') : 'Artiste inconnu';
                $trackDuration = $track['duree'];
                
                $minutes = floor($trackDuration / 60);
                $seconds = $trackDuration % 60;
                $durationFormatted = sprintf("%d:%02d", $minutes, $seconds);
                
                $tracksHTML .= "<li class='track-item'>
                    <div class='track-info'>
                        <span class='track-title'>{$trackTitle}</span>
                        <span class='track-artist'>{$trackArtist}</span>
                    </div>
                    <span class='track-duration'>{$durationFormatted}</span>
                </li>";
            }
            
            $tracksHTML .= '</ol>';
        }
        
        $totalMinutes = floor($totalDuration / 60);
        $totalSeconds = $totalDuration % 60;
        $totalFormatted = sprintf("%d min %02d sec", $totalMinutes, $totalSeconds);
        
        $pageContent = "<div class='playlist-header'>
            <h2>{$playlistName}</h2>
            <div class='playlist-stats'>
                <span class='stat'><strong>{$trackCount}</strong> piste(s)</span>
                <span class='stat'>Durée totale : <strong>{$totalFormatted}</strong></span>
            </div>
        </div>
        
        {$tracksHTML}
        
        <div class='actions'>
            <a href='add_track.php' class='btn-action'>Ajouter une piste</a>
            <a href='playlists.php' class='btn-action secondary'>Retour aux playlists</a>
        </div>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Affichage Playlist - Deefy</title>
    <style>
        * { box-sizing: border-box; }
        body { 
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(to bottom, #ece9e6, #ffffff);
            margin: 0; 
            padding: 0;
            min-height: 100vh;
        }
        header { 
            background: #1a1a2e;
            color: white; 
            padding: 1.5rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        header h1 { margin: 0; font-size: 1.6rem; }
        nav { margin-top: 0.75rem; }
        nav a { 
            color: #16c79a; 
            text-decoration: none; 
            margin-right: 1.5rem;
            font-weight: 500;
        }
        nav a:hover { color: #0f7864; }
        main { 
            max-width: 900px; 
            margin: 3rem auto; 
            padding: 0 2rem;
        }
        .error-box, .warning-box {
            background: white;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        .error-box { border-left: 4px solid #e74c3c; }
        .warning-box { border-left: 4px solid #f39c12; }
        .btn {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 0.75rem 2rem;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 1rem;
        }
        .playlist-header {
            background: white;
            padding: 2rem;
            border-radius: 12px 12px 0 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .playlist-header h2 {
            margin: 0 0 1rem 0;
            color: #1a1a2e;
            font-size: 2rem;
        }
        .playlist-stats {
            display: flex;
            gap: 2rem;
            color: #666;
        }
        .stat { font-size: 1rem; }
        .tracks-list {
            list-style: none;
            padding: 0;
            margin: 0;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .track-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 2rem;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
        }
        .track-item:hover {
            background: #f8f9fa;
        }
        .track-item:last-child {
            border-bottom: none;
        }
        .track-info {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .track-title {
            font-weight: 600;
            color: #1a1a2e;
            font-size: 1.1rem;
        }
        .track-artist {
            color: #666;
            font-size: 0.95rem;
        }
        .track-duration {
            color: #999;
            font-weight: 500;
        }
        .empty-tracks {
            background: white;
            padding: 3rem 2rem;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .btn-add {
            display: inline-block;
            background: #16c79a;
            color: white;
            padding: 0.75rem 2rem;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 1rem;
        }
        .actions {
            background: white;
            padding: 2rem;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        .btn-action {
            display: inline-block;
            background: #16c79a;
            color: white;
            padding: 0.85rem 2rem;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            transition: background 0.3s;
        }
        .btn-action:hover {
            background: #0f7864;
        }
        .btn-action.secondary {
            background: #95a5a6;
        }
        .btn-action.secondary:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <header>
        <h1>Affichage de la Playlist</h1>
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