<?php
// Espace de rédaction (/admin).

function admin_view(string $name, array $vars = []): void {
    view('admin/' . $name, array_merge(['flash' => take_flash(), 'path' => '/admin' . ($GLOBALS['ADMIN_SUB'] ?? '')], $vars));
}
function admin_deny(string $msg = 'Cette section est réservée aux administrateurs.'): void {
    http_response_code(403);
    admin_view('error', ['title' => 'Accès refusé', 'message' => $msg]);
}
function categories_all(): array { return all('SELECT * FROM categories ORDER BY position, name'); }
function can_edit(array $a): bool { return is_admin() || (int)$a['author_id'] === (int)current_user()['id']; }
function post($k, $default = ''): string { return trim((string)($_POST[$k] ?? $default)); }
function http_url(string $u): string { return preg_match('#^https?://#i', $u) ? mb_substr($u, 0, 500) : ''; }

function admin_route(string $method, string $sub): void {
    $GLOBALS['ADMIN_SUB'] = $sub === '/' ? '' : $sub;
    if ($method === 'POST') check_csrf();

    if ($sub === '/connexion') { $method === 'POST' ? admin_login_post() : admin_login(); return; }
    if ($sub === '/deconnexion' && $method === 'POST') { $_SESSION = []; session_destroy(); redirect('/admin/connexion'); }
    if (!current_user()) { $_SESSION['returnTo'] = '/admin' . ($sub === '/' ? '' : $sub); redirect('/admin/connexion'); }
    // Le compte existe-t-il toujours ? (supprimé par un admin)
    $fresh = one('SELECT id, name, email, role FROM users WHERE id = ?', [current_user()['id']]);
    if (!$fresh) { $_SESSION = []; redirect('/admin/connexion'); }
    $_SESSION['user'] = $fresh;

    $r = [
        ['GET',  '#^/$#', 'admin_dashboard', false],
        ['GET',  '#^/articles$#', 'admin_articles', false],
        ['GET',  '#^/articles/nouveau$#', 'admin_article_new', false],
        ['POST', '#^/articles$#', 'admin_article_save', false],
        ['GET',  '#^/articles/(\d+)$#', 'admin_article_edit', false],
        ['POST', '#^/articles/(\d+)$#', 'admin_article_save', false],
        ['POST', '#^/articles/(\d+)/supprimer$#', 'admin_article_delete', false],
        ['GET',  '#^/medias$#', 'admin_medias', false],
        ['POST', '#^/medias$#', 'admin_medias_post', false],
        ['GET',  '#^/agenda$#', 'admin_agenda', false],
        ['POST', '#^/agenda$#', 'admin_agenda_post', false],
        ['POST', '#^/agenda/(\d+)/supprimer$#', 'admin_agenda_delete', false],
        ['GET',  '#^/marches$#', 'admin_markets', false],
        ['POST', '#^/marches$#', 'admin_markets_post', false],
        ['GET',  '#^/compte$#', 'admin_account', false],
        ['POST', '#^/compte$#', 'admin_account_post', false],
        ['GET',  '#^/publicites$#', 'admin_ads', true],
        ['POST', '#^/publicites/([a-z]+)$#', 'admin_ads_post', true],
        ['GET',  '#^/rubriques$#', 'admin_categories', true],
        ['POST', '#^/rubriques$#', 'admin_categories_post', true],
        ['POST', '#^/rubriques/(\d+)/supprimer$#', 'admin_categories_delete', true],
        ['GET',  '#^/utilisateurs$#', 'admin_users', true],
        ['POST', '#^/utilisateurs$#', 'admin_users_create', true],
        ['POST', '#^/utilisateurs/(\d+)$#', 'admin_users_update', true],
        ['GET',  '#^/newsletter$#', 'admin_subscribers', true],
        ['GET',  '#^/newsletter\.csv$#', 'admin_subscribers_csv', true],
        ['POST', '#^/newsletter/(\d+)/supprimer$#', 'admin_subscribers_delete', true],
        ['GET',  '#^/messages$#', 'admin_messages', true],
        ['POST', '#^/messages/(\d+)/supprimer$#', 'admin_messages_delete', true],
        ['GET',  '#^/reglages$#', 'admin_settings', true],
        ['POST', '#^/reglages$#', 'admin_settings_post', true],
    ];
    foreach ($r as [$m, $re, $fn, $adminOnly]) {
        if ($m === $method && preg_match($re, $sub, $mt)) {
            if ($adminOnly && !is_admin()) { admin_deny(); return; }
            $fn(...array_slice($mt, 1));
            return;
        }
    }
    http_response_code(404);
    admin_view('error', ['title' => 'Page introuvable', 'message' => "Cette page de l'espace rédaction n'existe pas."]);
}

// ---------- Connexion ----------
function admin_login(?string $error = null, string $email = ''): void {
    if (current_user()) redirect('/admin');
    view('admin/login', ['error' => $error, 'email' => $email]);
}
function admin_login_post(): void {
    if (too_many('login', 10, 15)) { http_response_code(429); admin_login('Trop de tentatives. Réessayez dans 15 minutes.'); return; }
    $email = strtolower(post('email'));
    $u = one('SELECT * FROM users WHERE email = ?', [$email]);
    if (!$u || !password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        hit('login'); http_response_code(401); admin_login('E-mail ou mot de passe incorrect.', $email); return;
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $u['id']]);
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
    $back = $_SESSION['returnTo'] ?? '/admin'; unset($_SESSION['returnTo']);
    redirect(str_starts_with($back, '/admin') ? $back : '/admin');
}

// ---------- Tableau de bord ----------
function admin_dashboard(): void {
    admin_view('dashboard', [
        'title' => 'Tableau de bord',
        'stats' => [
            'published' => (int)val("SELECT COUNT(*) FROM articles WHERE status = 'published'"),
            'drafts' => (int)val("SELECT COUNT(*) FROM articles WHERE status = 'draft'"),
            'views' => (int)val('SELECT COALESCE(SUM(views), 0) FROM articles'),
            'subscribers' => (int)val('SELECT COUNT(*) FROM subscribers'),
            'messages' => (int)val('SELECT COUNT(*) FROM messages'),
        ],
        'recent' => all("SELECT a.*, c.name cat_name, u.name author_name FROM articles a LEFT JOIN categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id ORDER BY a.updated_at DESC LIMIT 8"),
        'top' => all("SELECT title, slug, views FROM articles WHERE status = 'published' ORDER BY views DESC LIMIT 5"),
    ]);
}

// ---------- Articles ----------
function admin_articles(): void {
    $f = ['status' => (string)($_GET['status'] ?? ''), 'cat' => (string)($_GET['cat'] ?? ''), 'q' => trim((string)($_GET['q'] ?? '')), 'mine' => (string)($_GET['mine'] ?? '')];
    $w = []; $p = [];
    if (in_array($f['status'], ['published', 'draft'], true)) { $w[] = 'a.status = ?'; $p[] = $f['status']; }
    if ($f['cat'] !== '') { $w[] = 'a.category_id = ?'; $p[] = (int)$f['cat']; }
    if ($f['q'] !== '') { $w[] = 'a.title LIKE ?'; $p[] = '%' . $f['q'] . '%'; }
    if ($f['mine']) { $w[] = 'a.author_id = ?'; $p[] = current_user()['id']; }
    $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $total = (int)val("SELECT COUNT(*) FROM articles a $where", $p);
    $rows = all("SELECT a.*, c.name cat_name, u.name author_name FROM articles a LEFT JOIN categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id $where
        ORDER BY COALESCE(a.published_at, a.created_at) DESC LIMIT 25 OFFSET " . (($page - 1) * 25), $p);
    admin_view('articles', ['title' => 'Articles', 'articles' => $rows, 'filters' => $f, 'categories' => categories_all(), 'page' => $page, 'pages' => max(1, (int)ceil($total / 25)), 'total' => $total]);
}

function article_form(array $a, ?string $error = null): void {
    admin_view('article-form', ['title' => !empty($a['id']) ? "Modifier l'article" : 'Nouvel article', 'a' => $a, 'error' => $error,
        'categories' => categories_all(), 'authors' => all('SELECT id, name FROM users ORDER BY name')]);
}
function admin_article_new(): void { article_form(['kind' => 'article', 'status' => 'draft', 'author_id' => current_user()['id'], 'published_at' => null]); }
function admin_article_edit(string $id): void {
    $a = one('SELECT * FROM articles WHERE id = ?', [(int)$id]);
    if (!$a) { http_response_code(404); admin_view('error', ['title' => 'Introuvable', 'message' => "Cet article n'existe pas."]); return; }
    if (!can_edit($a)) { flash('error', 'Vous ne pouvez modifier que vos propres articles.'); redirect('/admin/articles'); }
    article_form($a);
}

function unique_slug(string $base, int $id = 0): string {
    $root = slugify($base); $slug = $root; $n = 2;
    while (one('SELECT id FROM articles WHERE slug = ? AND id <> ?', [$slug, $id])) $slug = $root . '-' . $n++;
    return $slug;
}

function admin_article_save(?string $id = null): void {
    $existing = $id ? one('SELECT * FROM articles WHERE id = ?', [(int)$id]) : null;
    if ($id && !$existing) redirect('/admin/articles');
    if ($existing && !can_edit($existing)) { http_response_code(403); exit('Interdit'); }
    $action = post('action');
    $status = $existing['status'] ?? 'draft';
    if ($action === 'publish') $status = 'published';
    if ($action === 'draft') $status = 'draft';
    $d = [
        'title' => mb_substr(post('title'), 0, 250),
        'summary' => mb_substr(post('summary'), 0, 600),
        'body' => (string)($_POST['body'] ?? ''),
        'category_id' => post('category_id') !== '' ? (int)post('category_id') : null,
        'kind' => array_key_exists(post('kind'), KIND_LABELS) ? post('kind') : 'article',
        'interviewee' => mb_substr(post('interviewee'), 0, 150),
        'interviewee_role' => mb_substr(post('interviewee_role'), 0, 150),
        'quote' => mb_substr(post('quote'), 0, 400),
        'image_caption' => mb_substr(post('image_caption'), 0, 250),
        'status' => $status,
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'breaking' => isset($_POST['breaking']) ? 1 : 0,
        'author_id' => is_admin() && post('author_id') !== '' ? (int)post('author_id') : (int)($existing['author_id'] ?? current_user()['id']),
        'image' => $existing['image'] ?? '',
    ];
    $pa = post('published_at');
    $publishedAt = $pa !== '' && ($t = strtotime($pa)) ? date('Y-m-d H:i:s', $t) : ($existing['published_at'] ?? null);
    if ($status === 'published' && !$publishedAt) $publishedAt = now();
    $d['published_at'] = $publishedAt;

    if ($d['title'] === '') { article_form(array_merge($existing ?? [], $d), 'Le titre est obligatoire.'); return; }
    try {
        $new = save_upload('image');
        if ($new) { remove_upload($d['image']); $d['image'] = $new; }
        elseif (isset($_POST['remove_image'])) { remove_upload($d['image']); $d['image'] = ''; }
    } catch (RuntimeException $e) { article_form(array_merge($existing ?? [], $d), $e->getMessage()); return; }

    $d['slug'] = $existing && !isset($_POST['regen_slug']) ? $existing['slug'] : unique_slug($d['title'], (int)($existing['id'] ?? 0));
    if ($d['featured']) q('UPDATE articles SET featured = 0 WHERE id <> ?', [(int)($existing['id'] ?? 0)]);
    if ($d['breaking']) q('UPDATE articles SET breaking = 0 WHERE id <> ?', [(int)($existing['id'] ?? 0)]);

    $cols = array_keys($d);
    if ($existing) {
        $set = implode(', ', array_map(fn($c) => "$c = ?", $cols));
        q("UPDATE articles SET $set, updated_at = ? WHERE id = ?", array_merge(array_values($d), [now(), $existing['id']]));
        $aid = (int)$existing['id'];
    } else {
        $d['created_at'] = now(); $d['updated_at'] = now();
        $cols = array_keys($d);
        q('INSERT INTO articles(' . implode(', ', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($d));
        $aid = (int)db()->lastInsertId();
    }
    if ($status === 'published') flash('ok', is_future($publishedAt) ? 'Article programmé pour le ' . short_date($publishedAt) . ' à ' . time_hm($publishedAt) . '.' : 'Article publié.');
    else flash('ok', 'Brouillon enregistré.');
    redirect('/admin/articles/' . $aid);
}

function admin_article_delete(string $id): void {
    $a = one('SELECT * FROM articles WHERE id = ?', [(int)$id]);
    if ($a && can_edit($a)) { q('DELETE FROM articles WHERE id = ?', [$a['id']]); remove_upload($a['image']); flash('ok', 'Article supprimé.'); }
    redirect('/admin/articles');
}

// ---------- Médiathèque ----------
function admin_medias(): void {
    $files = [];
    foreach (glob(UPLOAD_DIR . '/*.{jpg,jpeg,png,webp,gif}', GLOB_BRACE) ?: [] as $p) $files[] = ['url' => '/uploads/' . basename($p), 'time' => filemtime($p)];
    usort($files, fn($a, $b) => $b['time'] <=> $a['time']);
    admin_view('medias', ['title' => 'Médiathèque', 'files' => array_slice($files, 0, 120)]);
}
function admin_medias_post(): void {
    try { $u = save_upload('file'); flash($u ? 'ok' : 'error', $u ? 'Image ajoutée. Copiez son code pour l’insérer dans un article.' : 'Choisissez une image.'); }
    catch (RuntimeException $e) { flash('error', $e->getMessage()); }
    redirect('/admin/medias');
}

// ---------- Agenda ----------
function admin_agenda(): void {
    $edit = isset($_GET['edit']) ? one('SELECT * FROM events WHERE id = ?', [(int)$_GET['edit']]) : null;
    admin_view('agenda', ['title' => 'Agenda', 'events' => all('SELECT * FROM events ORDER BY starts_on DESC'), 'edit' => $edit]);
}
function admin_agenda_post(): void {
    $title = mb_substr(post('title'), 0, 200); $start = post('starts_on'); $end = post('ends_on');
    if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) { flash('error', 'Titre et date de début obligatoires.'); redirect('/admin/agenda'); }
    $v = [$title, $start, preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) ? $end : null, mb_substr(post('place'), 0, 150), mb_substr(post('description'), 0, 2000), http_url(post('url'))];
    if (post('id') !== '') q('UPDATE events SET title=?, starts_on=?, ends_on=?, place=?, description=?, url=? WHERE id=?', array_merge($v, [(int)post('id')]));
    else q('INSERT INTO events(title, starts_on, ends_on, place, description, url) VALUES (?,?,?,?,?,?)', $v);
    flash('ok', 'Événement enregistré.'); redirect('/admin/agenda');
}
function admin_agenda_delete(string $id): void { q('DELETE FROM events WHERE id = ?', [(int)$id]); flash('ok', 'Événement supprimé.'); redirect('/admin/agenda'); }

// ---------- Marchés ----------
function admin_markets(): void {
    admin_view('markets', ['title' => 'Marchés & chiffre de la semaine', 'markets' => all('SELECT * FROM markets ORDER BY position, id'),
        'figure' => ['value' => setting('figure_value'), 'text' => setting('figure_text')]]);
}
function admin_markets_post(): void {
    $ids = (array)($_POST['id'] ?? []); $del = array_map('strval', (array)($_POST['del'] ?? []));
    $dir = fn($x) => in_array($x, ['up', 'down', 'flat'], true) ? $x : 'flat';
    db()->beginTransaction();
    foreach ($ids as $i => $id) {
        if (in_array((string)$id, $del, true)) { q('DELETE FROM markets WHERE id = ?', [(int)$id]); continue; }
        q('UPDATE markets SET name=?, value=?, change_txt=?, direction=?, position=? WHERE id=?', [
            mb_substr(trim((string)($_POST['name'][$i] ?? '')), 0, 100), mb_substr(trim((string)($_POST['value'][$i] ?? '')), 0, 50),
            mb_substr(trim((string)($_POST['change'][$i] ?? '')), 0, 50), $dir((string)($_POST['direction'][$i] ?? 'flat')), $i + 1, (int)$id]);
    }
    if (post('new_name') !== '') q('INSERT INTO markets(name, value, change_txt, direction, position) VALUES (?,?,?,?,?)',
        [mb_substr(post('new_name'), 0, 100), mb_substr(post('new_value'), 0, 50), mb_substr(post('new_change'), 0, 50), $dir(post('new_direction')), count($ids) + 1]);
    db()->commit();
    set_setting('figure_value', mb_substr(post('figure_value'), 0, 30));
    set_setting('figure_text', mb_substr(post('figure_text'), 0, 300));
    flash('ok', 'Indicateurs mis à jour.'); redirect('/admin/marches');
}

// ---------- Mon compte ----------
function admin_account(): void { admin_view('account', ['title' => 'Mon compte', 'me' => one('SELECT * FROM users WHERE id = ?', [current_user()['id']])]); }
function admin_account_post(): void {
    $me = one('SELECT * FROM users WHERE id = ?', [current_user()['id']]);
    $pw = (string)($_POST['password'] ?? '');
    if ($pw !== '') {
        if (!password_verify((string)($_POST['current'] ?? ''), $me['password_hash'])) { flash('error', 'Mot de passe actuel incorrect.'); redirect('/admin/compte'); }
        if (strlen($pw) < 8) { flash('error', 'Le nouveau mot de passe doit faire au moins 8 caractères.'); redirect('/admin/compte'); }
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $me['id']]);
    }
    $name = mb_substr(post('name') ?: $me['name'], 0, 100);
    q('UPDATE users SET name = ?, bio = ? WHERE id = ?', [$name, mb_substr(post('bio'), 0, 600), $me['id']]);
    flash('ok', 'Compte mis à jour.'); redirect('/admin/compte');
}

// ---------- Publicités ----------
function admin_ads(): void { admin_view('ads', ['title' => 'Publicités', 'ads' => all('SELECT * FROM ads')]); }
function admin_ads_post(string $slot): void {
    $ad = one('SELECT * FROM ads WHERE slot = ?', [$slot]);
    if (!$ad) redirect('/admin/publicites');
    $image = $ad['image'];
    try {
        $new = save_upload('image');
        if ($new) { remove_upload($image); $image = $new; }
        elseif (isset($_POST['remove_image'])) { remove_upload($image); $image = ''; }
    } catch (RuntimeException $e) { flash('error', $e->getMessage()); redirect('/admin/publicites'); }
    q('UPDATE ads SET image = ?, url = ?, active = ? WHERE slot = ?', [$image, http_url(post('url')), isset($_POST['active']) && $image ? 1 : 0, $slot]);
    flash('ok', 'Emplacement « ' . $ad['label'] . ' » mis à jour.'); redirect('/admin/publicites');
}

// ---------- Rubriques ----------
function admin_categories(): void {
    admin_view('categories', ['title' => 'Rubriques', 'categories' => all('SELECT c.*, (SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id) n FROM categories c ORDER BY position, name')]);
}
function admin_categories_post(): void {
    $name = mb_substr(post('name'), 0, 80);
    if ($name === '') { flash('error', 'Nom obligatoire.'); redirect('/admin/rubriques'); }
    $f = [$name, mb_substr(post('description'), 0, 400), isset($_POST['in_menu']) ? 1 : 0, (int)(post('position') ?: 100)];
    if (post('id') !== '') q('UPDATE categories SET name=?, description=?, in_menu=?, position=? WHERE id=?', array_merge($f, [(int)post('id')]));
    else {
        $root = slugify($name); $slug = $root; $n = 2;
        while (one('SELECT id FROM categories WHERE slug = ?', [$slug])) $slug = $root . '-' . $n++;
        q('INSERT INTO categories(name, description, in_menu, position, slug) VALUES (?,?,?,?,?)', array_merge($f, [$slug]));
    }
    flash('ok', 'Rubrique enregistrée.'); redirect('/admin/rubriques');
}
function admin_categories_delete(string $id): void {
    q('UPDATE articles SET category_id = NULL WHERE category_id = ?', [(int)$id]);
    q('DELETE FROM categories WHERE id = ?', [(int)$id]);
    flash('ok', 'Rubrique supprimée (ses articles sont conservés, sans rubrique).'); redirect('/admin/rubriques');
}

// ---------- Équipe ----------
function admin_users(): void {
    admin_view('users', ['title' => 'Équipe', 'users' => all('SELECT u.*, (SELECT COUNT(*) FROM articles a WHERE a.author_id = u.id) n FROM users u ORDER BY name')]);
}
function admin_users_create(): void {
    $name = post('name'); $email = strtolower(post('email')); $pw = (string)($_POST['password'] ?? '');
    if ($name === '' || !valid_email($email) || strlen($pw) < 8) { flash('error', 'Nom, e-mail valide et mot de passe de 8 caractères minimum requis.'); redirect('/admin/utilisateurs'); }
    if (one('SELECT id FROM users WHERE email = ?', [$email])) { flash('error', 'Cet e-mail est déjà utilisé.'); redirect('/admin/utilisateurs'); }
    q('INSERT INTO users(name, email, password_hash, role, bio, created_at) VALUES (?,?,?,?,?,?)',
        [mb_substr($name, 0, 100), $email, password_hash($pw, PASSWORD_DEFAULT), post('role') === 'admin' ? 'admin' : 'redacteur', '', now()]);
    flash('ok', "Compte créé pour $name. Transmettez-lui son mot de passe de façon sécurisée."); redirect('/admin/utilisateurs');
}
function admin_users_update(string $id): void {
    $id = (int)$id; $self = $id === (int)current_user()['id'];
    if ($self && (isset($_POST['remove']) || post('role') === 'redacteur')) { flash('error', 'Vous ne pouvez pas retirer votre propre accès administrateur.'); redirect('/admin/utilisateurs'); }
    if (isset($_POST['remove'])) {
        q('UPDATE articles SET author_id = NULL WHERE author_id = ?', [$id]);
        q('DELETE FROM users WHERE id = ?', [$id]);
        flash('ok', 'Compte supprimé (ses articles sont conservés).'); redirect('/admin/utilisateurs');
    }
    if (post('role') !== '') q('UPDATE users SET role = ? WHERE id = ?', [post('role') === 'admin' ? 'admin' : 'redacteur', $id]);
    $pw = (string)($_POST['password'] ?? '');
    if ($pw !== '') {
        if (strlen($pw) < 8) { flash('error', 'Mot de passe trop court (8 caractères minimum).'); redirect('/admin/utilisateurs'); }
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
    }
    flash('ok', 'Compte mis à jour.'); redirect('/admin/utilisateurs');
}

// ---------- Newsletter & messages ----------
function admin_subscribers(): void { admin_view('subscribers', ['title' => 'Newsletter', 'subscribers' => all('SELECT * FROM subscribers ORDER BY created_at DESC')]); }
function admin_subscribers_csv(): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="abonnes-newsletter.csv"');
    echo "\xEF\xBB\xBFemail;date_inscription\n";
    foreach (all('SELECT email, created_at FROM subscribers ORDER BY created_at') as $r) echo $r['email'] . ';' . $r['created_at'] . "\n";
}
function admin_subscribers_delete(string $id): void { q('DELETE FROM subscribers WHERE id = ?', [(int)$id]); redirect('/admin/newsletter'); }
function admin_messages(): void { admin_view('messages', ['title' => 'Messages reçus', 'messages' => all('SELECT * FROM messages ORDER BY created_at DESC LIMIT 200')]); }
function admin_messages_delete(string $id): void { q('DELETE FROM messages WHERE id = ?', [(int)$id]); redirect('/admin/messages'); }

// ---------- Réglages ----------
const SETTING_KEYS = ['site_name', 'tagline', 'contact_email', 'facebook', 'linkedin', 'x', 'youtube', 'page_a-propos', 'page_mentions-legales', 'page_publicite'];
function admin_settings(): void {
    $s = []; foreach (SETTING_KEYS as $k) $s[$k] = setting($k);
    admin_view('settings', ['title' => 'Réglages du site', 's' => $s]);
}
function admin_settings_post(): void {
    foreach (SETTING_KEYS as $k) {
        $v = mb_substr((string)($_POST[$k] ?? ''), 0, 20000);
        if (in_array($k, ['facebook', 'linkedin', 'x', 'youtube'], true)) $v = http_url(trim($v));
        if ($k === 'site_name' && trim($v) === '') $v = 'CommerceInfo';
        set_setting($k, trim($v));
    }
    flash('ok', 'Réglages enregistrés.'); redirect('/admin/reglages');
}
