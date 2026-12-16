<?php
// Pages publiques du site.

const ART_SELECT = "SELECT a.*, c.name AS cat_name, c.slug AS cat_slug, u.name AS author_name
  FROM articles a LEFT JOIN categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id";
const PER_PAGE = 12;

/** Condition « publié et date atteinte », avec la date du moment en paramètre (compatible SQLite et MySQL). */
function pub_where(): string { return "a.status = 'published' AND a.published_at <= ?"; }

function latest(int $limit, string $extra = '', array $p = []): array {
    return all(ART_SELECT . ' WHERE ' . pub_where() . $extra . ' ORDER BY a.published_at DESC LIMIT ' . (int)$limit, array_merge([now()], $p));
}

/** Données communes à toutes les pages publiques (menu, marchés, bandeau, pubs). */
function layout(array $vars = []): array {
    $ads = [];
    foreach (all('SELECT * FROM ads') as $a) $ads[$a['slot']] = $a;
    $breaking = latest(1, ' AND a.breaking = 1')[0] ?? latest(1)[0] ?? null;
    return array_merge([
        'title' => null,
        'menu' => all('SELECT * FROM categories WHERE in_menu = 1 ORDER BY position, name'),
        'allCats' => all('SELECT * FROM categories ORDER BY position, name'),
        'markets' => all('SELECT * FROM markets ORDER BY position, id'),
        'breaking' => $breaking,
        'ads' => $ads,
        'activeSlug' => '',
        'flash' => take_flash(),
    ], $vars);
}

function page_home(): void {
    $featured = latest(1, ' AND a.featured = 1')[0] ?? latest(1)[0] ?? null;
    $used = $featured ? [(int)$featured['id']] : [];
    $recent = latest(30);
    $secondary = array_slice(array_values(array_filter($recent, fn($a) => !in_array((int)$a['id'], $used, true) && $a['kind'] === 'article')), 0, 3);
    foreach ($secondary as $a) $used[] = (int)$a['id'];
    $byCats = function (array $slugs, int $limit) use (&$used) {
        $in = implode(',', array_fill(0, count($slugs), '?'));
        $not = $used ? ' AND a.id NOT IN (' . implode(',', array_map('intval', $used)) . ')' : '';
        $rows = latest($limit, " AND c.slug IN ($in)$not", $slugs);
        foreach ($rows as $r) $used[] = (int)$r['id'];
        return $rows;
    };
    $zone = $byCats(['cote-divoire', 'afrique', 'international', 'economie', 'industrie-mines', 'agriculture', 'commerce', 'digital'], 4);
    $culture = $byCats(['culture', 'sport'], 4);
    $business = $byCats(['entreprises', 'investir', 'pme', 'finance', 'diaspora'], 3);
    view('home', layout([
        'activeSlug' => 'home', 'featured' => $featured, 'secondary' => $secondary, 'feed' => array_slice($recent, 0, 8),
        'zone' => $zone, 'culture' => $culture, 'business' => $business,
        'interview' => latest(1, " AND a.kind = 'interview'")[0] ?? null,
        'analyses' => latest(2, " AND a.kind = 'analyse'"),
        'events' => all('SELECT * FROM events WHERE COALESCE(ends_on, starts_on) >= ? ORDER BY starts_on LIMIT 3', [date('Y-m-d')]),
        'figure' => ['value' => setting('figure_value'), 'text' => setting('figure_text')],
    ]));
}

function page_number(): int { return max(1, (int)($_GET['page'] ?? 1)); }

function list_page(string $where, array $params, array $vars): void {
    $page = page_number();
    $total = (int)val('SELECT COUNT(*) FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE ' . pub_where() . $where, array_merge([now()], $params));
    $articles = all(ART_SELECT . ' WHERE ' . pub_where() . $where . ' ORDER BY a.published_at DESC LIMIT ' . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE), array_merge([now()], $params));
    view('list', layout(array_merge(['articles' => $articles, 'page' => $page, 'pages' => max(1, (int)ceil($total / PER_PAGE)), 'total' => $total, 'term' => ''], $vars)));
}

function page_category(string $slug): void {
    $cat = one('SELECT * FROM categories WHERE slug = ?', [$slug]);
    if (!$cat) { page_404(); return; }
    list_page(' AND a.category_id = ?', [$cat['id']], ['title' => $cat['name'], 'heading' => $cat['name'], 'intro' => $cat['description'], 'baseUrl' => "/rubrique/$slug", 'activeSlug' => $slug]);
}

function page_author(string $id): void {
    $au = one('SELECT id, name, bio FROM users WHERE id = ?', [(int)$id]);
    if (!$au) { page_404(); return; }
    list_page(' AND a.author_id = ?', [$au['id']], ['title' => $au['name'], 'heading' => $au['name'], 'intro' => $au['bio'], 'baseUrl' => '/auteur/' . $au['id']]);
}

function page_search(): void {
    $term = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
    if ($term === '') { view('list', layout(['title' => 'Recherche', 'heading' => 'Recherche', 'intro' => 'Saisissez un mot-clé.', 'articles' => [], 'page' => 1, 'pages' => 1, 'baseUrl' => '/recherche', 'term' => ''])); return; }
    $like = '%' . str_replace(['%', '_'], '', $term) . '%';
    $page = page_number();
    $where = ' AND (a.title LIKE ? OR a.summary LIKE ? OR a.body LIKE ?)';
    $total = (int)val('SELECT COUNT(*) FROM articles a WHERE ' . pub_where() . $where, [now(), $like, $like, $like]);
    list_page($where, [$like, $like, $like], [
        'title' => "Recherche : $term", 'heading' => 'Recherche', 'term' => $term,
        'intro' => $total . ' résultat' . ($total > 1 ? 's' : '') . " pour « $term »", 'baseUrl' => '/recherche?q=' . rawurlencode($term),
    ]);
}

function page_article(string $slug): void {
    $a = one(ART_SELECT . ' WHERE a.slug = ?', [$slug]);
    if (!$a) { page_404(); return; }
    $preview = $a['status'] !== 'published' || !$a['published_at'] || is_future($a['published_at']);
    if ($preview && !current_user()) { page_404(); return; }
    if (!$preview) q('UPDATE articles SET views = views + 1 WHERE id = ?', [$a['id']]);
    $related = $a['category_id'] ? latest(3, ' AND a.category_id = ? AND a.id <> ?', [$a['category_id'], $a['id']]) : [];
    $popular = all(ART_SELECT . ' WHERE ' . pub_where() . ' AND a.published_at >= ? ORDER BY a.views DESC LIMIT 5', [now(), date('Y-m-d H:i:s', time() - 30 * 86400)]);
    view('article', layout([
        'title' => $a['title'], 'a' => $a, 'html' => markdown($a['body']), 'related' => $related, 'popular' => $popular,
        'isPreview' => $preview, 'activeSlug' => $a['cat_slug'], 'shareUrl' => full_url('/article/' . $a['slug']),
        'metaDescription' => $a['summary'], 'ogImage' => $a['image'] ? full_url($a['image']) : '',
    ]));
}

function page_agenda(): void {
    $today = date('Y-m-d');
    view('agenda', layout([
        'title' => 'Agenda économique', 'activeSlug' => 'agenda',
        'upcoming' => all('SELECT * FROM events WHERE COALESCE(ends_on, starts_on) >= ? ORDER BY starts_on', [$today]),
        'past' => all('SELECT * FROM events WHERE COALESCE(ends_on, starts_on) < ? ORDER BY starts_on DESC LIMIT 12', [$today]),
    ]));
}

function valid_email(string $e): bool { return strlen($e) < 200 && filter_var($e, FILTER_VALIDATE_EMAIL) !== false; }

function page_contact(array $extra = []): void { view('contact', layout(array_merge(['title' => 'Contact', 'sent' => false, 'error' => null, 'form' => []], $extra))); }
function post_contact(): void {
    check_csrf();
    if (too_many('form', 10, 15)) { http_response_code(429); page_contact(['error' => 'Trop de messages envoyés. Réessayez plus tard.', 'form' => $_POST]); return; }
    $name = trim((string)($_POST['name'] ?? '')); $email = trim((string)($_POST['email'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? '')); $body = trim((string)($_POST['body'] ?? ''));
    // Champ piège invisible : rempli seulement par les robots.
    if (!empty($_POST['website'])) { page_contact(['sent' => true]); return; }
    if ($name === '' || !valid_email($email) || mb_strlen($body) < 5) {
        http_response_code(400); page_contact(['error' => 'Merci de remplir tous les champs avec une adresse e-mail valide.', 'form' => $_POST]); return;
    }
    hit('form');
    q('INSERT INTO messages(name, email, subject, body, created_at) VALUES (?,?,?,?,?)', [mb_substr($name, 0, 120), $email, mb_substr($subject, 0, 200), mb_substr($body, 0, 5000), now()]);
    page_contact(['sent' => true]);
}

function post_newsletter(): void {
    check_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (too_many('form', 10, 15)) flash('error', 'Trop de tentatives. Réessayez plus tard.');
    elseif (!empty($_POST['website'])) flash('ok', 'Merci !');
    elseif (valid_email($email)) {
        hit('form');
        if (!one('SELECT id FROM subscribers WHERE email = ?', [$email])) q('INSERT INTO subscribers(email, created_at) VALUES (?, ?)', [$email, now()]);
        flash('ok', 'Merci ! Votre inscription à la newsletter est enregistrée.');
    } else flash('error', 'Adresse e-mail invalide.');
    $back = (string)($_SERVER['HTTP_REFERER'] ?? '');
    $host = (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '');
    header('Location: ' . ($back && str_starts_with($back, $host) ? strtok($back, '#') : url('/')) . '#newsletter');
    exit;
}

function page_static(string $key): void {
    $titles = ['a-propos' => 'À propos', 'mentions-legales' => 'Mentions légales', 'publicite' => 'Annoncer sur ' . setting('site_name', 'CommerceInfo')];
    view('page', layout(['title' => $titles[$key], 'html' => markdown(setting('page_' . $key))]));
}

function xml_esc($s): string { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }

function page_rss(): void {
    header('Content-Type: application/rss+xml; charset=utf-8');
    $items = '';
    foreach (latest(30) as $a) {
        $link = xml_esc(full_url('/article/' . $a['slug']));
        $items .= "<item><title>" . xml_esc($a['title']) . "</title><link>$link</link><guid>$link</guid><pubDate>" . date(DATE_RSS, ts($a['published_at'])) . "</pubDate><description>" . xml_esc($a['summary']) . "</description></item>";
    }
    echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>' . xml_esc(setting('site_name')) . '</title><link>' . xml_esc(full_url('/')) . '</link><description>' . xml_esc(setting('tagline')) . "</description><language>fr</language>$items</channel></rss>";
}

function page_sitemap(): void {
    header('Content-Type: application/xml; charset=utf-8');
    $urls = [full_url('/'), full_url('/agenda')];
    foreach (all('SELECT slug FROM categories') as $c) $urls[] = full_url('/rubrique/' . $c['slug']);
    $out = '';
    foreach ($urls as $u) $out .= '<url><loc>' . xml_esc($u) . '</loc></url>';
    foreach (all("SELECT slug, updated_at FROM articles a WHERE " . pub_where() . " ORDER BY published_at DESC LIMIT 5000", [now()]) as $a)
        $out .= '<url><loc>' . xml_esc(full_url('/article/' . $a['slug'])) . '</loc><lastmod>' . substr($a['updated_at'], 0, 10) . '</lastmod></url>';
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . $out . '</urlset>';
}

function page_robots(): void {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: " . url('/admin') . "\nSitemap: " . full_url('/sitemap.xml') . "\n";
}

function page_404(): void {
    http_response_code(404);
    view('404', layout(['title' => 'Page introuvable']));
}

// ---------- Installation (création du premier compte administrateur) ----------
function page_install(array $extra = []): void {
    if ((int)val('SELECT COUNT(*) FROM users') > 0) redirect('/admin');
    $checks = [
        'PHP 8.0 ou plus récent' => PHP_VERSION_ID >= 80000,
        'Dossier uploads/ accessible en écriture' => is_writable(UPLOAD_DIR),
        'Base de données ' . (is_mysql() ? 'MySQL' : 'SQLite') . ' prête' => true,
        'Extension GD ou fileinfo (contrôle des images)' => function_exists('getimagesize'),
    ];
    view('admin/install', array_merge(['checks' => $checks, 'error' => null, 'form' => []], $extra));
}
function post_install(): void {
    if ((int)val('SELECT COUNT(*) FROM users') > 0) redirect('/admin');
    check_csrf();
    $name = trim((string)($_POST['name'] ?? '')); $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pw = (string)($_POST['password'] ?? ''); $site = trim((string)($_POST['site_name'] ?? ''));
    if ($name === '' || !valid_email($email) || strlen($pw) < 8) { page_install(['error' => 'Nom, e-mail valide et mot de passe de 8 caractères minimum requis.', 'form' => $_POST]); return; }
    q("INSERT INTO users(name, email, password_hash, role, bio, created_at) VALUES (?,?,?,'admin','',?)", [mb_substr($name, 0, 100), $email, password_hash($pw, PASSWORD_DEFAULT), now()]);
    $id = (int)db()->lastInsertId();
    if ($site !== '') set_setting('site_name', mb_substr($site, 0, 80));
    if (!empty($_POST['demo'])) seed_demo($id);
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => $id, 'name' => $name, 'email' => $email, 'role' => 'admin'];
    flash('ok', 'Bienvenue ! Votre site est prêt. Commencez par publier un article ou compléter les Réglages.');
    redirect('/admin');
}
