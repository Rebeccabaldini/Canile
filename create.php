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

// Define variables and initialize with empty values
$codice_cip = $nome = $data_nascita = $sesso = $razza = "";
$codice_cip_err = $nome_err = $data_nascita_err = $sesso_err = $razza_err = $immagine_err = "";

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Validazione codice CIP
    $input_cip = strtoupper(trim($_POST["codice_cip"]));
    if(empty($input_cip)){
        $codice_cip_err = "Inserisci il codice CIP.";
    } elseif(!preg_match('/^[A-Z0-9]{1,20}$/', $input_cip)){
        $codice_cip_err = "Codice CIP non valido: usa solo lettere e numeri (max 20).";
    } else{
        // Controlla che non esista già
        $stmt = mysqli_prepare($link, "SELECT codice_cip FROM " . TABLE_CANI . " WHERE codice_cip = ?");
        mysqli_stmt_bind_param($stmt, "s", $input_cip);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if(mysqli_stmt_num_rows($stmt) > 0){
            $codice_cip_err = "Esiste già un cane con questo codice CIP.";
        }
        mysqli_stmt_close($stmt);
        $codice_cip = $input_cip;
    }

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

    // Check input errors before inserting in database
    // Se i dati sono validi, carico l'immagine (opzionale)
    $percorso_img = null;
    if(empty($codice_cip_err) && empty($nome_err) && empty($data_nascita_err) && empty($sesso_err) && empty($razza_err)){
        $percorso_img = carica_immagine("immagine", $codice_cip, $immagine_err);
    }

    if(empty($codice_cip_err) && empty($nome_err) && empty($data_nascita_err) && empty($sesso_err) && empty($razza_err) && empty($immagine_err)){
        // Prepare an insert statement
        $sql = "INSERT INTO " . TABLE_CANI . " (codice_cip, nome, data_nascita, sesso, razza, immagine) VALUES (?, ?, ?, ?, ?, ?)";

        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "ssssss", $param_cip, $param_nome, $param_data, $param_sesso, $param_razza, $param_img);

            $param_cip = $codice_cip;
            $param_nome = $nome;
            $param_data = $data_nascita;
            $param_sesso = $sesso;
            $param_razza = $razza;
            $param_img = $percorso_img;

            if(mysqli_stmt_execute($stmt)){
                // Records created successfully. Redirect to landing page
                header("location: canile.php");
                exit();
            } else{
                elimina_immagine($percorso_img);
                echo "Oops! Something went wrong. Please try again later.";
            }
        }

        mysqli_stmt_close($stmt);
    }

    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Aggiungi Cane</title>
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
                    <h2 class="mt-5">Aggiungi Cane</h2>
                    <p>Compila il form per aggiungere un cane al database del canile.</p>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Codice CIP</label>
                            <input type="text" name="codice_cip" class="form-control <?php echo (!empty($codice_cip_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($codice_cip); ?>">
                            <span class="invalid-feedback"><?php echo $codice_cip_err;?></span>
                        </div>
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
                                <option value="">-- scegli --</option>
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
                            <label>Immagine (opzionale)</label>
                            <input type="file" name="immagine" accept="image/*" class="form-control-file">
                            <small class="form-text text-muted">JPG, PNG, GIF o WEBP, massimo 2 MB.</small>
                            <span class="invalid-feedback d-block"><?php echo $immagine_err;?></span>
                        </div>
                        <input type="submit" class="btn btn-primary" value="Salva">
                        <a href="canile.php" class="btn btn-secondary ml-2">Annulla</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>