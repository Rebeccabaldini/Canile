<?php
// Accesso consentito solo ai proprietari loggati
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["ruolo"] ?? "") !== "proprietario"){
    header("location: login.php");
    exit();
}
?>
<?php
// Process delete operation after confirmation
if(isset($_POST["id"]) && !empty($_POST["id"])){
    require_once "config.php";

    // Leggo il percorso dell'immagine per cancellare anche il file
    $immagine_da_eliminare = null;
    $stmt_img = mysqli_prepare($link, "SELECT immagine FROM " . TABLE_CANI . " WHERE codice_cip = ?");
    $id_cane = trim($_POST["id"]);
    mysqli_stmt_bind_param($stmt_img, "s", $id_cane);
    mysqli_stmt_execute($stmt_img);
    $res_img = mysqli_stmt_get_result($stmt_img);
    if($r_img = mysqli_fetch_assoc($res_img)){
        $immagine_da_eliminare = $r_img["immagine"];
    }
    mysqli_stmt_close($stmt_img);

    $sql = "DELETE FROM " . TABLE_CANI . " WHERE codice_cip = ?";

    if($stmt = mysqli_prepare($link, $sql)){
        mysqli_stmt_bind_param($stmt, "s", $param_id);

        $param_id = trim($_POST["id"]);

        if(mysqli_stmt_execute($stmt)){
            elimina_immagine($immagine_da_eliminare);
            header("location: canile.php");
            exit();
        } else{
            echo "Oops! Something went wrong. Please try again later.";
        }
    }

    mysqli_stmt_close($stmt);
    mysqli_close($link);
} else{
    if(empty(trim($_GET["id"]))){
        header("location: error.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Cancella Cane</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .wrapper{
            width: 600px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <h2 class="mt-5 mb-3">Cancella Cane</h2>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="alert alert-danger">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars(trim($_GET["id"])); ?>"/>
                            <p>Sicuro di voler cancellare il cane con codice CIP <?php echo htmlspecialchars(trim($_GET["id"])); ?>?</p>
                            <p>
                                <input type="submit" value="Sì" class="btn btn-danger">
                                <a href="canile.php" class="btn btn-secondary">No</a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>