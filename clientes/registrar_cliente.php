<?php
include "../database/conexion.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_POST['submit'])) {
    http_response_code(400);
    echo "Volvé y completá el formulario.";
    exit;
}

$requiredFields = [
    'nombre',
    'apellido',
    'domicilio',
    'num_domicilio',
    'telefono',
    'DNI',
    'fecha_nacimiento',
    'fecha_ingreso',
    'Sexo',
    'edad',
];

foreach ($requiredFields as $field) {
    if (!isset($_POST[$field]) || $_POST[$field] === '') {
        http_response_code(400);
        echo "Falta completar el campo $field.";
        exit;
    }
}

if (!isset($_POST['actividades']) || !is_array($_POST['actividades']) || count($_POST['actividades']) === 0) {
    http_response_code(400);
    echo "Seleccioná al menos una actividad.";
    exit;
}

$nombre = trim($_POST['nombre']);
$apellido = trim($_POST['apellido']);
$domicilio = trim($_POST['domicilio']);
$num_domicilio = (int) $_POST['num_domicilio'];
$telefono = (int) $_POST['telefono'];
$dni = (int) $_POST['DNI'];
$fecha_nacimiento = $_POST['fecha_nacimiento'];
$fecha_ingreso = $_POST['fecha_ingreso'];
$sexo = (int) $_POST['Sexo'];
$edad = (int) $_POST['edad'];
$socio = isset($_POST['num_socio']) && $_POST['num_socio'] !== ''
    ? (int) $_POST['num_socio']
    : null;
$actividades = array_values(array_unique(array_map('intval', $_POST['actividades'])));

$transactionStarted = false;

try {
    mysqli_begin_transaction($conexion);
    $transactionStarted = true;

    $stmtCliente = mysqli_prepare(
        $conexion,
        "INSERT INTO clientes
        (nombre, apellido, domicilio, num_domicilio, telefono, DNI, fecha_nacimiento, fecha_ingreso, num_socio, id_genero, edad)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $stmtCliente,
        'sssiiissiii',
        $nombre,
        $apellido,
        $domicilio,
        $num_domicilio,
        $telefono,
        $dni,
        $fecha_nacimiento,
        $fecha_ingreso,
        $socio,
        $sexo,
        $edad
    );
    mysqli_stmt_execute($stmtCliente);
    $id_cliente = mysqli_insert_id($conexion);

    $stmtCategoria = mysqli_prepare(
        $conexion,
        "SELECT id_cat
        FROM categorias
        WHERE id_actividad = ? AND id_genero = ? AND ? BETWEEN edad_inicial AND edad_final
        ORDER BY edad_inicial, id_cat
        LIMIT 1"
    );

    $stmtActividad = mysqli_prepare(
        $conexion,
        "INSERT INTO clientes_actividad (id_cliente, id_actividad, id_cat)
        VALUES (?, ?, ?)"
    );

    foreach ($actividades as $id_actividad) {
        mysqli_stmt_bind_param($stmtCategoria, 'iii', $id_actividad, $sexo, $edad);
        mysqli_stmt_execute($stmtCategoria);
        $resultadoCategoria = mysqli_stmt_get_result($stmtCategoria);
        $categoria = mysqli_fetch_assoc($resultadoCategoria);

        if (!$categoria) {
            throw new RuntimeException(
                "No hay categoría configurada para la actividad $id_actividad, edad $edad y sexo $sexo."
            );
        }

        $id_cat = (int) $categoria['id_cat'];
        mysqli_stmt_bind_param($stmtActividad, 'iii', $id_cliente, $id_actividad, $id_cat);
        mysqli_stmt_execute($stmtActividad);
    }

    mysqli_commit($conexion);
    $transactionStarted = false;

    echo "<script>history.go(-1);</script>";
} catch (mysqli_sql_exception $exception) {
    if ($transactionStarted) {
        mysqli_rollback($conexion);
    }
    http_response_code(500);
    echo "No se pudo registrar el cliente. Revisá los datos e intentá nuevamente.";
} catch (RuntimeException $exception) {
    if ($transactionStarted) {
        mysqli_rollback($conexion);
    }
    http_response_code(400);
    echo htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
}