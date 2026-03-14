<?php
session_start();

// CAPA DE ACCESO: Si no hay sesión activa, redirigir al login
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Conexión simple a MySQL
$conexion = new mysqli("localhost", "root", "", "control_proveedores");

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// EJECUTAR ESCANEO AUTOMÁTICO DE ALERTAS
include 'notificador.php';
enviarNotificacionAutomatica($conexion);

// Determinar ROL y ÁREA (Si no existen, asumir valores por defecto para compatibilidad)
$rol_usuario = $_SESSION['rol'] ?? 'ADMIN'; 
$area_asignada = $_SESSION['area_asignada'] ?? 'TODAS';

// Construir consulta filtrada
$sql = "SELECT * FROM proveedores_tech";

// SI ES USUARIO (NO ADMIN) -> FILTRAR POR SU ÁREA
if ($rol_usuario !== 'ADMIN') {
    $area_escapada = $conexion->real_escape_string($area_asignada);
    $sql .= " WHERE area_responsable = '$area_escapada'";
}

$resultado = $conexion->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGP-CNE | Panel de Proveedores</title>
    <!-- Modern Typography -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-green: #006738;
            --secondary-yellow: #F9A11B;
            --dark-text: #1a1a1a;
            --light-bg: #f8faf9;
            --white: #ffffff;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background-color: var(--light-bg);
            color: var(--dark-text);
            line-height: 1.6;
        }

        /* Navbar Styling */
        nav {
            background: var(--white);
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-logo {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .nav-logo img {
            height: 50px;
            width: auto;
        }

        .nav-title {
            font-weight: 600;
            font-size: 1.2rem;
            color: var(--primary-green);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .card {
            background: var(--white);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        h2 {
            color: var(--primary-green);
            font-size: 1.5rem;
            position: relative;
            padding-bottom: 0.5rem;
        }

        h2::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 4px;
            background: var(--secondary-yellow);
            border-radius: 2px;
        }

        /* Table Styling */
        .table-responsive {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #edf2f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            background-color: #f8faf9;
            color: var(--primary-green);
            font-weight: 600;
            padding: 1rem;
            border-bottom: 2px solid #edf2f0;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #edf2f0;
            color: #444;
        }

        tr:hover {
            background-color: #fcfdfe;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .vigente {
            background-color: #e6f4ea;
            color: #1e7e34;
        }

        .vencido {
            background-color: #fdeaea;
            color: #d32f2f;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>

    <nav>
        <div class="nav-logo">
            <img src="img/logo.png" alt="Logo">
            <span class="nav-title">SGP - CNE</span>
            <div style="display: flex; gap: 15px; margin-left: 30px;">
                <a href="index.php" style="text-decoration: none; color: var(--primary-green); font-weight: 600;">📦 Proveedores</a>
            </div>
            <a href="config_alertas.php" title="Configurar Alertas" style="text-decoration: none; font-size: 1.2rem; margin-left: 20px;">⚙️</a>
        </div>
        <div class="user-info" style="display: flex; align-items: center; gap: 15px;">
            <span style="color: #666; font-size: 0.9rem;">
                Bienvenido, <strong><?php echo $_SESSION['nombre']; ?></strong>
            </span>
            <a href="logout_portal.php" style="
                background: var(--primary-green);
                color: white;
                text-decoration: none;
                padding: 8px 15px;
                border-radius: 8px;
                font-size: 0.85rem;
                font-weight: 600;
                transition: all 0.3s;
            ">Salir</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="header-section">
                <h2>Panel de Proveedores Tecnológicos</h2>
                <div style="display: flex; gap: 10px;">
                    <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'ADMIN'): ?>
                    <a href="usuarios.php" style="
                        background:var(--secondary-yellow);
                        color: white;
                        text-decoration: none;
                        padding: 10px 20px;
                        border-radius: 10px;
                        font-weight: 600;
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        transition: all 0.3s;
                    " onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                        <span>👥</span> Gestión Usuarios
                    </a>
                    <?php endif; ?>

                    <a href="agregar.php" style="
                        background: var(--primary-green);
                        color: white;
                        text-decoration: none;
                        padding: 10px 20px;
                        border-radius: 10px;
                        font-weight: 600;
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        transition: all 0.3s;
                    " onmouseover="this.style.background='#00562f'; this.style.transform='translateY(-2px)'" onmouseout="this.style.background='#006738'; this.style.transform='translateY(0)'">
                        <span>+</span> Nuevo Proveedor
                    </a>
                </div>
            </div>

            <?php 
            // ALERTAS DE VENCIMIENTO (30 DÍAS)
            $alertas = [];
            $hoy = new DateTime();
            $sql_alertas = "SELECT id, nombre_proveedor, fecha_fin_renovacion, area_responsable FROM proveedores_tech WHERE fecha_fin_renovacion != '0000-00-00'";
            $res_alertas = $conexion->query($sql_alertas);
            
            while($alerta_row = $res_alertas->fetch_assoc()) {
                $fecha_vence = new DateTime($alerta_row['fecha_fin_renovacion']);
                $diferencia = $hoy->diff($fecha_vence);
                $dias_restantes = (int)$diferencia->format("%r%a");

                if ($dias_restantes <= 30 && $dias_restantes >= 0) {
                    $msg_wa = urlencode("🔔 *SGP-CNE ALERTA*: El contrato de " . $alerta_row['nombre_proveedor'] . " vence en " . $dias_restantes . " días (" . date('d/m/Y', strtotime($alerta_row['fecha_fin_renovacion'])) . "). Área responsable: " . $alerta_row['area_responsable']);
                    $btn_wa = "<a href='https://wa.me/?text=$msg_wa' target='_blank' style='color: #25d366; text-decoration: none; font-weight: bold; margin-left: 10px;'>📲 Enviar Alerta</a>";
                    
                    $alertas[] = "El contrato de <strong>" . $alerta_row['nombre_proveedor'] . "</strong> vence en <strong>" . $dias_restantes . " días</strong>." . $btn_wa;
                } elseif ($dias_restantes < 0) {
                    $msg_wa = urlencode("⚠️ *SGP-CNE VENCIDO*: El contrato de " . $alerta_row['nombre_proveedor'] . " está VENCIDO hace " . abs($dias_restantes) . " días. Favor gestionar renovación urgente.");
                    $btn_wa = "<a href='https://wa.me/?text=$msg_wa' target='_blank' style='color: #25d366; text-decoration: none; font-weight: bold; margin-left: 10px;'>📲 Enviar Alerta</a>";

                    $alertas[] = "El contrato de <strong>" . $alerta_row['nombre_proveedor'] . "</strong> ha <strong>vencido</strong> (" . abs($dias_restantes) . " días de retraso)." . $btn_wa;
                }
            }
            ?>

            <?php if(!empty($alertas)): ?>
                <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 10px; margin-bottom: 2rem; border: 1px solid #ffeeba;">
                    <h4 style="margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">🔔 Alertas de Mantenimiento / Vencimiento:</h4>
                    <ul style="margin-left: 20px; font-size: 0.95rem;">
                        <?php foreach($alertas as $a): ?>
                            <li><?php echo $a; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if(isset($_GET['msg'])): ?>
                <?php if($_GET['msg'] == 'success'): ?>
                    <div style="background: #e6f4ea; color: #1e7e34; padding: 15px; border-radius: 10px; margin-bottom: 2rem; font-weight: 600; border: 1px solid #c3e6cb;">
                        ✓ Proveedor registrado exitosamente.
                    </div>
                <?php elseif($_GET['msg'] == 'updated'): ?>
                    <div style="background: #e1f5fe; color: #0288d1; padding: 15px; border-radius: 10px; margin-bottom: 2rem; font-weight: 600; border: 1px solid #b3e5fc;">
                        ℹ Mantenimiento realizado: Los datos del proveedor se actualizaron correctamente.
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Proveedor</th>
                            <th>Fecha Inicio</th>
                            <th>Mantenimiento</th>
                            <th>Fin / Renovación</th>
                            <th>Vigencia</th>
                            <th>Estatus</th>
                            <th>Área Responsable</th>
                            <th>Documento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Volver a obtener los resultados para la tabla
                        $resultado = $conexion->query($sql);
                        while($row = $resultado->fetch_assoc()): 
                        ?>
                        <tr>
                            <td style="font-weight: 600;">
                                <a href="editar.php?id=<?php echo $row['id']; ?>" style="color: var(--primary-green); text-decoration: none;" title="Realizar Mantenimiento">
                                    <?php echo $row['nombre_proveedor']; ?>
                                </a>
                            </td>
                            <td>
                                <?php echo ($row['fecha_inicio'] && $row['fecha_inicio'] != '0000-00-00') ? date('d/m/Y', strtotime($row['fecha_inicio'])) : '---'; ?>
                            </td>
                            <td>
                                <?php echo ($row['fecha_mantenimiento'] && $row['fecha_mantenimiento'] != '0000-00-00') ? date('d/m/Y', strtotime($row['fecha_mantenimiento'])) : '<span style="color: #999;">Pendiente</span>'; ?>
                            </td>
                            <td>
                                <?php echo ($row['fecha_fin_renovacion'] && $row['fecha_fin_renovacion'] != '0000-00-00') ? date('d/m/Y', strtotime($row['fecha_fin_renovacion'])) : '<span style="color: #999;">Pendiente</span>'; ?>
                            </td>
                            <td><?php echo $row['vigencia_meses']; ?> meses</td>
                            <td>
                                <span class="status-badge <?php echo strtolower($row['estatus_contrato']); ?>">
                                    <?php echo $row['estatus_contrato']; ?>
                                </span>
                            </td>
                            <td><?php echo $row['area_responsable']; ?></td>
                            <td>
                                <?php 
                                // Mostrar todos los PDFs disponibles (1 al 10)
                                $tiene_archivos = false;
                                $pdf_count = 0;
                                
                                for ($i = 1; $i <= 10; $i++) {
                                    $campo = ($i == 1) ? 'archivo_pdf' : 'archivo_pdf_' . $i;
                                    if (!empty($row[$campo])) {
                                        $tiene_archivos = true;
                                        $pdf_count++;
                                        $color = ($i == 1) ? '#e74c3c' : '#3498db';
                                        $etiqueta = ($i == 1) ? 'Principal' : 'Doc ' . $i;
                                        echo '<a href="uploads/' . $row[$campo] . '" target="_blank" style="color: ' . $color . '; text-decoration: none; font-weight: 600; display: block; margin-bottom: 3px; font-size: 0.85rem;">';
                                        echo '📄 ' . $etiqueta;
                                        echo '</a>';
                                    }
                                }
                                
                                if (!$tiene_archivos): ?>
                                    <div style="color: #ccc; font-size: 0.8rem;">Sin archivos</div>
                                <?php endif; ?>
                                
                                <!-- Botón para agregar más PDFs -->
                                <?php if ($pdf_count < 10): ?>
                                <button type="button" onclick="abrirModalPDF(<?php echo $row['id']; ?>, '<?php echo addslashes($row['nombre_proveedor']); ?>')" style="
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 4px;
                                    margin-top: 5px;
                                    padding: 5px 10px;
                                    background: linear-gradient(135deg, #F9A11B, #e8900a);
                                    border: none;
                                    border-radius: 6px;
                                    color: white;
                                    text-decoration: none;
                                    font-size: 0.75rem;
                                    font-weight: 600;
                                    cursor: pointer;
                                    transition: all 0.2s;
                                    box-shadow: 0 2px 6px rgba(249, 161, 27, 0.3);
                                " onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 8px rgba(249, 161, 27, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 6px rgba(249, 161, 27, 0.3)'">
                                    ➕ Agregar
                                </button>
                                <?php endif; ?>
                                
                                <!-- Botón para editar documentos y fechas -->
                                <button type="button" onclick='abrirModalEditar(<?php echo json_encode([
                                    "id" => $row["id"],
                                    "nombre" => $row["nombre_proveedor"],
                                    "ruc" => $row["ruc"] ?? "",
                                    "fecha_inicio" => $row["fecha_inicio"],
                                    "fecha_mantenimiento" => $row["fecha_mantenimiento"],
                                    "fecha_fin" => $row["fecha_fin_renovacion"],
                                    "pdf1" => $row["archivo_pdf"],
                                    "pdf2" => $row["archivo_pdf_2"],
                                    "pdf3" => $row["archivo_pdf_3"] ?? "",
                                    "pdf4" => $row["archivo_pdf_4"] ?? "",
                                    "pdf5" => $row["archivo_pdf_5"] ?? "",
                                    "pdf6" => $row["archivo_pdf_6"] ?? "",
                                    "pdf7" => $row["archivo_pdf_7"] ?? "",
                                    "pdf8" => $row["archivo_pdf_8"] ?? "",
                                    "pdf9" => $row["archivo_pdf_9"] ?? "",
                                    "pdf10" => $row["archivo_pdf_10"] ?? ""
                                ]); ?>)' style="
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 4px;
                                    margin-top: 5px;
                                    margin-left: 5px;
                                    padding: 5px 10px;
                                    background: linear-gradient(135deg, #3498db, #2980b9);
                                    border: none;
                                    border-radius: 6px;
                                    color: white;
                                    text-decoration: none;
                                    font-size: 0.75rem;
                                    font-weight: 600;
                                    cursor: pointer;
                                    transition: all 0.2s;
                                    box-shadow: 0 2px 6px rgba(52, 152, 219, 0.3);
                                " onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 8px rgba(52, 152, 219, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 6px rgba(52, 152, 219, 0.3)'">
                                    ✏️ Editar
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal para subir PDF rápidamente -->
    <div id="modalPDF" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div style="background: white; padding: 2rem; border-radius: 16px; width: 90%; max-width: 500px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); animation: modalSlide 0.3s ease;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="color: var(--primary-green); margin: 0;">📁 Agregar Documento PDF</h3>
                <button onclick="cerrarModalPDF()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #999;">&times;</button>
            </div>
            
            <p style="color: #666; margin-bottom: 1rem;">Proveedor: <strong id="modalNombreProveedor"></strong></p>
            
            <form id="formSubirPDF" enctype="multipart/form-data" style="margin-top: 1rem;">
                <input type="hidden" id="modalProveedorId" name="proveedor_id">
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-weight: 600; color: var(--primary-green); margin-bottom: 0.5rem;">Selecciona el archivo PDF:</label>
                    <input type="file" name="archivo_pdf" id="inputFilePDF" accept=".pdf" required style="
                        width: 100%;
                        padding: 15px;
                        border: 2px dashed #ccc;
                        border-radius: 10px;
                        font-size: 1rem;
                        cursor: pointer;
                    " onchange="validarArchivoPDF(this)">
                    <small style="color: #888; display: block; margin-top: 5px;">📎 Solo archivos PDF, máximo 10MB</small>
                </div>

                <div id="pdfPreview" style="display: none; background: #f8faf9; padding: 15px; border-radius: 10px; margin-bottom: 1rem;">
                    <span style="color: var(--primary-green); font-weight: 600;">✓ Archivo seleccionado:</span>
                    <span id="nombreArchivoPDF" style="color: #666;"></span>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 1.5rem;">
                    <button type="submit" style="
                        flex: 1;
                        background: linear-gradient(135deg, var(--primary-green), #00562f);
                        color: white;
                        padding: 12px 20px;
                        border: none;
                        border-radius: 10px;
                        font-size: 1rem;
                        font-weight: 600;
                        cursor: pointer;
                        transition: all 0.3s;
                    " onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                        📤 Subir Documento
                    </button>
                    <button type="button" onclick="cerrarModalPDF()" style="
                        padding: 12px 20px;
                        background: #f1f1f1;
                        border: none;
                        border-radius: 10px;
                        font-size: 1rem;
                        font-weight: 600;
                        cursor: pointer;
                        color: #666;
                    ">
                        Cancelar
                    </button>
                </div>
            </form>
            
            <div id="mensajeSubida" style="display: none; margin-top: 1rem; padding: 15px; border-radius: 10px; text-align: center;"></div>
        </div>
    </div>

    <style>
        @keyframes modalSlide {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>

    <script>
    function abrirModalPDF(id, nombre) {
        document.getElementById('modalProveedorId').value = id;
        document.getElementById('modalNombreProveedor').textContent = nombre;
        document.getElementById('modalPDF').style.display = 'flex';
        document.getElementById('formSubirPDF').reset();
        document.getElementById('pdfPreview').style.display = 'none';
        document.getElementById('mensajeSubida').style.display = 'none';
    }

    function cerrarModalPDF() {
        document.getElementById('modalPDF').style.display = 'none';
    }

    function validarArchivoPDF(input) {
        if (input.files.length > 0) {
            const file = input.files[0];
            const fileSize = file.size / 1024 / 1024;
            
            if (fileSize > 10) {
                alert("El archivo es demasiado pesado (" + fileSize.toFixed(2) + "MB). Por favor sube uno menor a 10MB.");
                input.value = '';
                document.getElementById('pdfPreview').style.display = 'none';
                return;
            }
            
            if (!file.name.toLowerCase().endsWith('.pdf')) {
                alert("Solo se permiten archivos PDF.");
                input.value = '';
                document.getElementById('pdfPreview').style.display = 'none';
                return;
            }
            
            document.getElementById('nombreArchivoPDF').textContent = file.name;
            document.getElementById('pdfPreview').style.display = 'block';
        }
    }

    // Cerrar modal al hacer clic fuera
    document.getElementById('modalPDF').addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarModalPDF();
        }
    });

    // Manejar envío del formulario
    document.getElementById('formSubirPDF').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const mensaje = document.getElementById('mensajeSubida');
        
        mensaje.style.display = 'block';
        mensaje.style.background = '#e1f5fe';
        mensaje.style.color = '#0288d1';
        mensaje.innerHTML = '⏳ Subiendo documento...';
        
        fetch('subir_pdf_rapido.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                mensaje.style.background = '#e6f4ea';
                mensaje.style.color = '#1e7e34';
                mensaje.innerHTML = '✓ ' + data.message;
                
                setTimeout(() => {
                    cerrarModalPDF();
                    location.reload();
                }, 1500);
            } else {
                mensaje.style.background = '#fdeaea';
                mensaje.style.color = '#d32f2f';
                mensaje.innerHTML = '✗ ' + data.message;
            }
        })
        .catch(error => {
            mensaje.style.background = '#fdeaea';
            mensaje.style.color = '#d32f2f';
            mensaje.innerHTML = '✗ Error al subir el archivo';
        });
    });

    // ========== MODAL DE EDICIÓN ==========
    let datosProveedorActual = null;

    function abrirModalEditar(datos) {
        datosProveedorActual = datos;
        document.getElementById('editNombreProveedor').textContent = datos.nombre;
        document.getElementById('editProveedorId').value = datos.id;
        document.getElementById('editRuc').value = datos.ruc || ''; // Cargar RUC
        document.getElementById('editFechaInicio').value = datos.fecha_inicio || '';
        document.getElementById('editFechaMantenimiento').value = datos.fecha_mantenimiento || '';
        document.getElementById('editFechaFin').value = datos.fecha_fin || '';
        
        // Generar lista de documentos
        const listaDocs = document.getElementById('listaDocumentos');
        listaDocs.innerHTML = '';
        
        for (let i = 1; i <= 10; i++) {
            const pdfKey = 'pdf' + i;
            const archivo = datos[pdfKey];
            if (archivo) {
                const etiqueta = (i == 1) ? 'Principal' : 'Doc ' + i;
                listaDocs.innerHTML += `
                    <div class="doc-item" id="doc-item-${i}">
                        <div class="doc-info">
                            <span class="doc-label">📄 ${etiqueta}</span>
                            <a href="uploads/${archivo}" target="_blank" class="doc-link">${archivo.substring(0, 30)}...</a>
                        </div>
                        <div class="doc-actions">
                            <label class="btn-reemplazar">
                                🔄 Reemplazar
                                <input type="file" accept=".pdf" onchange="reemplazarPDF(${datos.id}, ${i}, this)" style="display: none;">
                            </label>
                            <button type="button" class="btn-eliminar" onclick="eliminarPDF(${datos.id}, ${i})">🗑️</button>
                        </div>
                    </div>
                `;
            }
        }
        
        if (listaDocs.innerHTML === '') {
            listaDocs.innerHTML = '<div style="color: #999; text-align: center; padding: 20px;">No hay documentos subidos</div>';
        }
        
        document.getElementById('modalEditar').style.display = 'flex';
        document.getElementById('mensajeEdicion').style.display = 'none';
    }

    function cerrarModalEditar() {
        document.getElementById('modalEditar').style.display = 'none';
    }

    document.getElementById('modalEditar')?.addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarModalEditar();
        }
    });

    // Guardar fechas
    document.getElementById('formEditarFechas')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const mensaje = document.getElementById('mensajeEdicion');
        
        mensaje.style.display = 'block';
        mensaje.style.background = '#e1f5fe';
        mensaje.style.color = '#0288d1';
        mensaje.innerHTML = '⏳ Guardando cambios...';
        
        fetch('editar_rapido.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                mensaje.style.background = '#e6f4ea';
                mensaje.style.color = '#1e7e34';
                mensaje.innerHTML = '✓ ' + data.message;
                
                setTimeout(() => {
                    cerrarModalEditar();
                    location.reload();
                }, 1500);
            } else {
                mensaje.style.background = '#fdeaea';
                mensaje.style.color = '#d32f2f';
                mensaje.innerHTML = '✗ ' + data.message;
            }
        })
        .catch(error => {
            mensaje.style.background = '#fdeaea';
            mensaje.style.color = '#d32f2f';
            mensaje.innerHTML = '✗ Error al guardar';
        });
    });

    function eliminarPDF(proveedorId, numPdf) {
        if (!confirm('¿Estás seguro de eliminar este documento?')) return;
        
        fetch('eliminar_pdf.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `proveedor_id=${proveedorId}&num_pdf=${numPdf}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('doc-item-' + numPdf)?.remove();
                // Verificar si quedan documentos
                const lista = document.getElementById('listaDocumentos');
                if (lista.querySelectorAll('.doc-item').length === 0) {
                    lista.innerHTML = '<div style="color: #999; text-align: center; padding: 20px;">No hay documentos subidos</div>';
                }
            } else {
                alert('Error: ' + data.message);
            }
        });
    }

    function reemplazarPDF(proveedorId, numPdf, input) {
        if (input.files.length === 0) return;
        
        const file = input.files[0];
        if (file.size > 10 * 1024 * 1024) {
            alert('El archivo excede los 10MB');
            return;
        }
        
        const formData = new FormData();
        formData.append('proveedor_id', proveedorId);
        formData.append('num_pdf', numPdf);
        formData.append('archivo_pdf', file);
        
        fetch('reemplazar_pdf.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('✓ Documento reemplazado correctamente');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
    </script>

    <!-- Modal de Edición Rápida -->
    <div id="modalEditar" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; overflow-y: auto; padding: 20px;">
        <div style="background: white; padding: 2rem; border-radius: 16px; width: 95%; max-width: 700px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); animation: modalSlide 0.3s ease; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid var(--secondary-yellow); padding-bottom: 1rem;">
                <h3 style="color: var(--primary-green); margin: 0;">✏️ Editar Proveedor</h3>
                <button onclick="cerrarModalEditar()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #999;">&times;</button>
            </div>
            
            <p style="color: #666; margin-bottom: 1.5rem; font-size: 1.1rem;">Proveedor: <strong id="editNombreProveedor"></strong></p>
            
            <!-- Sección de Fechas -->
            <form id="formEditarFechas">
                <input type="hidden" id="editProveedorId" name="proveedor_id">
                
                <div style="background: #f8faf9; padding: 1.5rem; border-radius: 12px; margin-bottom: 1.5rem;">
                    <h4 style="color: var(--primary-green); margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
                        📅 Modificar Fechas y RUC
                    </h4>
                    
                    <!-- Campo RUC -->
                    <div style="margin-bottom: 1rem; padding: 12px; background: #fff5f5; border: 1px solid #fed7d7; border-radius: 8px;">
                        <label style="display: block; font-weight: 600; color: #e53e3e; margin-bottom: 5px; font-size: 0.9rem;">🔒 RUC (Dato Privado)</label>
                        <input type="text" id="editRuc" name="ruc" placeholder="Ej: 20123456789" maxlength="20" style="width: 100%; padding: 10px; border: 2px solid #fed7d7; border-radius: 8px; font-size: 1rem; background: white;">
                        <small style="color: #e53e3e; font-size: 0.8rem;">⚠️ Este dato es confidencial</small>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                        <div>
                            <label style="display: block; font-weight: 600; color: #555; margin-bottom: 5px; font-size: 0.9rem;">Fecha Inicio</label>
                            <input type="date" id="editFechaInicio" name="fecha_inicio" style="width: 100%; padding: 10px; border: 2px solid #eee; border-radius: 8px; font-size: 1rem;">
                        </div>
                        <div>
                            <label style="display: block; font-weight: 600; color: #555; margin-bottom: 5px; font-size: 0.9rem;">Fecha Mantenimiento</label>
                            <input type="date" id="editFechaMantenimiento" name="fecha_mantenimiento" style="width: 100%; padding: 10px; border: 2px solid #eee; border-radius: 8px; font-size: 1rem;">
                        </div>
                        <div>
                            <label style="display: block; font-weight: 600; color: #555; margin-bottom: 5px; font-size: 0.9rem;">Fecha Fin/Renovación</label>
                            <input type="date" id="editFechaFin" name="fecha_fin" style="width: 100%; padding: 10px; border: 2px solid #eee; border-radius: 8px; font-size: 1rem;">
                        </div>
                    </div>
                    <button type="submit" style="
                        margin-top: 1rem;
                        background: linear-gradient(135deg, var(--primary-green), #00562f);
                        color: white;
                        padding: 10px 20px;
                        border: none;
                        border-radius: 8px;
                        font-weight: 600;
                        cursor: pointer;
                        transition: all 0.3s;
                    ">💾 Guardar Fechas</button>
                </div>
            </form>
            
            <!-- Sección de Documentos -->
            <div style="background: #fff8f0; padding: 1.5rem; border-radius: 12px;">
                <h4 style="color: #e67e22; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
                    📁 Gestionar Documentos PDF
                </h4>
                <div id="listaDocumentos" style="max-height: 300px; overflow-y: auto;">
                    <!-- Los documentos se cargan dinámicamente -->
                </div>
            </div>
            
            <div id="mensajeEdicion" style="display: none; margin-top: 1rem; padding: 15px; border-radius: 10px; text-align: center;"></div>
            
            <div style="margin-top: 1.5rem; text-align: right;">
                <button type="button" onclick="cerrarModalEditar()" style="
                    padding: 10px 25px;
                    background: #f1f1f1;
                    border: none;
                    border-radius: 8px;
                    font-weight: 600;
                    cursor: pointer;
                    color: #666;
                ">Cerrar</button>
            </div>
        </div>
    </div>

    <style>
        .doc-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: white;
            border-radius: 8px;
            margin-bottom: 8px;
            border: 1px solid #eee;
            transition: all 0.2s;
        }
        .doc-item:hover {
            border-color: #3498db;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .doc-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .doc-label {
            font-weight: 600;
            color: var(--primary-green);
        }
        .doc-link {
            color: #666;
            font-size: 0.85rem;
            text-decoration: none;
        }
        .doc-link:hover {
            color: #3498db;
        }
        .doc-actions {
            display: flex;
            gap: 8px;
        }
        .btn-reemplazar {
            padding: 6px 12px;
            background: #3498db;
            color: white;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-reemplazar:hover {
            background: #2980b9;
        }
        .btn-eliminar {
            padding: 6px 10px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-eliminar:hover {
            background: #c0392b;
        }
    </style>

</body>
</html>