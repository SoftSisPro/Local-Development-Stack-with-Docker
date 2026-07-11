<?php
date_default_timezone_set('America/Bogota');

// Leer el archivo JSON de rutas
$routesFile = __DIR__ . '/routes.json';
$allRoutes = file_exists($routesFile) ? json_decode(file_get_contents($routesFile), true) : [];

// Separar rutas por relevance
$routes = array_values(array_filter($allRoutes, function($r) { return !isset($r['relevance']) || $r['relevance'] === 'en_curso'; }));
$completedRoutes = array_values(array_filter($allRoutes, function($r) { return isset($r['relevance']) && $r['relevance'] === 'complete'; }));

// Ordenar A -> Z por title
usort($routes, function($a, $b) { return strcasecmp($a['title'], $b['title']); });
usort($completedRoutes, function($a, $b) { return strcasecmp($a['title'], $b['title']); });

// Leer el archivo JSON de recursos
$resourcesFile = __DIR__ . '/resource.json';
$resources = file_exists($resourcesFile) ? json_decode(file_get_contents($resourcesFile), true) : [];

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Development Dashboard</title>
    <link rel="icon" type="image/png" href="https://cdn.hostsoftsispro.com/cdn.php?path=softsispro_favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            padding: 40px 0;
        }
        .card {
            border: none;
            border-radius: 15px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .card-header {
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
        }
        .directory-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .links-card .card-header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        .resources-card .card-header {
            background: linear-gradient(135deg, #ff6b6b 0%, #ffa726 100%);
        }
        .list-group-item {
            border: none;
            border-bottom: 1px solid #eee;
            transition: background-color 0.2s ease;
        }
        .list-group-item:hover {
            background-color: #f8f9fa;
        }
        .list-group-item:last-child {
            border-bottom: none;
        }
        .badge-folder {
            background-color: #667eea;
        }
        .badge-link {
            background-color: #11998e;
        }
        h1 {
            color: #fff;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .subtitle {
            color: rgba(255,255,255,0.7);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center mb-5">
            <h1><i class="bi bi-code-slash"></i> Development Dashboard</h1>
            <p class="subtitle">Entorno de desarrollo local</p>
        </div>
        
        <div class="row g-4">
            <!-- Card de Links Develop -->
            <div class="col-lg-4">
                <div class="card shadow links-card h-100">
                    <div class="card-header text-white py-3">
                        <i class="bi bi-link-45deg me-2"></i> Link Develop
                        <span class="badge bg-light text-dark float-end"><?= count($routes) ?></span>
                    </div>
                    <div class="card-body p-0">
                        <!-- En curso -->
                        <ul class="list-group list-group-flush">
                            <?php if (empty($routes)): ?>
                                <li class="list-group-item text-muted text-center py-4">
                                    <i class="bi bi-link-45deg"></i> Not links available
                                </li>
                            <?php else: ?>
                                <?php foreach ($routes as $route): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>
                                            <i class="bi bi-globe text-success me-2"></i>
                                            <?= htmlspecialchars($route['title']) ?>
                                        </span>
                                        <a href="<?= htmlspecialchars($route['url']) ?>" class="btn btn-sm btn-outline-success" target="_blank">
                                            <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>

                        <!-- Completados (colapsable) -->
                        <?php if (!empty($completedRoutes)): ?>
                            <div class="border-top">
                                <button class="btn btn-sm w-100 text-start px-3 py-2 text-muted d-flex justify-content-between align-items-center"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#completedRoutes"
                                    aria-expanded="false"
                                    aria-controls="completedRoutes"
                                    style="background:none; border:none; font-size:0.85rem;">
                                    <span><i class="bi bi-check2-circle me-1"></i> Completados <span class="badge bg-secondary ms-1"><?= count($completedRoutes) ?></span></span>
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                                <div class="collapse" id="completedRoutes">
                                    <ul class="list-group list-group-flush">
                                        <?php foreach ($completedRoutes as $route): ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center" style="opacity:0.65;">
                                                <span>
                                                    <i class="bi bi-check-circle text-secondary me-2"></i>
                                                    <?= htmlspecialchars($route['title']) ?>
                                                </span>
                                                <a href="<?= htmlspecialchars($route['url']) ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                                                    <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Resources -->
            <div class="col-lg-8">
                <div class="card shadow resources-card h-100">
                    <div class="card-header text-white py-3">
                        <i class="bi bi-tools me-2"></i> Resoruces
                        <span class="badge bg-light text-dark float-end"><?= count($resources) ?></span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($resources)): ?>
                            <div class="text-muted text-center py-4">
                                <i class="bi bi-tools"></i> Not resources available
                            </div>
                        <?php else: ?>
                            <div class="row g-0">
                                <?php
                                $chunks = array_chunk($resources, ceil(count($resources) / 2));
                                foreach ($chunks as $chunk): ?>
                                    <div class="col-sm">
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($chunk as $resource): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>
                                                        <i class="bi bi-link text-warning me-2"></i>
                                                        <?= htmlspecialchars($resource['title']) ?>
                                                    </span>
                                                    <a href="<?= htmlspecialchars($resource['url']) ?>" class="btn btn-sm btn-outline-warning" target="_blank">
                                                        <i class="bi bi-box-arrow-up-right"></i>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            
        </div>
        
        <footer class="text-center mt-5">
            <p class="subtitle small">
                <i class="bi bi-gear-fill"></i> PHP <?= phpversion() ?> | 
                <i class="bi bi-calendar3"></i> <?= date('Y-m-d H:i:s') ?>
            </p>
        </footer>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
