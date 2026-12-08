<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$conn = new mysqli("localhost", "root", "", "cemex_integral");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    echo json_encode(["ok" => false, "error" => "Error de conexión MySQL: " . $conn->connect_error]);
    exit;
}

$accion = $_REQUEST['accion'] ?? '';

if ($accion == 'cargar_todo') {
    $productos = [];
    $resP = $conn->query("SELECT * FROM productos");
    while ($r = $resP->fetch_assoc()) {
        $r['stockMinimo'] = intval($r['stock_minimo']);
        $r['stock'] = intval($r['stock']);
        $productos[] = $r;
    }

    $notifs = [];
    $resN = $conn->query("SELECT * FROM notificaciones ORDER BY id_notif DESC");
    while ($r = $resN->fetch_assoc()) {
        $r['id'] = intval($r['id_notif']);
        $r['leida'] = ($r['leida'] == 1);
        $notifs[] = $r;
    }

    $data = [
        "productos" => $productos,
        "favoritos" => array_column($conn->query("SELECT id_producto FROM favoritos")->fetch_all(MYSQLI_ASSOC), 'id_producto'),
        "pedidos" => $conn->query("SELECT * FROM pedidos ORDER BY id_pedido DESC")->fetch_all(MYSQLI_ASSOC),
        "incidentes" => $conn->query("SELECT * FROM incidentes ORDER BY id_incidente DESC")->fetch_all(MYSQLI_ASSOC),
        "galeria" => $conn->query("SELECT * FROM galeria_entregas ORDER BY id_foto DESC")->fetch_all(MYSQLI_ASSOC),
        "llegadas" => $conn->query("SELECT * FROM llegadas_conductor ORDER BY id_registro DESC")->fetch_all(MYSQLI_ASSOC),
        "usuarios" => $conn->query("SELECT * FROM usuarios")->fetch_all(MYSQLI_ASSOC),
        "resenas" => $conn->query("SELECT * FROM resenas ORDER BY id_resena DESC")->fetch_all(MYSQLI_ASSOC),
        "notificaciones" => $notifs
    ];
    echo json_encode($data);
    exit;
}

if ($accion == 'login') {
    $rol = $conn->real_escape_string($_POST['rol']);
    $pass = $conn->real_escape_string($_POST['password']);
    $res = $conn->query("SELECT * FROM usuarios WHERE rol='$rol' AND password='$pass' LIMIT 1");
    if ($res && $res->num_rows > 0) {
        echo json_encode(["ok" => true, "usuario" => $res->fetch_assoc()]);
    } else {
        echo json_encode(["ok" => false, "mensaje" => "Contraseña incorrecta para este rol"]);
    }
    exit;
}

if ($accion == 'registrar_cliente') {
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $correo = $conn->real_escape_string($_POST['correo']);
    $pass = $conn->real_escape_string($_POST['password']);
    $hora = date("H:i");

    $conn->query("INSERT INTO usuarios (nombre, correo, password, rol, nivel_acceso) VALUES ('$nombre', '$correo', '$pass', 'cliente', 'Edición de pedidos')");
    $idNuevo = $conn->insert_id;
    $conn->query("INSERT INTO notificaciones (tipo, titulo, mensaje, fecha, leida) VALUES ('usuario', 'Nuevo Cliente Registrado', '$nombre ($correo) creó una cuenta en el portal.', 'Hoy, $hora', 0)");

    $u = $conn->query("SELECT * FROM usuarios WHERE id_usuario = $idNuevo")->fetch_assoc();
    echo json_encode(["ok" => true, "usuario" => $u]);
    exit;
}

if ($accion == 'nuevo_pedido') {
    $cliente = $conn->real_escape_string($_POST['cliente']);
    $detalle = $conn->real_escape_string($_POST['detalle']);
    $total = floatval($_POST['total']);
    $nota = $conn->real_escape_string($_POST['nota_reposicion']);
    $items = json_decode($_POST['items'], true);
    $hora = date("H:i");

    $conn->query("INSERT INTO pedidos (cliente, detalle, total, estatus, nota_reposicion) VALUES ('$cliente', '$detalle', $total, 'En planta', '$nota')");
    $conn->query("INSERT INTO notificaciones (tipo, titulo, mensaje, fecha, leida) VALUES ('pedido', 'Nuevo Pedido Recibido', '$cliente realizó una orden por $$total MXN ($detalle).', 'Hoy, $hora', 0)");

    if (is_array($items)) {
        foreach ($items as $it) {
            $idP = intval($it['id_producto']);
            $cant = intval($it['cantidad']);
            $resP = $conn->query("SELECT * FROM productos WHERE id_producto = $idP");
            if ($rowP = $resP->fetch_assoc()) {
                $nuevoStock = max(0, intval($rowP['stock']) - $cant);
                $conn->query("UPDATE productos SET stock = $nuevoStock WHERE id_producto = $idP");
                if ($nuevoStock <= intval($rowP['stock_minimo'])) {
                    $nom = $conn->real_escape_string($rowP['nombre']);
                    $uni = $conn->real_escape_string($rowP['unidad']);
                    $conn->query("INSERT INTO notificaciones (tipo, titulo, mensaje, fecha, leida) VALUES ('stock', '⚠️ Stock próximo a agotarse', '$nom bajó a $nuevoStock $uni. Cliente notificado de reposición en 5 días a 1 semana.', 'Hoy, $hora', 0)");
                }
            }
        }
    }
    echo json_encode(["ok" => true, "mensaje" => "Pedido registrado en MySQL"]);
    exit;
}

if ($accion == 'guardar_producto') {
    $id = intval($_POST['id_producto']);
    $cat = $conn->real_escape_string($_POST['categoria']);
    $nom = $conn->real_escape_string($_POST['nombre']);
    $desc = $conn->real_escape_string($_POST['descripcion']);
    $uni = $conn->real_escape_string($_POST['unidad']);
    $precio = floatval($_POST['precio']);
    $stock = intval($_POST['stock']);
    $min = intval($_POST['stock_minimo']);
    $hora = date("H:i");

    if ($id > 0) {
        $conn->query("UPDATE productos SET categoria='$cat', nombre='$nom', descripcion='$desc', unidad='$uni', precio=$precio, stock=$stock, stock_minimo=$min WHERE id_producto=$id");
    } else {
        $conn->query("INSERT INTO productos (categoria, nombre, descripcion, unidad, precio, stock, stock_minimo) VALUES ('$cat', '$nom', '$desc', '$uni', $precio, $stock, $min)");
    }

    if ($stock <= $min) {
        $conn->query("INSERT INTO notificaciones (tipo, titulo, mensaje, fecha, leida) VALUES ('stock', '⚠️ Inventario Bajo Detectado', '$nom tiene $stock $uni (mínimo: $min). Aviso activo de 5 días a 1 semana para clientes.', 'Hoy, $hora', 0)");
    }
    echo json_encode(["ok" => true, "mensaje" => "Catálogo actualizado en MySQL"]);
    exit;
}

if ($accion == 'reabastecer_stock') {
    $id = intval($_POST['id_producto']);
    $conn->query("UPDATE productos SET stock = stock + 30 WHERE id_producto = $id");
    echo json_encode(["ok" => true, "mensaje" => "+30 unidades agregadas al inventario"]);
    exit;
}

if ($accion == 'eliminar_producto') {
    $id = intval($_POST['id_producto']);
    $conn->query("DELETE FROM productos WHERE id_producto = $id");
    echo json_encode(["ok" => true, "mensaje" => "Producto eliminado"]);
    exit;
}

if ($accion == 'guardar_usuario') {
    $id = intval($_POST['id_usuario']);
    $nom = $conn->real_escape_string($_POST['nombre']);
    $cor = $conn->real_escape_string($_POST['correo']);
    $rol = $conn->real_escape_string($_POST['rol']);
    $pass = $conn->real_escape_string($_POST['password']);
    $acc = $conn->real_escape_string($_POST['nivel_acceso']);

    if ($id > 0) {
        $conn->query("UPDATE usuarios SET nombre='$nom', correo='$cor', rol='$rol', password='$pass', nivel_acceso='$acc' WHERE id_usuario=$id");
    } else {
        $conn->query("INSERT INTO usuarios (nombre, correo, password, rol, nivel_acceso) VALUES ('$nom', '$cor', '$pass', '$rol', '$acc')");
    }
    echo json_encode(["ok" => true, "mensaje" => "Usuario guardado en MySQL"]);
    exit;
}

if ($accion == 'eliminar_usuario') {
    $id = intval($_POST['id_usuario']);
    $conn->query("DELETE FROM usuarios WHERE id_usuario = $id");
    echo json_encode(["ok" => true, "mensaje" => "Usuario eliminado"]);
    exit;
}

if ($accion == 'cambiar_acceso') {
    $id = intval($_POST['id_usuario']);
    $nivel = $conn->real_escape_string($_POST['nivel']);
    $conn->query("UPDATE usuarios SET nivel_acceso = '$nivel' WHERE id_usuario = $id");
    echo json_encode(["ok" => true, "mensaje" => "Permiso actualizado"]);
    exit;
}

if ($accion == 'cambiar_estatus_pedido') {
    $id = intval($_POST['id_pedido']);
    $est = $conn->real_escape_string($_POST['estatus']);
    $conn->query("UPDATE pedidos SET estatus = '$est' WHERE id_pedido = $id");
    echo json_encode(["ok" => true, "mensaje" => "Estatus actualizado"]);
    exit;
}

if ($accion == 'nuevo_incidente') {
    $cli = $conn->real_escape_string($_POST['cliente']);
    $falla = $conn->real_escape_string($_POST['falla']);
    $desc = $conn->real_escape_string($_POST['desc']);
    $hora = date("H:i");
    $conn->query("INSERT INTO incidentes (cliente, tipo_falla, descripcion) VALUES ('$cli', '$falla', '$desc')");
    $conn->query("INSERT INTO notificaciones (tipo, titulo, mensaje, fecha, leida) VALUES ('incidente', '⚠️ Reporte de Calidad Activado', '$cli reportó: $falla ($desc).', 'Hoy, $hora', 0)");
    echo json_encode(["ok" => true, "mensaje" => "Reporte enviado a laboratorio"]);
    exit;
}

if ($accion == 'resolver_garantia') {
    $id = intval($_POST['id_incidente']);
    $res = $conn->real_escape_string($_POST['resolucion']);
    $conn->query("UPDATE incidentes SET resolucion_garantia = '$res' WHERE id_incidente = $id");
    echo json_encode(["ok" => true, "mensaje" => "Garantía actualizada"]);
    exit;
}

if ($accion == 'nueva_foto') {
    $cli = $conn->real_escape_string($_POST['cliente']);
    $obra = $conn->real_escape_string($_POST['obra']);
    $url = $conn->real_escape_string($_POST['url']);
    $obs = $conn->real_escape_string($_POST['obs']);
    $conn->query("INSERT INTO galeria_entregas (cliente, nombre_obra, url_imagen, observaciones) VALUES ('$cli', '$obra', '$url', '$obs')");
    echo json_encode(["ok" => true, "mensaje" => "Evidencia guardada"]);
    exit;
}

if ($accion == 'llegada_conductor') {
    $chofer = $conn->real_escape_string($_POST['conductor']);
    $hora = $conn->real_escape_string($_POST['hora']);
    $demora = $conn->real_escape_string($_POST['demora']);
    $hAct = date("H:i");
    $conn->query("INSERT INTO llegadas_conductor (conductor, hora_llegada, motivo_demora) VALUES ('$chofer', '$hora', '$demora')");
    $conn->query("INSERT INTO notificaciones (tipo, titulo, mensaje, fecha, leida) VALUES ('llegada', '🚛 Llegada de Unidad a Obra', '$chofer registró llegada a las $hora hrs ($demora).', 'Hoy, $hAct', 0)");
    echo json_encode(["ok" => true, "mensaje" => "Llegada registrada"]);
    exit;
}

if ($accion == 'toggle_favorito') {
    $idP = intval($_POST['id_producto']);
    $ex = $conn->query("SELECT * FROM favoritos WHERE id_producto = $idP");
    if ($ex->num_rows > 0) $conn->query("DELETE FROM favoritos WHERE id_producto = $idP");
    else $conn->query("INSERT INTO favoritos (id_producto) VALUES ($idP)");
    echo json_encode(["ok" => true]);
    exit;
}

if ($accion == 'nueva_resena') {
    $cli = $conn->real_escape_string($_POST['cliente']);
    $est = intval($_POST['estrellas']);
    $com = $conn->real_escape_string($_POST['comentario']);
    $conn->query("INSERT INTO resenas (cliente, estrellas, comentario) VALUES ('$cli', $est, '$com')");
    echo json_encode(["ok" => true, "mensaje" => "Opinión publicada"]);
    exit;
}

if ($accion == 'marcar_leidas') {
    $conn->query("UPDATE notificaciones SET leida = 1");
    echo json_encode(["ok" => true]);
    exit;
}
?>