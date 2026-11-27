<!DOCTYPE html>
<html dir="ltr" lang="es">
  <head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex,nofollow" />
    <title>Casa Kids - Iniciar sesión</title>
    <link rel="icon" type="image/png" sizes="16x16" href="assets/images/favicon.png" />
    <link href="dist/css/style.min.css" rel="stylesheet" />
    <style>
      /* El fondo oscuro cubre toda la pantalla (sin franja blanca abajo) */
      html, body { min-height: 100%; background: #343a40; }
      .auth-wrapper { min-height: 100vh; padding: 24px 16px; }
      .auth-box { width: 100%; max-width: 420px; }
      /* Mensajes del login: grandes y con contraste */
      #resultado .alert { font-size: 15px; margin: 16px 0 0; }
    </style>
  </head>
  <body>
    <div class="main-wrapper">
      <div class="preloader">
        <div class="lds-ripple">
          <div class="lds-pos"></div>
          <div class="lds-pos"></div>
        </div>
      </div>

      <div class="auth-wrapper d-flex no-block justify-content-center align-items-center bg-dark">
        <div class="auth-box bg-dark border-top border-secondary">

          <!-- Iniciar sesión -->
          <div id="loginform">
            <div class="text-center pt-3 pb-3">
              <span class="db"><img src="assets/images/logo.png" alt="Casa Kids" /></span>
            </div>
            <form class="form-horizontal mt-3" id="loginForm" autocomplete="on">
              <div class="row pb-4">
                <div class="col-12">
                  <div class="input-group mb-3">
                    <span class="input-group-text bg-success text-white h-100"><i class="mdi mdi-account fs-4"></i></span>
                    <input type="text" class="form-control form-control-lg" placeholder="Usuario" aria-label="Usuario"
                           required id="nombre_usuario" name="nombre_usuario" autocomplete="username" />
                  </div>
                  <div class="input-group mb-3">
                    <span class="input-group-text bg-warning text-white h-100"><i class="mdi mdi-lock fs-4"></i></span>
                    <input type="password" class="form-control form-control-lg" placeholder="Contraseña" aria-label="Contraseña"
                           required id="contrasena" name="contrasena" autocomplete="current-password" />
                  </div>
                </div>
              </div>
              <div class="row border-top border-secondary">
                <div class="col-12">
                  <div class="pt-3 d-flex flex-wrap gap-2 justify-content-between">
                    <button class="btn btn-info" id="to-recover" type="button">
                      <i class="mdi mdi-lock me-1"></i> ¿Olvidaste tu contraseña?
                    </button>
                    <button class="btn btn-success text-white" type="submit" id="btnIngresar">Ingresar</button>
                  </div>
                  <div id="resultado" role="alert" aria-live="polite"></div>
                </div>
              </div>
            </form>
          </div>

          <!-- Recuperar contraseña: oculto hasta pulsar el botón -->
          <div id="recoverform" style="display: none">
            <div class="text-center pt-3 pb-3">
              <span class="db"><img src="assets/images/logo.png" alt="Casa Kids" /></span>
            </div>
            <div class="alert alert-info mt-3">
              <h5 class="alert-heading"><i class="mdi mdi-key-variant"></i> ¿Olvidaste tu contraseña?</h5>
              <p class="mb-0">
                Pide a un administrador del sistema que te asigne una contraseña nueva desde
                el menú <strong>Usuarios</strong> &rarr; <strong>Cambiar contraseña</strong>.
                Si tu usuario quedó bloqueado por intentos fallidos, el administrador también puede desbloquearlo.
              </p>
            </div>
            <div class="pt-3 border-top border-secondary">
              <button class="btn btn-success text-white" id="to-login" type="button">
                <i class="mdi mdi-arrow-left me-1"></i> Volver a iniciar sesión
              </button>
            </div>
          </div>

        </div>
      </div>
    </div>

    <script src="assets/libs/jquery/dist/jquery.min.js"></script>
    <script src="assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      // Muestra un mensaje del login con color según el tipo: danger, warning, success
      function mostrarMensaje(tipo, texto) {
        $('#resultado').html('').append($('<div class="alert"></div>').addClass('alert-' + tipo).text(texto));
      }

      $(document).ready(function () {
        $('#loginForm').submit(function (e) {
          e.preventDefault();
          $('#btnIngresar').prop('disabled', true);
          $.ajax({
            type: 'POST',
            url: 'class/login.php',
            data: $(this).serialize(),
            success: function (response) {
              // Algunas respuestas traen un número: "error_contrasena|2", "error_bloqueado|15"
              var partes = String(response).trim().split('|');
              var codigo = partes[0];
              var numero = parseInt(partes[1], 10);

              if (codigo === 'success') {
                mostrarMensaje('success', 'Bienvenido. Entrando...');
                setTimeout(function () { window.location.href = 'index.php'; }, 800);
                return;
              }
              if (codigo === 'error_contrasena') {
                mostrarMensaje('danger', 'Contraseña incorrecta.' + (numero > 0
                  ? ' Te ' + (numero === 1 ? 'queda 1 intento' : 'quedan ' + numero + ' intentos') + ' antes de que el usuario se bloquee.'
                  : ''));
                $('#contrasena').val('').focus();
              } else if (codigo === 'error_bloqueado') {
                mostrarMensaje('warning', 'Usuario bloqueado por intentos fallidos. Intenta de nuevo en ' +
                  numero + (numero === 1 ? ' minuto' : ' minutos') + ' o pide a un administrador que lo desbloquee.');
              } else if (codigo === 'error_usuario') {
                mostrarMensaje('danger', 'Usuario no encontrado.');
              } else if (codigo === 'error_inactivo') {
                mostrarMensaje('warning', 'Este usuario está desactivado. Consulta con un administrador.');
              } else {
                mostrarMensaje('danger', 'No se pudo iniciar sesión. Intenta de nuevo.');
              }
              $('#btnIngresar').prop('disabled', false);
            },
            error: function () {
              mostrarMensaje('danger', 'Error de conexión. Revisa la red e intenta de nuevo.');
              $('#btnIngresar').prop('disabled', false);
            }
          });
        });

        // Recuperar contraseña: se muestra solo al pulsar el botón
        $('#to-recover').on('click', function () {
          $('#loginform').slideUp();
          $('#recoverform').fadeIn();
        });
        $('#to-login').on('click', function () {
          $('#recoverform').hide();
          $('#loginform').fadeIn();
        });
      });
      $('.preloader').fadeOut();
    </script>
  </body>
</html>
