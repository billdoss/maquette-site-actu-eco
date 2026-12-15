<?php
// CommerceInfo — point d'entrée unique : toutes les adresses passent par ce fichier (voir .htaccess).
require __DIR__ . '/app/bootstrap.php';
require APP_DIR . '/public.php';
require APP_DIR . '/admin.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);
if (BASE && str_starts_with($path, BASE)) $path = substr($path, strlen(BASE));
if ($path === '' || $path === '/index.php') $path = '/';
if ($path !== '/' && str_ends_with($path, '/')) $path = rtrim($path, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Tant qu'aucun compte n'existe, seule la page d'installation est disponible.
if ((int)val('SELECT COUNT(*) FROM users') === 0 && $path !== '/installation') redirect('/installation');

$routes = [
    ['GET',  '#^/$#', 'page_home'],
    ['GET',  '#^/rubrique/([a-z0-9-]+)$#', 'page_category'],
    ['GET',  '#^/article/([a-z0-9-]+)$#', 'page_article'],
    ['GET',  '#^/auteur/(\d+)$#', 'page_author'],
    ['GET',  '#^/recherche$#', 'page_search'],
    ['GET',  '#^/agenda$#', 'page_agenda'],
    ['GET',  '#^/contact$#', 'page_contact'],
    ['POST', '#^/contact$#', 'post_contact'],
    ['POST', '#^/newsletter$#', 'post_newsletter'],
    ['GET',  '#^/(a-propos|mentions-legales|publicite)$#', 'page_static'],
    ['GET',  '#^/rss\.xml$#', 'page_rss'],
    ['GET',  '#^/sitemap\.xml$#', 'page_sitemap'],
    ['GET',  '#^/robots\.txt$#', 'page_robots'],
    ['GET',  '#^/installation$#', 'page_install'],
    ['POST', '#^/installation$#', 'post_install'],
];

foreach ($routes as [$m, $re, $fn]) {
    if ($m === $method && preg_match($re, $path, $mt)) { $fn(...array_slice($mt, 1)); exit; }
}
if ($path === '/admin' || str_starts_with($path, '/admin/')) { admin_route($method, substr($path, 6) ?: '/'); exit; }
page_404();
