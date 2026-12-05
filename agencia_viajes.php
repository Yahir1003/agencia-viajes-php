<?php
session_start();

$host = 'localhost';
$db   = 'agencia';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$mensajeComentario = '';
$tipoAlertaComentario = 'success';
$comentarios = [];
$promedioCalificacion = 0;
$totalComentarios = 0;
$dbDisponible = false;

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $dbDisponible = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS comentarios_viajes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre_usuario VARCHAR(100) NOT NULL,
            tema VARCHAR(100) NOT NULL DEFAULT 'Experiencia general en la página',
            calificacion TINYINT NOT NULL,
            comentario TEXT NOT NULL,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_comentario'])) {
        $nombre = trim($_POST['nombre_usuario'] ?? '');
        $tema = trim($_POST['tema'] ?? 'Experiencia general en la página');
        $calificacion = (int)($_POST['calificacion'] ?? 0);
        $textoComentario = trim($_POST['comentario'] ?? '');

        if ($nombre === '' || $textoComentario === '' || $calificacion < 1 || $calificacion > 5) {
            $mensajeComentario = 'Por favor completa tu nombre, selecciona una calificación de 1 a 5 estrellas y escribe un comentario.';
            $tipoAlertaComentario = 'danger';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO comentarios_viajes (nombre_usuario, tema, calificacion, comentario)
                VALUES (:nombre, :tema, :calificacion, :comentario)
            ");
            $stmt->execute([
                ':nombre' => mb_substr($nombre, 0, 100),
                ':tema' => mb_substr($tema, 0, 100),
                ':calificacion' => $calificacion,
                ':comentario' => mb_substr($textoComentario, 0, 1000),
            ]);
            $mensajeComentario = '¡Gracias por tu comentario y calificación! Ya quedó publicado.';
            $tipoAlertaComentario = 'success';
        }
    }

    $stmtLista = $pdo->query("
        SELECT id, nombre_usuario, tema, calificacion, comentario, creado_en
        FROM comentarios_viajes
        ORDER BY creado_en DESC
        LIMIT 12
    ");
    $comentarios = $stmtLista->fetchAll();

    $stmtStats = $pdo->query("
        SELECT COUNT(*) AS total, COALESCE(AVG(calificacion), 0) AS promedio
        FROM comentarios_viajes
    ");
    $stats = $stmtStats->fetch();
    $totalComentarios = (int)($stats['total'] ?? 0);
    $promedioCalificacion = round((float)($stats['promedio'] ?? 0), 1);
} catch (Throwable $e) {
    $dbDisponible = false;
    $mensajeComentario = 'No se pudo conectar a la base de datos "agencia" para guardar/cargar comentarios. Verifica que MySQL esté activo en XAMPP.';
    $tipoAlertaComentario = 'warning';
}

$nombrePrellenado = $_SESSION['usuario_nombre'] ?? '';
?>
<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agencia de Viajes — Viajes Cósmicos</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%234f46e5'/%3E%3Cstop offset='100%25' stop-color='%237c3aed'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='url(%23g)'/%3E%3Cpath fill='%23ffffff' d='M46 18L16 30l11 5 5 11 14-28zm-15 16l-7-3 15-6-8 9zm3 2l9-8-4 15-5-7z'/%3E%3C/svg%3E">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
      body {
        background-color: #f4f6f9;
        color: #1f2937;
      }

      .top-bar {
        background-color: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(8px);
        border-bottom: 1px solid #e5e7eb;
        padding: 0.5rem 0;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
      }

      .brand-title {
        font-weight: 700;
        font-size: 0.98rem;
        color: #0d6efd;
        text-decoration: none;
        letter-spacing: 0.2px;
      }

      .search-compact {
        max-width: 240px;
      }

      /* Carrusel con altura uniforme y mejor legibilidad de texto */
      #myCarousel .carousel-item {
        height: 460px;
        position: relative;
        background-color: #111827;
      }

      #myCarousel .carousel-item img {
        height: 100%;
        width: 100%;
        object-fit: cover;
        filter: brightness(0.62);
      }

      .carousel-caption {
        bottom: 3.2rem;
        text-shadow: 0 2px 12px rgba(0, 0, 0, 0.55);
      }

      .carousel-caption h1 {
        font-weight: 700;
        font-size: 2.25rem;
      }

      /* Secciones de destinos */
      .destino-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 1.75rem;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
      }

      .destino-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08);
      }

      .destino-img {
        width: 100%;
        height: 320px;
        object-fit: cover;
        border-radius: 12px;
      }

      .precio-badge {
        font-size: 1rem;
        font-weight: 600;
        background-color: #e7f1ff;
        color: #0b5ed7;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        vertical-align: middle;
        margin-left: 0.4rem;
      }

      .dato-contacto {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        font-size: 1rem;
        color: #374151;
        margin-bottom: 0.6rem;
      }

      .dato-contacto img {
        border-radius: 6px;
        object-fit: cover;
      }

      /* Sección Comentarios y Calificaciones */
      .comentarios-section {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 20px;
        padding: 2.25rem;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
      }

      .estrellas-selector {
        display: inline-flex;
        flex-direction: row-reverse;
        justify-content: flex-end;
        gap: 0.35rem;
      }

      .estrellas-selector input {
        display: none;
      }

      .estrellas-selector label {
        font-size: 1.65rem;
        color: #cbd5e1;
        cursor: pointer;
        transition: color 0.15s ease, transform 0.15s ease;
      }

      .estrellas-selector label:hover,
      .estrellas-selector label:hover ~ label,
      .estrellas-selector input:checked ~ label {
        color: #f59e0b;
      }

      .estrellas-selector label:hover {
        transform: scale(1.1);
      }

      .comentario-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
      }

      .estrellas-visibles {
        color: #f59e0b;
        font-size: 0.98rem;
      }

      /* Sección Contáctanos */
      .contacto-section {
        background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);
        color: #f8fafc;
        border-radius: 20px;
        padding: 2.25rem;
        box-shadow: 0 12px 30px rgba(30, 27, 75, 0.14);
      }

      .contacto-section .text-muted-light {
        color: #cbd5e1;
      }

      .contacto-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        color: #f8fafc;
        text-decoration: none;
        margin-bottom: 0.85rem;
        font-size: 0.98rem;
      }

      .contacto-item:hover {
        color: #93c5fd;
      }

      .icono-circulo {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
      }

      .social-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.55rem 1rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        text-decoration: none;
        font-size: 0.92rem;
        font-weight: 500;
        border: 1px solid rgba(255, 255, 255, 0.18);
        transition: background 0.2s ease, transform 0.2s ease;
      }

      .social-btn:hover {
        background: #ffffff;
        color: #1e1b4b;
        transform: translateY(-2px);
      }

      .site-footer {
        background-color: #ffffff;
        border-top: 1px solid #e5e7eb;
        color: #6b7280;
        font-size: 0.9rem;
      }

      @media (max-width: 767.98px) {
        #myCarousel .carousel-item {
          height: 360px;
        }

        .carousel-caption h1 {
          font-size: 1.55rem;
        }

        .destino-img {
          height: 240px;
          margin-top: 1rem;
        }
      }
    </style>
  </head>
  <body>
    <!-- Barra superior pequeña con buscador y sesión -->
    <header class="top-bar sticky-top">
      <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="agencia_viajes.php" class="brand-title">Viajes Cósmicos</a>

        <div class="d-flex align-items-center gap-2 ms-auto">
          <form class="d-flex search-compact" role="search" onsubmit="return buscarDestino(event);">
            <input
              id="inputBuscador"
              class="form-control form-control-sm"
              type="search"
              placeholder="Buscar destino..."
              aria-label="Buscar destino"
            >
            <button class="btn btn-sm btn-outline-secondary ms-1" type="submit">Buscar</button>
          </form>

          <?php if (isset($_SESSION['usuario_nombre'])): ?>
            <span class="small fw-semibold text-dark">Hola, <?= htmlspecialchars($_SESSION['usuario_nombre']) ?></span>
            <a class="btn btn-sm btn-outline-danger" href="logout.php">Salir</a>
          <?php else: ?>
            <a class="btn btn-sm btn-outline-primary" href="login.php">Iniciar sesión</a>
            <a class="btn btn-sm btn-primary" href="http://localhost/viajes/">Registrarse</a>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <!-- Carrusel (queda debajo de la barra superior) -->
    <div id="myCarousel" class="carousel slide" data-bs-ride="carousel">
      <div class="carousel-indicators">
        <button type="button" data-bs-target="#myCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
        <button type="button" data-bs-target="#myCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
        <button type="button" data-bs-target="#myCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        <button type="button" data-bs-target="#myCarousel" data-bs-slide-to="3" aria-label="Slide 4"></button>
      </div>
      <div class="carousel-inner">
        <div class="carousel-item active">
          <img src="https://4.bp.blogspot.com/-iAgW4bKqFlk/U3sNEY5ykmI/AAAAAAAACmY/TpuLhvRD9FU/s1600/Nature+FB+Cover.jpg" class="d-block w-100" alt="¿Quiénes somos?">
          <div class="container">
            <div class="carousel-caption text-start">
              <h1>¿Quienes somos?</h1>
              <p class="lead mb-3">Somos un equipo apasionado comprometidos con brindar un servicio de calidad y conocimiento profundo sobre destinos internacionales y locales</p>
              <p class="mb-0"><a class="btn btn-primary" href="nosotros.html">Ver más</a></p>
            </div>
          </div>
        </div>
        <div class="carousel-item">
          <img src="https://publicholidays.com.au/wp-content/uploads/2022/05/Australia_TAS_Japanese_2026_Output.jpg" class="d-block w-100" alt="Promociones">
          <div class="container">
            <div class="carousel-caption text-start">
              <h1>Promociones</h1>
              <p class="lead mb-3">¡Viajar nunca fue tan fácil! En Viajes Cosmicos, te ofrecemos promociones irresistibles para que descubras México al mejor precio. Aprovecha nuestros descuentos en paquetes todo incluido, ofertas de temporada y tarifas especiales.</p>
              <p class="mb-0"><a class="btn btn-primary" href="promociones.html">Ver más</a></p>
            </div>
          </div>
        </div>
        <div class="carousel-item">
          <img src="./Banner2.jpg" class="d-block w-100" alt="Paquetes">
          <div class="container">
            <div class="carousel-caption text-start">
              <h1>Paquetes</h1>
              <p class="lead mb-3">Explora México con nuestros paquetes de viaje diseñados especialmente para ti. Disfruta de combinaciones perfectas de vuelos, hospedaje, actividades y más, todo en un solo plan.</p>
              <p class="mb-0"><a class="btn btn-primary" href="paquetes.html">Ver más</a></p>
            </div>
          </div>
        </div>
        <div class="carousel-item">
          <img src="https://th.bing.com/th/id/R.4571129588eb42cba853341e40a90f04?rik=VOFQJ8SV3et28A&riu=http%3a%2f%2fwww.covermytimeline.com%2fwp-content%2fuploads%2f2012%2f04%2fnature-mountain-lake-2-facebook-timeline-cover.jpg&ehk=u80OJsYRErVUszbWHedTKl8MgDgAY1bz8Eng%2fagOJnA%3d&risl=&pid=ImgRaw&r=0" class="d-block w-100" alt="Destinos">
          <div class="container">
            <div class="carousel-caption text-start">
              <h1>Destinos</h1>
              <p class="lead mb-3">¡México te espera!, te llevamos a los destinos más espectaculares del país: Cancún, Ciudad de México, Oaxaca de Juárez, Los Cabos, Puerto Vallarta y San Miguel de Allende.</p>
              <p class="mb-0"><a class="btn btn-primary" href="destinos.html">Ver más</a></p>
            </div>
          </div>
        </div>
      </div>
      <button class="carousel-control-prev" type="button" data-bs-target="#myCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#myCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
      </button>
    </div>

    <main class="container py-5">
      <div id="mensajeBusqueda" class="alert alert-info d-none mb-4" role="alert"></div>

      <!-- START THE FEATURETTES -->
      <div class="row featurette destino-item destino-card align-items-center mb-4">
        <div class="col-md-7">
          <h2 class="featurette-heading fw-bold lh-1 mb-3">
            Hyatt Ziva Cancun <span class="precio-badge">$13,129 MXN</span>
          </h2>
          <p class="text-muted mb-3">Blvd. Kukulcan, Manzana 51, Lote. 7 Cancún, 77500 México</p>
          <div class="dato-contacto">
            <img src="data:image/png;base64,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" alt="Teléfono" width="24" height="24">
            <span>+52 954 544 5615</span>
          </div>
          <h3 class="h6 fw-bold text-uppercase text-primary mt-3">Descripción</h3>
          <p class="mb-0">Todo lo que pueda comer. Todo lo que pueda beber. Todo lo que pueda hacer. Todo, incluido en la tarifa de la habitación. Un resort impresionante y con todo incluido frente a la playa en la franja más hermosa de Punta Cancún, rodeado por el mar Caribe: Hyatt Ziva Cancun es una divertida escapada familiar en la costa de Yucatán de México. Viva la evolución de un lujo con todo incluido, donde le inspirarán a vivir el presente. Encuentre la felicidad en playas de arenas blancas y juegue en las cristalinas aguas azules del mar. Relájese en suites lujosas con balcones y una impresionante vista al mar. Despierte sus sentidos en los ocho restaurantes únicos y los tres lounges, con cocina local e internacional. Si prefiere probar algo más espirituoso ¡el hotel tiene seis bares, que incluyen una microcervecería! Pase un día rejuveneciendo cuerpo y alma en el spa frente al mar, con masajes opcionales, tratamientos corporales integrales y un circuito de hidroterapia.</p>
        </div>
        <div class="col-md-5">
          <img src="https://dynamic-media-cdn.tripadvisor.com/media/photo-o/25/00/0f/46/exterior.jpg?w=700&h=-1&s=1" class="destino-img" alt="Hyatt Ziva Cancun">
        </div>
      </div>

      <div class="row featurette destino-item destino-card align-items-center mb-5">
        <div class="col-md-7 order-md-2">
          <h2 class="featurette-heading fw-bold lh-1 mb-3">
            Hotel Suites Villasol <span class="precio-badge">$5,212 MXN</span>
          </h2>
          <p class="text-muted mb-3">Loma Bonita 2, Bacocho, 71980 Puerto Escondido, México</p>
          <div class="dato-contacto">
            <img src="data:image/png;base64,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" alt="Teléfono" width="24" height="24">
            <span>+52 954 544 5615</span>
          </div>
          <h3 class="h6 fw-bold text-uppercase text-primary mt-3">Descripción</h3>
          <p class="mb-0">Todo lo que pueda comer. Todo lo que pueda beber. Todo lo que pueda hacer. Todo, incluido en la tarifa de la habitación. Un resort impresionante y con todo incluido frente a la playa en la franja más hermosa de Punta Cancún, rodeado por el mar Caribe: Hyatt Ziva Cancun es una divertida escapada familiar en la costa de Yucatán de México. Viva la evolución de un lujo con todo incluido, donde le inspirarán a vivir el presente. Encuentre la felicidad en playas de arenas blancas y juegue en las cristalinas aguas azules del mar. Relájese en suites lujosas con balcones y una impresionante vista al mar. Despierte sus sentidos en los ocho restaurantes únicos y los tres lounges, con cocina local e internacional. Si prefiere probar algo más espirituoso ¡el hotel tiene seis bares, que incluyen una microcervecería! Pase un día rejuveneciendo cuerpo y alma en el spa frente al mar, con masajes opcionales, tratamientos corporales integrales y un circuito de hidroterapia.</p>
        </div>
        <div class="col-md-5">
          <img src="https://dynamic-media-cdn.tripadvisor.com/media/photo-o/25/00/0f/46/exterior.jpg?w=700&h=-1&s=1" class="destino-img" alt="Hotel Suites Villasol">
        </div>
      </div>
      <!-- /END THE FEATURETTES -->

      <!-- SECCIÓN COMENTARIOS Y CALIFICACIONES -->
      <section id="comentarios" class="comentarios-section mt-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
          <div>
            <span class="badge bg-warning-subtle text-warning-emphasis mb-1">Opiniones de viajeros</span>
            <h2 class="fw-bold mb-1">Comentarios y calificaciones</h2>
            <p class="text-muted mb-0">Cuéntanos qué te pareció la página, nuestros destinos o algún viaje realizado.</p>
          </div>
          <div class="text-md-end">
            <div class="fs-5 fw-bold text-dark">
              <i class="bi bi-star-fill text-warning"></i> <?= number_format($promedioCalificacion, 1) ?> / 5.0
            </div>
            <small class="text-muted"><?= $totalComentarios ?> <?= $totalComentarios === 1 ? 'calificación' : 'calificaciones' ?></small>
          </div>
        </div>

        <?php if ($mensajeComentario !== ''): ?>
          <div class="alert alert-<?= $tipoAlertaComentario ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($mensajeComentario) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
          </div>
        <?php endif; ?>

        <div class="row g-4">
          <div class="col-lg-5">
            <form method="POST" action="#comentarios" class="p-3 p-md-4 rounded-4 bg-light border">
              <h3 class="h6 fw-bold text-uppercase text-primary mb-3">Deja tu calificación</h3>

              <div class="mb-3">
                <label class="form-label d-block fw-semibold mb-1">Calificación</label>
                <div class="estrellas-selector">
                  <input type="radio" id="estrella5" name="calificacion" value="5" required>
                  <label for="estrella5" title="5 estrellas"><i class="bi bi-star-fill"></i></label>

                  <input type="radio" id="estrella4" name="calificacion" value="4">
                  <label for="estrella4" title="4 estrellas"><i class="bi bi-star-fill"></i></label>

                  <input type="radio" id="estrella3" name="calificacion" value="3">
                  <label for="estrella3" title="3 estrellas"><i class="bi bi-star-fill"></i></label>

                  <input type="radio" id="estrella2" name="calificacion" value="2">
                  <label for="estrella2" title="2 estrellas"><i class="bi bi-star-fill"></i></label>

                  <input type="radio" id="estrella1" name="calificacion" value="1">
                  <label for="estrella1" title="1 estrella"><i class="bi bi-star-fill"></i></label>
                </div>
              </div>

              <div class="mb-3">
                <label for="nombre_usuario" class="form-label fw-semibold">Tu nombre</label>
                <input
                  type="text"
                  class="form-control"
                  id="nombre_usuario"
                  name="nombre_usuario"
                  value="<?= htmlspecialchars($nombrePrellenado) ?>"
                  placeholder="Ej. Yahir López"
                  required
                >
              </div>

              <div class="mb-3">
                <label for="tema" class="form-label fw-semibold">¿Qué deseas calificar?</label>
                <select class="form-select" id="tema" name="tema">
                  <option value="Experiencia general en la página">Experiencia general en la página</option>
                  <option value="Hyatt Ziva Cancun">Hyatt Ziva Cancun</option>
                  <option value="Hotel Suites Villasol">Hotel Suites Villasol</option>
                  <option value="Destinos de México">Destinos de México</option>
                  <option value="Paquetes y promociones">Paquetes y promociones</option>
                </select>
              </div>

              <div class="mb-3">
                <label for="comentario" class="form-label fw-semibold">Comentario</label>
                <textarea
                  class="form-control"
                  id="comentario"
                  name="comentario"
                  rows="3"
                  maxlength="1000"
                  placeholder="Escribe tu opinión sobre el viaje, el servicio o qué te parece la página..."
                  required
                ></textarea>
              </div>

              <button type="submit" name="enviar_comentario" class="btn btn-primary w-100 fw-semibold" <?= !$dbDisponible ? 'disabled' : '' ?>>
                Publicar comentario
              </button>
            </form>
          </div>

          <div class="col-lg-7">
            <h3 class="h6 fw-bold text-uppercase text-secondary mb-3">Comentarios recientes</h3>

            <?php if (empty($comentarios)): ?>
              <div class="comentario-item text-center text-muted py-4">
                Aún no hay comentarios. ¡Sé el primero en calificar la página o un viaje!
              </div>
            <?php else: ?>
              <div class="d-flex flex-column gap-3">
                <?php foreach ($comentarios as $c): ?>
                  <?php $estrellas = max(1, min(5, (int)$c['calificacion'])); ?>
                  <article class="comentario-item">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                      <div>
                        <strong class="text-dark"><?= htmlspecialchars($c['nombre_usuario']) ?></strong>
                        <span class="badge bg-primary-subtle text-primary-emphasis ms-1"><?= htmlspecialchars($c['tema']) ?></span>
                      </div>
                      <span class="estrellas-visibles" aria-label="<?= $estrellas ?> de 5 estrellas">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                          <i class="bi <?= $i <= $estrellas ? 'bi-star-fill' : 'bi-star' ?>"></i>
                        <?php endfor; ?>
                      </span>
                    </div>
                    <p class="mb-1 text-body"><?= nl2br(htmlspecialchars($c['comentario'])) ?></p>
                    <small class="text-muted"><?= htmlspecialchars($c['creado_en']) ?></small>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- SECCIÓN CONTÁCTANOS -->
      <section id="contactanos" class="contacto-section mt-5">
        <div class="row g-4 align-items-center">
          <div class="col-lg-6">
            <span class="badge bg-primary-subtle text-primary-emphasis mb-2">Atención personalizada</span>
            <h2 class="fw-bold mb-2">Contáctanos</h2>
            <p class="text-muted-light mb-4">
              ¿Tienes dudas sobre nuestros destinos o paquetes en México? Comunícate con nuestro equipo o síguenos en nuestras redes sociales.
            </p>

            <a href="tel:+525512345678" class="contacto-item">
              <span class="icono-circulo"><i class="bi bi-telephone-fill"></i></span>
              <span><strong>Teléfono:</strong> +52 (55) 1234-5678</span>
            </a>

            <a href="https://wa.me/525512345678" target="_blank" rel="noopener" class="contacto-item">
              <span class="icono-circulo"><i class="bi bi-whatsapp"></i></span>
              <span><strong>WhatsApp:</strong> +52 55 1234 5678</span>
            </a>

            <a href="mailto:contacto@viajescosmicos.com.mx" class="contacto-item mb-0">
              <span class="icono-circulo"><i class="bi bi-envelope-fill"></i></span>
              <span><strong>Correo:</strong> contacto@viajescosmicos.com.mx</span>
            </a>
          </div>

          <div class="col-lg-6">
            <h3 class="h5 fw-bold mb-3">Nuestras redes sociales</h3>
            <p class="text-muted-light small mb-3">
              Entérate de promociones, rutas dentro de México y recomendaciones de viaje:
            </p>
            <div class="d-flex flex-wrap gap-2">
              <a href="https://www.facebook.com" target="_blank" rel="noopener" class="social-btn">
                <i class="bi bi-facebook"></i> Facebook
              </a>
              <a href="https://www.instagram.com" target="_blank" rel="noopener" class="social-btn">
                <i class="bi bi-instagram"></i> Instagram
              </a>
              <a href="https://x.com" target="_blank" rel="noopener" class="social-btn">
                <i class="bi bi-twitter-x"></i> X (Twitter)
              </a>
              <a href="https://www.tiktok.com" target="_blank" rel="noopener" class="social-btn">
                <i class="bi bi-tiktok"></i> TikTok
              </a>
            </div>
          </div>
        </div>
      </section>
    </main>

    <footer class="site-footer py-4 mt-4">
      <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>© <?= date("Y") ?> Viajes Cósmicos. Todos los derechos reservados.</span>
        <span class="small">Explora destinos de México</span>
      </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script>
      const inputBuscador = document.getElementById("inputBuscador");
      const items = document.querySelectorAll(".destino-item");
      const mensaje = document.getElementById("mensajeBusqueda");

      function filtrarDestinos() {
        const texto = inputBuscador.value.trim().toLowerCase();
        let visibles = 0;

        items.forEach((item) => {
          const coincide = item.innerText.toLowerCase().includes(texto);
          item.classList.toggle("d-none", !coincide);
          if (coincide) visibles++;
        });

        if (texto === "") {
          mensaje.classList.add("d-none");
        } else if (visibles === 0) {
          mensaje.innerHTML = `No se encontraron coincidencias en esta sección para "<strong>${inputBuscador.value}</strong>". <a href="destinos.html?buscar=${encodeURIComponent(inputBuscador.value.trim())}" class="alert-link">Ver todos los destinos de México</a>`;
          mensaje.classList.remove("d-none");
        } else {
          mensaje.innerHTML = `Mostrando ${visibles} resultado(s) para "<strong>${inputBuscador.value}</strong>". <a href="destinos.html?buscar=${encodeURIComponent(inputBuscador.value.trim())}" class="alert-link ms-2">Ver en catálogo de destinos</a>`;
          mensaje.classList.remove("d-none");
        }
      }

      function buscarDestino(event) {
        event.preventDefault();
        const texto = inputBuscador.value.trim();
        filtrarDestinos();

        const visiblesEnInicio = Array.from(items).filter((i) => !i.classList.contains("d-none")).length;
        if (texto !== "" && visiblesEnInicio === 0) {
          window.location.href = "destinos.html?buscar=" + encodeURIComponent(texto);
        }
        return false;
      }

      inputBuscador.addEventListener("input", filtrarDestinos);
    </script>
  </body>
</html>