<?php
require_once 'vendor/autoload.php';
use iutnc\deefy\repository\DeefyRepository;

session_start();

DeefyRepository::setConfig(__DIR__ . '/Config.db.ini');
$repository = DeefyRepository::getInstance();

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userEmail = isset($_POST['email']) ? filter_var($_POST['email'], FILTER_SANITIZE_EMAIL) : '';
    $inputPassword = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($userEmail) || empty($inputPassword)) {
        $errorMessage = 'Veuillez remplir tous les champs.';
    } else {
        $storedPasswordHash = $repository->getHashUser($userEmail);
        
        if ($storedPasswordHash !== null) {
            $isPasswordValid = password_verify($inputPassword, $storedPasswordHash);
            
            if ($isPasswordValid) {
                $authenticatedUserId = $repository->getUserIdByEmail($userEmail);
                $_SESSION['user_id'] = $authenticatedUserId;
                $successMessage = 'Authentification réussie ! Redirection en cours...';
            } else {
                $errorMessage = 'Email ou mot de passe incorrect.';
            }
        } else {
            $errorMessage = 'Email ou mot de passe incorrect.';
        }
    }
}

$displayContent = '';

if (!empty($successMessage)) {
    $displayContent = "<div class='success-message'>
        <p>{$successMessage}</p>
        <p><a href='index.php' class='btn'>Retour à l'accueil</a></p>
    </div>";
} else {
    $errorDisplay = !empty($errorMessage) ? "<div class='error-message'>{$errorMessage}</div>" : '';
    
    $displayContent = "{$errorDisplay}
    <form method='post' action='login.php' class='login-form'>
        <fieldset>
            <legend>Authentification</legend>
            
            <div class='form-group'>
                <label for='email'>Adresse email :</label>
                <input type='email' id='email' name='email' required placeholder='votre@email.com' autofocus>
            </div>
            
            <div class='form-group'>
                <label for='password'>Mot de passe :</label>
                <input type='password' id='password' name='password' required placeholder='••••••••'>
            </div>
            
            <div class='form-actions'>
                <button type='submit' class='btn-submit'>Se connecter</button>
            </div>
        </fieldset>
    </form>
    
    <div class='alternative'>
        <p>Pas encore de compte ? <a href='register.php'>Créer un compte</a></p>
    </div>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Deefy</title>
    <style>
        body { font-family: Arial, sans-serif; background: #ecf0f1; margin: 0; padding: 0; }
        nav { background: #34495e; padding: 1rem; }
        nav a { color: white; text-decoration: none; margin: 0 1rem; }
        main { max-width: 500px; margin: 3rem auto; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; text-align: center; }
        .error-message { background: #e74c3c; color: white; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
        .success-message { background: #27ae60; color: white; padding: 1rem; border-radius: 4px; text-align: center; }
        fieldset { border: 1px solid #bdc3c7; border-radius: 4px; padding: 1.5rem; }
        legend { color: #2c3e50; font-weight: bold; padding: 0 0.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; color: #34495e; font-weight: bold; }
        input[type="email"], input[type="password"] { 
            width: 100%; 
            padding: 0.75rem; 
            border: 1px solid #bdc3c7; 
            border-radius: 4px; 
            box-sizing: border-box;
            font-size: 1rem;
        }
        input:focus { outline: none; border-color: #3498db; }
        .btn-submit, .btn { 
            background: #3498db; 
            color: white; 
            padding: 0.75rem 2rem; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn-submit:hover { background: #2980b9; }
        .form-actions { text-align: center; }
        .alternative { text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #ecf0f1; }
        .alternative a { color: #3498db; }
    </style>
</head>
<body>
    <nav>
        <a href="index.php">← Retour à l'accueil</a>
    </nav>
    
    <main>
        <h1>Connexion</h1>
        <?php echo $displayContent; ?>
    </main>
</body>
</html>