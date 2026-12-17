<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit();
}
$ruolo = $_SESSION["ruolo"] ?? "cliente";
$e_proprietario = ($ruolo === "proprietario");

require_once "config.php";

$per_pagina = 15;

// Esegue una query preparata e ritorna il risultato (o false)
function esegui($link, $sql, $tipi, $valori){
    $stmt = mysqli_prepare($link, $sql);
    if(!$stmt){
        return false;
    }
    if($tipi !== ""){
        mysqli_stmt_bind_param($stmt, $tipi, ...$valori);
    }
    if(!mysqli_stmt_execute($stmt)){
        mysqli_stmt_close($stmt);
        return false;
    }
    $res = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    return $res;
}

// Indirizzo di una pagina, mantenendo i filtri attivi
function url_pagina($p, $params){
    $params["pagina"] = $p;
    return "canile.php?" . http_build_query($params);
}

// Filtri (GET): chiave del form => colonna del database
$colonne_filtro = array("cip" => "codice_cip", "nome" => "nome", "sesso" => "sesso", "razza" => "razza");
$where = array();
$tipi = "";
$valori = array();
$filtri = array();
foreach($colonne_filtro as $chiave => $colonna){
    $v = (isset($_GET[$chiave]) && is_string($_GET[$chiave])) ? trim($_GET[$chiave]) : "";
    $filtri[$chiave] = $v;
    if($v !== ""){
        $where[] = $colonna . " LIKE ?";
        $tipi .= "s";
        $valori[] = "%" . addcslashes($v, "%_\\") . "%";
    }
}
$filtri_attivi = array_filter($filtri, function($v){ return $v !== ""; });
$sql_where = count($where) > 0 ? " WHERE " . implode(" AND ", $where) : "";

// Totale e pagina corrente
$errore_db = false;
$res_tot = esegui($link, "SELECT COUNT(*) FROM " . TABLE_CANI . $sql_where, $tipi, $valori);
$totale = 0;
if($res_tot === false){
    $errore_db = true;
} else{
    $totale = (int) mysqli_fetch_row($res_tot)[0];
}
$pagine = max(1, (int) ceil($totale / $per_pagina));
$pagina = isset($_GET["pagina"]) ? (int) $_GET["pagina"] : 1;
$pagina = min(max(1, $pagina), $pagine);
$offset = ($pagina - 1) * $per_pagina;

$result = false;
if(!$errore_db){
    $result = esegui(
        $link,
        "SELECT * FROM " . TABLE_CANI . $sql_where . " ORDER BY nome, codice_cip LIMIT ? OFFSET ?",
        $tipi . "ii",
        array_merge($valori, array($per_pagina, $offset))
    );
    if($result === false){
        $errore_db = true;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Gestione Canile</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <style>
        .wrapper{
            width: 900px;
            margin: 0 auto;
        }
        table tr td:last-child{
            width: 120px;
        }
        .filter-row input{
            font-weight: normal;
        }
    </style>
    <script>
        $(document).ready(function(){
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
</head>
<body>
    <div class="wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="mt-5 mb-3 d-flex justify-content-between align-items-center">
                        <h2 class="mb-0">Elenco Cani del Canile</h2>
                        <div>
                            <?php if($e_proprietario): ?>
                                <a href="create.php" class="btn btn-success mr-2"><i class="fa fa-plus"></i> Aggiungi Cane</a>
                            <?php endif; ?>
                            <a href="logout.php" class="btn btn-outline-secondary">Logout</a>
                        </div>
                    </div>
                    <?php
                    if($errore_db){
                        echo "Oops! Something went wrong. Please try again later.";
                    } elseif($totale === 0 && count($filtri_attivi) === 0){
                        echo '<div class="alert alert-danger"><em>Nessun cane presente nel database.</em></div>';
                    } else{
                    ?>
                    <form id="filtri" method="get" action="canile.php"></form>
                    <div class="mb-2">
                        <button type="submit" form="filtri" class="btn btn-sm btn-primary"><i class="fa fa-filter"></i> Filtra</button>
                        <?php if(count($filtri_attivi) > 0): ?>
                            <a href="canile.php" class="btn btn-sm btn-outline-secondary">Azzera filtri</a>
                        <?php endif; ?>
                        <span class="text-muted ml-2">
                            <?php
                            if($totale > 0){
                                echo "Cani " . ($offset + 1) . "&ndash;" . min($offset + $per_pagina, $totale) . " di " . $totale;
                            } else{
                                echo "Nessun cane corrisponde ai filtri.";
                            }
                            ?>
                        </span>
                    </div>
                    <table id="caniTable" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Codice CIP</th>
                                <th>Nome</th>
                                <th>Data di nascita</th>
                                <th>Sesso</th>
                                <th>Razza</th>
                                <th>Immagine</th>
                                <?php if($e_proprietario) echo "<th>Azione</th>"; ?>
                            </tr>
                            <tr class="filter-row">
                                <th><input type="text" form="filtri" name="cip" class="form-control form-control-sm" placeholder="Filtra CIP" value="<?php echo htmlspecialchars($filtri["cip"]); ?>"></th>
                                <th><input type="text" form="filtri" name="nome" class="form-control form-control-sm" placeholder="Filtra nome" value="<?php echo htmlspecialchars($filtri["nome"]); ?>"></th>
                                <th></th>
                                <th><input type="text" form="filtri" name="sesso" class="form-control form-control-sm" placeholder="Filtra sesso" value="<?php echo htmlspecialchars($filtri["sesso"]); ?>"></th>
                                <th><input type="text" form="filtri" name="razza" class="form-control form-control-sm" placeholder="Filtra razza" value="<?php echo htmlspecialchars($filtri["razza"]); ?>"></th>
                                <th></th>
                                <?php if($e_proprietario) echo "<th></th>"; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_array($result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['codice_cip']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($row['data_nascita']); ?></td>
                                    <td><?php echo htmlspecialchars($row['sesso']); ?></td>
                                    <td><?php echo htmlspecialchars($row['razza']); ?></td>
                                    <td>
                                        <?php if(!empty($row['immagine'])): ?>
                                            <img src="<?php echo htmlspecialchars($row['immagine']); ?>" alt="Foto di <?php echo htmlspecialchars($row['nome']); ?>" class="img-thumbnail" style="width:60px;height:60px;object-fit:cover;" loading="lazy">
                                        <?php endif; ?>
                                    </td>
                                    <?php if($e_proprietario): ?>
                                        <td>
                                            <a href="read.php?id=<?php echo urlencode($row['codice_cip']); ?>" class="mr-3" title="Dettagli" data-toggle="tooltip"><span class="fa fa-eye"></span></a>
                                            <a href="update.php?id=<?php echo urlencode($row['codice_cip']); ?>" class="mr-3" title="Modifica" data-toggle="tooltip"><span class="fa fa-pencil"></span></a>
                                            <a href="delete.php?id=<?php echo urlencode($row['codice_cip']); ?>" title="Cancella" data-toggle="tooltip"><span class="fa fa-trash"></span></a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                    <?php if($pagine > 1): ?>
                        <nav aria-label="Pagine">
                            <ul class="pagination justify-content-center flex-wrap">
                                <li class="page-item <?php echo ($pagina <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo htmlspecialchars(url_pagina($pagina - 1, $filtri_attivi)); ?>">&laquo; Precedente</a>
                                </li>
                                <?php
                                $precedente = 0;
                                for($i = 1; $i <= $pagine; $i++){
                                    if($i == 1 || $i == $pagine || abs($i - $pagina) <= 2){
                                        if($i - $precedente > 1){
                                            echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                                        }
                                        $attiva = ($i == $pagina) ? "active" : "";
                                        echo '<li class="page-item ' . $attiva . '"><a class="page-link" href="' . htmlspecialchars(url_pagina($i, $filtri_attivi)) . '">' . $i . '</a></li>';
                                        $precedente = $i;
                                    }
                                }
                                ?>
                                <li class="page-item <?php echo ($pagina >= $pagine) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo htmlspecialchars(url_pagina($pagina + 1, $filtri_attivi)); ?>">Successiva &raquo;</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                    <?php
                    }
                    mysqli_close($link);
                    ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>