<?php
require_once 'vendor/autoload.php';
use iutnc\deefy\repository\DeefyRepository;

session_start();

DeefyRepository::setConfig(__DIR__ . '/Config.db.ini');
$repository = DeefyRepository::getInstance();

$pageContent = '';
$messageDisplay = '';

$userIsAuthenticated = isset($_SESSION['user_id']);
$playlistIsSelected = isset($_SESSION['current_playlist_id']);

if (!$userIsAuthenticated || !$playlistIsSelected) {
    $pageContent = '<div class="access-error">
        <h2>Accès refusé</h2>
        <p>Vous devez être connecté et avoir sélectionné une playlist.</p>
        <a href="login.php" class="btn">Se connecter</a>
    </div>';
} else {
    $currentPlaylistId = (int)$_SESSION['current_playlist_id'];
    $availableTracks = $repository->getAllTracks();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['track_id'])) {
        $selectedTrackId = (int)$_POST['track_id'];
        
        if ($selectedTrackId > 0) {
            $repository->addTrackToPlaylist($currentPlaylistId, $selectedTrackId);
            $messageDisplay = '<div class="success-msg">
                <p>✓ La piste a été ajoutée avec succès !</p>
                <a href="view_playlist.php" class="btn-success">Voir la playlist</a>
            </div>';
        }
    }
    
    if (empty($messageDisplay)) {
        $selectOptions = '<option value="">-- Sélectionnez une piste --</option>';
        
        foreach ($availableTracks as $track) {
            $trackId = $track['id'];
            $trackTitle = htmlspecialchars($track['titre'], ENT_QUOTES, 'UTF-8');
            $trackArtist = !empty($track['artist']) 
                ? ' - ' . htmlspecialchars($track['artist'], ENT_QUOTES, 'UTF-8') 
                : '';
            
            $selectOptions .= "<option value='{$trackId}'>{$trackTitle}{$trackArtist}</option>";
        }
        
        $pageContent = "<form method='post' action='add_track.php' class='track-form'>
            <div class='form-field'>
                <label for='track_id'>Choisir une piste :</label>
                <select id='track_id' name='track_id' required>
                    {$selectOptions}
                </select>
                <small>Sélectionnez la piste que vous souhaitez ajouter</small>
            </div>
            
            <div class='form-actions'>
                <button type='submit' class='btn-submit'>Ajouter à la playlist</button>
                <a href='view_playlist.php' class='btn-back'>Annuler</a>
            </div>
        </form>";
    } else {
        $pageContent = $messageDisplay;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une Piste - Deefy</title>
    <style>
        * { box-sizing: border-box; }
        body { 
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(to right, #4facfe 0%, #00f2fe 100%);
            margin: 0; 
            padding: 0;
            min-height: 100vh;
        }
        header { 
            background: rgba(0,0,0,0.25);
            color: white; 
            padding: 1.5rem 2rem;
            backdrop-filter: blur(10px);
        }
        header h1 { margin: 0; font-size: 2rem; }
        nav { margin-top: 0.75rem; }
        nav a { 
            color: white; 
            text-decoration: none; 
            margin-right: 1.5rem;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background 0.3s;
        }
        nav a:hover { background: rgba(255,255,255,0.2); }
        main { 
            max-width: 650px; 
            margin: 4rem auto; 
            padding: 0 2rem;
        }
        .access-error {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 15px 50px rgba(0,0,0,0.2);
        }
        .access-error h2 { color: #e74c3c; margin-top: 0; }
        .btn {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 0.85rem 2rem;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 1rem;
            font-weight: 600;
        }
        .success-msg {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 15px 50px rgba(0,0,0,0.2);
        }
        .success-msg p {
            color: #27ae60;
            font-size: 1.3rem;
            font-weight: 600;
            margin: 0 0 1.5rem 0;
        }
        .btn-success {
            display: inline-block;
            background: #27ae60;
            color: white;
            padding: 1rem 2.5rem;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.3s;
        }
        .btn-success:hover {
            background: #229954;
        }
        .track-form {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.2);
        }
        .form-field {
            margin-bottom: 2.5rem;
        }
        label {
            display: block;
            margin-bottom: 1rem;
            color: #2c3e50;
            font-weight: 700;
            font-size: 1.2rem;
        }
        select {
            width: 100%;
            padding: 1rem;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
            background: white;
            cursor: pointer;
            transition: border-color 0.3s;
        }
        select:focus {
            outline: none;
            border-color: #4facfe;
        }
        small {
            display: block;
            margin-top: 0.75rem;
            color: #7f8c8d;
            font-size: 0.95rem;
        }
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        .btn-submit {
            background: linear-gradient(to right, #4facfe 0%, #00f2fe 100%);
            color: white;
            padding: 1rem 2.5rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.3s;
        }
        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(79, 172, 254, 0.4);
        }
        .btn-back {
            background: #95a5a6;
            color: white;
            padding: 1rem 2.5rem;
            text-decoration: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            transition: background 0.3s;
        }
        .btn-back:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <header>
        <h1>Ajouter une Piste</h1>
        <nav>
            <a href="index.php">Accueil</a>
            <a href="playlists.php">Playlists</a>
            <a href="view_playlist.php">Playlist courante</a>
        </nav>
    </header>
    
    <main>
        <?php echo $pageContent; ?>
    </main>
</body>
</html>