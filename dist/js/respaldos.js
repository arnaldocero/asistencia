// Pantalla Respaldos (solo administradores): lista, descarga y creación manual de respaldos.
$(document).ready(function() {
    cargarRespaldos();

    $("#btnCrearRespaldo").on("click", function() {
        const boton = $(this);
        boton.prop("disabled", true).html('<i class="mdi mdi-content-save"></i> Creando respaldo...');
        $.ajax({
            url: "class/respaldos_crear.php",
            type: "POST",
            dataType: "json",
            success: function(res) {
                if (res.status === "success") {
                    toastr.success(res.message, "Respaldos");
                } else {
                    toastr.warning(res.message);
                }
                cargarRespaldos();
            },
            error: function(xhr) {
                if (xhr.status !== 401 && xhr.status !== 403) toastr.error("Error de conexión al crear el respaldo.");
            },
            complete: function() {
                boton.prop("disabled", false).html('<i class="mdi mdi-content-save"></i> Crear respaldo ahora');
            }
        });
    });
});

// "2026-11-26 20:38" -> "26/11/2026 20:38"
function formatoFechaRespaldo(fecha) {
    const [d, h] = fecha.split(" ");
    const [a, m, dia] = d.split("-");
    return dia + "/" + m + "/" + a + " " + h;
}

function cargarRespaldos() {
    $.ajax({
        url: "class/respaldos_listar.php",
        type: "GET",
        dataType: "json",
        success: function(res) {
            if (res.status !== "success") {
                $("#tablaRespaldos").html('<tr><td colspan="5">' + escaparHtml(res.message) + "</td></tr>");
                return;
            }
            $("#diasGuardar").text(res.dias_guardar);

            // Aviso: el Cron no está corriendo (nunca hubo automático, o el último tiene más de 2 días)
            const aviso = $("#avisoRespaldo").removeClass("d-none alert-warning alert-success alert-danger");
            if (res.ultimo_automatico === null) {
                aviso.addClass("alert-warning").text("Todavía no hay respaldos automáticos. Configura el Cron Job en cPanel (ver README) para que se cree uno cada noche.");
            } else if (res.horas_desde_automatico > 48) {
                aviso.addClass("alert-danger").text("El último respaldo automático es del " + formatoFechaRespaldo(res.ultimo_automatico) +
                    ". El Cron Job de cPanel parece haber dejado de ejecutarse: revísalo.");
            } else {
                aviso.addClass("alert-success").text("Respaldo automático funcionando. Último: " + formatoFechaRespaldo(res.ultimo_automatico) + ".");
            }

            let html = "";
            res.data.forEach(function(r) {
                html += "<tr>" +
                    "<td>" + escaparHtml(formatoFechaRespaldo(r.fecha)) + "</td>" +
                    "<td>" + (r.manual ? '<span class="badge bg-info">Manual</span>' : '<span class="badge bg-secondary">Automático</span>') + "</td>" +
                    "<td>" + escaparHtml(r.tamano_kb) + " KB</td>" +
                    "<td><small>" + escaparHtml(r.archivo) + "</small></td>" +
                    '<td><a class="btn btn-sm btn-primary" href="class/respaldos_descargar.php?archivo=' + encodeURIComponent(r.archivo) + '">' +
                        '<i class="mdi mdi-download"></i> Descargar</a></td>' +
                    "</tr>";
            });
            $("#tablaRespaldos").html(html || '<tr><td colspan="5">Todavía no hay respaldos</td></tr>');
        }
    });
}
