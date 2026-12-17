<?php
// Script da usare UNA SOLA VOLTA per creare un utente, poi CANCELLALO dal server.
// Modifica qui username, password e ruolo desiderati:
$username = "admin";
$password = "cambiami123";
$ruolo = "proprietario"; // 'proprietario' oppure 'cliente'

require_once "config.php";

$hash = password_hash($password, PASSWORD_DEFAULT);
$sql = "INSERT INTO " . TABLE_UTENTI . " (nomeutente, password, ruolo) VALUES (?, ?, ?)";
if($stmt = mysqli_prepare($link, $sql)){
    mysqli_stmt_bind_param($stmt, "sss", $username, $hash, $ruolo);
    if(mysqli_stmt_execute($stmt)){
        echo "Utente '" . htmlspecialchars($username) . "' creato. Ora elimina questo file.";
    } else{
        echo "Errore: " . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
}
mysqli_close($link);
?>