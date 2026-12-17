<?php
session_start();

// Se già loggato, vai alla lista
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: canile.php");
    exit();
}

// Connessione al database
require_once "config.php";
mysqli_report(MYSQLI_REPORT_OFF); // gli errori li gestiamo noi, niente fatal error

$username = "";
$login_err = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if($username === "" || $password === ""){
        $login_err = "Inserisci username e password.";
    } else{
        $stmt = mysqli_prepare($link, "SELECT id, password, ruolo FROM " . TABLE_UTENTI . " WHERE nomeutente = ?");
        if($stmt){
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if($result && ($row = mysqli_fetch_assoc($result))){
                if(password_verify($password, $row["password"])){
                    session_regenerate_id(true);
                    $_SESSION["loggedin"] = true;
                    $_SESSION["id"] = $row["id"];
                    $_SESSION["username"] = $username;
                    $_SESSION["ruolo"] = $row["ruolo"]; // 'proprietario' oppure 'cliente'
                    header("location: canile.php");
                    exit();
                }
            }
            // Messaggio volutamente generico
            $login_err = "Username o password non validi.";
            mysqli_stmt_close($stmt);
        } else{
            $login_err = "Errore del database: " . mysqli_error($link);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .wrapper{ width: 360px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="wrapper">
        <h2 class="mt-5">Login</h2>
        <p>Inserisci le credenziali per accedere alla gestione del canile.</p>

        <?php if(!empty($login_err)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($login_err); ?></div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($username); ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control">
            </div>
            <input type="submit" class="btn btn-primary" value="Accedi">
            <a href="register.php" class="btn btn-outline-secondary ml-2">Registrati</a>
        </form>
    </div>
</body>
</html>