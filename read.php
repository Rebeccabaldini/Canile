<?php
// Solo utenti loggati (proprietario o cliente)
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit();
}

if(isset($_GET["id"]) && !empty(trim($_GET["id"]))){
    require_once "config.php";

    $sql = "SELECT * FROM " . TABLE_CANI . " WHERE codice_cip = ?";

    if($stmt = mysqli_prepare($link, $sql)){
        mysqli_stmt_bind_param($stmt, "s", $param_id);

        $param_id = trim($_GET["id"]);

        if(mysqli_stmt_execute($stmt)){
            $result = mysqli_stmt_get_result($stmt);

            if(mysqli_num_rows($result) == 1){
                $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
            } else{
                // Codice CIP non valido: redirect alla pagina di errore
                header("location: error.php");
                exit();
            }
        } else{
            echo "Oops! Something went wrong. Please try again later.";
        }
    }

    mysqli_stmt_close($stmt);
    mysqli_close($link);
} else{
    header("location: error.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Dettagli Cane</title>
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
                    <h1 class="mt-5 mb-3">Dettagli Cane</h1>
                    <?php if(!empty($row["immagine"])): ?>
                        <p><img src="<?php echo htmlspecialchars($row["immagine"]); ?>" alt="Foto di <?php echo htmlspecialchars($row["nome"]); ?>" class="img-thumbnail" style="max-width:300px; max-height:300px;"></p>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Codice CIP</label>
                        <p><b><?php echo htmlspecialchars($row["codice_cip"]); ?></b></p>
                    </div>
                    <div class="form-group">
                        <label>Nome</label>
                        <p><b><?php echo htmlspecialchars($row["nome"]); ?></b></p>
                    </div>
                    <div class="form-group">
                        <label>Data di nascita</label>
                        <p><b><?php echo htmlspecialchars($row["data_nascita"]); ?></b></p>
                    </div>
                    <div class="form-group">
                        <label>Sesso</label>
                        <p><b><?php echo htmlspecialchars($row["sesso"]); ?></b></p>
                    </div>
                    <div class="form-group">
                        <label>Razza</label>
                        <p><b><?php echo htmlspecialchars($row["razza"]); ?></b></p>
                    </div>
                    <p><a href="canile.php" class="btn btn-primary">Indietro</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>