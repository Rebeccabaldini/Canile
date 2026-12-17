<?php
// Accesso consentito solo ai proprietari loggati
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["ruolo"] ?? "") !== "proprietario"){
    header("location: login.php");
    exit();
}
?>
<?php
// Include config file
require_once "config.php";

$codice_cip = $nome = $data_nascita = $sesso = $razza = "";
$nome_err = $data_nascita_err = $sesso_err = $razza_err = $immagine_err = "";
$immagine_attuale = null;

// Processing form data when form is submitted
if(isset($_POST["id"]) && !empty($_POST["id"])){
    // Get hidden input value
    $codice_cip = strtoupper(trim($_POST["id"]));

    // Immagine attuale del cane (serve per mantenerla o sostituirla)
    $stmt_img = mysqli_prepare($link, "SELECT immagine FROM " . TABLE_CANI . " WHERE codice_cip = ?");
    mysqli_stmt_bind_param($stmt_img, "s", $codice_cip);
    mysqli_stmt_execute($stmt_img);
    $res_img = mysqli_stmt_get_result($stmt_img);
    if($r_img = mysqli_fetch_assoc($res_img)){
        $immagine_attuale = $r_img["immagine"];
    }
    mysqli_stmt_close($stmt_img);

    // Validazione nome
    $input_nome = trim($_POST["nome"]);
    if(empty($input_nome)){
        $nome_err = "Inserisci il nome del cane.";
    } elseif(!filter_var($input_nome, FILTER_VALIDATE_REGEXP, array("options"=>array("regexp"=>"/^[a-zA-ZÀ-ÿ\s]+$/")))){
        $nome_err = "Inserisci un nome valido.";
    } else{
        $nome = $input_nome;
    }

    // Validazione data di nascita
    $input_data = trim($_POST["data_nascita"]);
    if(empty($input_data)){
        $data_nascita_err = "Inserisci la data di nascita.";
    } elseif(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $input_data)){
        $data_nascita_err = "Usa il formato AAAA-MM-GG.";
    } else{
        $data_nascita = $input_data;
    }

    // Validazione sesso
    $input_sesso = trim($_POST["sesso"] ?? "");
    if($input_sesso !== "M" && $input_sesso !== "F"){
        $sesso_err = "Seleziona il sesso.";
    } else{
        $sesso = $input_sesso;
    }

    // Validazione razza
    $input_razza = trim($_POST["razza"]);
    if(empty($input_razza)){
        $razza_err = "Inserisci la razza.";
    } else{
        $razza = $input_razza;
    }

    // Se i dati sono validi, carico l'eventuale nuova immagine
    $nuova_immagine = null;
    if(empty($nome_err) && empty($data_nascita_err) && empty($sesso_err) && empty($razza_err)){
        $nuova_immagine = carica_immagine("immagine", $codice_cip, $immagine_err);
    }

    if(empty($nome_err) && empty($data_nascita_err) && empty($sesso_err) && empty($razza_err) && empty($immagine_err)){
        // Se non e' stata caricata una nuova immagine, tengo quella attuale
        $percorso_img = ($nuova_immagine !== null) ? $nuova_immagine : $immagine_attuale;
        // Prepare an update statement
        $sql = "UPDATE " . TABLE_CANI . " SET nome=?, data_nascita=?, sesso=?, razza=?, immagine=? WHERE codice_cip=?";

        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "ssssss", $param_nome, $param_data, $param_sesso, $param_razza, $param_img, $param_cip);

            $param_nome = $nome;
            $param_data = $data_nascita;
            $param_sesso = $sesso;
            $param_razza = $razza;
            $param_img = $percorso_img;
            $param_cip = $codice_cip;

            if(mysqli_stmt_execute($stmt)){
                // Se ne ho caricata una nuova, cancello la vecchia dal server
                if($nuova_immagine !== null){
                    elimina_immagine($immagine_attuale);
                }
                header("location: canile.php");
                exit();
            } else{
                elimina_immagine($nuova_immagine);
                echo "Oops! Something went wrong. Please try again later.";
            }
        }

        mysqli_stmt_close($stmt);
    }

    mysqli_close($link);
} else{
    if(isset($_GET["id"]) && !empty(trim($_GET["id"]))){
        $codice_cip = strtoupper(trim($_GET["id"]));

        $sql = "SELECT * FROM " . TABLE_CANI . " WHERE codice_cip = ?";
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "s", $param_cip);

            $param_cip = $codice_cip;

            if(mysqli_stmt_execute($stmt)){
                $result = mysqli_stmt_get_result($stmt);

                if(mysqli_num_rows($result) == 1){
                    $row = mysqli_fetch_array($result, MYSQLI_ASSOC);

                    $nome = $row["nome"];
                    $data_nascita = $row["data_nascita"];
                    $sesso = $row["sesso"];
                    $razza = $row["razza"];
                    $immagine_attuale = $row["immagine"] ?? null;
                } else{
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
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Modifica Cane</title>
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
                    <h2 class="mt-5">Modifica Cane</h2>
                    <p>Modifica i dati e salva per aggiornare la scheda del cane (CIP: <?php echo htmlspecialchars($codice_cip); ?>).</p>
                    <form action="<?php echo htmlspecialchars(basename($_SERVER['REQUEST_URI'])); ?>" method="post" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Nome</label>
                            <input type="text" name="nome" class="form-control <?php echo (!empty($nome_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($nome); ?>">
                            <span class="invalid-feedback"><?php echo $nome_err;?></span>
                        </div>
                        <div class="form-group">
                            <label>Data di nascita</label>
                            <input type="date" name="data_nascita" class="form-control <?php echo (!empty($data_nascita_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($data_nascita); ?>">
                            <span class="invalid-feedback"><?php echo $data_nascita_err;?></span>
                        </div>
                        <div class="form-group">
                            <label>Sesso</label>
                            <select name="sesso" class="form-control <?php echo (!empty($sesso_err)) ? 'is-invalid' : ''; ?>">
                                <option value="M" <?php echo ($sesso === "M") ? "selected" : ""; ?>>Maschio (M)</option>
                                <option value="F" <?php echo ($sesso === "F") ? "selected" : ""; ?>>Femmina (F)</option>
                            </select>
                            <span class="invalid-feedback"><?php echo $sesso_err;?></span>
                        </div>
                        <div class="form-group">
                            <label>Razza</label>
                            <input type="text" name="razza" class="form-control <?php echo (!empty($razza_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($razza); ?>">
                            <span class="invalid-feedback"><?php echo $razza_err;?></span>
                        </div>
                        <div class="form-group">
                            <label>Immagine</label>
                            <?php if(!empty($immagine_attuale)): ?>
                                <div class="mb-2"><img src="<?php echo htmlspecialchars($immagine_attuale); ?>" alt="Immagine attuale" class="img-thumbnail" style="max-width:200px; max-height:200px;"></div>
                            <?php endif; ?>
                            <input type="file" name="immagine" accept="image/*" class="form-control-file">
                            <small class="form-text text-muted">Lascia vuoto per mantenere l'immagine attuale. JPG, PNG, GIF o WEBP, massimo 2 MB.</small>
                            <span class="invalid-feedback d-block"><?php echo $immagine_err;?></span>
                        </div>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($codice_cip); ?>"/>
                        <input type="submit" class="btn btn-primary" value="Salva">
                        <a href="canile.php" class="btn btn-secondary ml-2">Annulla</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>