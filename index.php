<?php
include("conexion.php");

function normalizar($t){
    $t = strtolower(trim($t));
    $t = str_replace(
        ['á','é','í','ó','ú','Á','É','Í','Ó','Ú'],
        ['a','e','i','o','u','a','e','i','o','u'],
        $t
    );
    return $t;
}

$resultados = [];
$sugerencias = [];
$mensaje = "";

$origen = $_POST['origen'] ?? 'es';
$destino = $_POST['destino'] ?? 'za';

if(isset($_POST['palabra'])){

    $palabra = normalizar($_POST['palabra']);

    // 🔥 CONSULTA PRINCIPAL (SIN ERRORES)
    $sql = "SELECT p1.palabra as origen,
                   p1.idioma as idiomao,
                   p2.palabra as destino,
                   p2.idioma as idiomad,
                   t.contexto
            FROM traducciones t
            JOIN palabras p1 ON t.palabra_origen_id = p1.idpalabras
            JOIN palabras p2 ON t.palabra_destino_id = p2.idpalabras";

    $query = $conn->query($sql);

    $encontrado = false;
    $idioma_ok = false;

    if($query){

        while($row = $query->fetch_assoc()){

            if(normalizar($row['origen']) == $palabra){

                $encontrado = true;

                if($row['idiomao'] == $origen && $row['idiomad'] == $destino){

                    $idioma_ok = true;

                    $resultados[] = [
                        "palabra" => $row['destino'],
                        "contexto" => $row['contexto']
                    ];
                }
            }
        }
    }

    // ⚠️ idioma incorrecto
    if($encontrado && !$idioma_ok){
        $mensaje = "⚠️ Revisa el idioma seleccionado";
    }

    // 🤖 SUGERENCIAS INTELIGENTES
    if(!$encontrado){

        $prefijo = substr($palabra,0,2);

        $sqlSug = "SELECT palabra FROM palabras WHERE palabra LIKE '$prefijo%' LIMIT 50";
        $resSug = $conn->query($sqlSug);

        if($resSug){
            while($r = $resSug->fetch_assoc()){

                $dist = levenshtein($palabra, normalizar($r['palabra']));

                if($dist <= 3){
                    $sugerencias[] = [
                        "palabra"=>$r['palabra'],
                        "distancia"=>$dist
                    ];
                }
            }

            usort($sugerencias,function($a,$b){
                return $a['distancia'] - $b['distancia'];
            });

            $sugerencias = array_slice($sugerencias,0,3);
        }
    }
}

// ➕ AGREGAR PALABRAS SIN DUPLICADOS
if(isset($_POST['nueva_es']) && isset($_POST['nueva_za'])){

    $es = trim($_POST['nueva_es']);
    $za = trim($_POST['nueva_za']);

    $check = $conn->query("SELECT * FROM palabras WHERE palabra='$es' AND idioma='es'");

    if($check->num_rows == 0){

        $conn->query("INSERT INTO palabras (idioma,palabra) VALUES ('es','$es')");
        $id_es = $conn->insert_id;

        $conn->query("INSERT INTO palabras (idioma,palabra) VALUES ('za','$za')");
        $id_za = $conn->insert_id;

        $conn->query("INSERT INTO traducciones (palabra_origen_id,palabra_destino_id) VALUES ($id_es,$id_za)");

    } else {
        $mensaje = "⚠️ Palabra ya existe";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Traductor</title>
<link rel="stylesheet" href="estilos.css">
</head>

<body>

<div class="container">

<h2>Traductor</h2>

<form method="POST">

<div class="row">

<select name="origen">
<option value="es" <?php if($origen=='es') echo 'selected'; ?>>Español</option>
<option value="za" <?php if($origen=='za') echo 'selected'; ?>>Zapoteco</option>
</select>

<button type="button" onclick="swap()">⇄</button>

<select name="destino">
<option value="za" <?php if($destino=='za') echo 'selected'; ?>>Zapoteco</option>
<option value="es" <?php if($destino=='es') echo 'selected'; ?>>Español</option>
</select>

</div>

<input type="text" name="palabra" placeholder="Escribe..." required>

<button type="submit">Traducir</button>
<button type="button" onclick="limpiar()">Limpiar</button>

</form>

<div class="result">

<?php if($mensaje) echo "<p>$mensaje</p>"; ?>

<?php foreach($resultados as $r): ?>
<p><?php echo $r['palabra']; ?></p>
<?php endforeach; ?>

<?php if(empty($resultados) && isset($_POST['palabra']) && !$mensaje): ?>

<p>No encontrada 😢</p>

<?php if(count($sugerencias)>0): ?>
<p>¿Quisiste decir?</p>

<?php foreach($sugerencias as $s): ?>
<p class="sugerencia" onclick="usar('<?php echo $s['palabra']; ?>')">
👉 <?php echo $s['palabra']; ?>
</p>
<?php endforeach; ?>

<?php else: ?>

<p onclick="mostrar()" class="add">Agregar nueva palabra</p>

<div id="formAdd" class="hidden">
<form method="POST">
<input type="text" name="nueva_es" placeholder="Español">
<input type="text" name="nueva_za" placeholder="Zapoteco">
<button type="submit">Guardar</button>
</form>
</div>

<?php endif; ?>

<?php endif; ?>

</div>

</div>

<script>
function swap(){
let o=document.querySelector('[name="origen"]');
let d=document.querySelector('[name="destino"]');
let t=o.value;o.value=d.value;d.value=t;
}

function limpiar(){
document.querySelector('[name="palabra"]').value="";
document.querySelector('.result').innerHTML="";
}

function usar(t){
document.querySelector('[name="palabra"]').value=t;
document.forms[0].submit();
}

function mostrar(){
document.getElementById("formAdd").classList.toggle("show");
}
</script>

</body>
</html>