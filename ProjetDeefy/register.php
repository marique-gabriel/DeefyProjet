<?php
require_once 'vendor/autoload.php';
use iutnc\deefy\repository\DeefyRepository;

session_start();

DeefyRepository::setConfig(__DIR__ . '/Config.db.ini');
$repository = DeefyRepository::getInstance();

$errorMessages = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $registrationEmail = isset($_POST['email']) ? trim($_POST['email']) : '';
    $firstPassword = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
    
    // Validation de l'email
    $cleanEmail = filter_var($registrationEmail, FILTER_VALIDATE_EMAIL);
    if (!$cleanEmail) {
        $errorMessages[] = 'Adresse email invalide.';
    }
    
    // Vérification de la longueur du mot de passe
    if (strlen($firstPassword) < 10) {
        $errorMessages[] = 'Le mot de passe doit contenir au moins 10 caractères.';
    }
    
    // Vérification de la correspondance des mots de passe
    if ($firstPassword !== $confirmPassword) {
        $errorMessages[] = 'Les mots de passe ne correspondent pas.';
    }
    
    // Vérification si l'email existe déjà
    if (empty($errorMessages) && $repository->checkEmailExists($cleanEmail)) {
        $errorMessages[] = 'Cette adresse email est déjà utilisée.';
    }
    
    // Si aucune erreur, créer l'utilisateur
    if (empty($errorMessages)) {
        $hashedPassword = password_hash($firstPassword, PASSWORD_DEFAULT);
        $newUserId = $repository->createUser($cleanEmail, $hashedPassword, 1);
        
        if ($newUserId > 0) {
            $successMessage = 'Inscription réussie ! Vous pouvez maintenant vous connecter.';
        } else {
            $errorMessages[] = 'Une erreur est survenue lors de l\'inscription.';
        }
    }
}

$pageContent = '';

if (!empty($successMessage)) {
    $pageContent = "<div class='success-box'>
        <h2>✓ Succès</h2>
        <p>{$successMessage}</p>
        <a href='login.php' class='btn-success'>Se connecter maintenant</a>
    </div>";
} else {
    $errorsDisplay = '';
    if (!empty($errorMessages)) {
        $errorsDisplay = '<div class="errors-box"><h3>Erreurs :</h3><ul>';
        foreach ($errorMessages as $error) {
            $errorsDisplay .= "<li>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</li>";
        }
        $errorsDisplay .= '</ul></div>';
    }
    
    $pageContent = "{$errorsDisplay}
    <form method='post' action='register.php' class='registration-form'>
        <fieldset>
            <legend>Créer un compte</legend>
            
            <div class='form-field'>
                <label for='email'>Adresse email * :</label>
                <input type='email' 
                       id='email' 
                       name='email' 
                       required 
                       placeholder='exemple@email.com'
                       value='" . (isset($_POST['email']) ? htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8') : '') . "'>
                <small>Votre email servira d'identifiant de connexion</small>
            </div>
            
            <div class='form-field'>
                <label for='password'>Mot de passe * :</label>
                <input type='password' 
                       id='password' 
                       name='password' 
                       required 
                       minlength='10'
                       placeholder='Au moins 10 caractères'>
                <small>Minimum 10 caractères requis</small>
            </div>
            
            <div class='form-field'>
                <label for='password_confirm'>Confirmer le mot de passe * :</label>
                <input type='password' 
                       id='password_confirm' 
                       name='password_confirm' 
                       required 
                       minlength='10'
                       placeholder='Retapez votre mot de passe'>
            </div>
            
            <div class='form-submit'>
                <button type='submit' class='btn-register'>Créer mon compte</button>
            </div>
        </fieldset>
    </form>
    
    <div class='login-link'>
        <p>Déjà inscrit ? <a href='login.php'>Se connecter</a></p>
    </div>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Deefy</title>
    <style>
        * { box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0; 
            padding: 0; 
            min-height: 100vh;
        }
        nav { background: rgba(0,0,0,0.3); padding: 1rem; }
        nav a { color: white; text-decoration: none; font-size: 1.1rem; }
        nav a:hover { text-decoration: underline; }
        main { 
            max-width: 550px; 
            margin: 2rem auto; 
            background: white; 
            padding: 2.5rem; 
            border-radius: 12px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.2); 
        }
        h1 { color: #2c3e50; text-align: center; margin-bottom: 2rem; }
        .errors-box { 
            background: #fee; 
            border-left: 4px solid #e74c3c; 
            padding: 1rem; 
            margin-bottom: 1.5rem; 
            border-radius: 4px;
        }
        .errors-box h3 { margin-top: 0; color: #c0392b; }
        .errors-box ul { margin: 0.5rem 0 0 1.5rem; color: #c0392b; }
        .success-box { 
            background: #d4edda; 
            border: 1px solid #c3e6cb; 
            color: #155724; 
            padding: 2rem; 
            border-radius: 8px; 
            text-align: center; 
        }
        .success-box h2 { margin-top: 0; }
        .btn-success { 
            display: inline-block;
            background: #28a745; 
            color: white; 
            padding: 0.75rem 2rem; 
            text-decoration: none; 
            border-radius: 4px; 
            margin-top: 1rem;
        }
        .btn-success:hover { background: #218838; }
        fieldset { border: 2px solid #e8e8e8; border-radius: 8px; padding: 2rem; }
        legend { color: #667eea; font-weight: bold; font-size: 1.2rem; padding: 0 1rem; }
        .form-field { margin-bottom: 1.5rem; }
        label { 
            display: block; 
            margin-bottom: 0.5rem; 
            color: #2c3e50; 
            font-weight: 600; 
        }
        input[type="email"], input[type="password"] { 
            width: 100%; 
            padding: 0.85rem; 
            border: 2px solid #ddd; 
            border-radius: 6px; 
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        input:focus { 
            outline: none; 
            border-color: #667eea; 
        }
        small { 
            display: block; 
            margin-top: 0.4rem; 
            color: #7f8c8d; 
            font-size: 0.875rem; 
        }
        .form-submit { text-align: center; margin-top: 2rem; }
        .btn-register { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; 
            padding: 1rem 3rem; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-size: 1.1rem;
            font-weight: bold;
            transition: transform 0.2s;
        }
        .btn-register:hover { 
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        .login-link { 
            text-align: center; 
            margin-top: 2rem; 
            padding-top: 2rem; 
            border-top: 1px solid #e8e8e8; 
        }
        .login-link a { color: #667eea; font-weight: bold; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <nav>
        <a href="index.php">← Retour à l'accueil</a>
    </nav>
    
    <main>
        <h1>Inscription</h1>
        <?php echo $pageContent; ?>
    </main>
</body>
</html>