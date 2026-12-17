<?php
session_start();

// Se già loggato, vai alla lista
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: canile.php");
    exit();
}

// Connessione al database
require_once "config.php";
mysqli_report(MYSQLI_REPORT_OFF);

$username = "";
$ruolo = "cliente";
$username_err = $password_err = $confirm_err = $ruolo_err = $general_err = "";
$success = false;

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm_password"] ?? "";
    $ruolo    = $_POST["ruolo"] ?? "cliente";

    // Validazione username
    if($username === ""){
        $username_err = "Inserisci uno username.";
    } elseif(!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)){
        $username_err = "Usa da 3 a 50 caratteri: lettere, numeri e underscore.";
    } else{
        // Controlla che non esista già
        $stmt = mysqli_prepare($link, "SELECT id FROM " . TABLE_UTENTI . " WHERE nomeutente = ?");
        if($stmt){
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if(mysqli_stmt_num_rows($stmt) > 0){
                $username_err = "Questo username è già in uso.";
            }
            mysqli_stmt_close($stmt);
        } else{
            $general_err = "Errore del database: " . mysqli_error($link);
        }
    }

    // Validazione ruolo
    if($ruolo !== "proprietario" && $ruolo !== "cliente"){
        $ruolo_err = "Ruolo non valido.";
    }

    // Validazione password
    if($password === ""){
        $password_err = "Inserisci una password.";
    } elseif(strlen($password) < 6){
        $password_err = "La password deve avere almeno 6 caratteri.";
    }

    // Conferma password
    if($confirm === ""){
        $confirm_err = "Conferma la password.";
    } elseif($password !== $confirm){
        $confirm_err = "Le password non coincidono.";
    }

    // Salvataggio nella tabella utenti
    if(empty($username_err) && empty($password_err) && empty($confirm_err) && empty($ruolo_err) && empty($general_err)){
        $stmt = mysqli_prepare($link, "INSERT INTO " . TABLE_UTENTI . " (nomeutente, password, ruolo) VALUES (?, ?, ?)");
        if($stmt){
            $hash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_stmt_bind_param($stmt, "sss", $username, $hash, $ruolo);
            if(mysqli_stmt_execute($stmt)){
                $success = true;
            } else{
                $general_err = "Registrazione non riuscita: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        } else{
            $general_err = "Errore del database: " . mysqli_error($link);
        }
    }
    mysqli_close($link);
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Registrati</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .wrapper{ width: 360px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="wrapper">
        <h2 class="mt-5">Registrati</h2>

        <?php if($success): ?>
            <div class="alert alert-success">
                Registrazione completata. <a href="login.php" class="alert-link">Vai al login</a>
            </div>
        <?php else: ?>
            <p>Compila il form per creare un account.</p>

            <?php if(!empty($general_err)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($general_err); ?></div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($username); ?>">
                    <span class="invalid-feedback"><?php echo htmlspecialchars($username_err); ?></span>
                </div>
                <div class="form-group">
                    <label>RUOLO</label>
                    <select name="ruolo" class="form-control <?php echo (!empty($ruolo_err)) ? 'is-invalid' : ''; ?>">
                        <option value="proprietario" <?php echo ($ruolo === "proprietario") ? "selected" : ""; ?>>Proprietario (può gestire i cani)</option>
                        <option value="cliente" <?php echo ($ruolo === "cliente") ? "selected" : ""; ?>>Cliente (solo visualizzazione)</option>
                    </select>
                    <span class="invalid-feedback"><?php echo htmlspecialchars($ruolo_err); ?></span>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                    <span class="invalid-feedback"><?php echo htmlspecialchars($password_err); ?></span>
                </div>
                <div class="form-group">
                    <label>Conferma password</label>
                    <input type="password" name="confirm_password" class="form-control <?php echo (!empty($confirm_err)) ? 'is-invalid' : ''; ?>">
                    <span class="invalid-feedback"><?php echo htmlspecialchars($confirm_err); ?></span>
                </div>
                <input type="submit" class="btn btn-primary" value="Registrati">
                <a href="login.php" class="btn btn-secondary ml-2">Annulla</a>
            </form>
            <p class="mt-3">Hai già un account? <a href="login.php">Accedi</a></p>
        <?php endif; ?>
    </div>
</body>
</html>