<?php
/* Credenziali database di Altervista (da phpMyAdmin / pannello Altervista).
   Su Altervista: host = localhost, utente e nome database = nome del tuo account
   (es. my_nomeaccount o nomeaccount), password = quella del database. */
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'rebbibaldini');
define('DB_PASSWORD', 'TUA_PASSWORD');
define('DB_NAME', 'my_rebbibaldini');

/* Nomi delle tabelle: cambiali SOLO qui */
define('TABLE_CANI', 'cani');
define('TABLE_UTENTI', 'utenti');

/* Cartella (dentro /canile) dove vengono salvate le foto dei cani
   e dimensione massima consentita */
define('IMG_DIR', 'img_cani');
define('IMG_MAX_BYTES', 2 * 1024 * 1024); // 2 MB

/* Salva l'immagine caricata dal campo $campo del form.
   Ritorna il percorso relativo (es. img_cani/ABC123_xxx.jpg) da salvare nel DB,
   oppure null se non e' stato caricato nulla o c'e' un errore (in $errore). */
function carica_immagine($campo, $cip, &$errore){
    $errore = "";
    if(!isset($_FILES[$campo]) || $_FILES[$campo]["error"] === UPLOAD_ERR_NO_FILE){
        return null;
    }
    $f = $_FILES[$campo];
    if($f["error"] !== UPLOAD_ERR_OK){
        $errore = "Errore nel caricamento dell'immagine.";
        return null;
    }
    if($f["size"] > IMG_MAX_BYTES){
        $errore = "Immagine troppo grande (max 2 MB).";
        return null;
    }
    $info = @getimagesize($f["tmp_name"]);
    $estensioni = array(IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif", IMAGETYPE_WEBP => "webp");
    if($info === false || !isset($estensioni[$info[2]])){
        $errore = "Formato non valido: usa JPG, PNG, GIF o WEBP.";
        return null;
    }
    $cartella = __DIR__ . "/" . IMG_DIR;
    if(!is_dir($cartella) && !mkdir($cartella, 0755, true)){
        $errore = "Impossibile creare la cartella delle immagini.";
        return null;
    }
    $nome = preg_replace('/[^A-Za-z0-9]/', '', $cip) . "_" . uniqid() . "." . $estensioni[$info[2]];
    if(!move_uploaded_file($f["tmp_name"], $cartella . "/" . $nome)){
        $errore = "Impossibile salvare l'immagine.";
        return null;
    }
    return IMG_DIR . "/" . $nome;
}

/* Cancella dal server il file di un'immagine (solo dentro la cartella immagini) */
function elimina_immagine($percorso){
    if(!empty($percorso) && strpos($percorso, IMG_DIR . "/") === 0 && strpos($percorso, "..") === false){
        $file = __DIR__ . "/" . $percorso;
        if(is_file($file)){
            @unlink($file);
        }
    }
}

/* Tentativo di connessione al database */
$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Controllo connessione
if($link === false){
    die("ERROR: Could not connect. " . mysqli_connect_error());
}
?>