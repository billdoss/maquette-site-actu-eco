const path = require('path');
const fs = require('fs');
const crypto = require('crypto');
const express = require('express');
const multer = require('multer');
const bcrypt = require('bcryptjs');
const { rateLimit } = require('express-rate-limit');
const { db, getSetting, setSetting, DATA_DIR } = require('../db');
const h = require('../lib/helpers');
const { checkCsrf, requireLogin, requireAdmin, flash } = require('../lib/security');

const router = express.Router();
const UPLOAD_DIR = path.join(DATA_DIR, 'uploads');

// ---------- Uploads (images only, 5 Mo) ----------
const EXT = { 'image/jpeg': '.jpg', 'image/png': '.png', 'image/webp': '.webp', 'image/gif': '.gif' };
const upload = multer({
  storage: multer.diskStorage({
    destination: UPLOAD_DIR,
    filename: (req, file, cb) => cb(null, `${Date.now()}-${crypto.randomBytes(6).toString('hex')}${EXT[file.mimetype]}`),
  }),
  limits: { fileSize: 5 * 1024 * 1024, files: 1 },
  fileFilter: (req, file, cb) => cb(null, Boolean(EXT[file.mimetype])),
});
function uploadOne(field) {
  return (req, res, next) => upload.single(field)(req, res, (err) => {
    if (err) {
      if (req.file) fs.rm(req.file.path, () => {});
      flash(req, 'error', err.code === 'LIMIT_FILE_SIZE' ? "L'image dépasse 5 Mo." : "Échec de l'envoi de l'image.");
      return res.redirect(req.get('referer') || '/admin');
    }
    next();
  });
}
// Bad CSRF on an upload: remove the stored file.
function checkUploadCsrf(req, res, next) {
  checkCsrf(req, { status: (c) => ({ send: (m) => { if (req.file) fs.rm(req.file.path, () => {}); res.status(c).send(m); } }) }, next);
}
const removeUpload = (url) => {
  if (url && url.startsWith('/uploads/')) fs.rm(path.join(UPLOAD_DIR, path.basename(url)), () => {});
};

router.use((req, res, next) => { res.locals.layout = 'admin'; next(); });

// ---------- Auth ----------
const loginLimiter = rateLimit({ windowMs: 15 * 60 * 1000, limit: 10, standardHeaders: true, legacyHeaders: false,
  handler: (req, res) => res.status(429).render('admin/login', { title: 'Connexion', error: 'Trop de tentatives. Réessayez dans 15 minutes.', email: '' }) });

router.get('/connexion', (req, res) => {
  if (req.session.user) return res.redirect('/admin');
  res.render('admin/login', { title: 'Connexion', error: null, email: '' });
});
router.post('/connexion', loginLimiter, (req, res) => {
  const email = String(req.body.email || '').trim().toLowerCase();
  const user = db.prepare('SELECT * FROM users WHERE email = ?').get(email);
  if (!user || !bcrypt.compareSync(String(req.body.password || ''), user.password_hash)) {
    return res.status(401).render('admin/login', { title: 'Connexion', error: 'E-mail ou mot de passe incorrect.', email });
  }
  const returnTo = req.session.returnTo;
  req.session.regenerate((err) => {
    if (err) return res.redirect('/admin/connexion');
    req.session.user = { id: user.id, name: user.name, email: user.email, role: user.role };
    res.redirect(returnTo && returnTo.startsWith('/admin') ? returnTo : '/admin');
  });
});
router.post('/deconnexion', (req, res) => req.session.destroy(() => res.redirect('/admin/connexion')));

router.use(requireLogin);

const isAdmin = (req) => req.session.user.role === 'admin';
const canEdit = (req, a) => isAdmin(req) || a.author_id === req.session.user.id;

// ---------- Tableau de bord ----------
router.get('/', (req, res) => {
  const count = (sql, ...p) => db.prepare(sql).get(...p).n;
  res.render('admin/dashboard', {
    title: 'Tableau de bord',
    stats: {
      published: count("SELECT COUNT(*) n FROM articles WHERE status='published'"),
      drafts: count("SELECT COUNT(*) n FROM articles WHERE status='draft'"),
      subscribers: count('SELECT COUNT(*) n FROM subscribers'),
      messages: count('SELECT COUNT(*) n FROM messages'),
      views: count('SELECT COALESCE(SUM(views),0) n FROM articles'),
    },
    recent: db.prepare(`SELECT a.*, c.name cat_name, u.name author_name FROM articles a
      LEFT JOIN categories c ON c.id=a.category_id LEFT JOIN users u ON u.id=a.author_id ORDER BY a.updated_at DESC LIMIT 8`).all(),
    top: db.prepare("SELECT title, slug, views FROM articles WHERE status='published' ORDER BY views DESC LIMIT 5").all(),
  });
});

// ---------- Articles ----------
router.get('/articles', (req, res) => {
  const { status = '', cat = '', q = '' } = req.query;
  const where = [], params = [];
  if (status) { where.push('a.status = ?'); params.push(status); }
  if (cat) { where.push('a.category_id = ?'); params.push(cat); }
  if (q) { where.push('a.title LIKE ?'); params.push(`%${q}%`); }
  if (req.query.mine) { where.push('a.author_id = ?'); params.push(req.session.user.id); }
  const page = Math.max(1, parseInt(req.query.page, 10) || 1);
  const sqlWhere = where.length ? 'WHERE ' + where.join(' AND ') : '';
  const total = db.prepare(`SELECT COUNT(*) n FROM articles a ${sqlWhere}`).get(...params).n;
  const articles = db.prepare(`SELECT a.*, c.name cat_name, u.name author_name FROM articles a
    LEFT JOIN categories c ON c.id=a.category_id LEFT JOIN users u ON u.id=a.author_id ${sqlWhere}
    ORDER BY COALESCE(a.published_at, a.created_at) DESC LIMIT 25 OFFSET ?`).all(...params, (page - 1) * 25);
  res.render('admin/articles', {
    title: 'Articles', articles, filters: { status, cat, q, mine: req.query.mine || '' },
    categories: db.prepare('SELECT * FROM categories ORDER BY position, name').all(),
    page, pages: Math.max(1, Math.ceil(total / 25)), total,
  });
});

function articleForm(res, a, error) {
  res.render('admin/article-form', {
    title: a.id ? "Modifier l'article" : 'Nouvel article', a, error,
    categories: db.prepare('SELECT * FROM categories ORDER BY position, name').all(),
    authors: db.prepare('SELECT id, name FROM users ORDER BY name').all(),
  });
}

router.get('/articles/nouveau', (req, res) => articleForm(res, {
  kind: 'article', status: 'draft', author_id: req.session.user.id, published_at: null,
}));

router.get('/articles/:id', (req, res, next) => {
  const a = db.prepare('SELECT * FROM articles WHERE id = ?').get(req.params.id);
  if (!a) return next();
  if (!canEdit(req, a)) { flash(req, 'error', "Vous ne pouvez modifier que vos propres articles."); return res.redirect('/admin/articles'); }
  articleForm(res, a);
});

function uniqueSlug(base, id) {
  let slug = h.slugify(base), n = 2;
  while (db.prepare('SELECT 1 FROM articles WHERE slug = ? AND id != ?').get(slug, id || 0)) slug = `${h.slugify(base)}-${n++}`;
  return slug;
}

function saveArticle(req, res, existing) {
  const b = req.body;
  const data = {
    title: String(b.title || '').trim().slice(0, 250),
    summary: String(b.summary || '').trim().slice(0, 600),
    body: String(b.body || ''),
    category_id: b.category_id ? Number(b.category_id) : null,
    kind: ['article', 'interview', 'analyse', 'sponsorise'].includes(b.kind) ? b.kind : 'article',
    interviewee: String(b.interviewee || '').trim().slice(0, 150),
    interviewee_role: String(b.interviewee_role || '').trim().slice(0, 150),
    quote: String(b.quote || '').trim().slice(0, 400),
    image_caption: String(b.image_caption || '').trim().slice(0, 250),
    status: b.action === 'publish' ? 'published' : b.action === 'unpublish' ? 'draft' : (existing ? existing.status : 'draft'),
    featured: b.featured ? 1 : 0,
    breaking: b.breaking ? 1 : 0,
    author_id: isAdmin(req) && b.author_id ? Number(b.author_id) : (existing ? existing.author_id : req.session.user.id),
    image: existing ? existing.image : '',
  };
  if (b.action === 'draft') data.status = 'draft';
  let publishedAt = h.fromInputDateTime(b.published_at) || (existing && existing.published_at) || null;
  if (data.status === 'published' && !publishedAt) publishedAt = h.nowSql();
  data.published_at = publishedAt;

  if (req.file) { if (existing) removeUpload(existing.image); data.image = `/uploads/${req.file.filename}`; }
  else if (b.remove_image) { removeUpload(data.image); data.image = ''; }

  if (!data.title) {
    if (req.file) removeUpload(data.image);
    return articleForm(res, { ...(existing || {}), ...data }, 'Le titre est obligatoire.');
  }
  const slug = existing && existing.slug && !b.regen_slug ? existing.slug : uniqueSlug(b.slug || data.title, existing && existing.id);

  // Only one article in Une / En continu at a time
  if (data.featured) db.prepare('UPDATE articles SET featured = 0 WHERE id != ?').run(existing ? existing.id : 0);
  if (data.breaking) db.prepare('UPDATE articles SET breaking = 0 WHERE id != ?').run(existing ? existing.id : 0);

  let id;
  if (existing) {
    db.prepare(`UPDATE articles SET title=@title, slug=@slug, summary=@summary, body=@body, image=@image, image_caption=@image_caption,
      category_id=@category_id, author_id=@author_id, kind=@kind, interviewee=@interviewee, interviewee_role=@interviewee_role, quote=@quote,
      status=@status, featured=@featured, breaking=@breaking, published_at=@published_at, updated_at=datetime('now') WHERE id=@id`)
      .run({ ...data, slug, id: existing.id });
    id = existing.id;
  } else {
    id = db.prepare(`INSERT INTO articles(title, slug, summary, body, image, image_caption, category_id, author_id, kind, interviewee,
      interviewee_role, quote, status, featured, breaking, published_at) VALUES (@title, @slug, @summary, @body, @image, @image_caption,
      @category_id, @author_id, @kind, @interviewee, @interviewee_role, @quote, @status, @featured, @breaking, @published_at)`)
      .run({ ...data, slug }).lastInsertRowid;
  }
  const scheduled = data.status === 'published' && h.parseDate(publishedAt) > new Date();
  flash(req, 'ok', data.status === 'published' ? (scheduled ? `Article programmé pour le ${h.shortDate(publishedAt)} à ${h.timeHM(publishedAt)}.` : 'Article publié.') : 'Brouillon enregistré.');
  res.redirect(`/admin/articles/${id}`);
}

router.post('/articles', uploadOne('image'), checkUploadCsrf, (req, res) => saveArticle(req, res, null));
router.post('/articles/:id', uploadOne('image'), checkUploadCsrf, (req, res, next) => {
  const a = db.prepare('SELECT * FROM articles WHERE id = ?').get(req.params.id);
  if (!a) return next();
  if (!canEdit(req, a)) { if (req.file) removeUpload(`/uploads/${req.file.filename}`); return res.status(403).send('Interdit'); }
  saveArticle(req, res, a);
});
router.post('/articles/:id/supprimer', (req, res) => {
  const a = db.prepare('SELECT * FROM articles WHERE id = ?').get(req.params.id);
  if (a && canEdit(req, a)) {
    db.prepare('DELETE FROM articles WHERE id = ?').run(a.id);
    removeUpload(a.image);
    flash(req, 'ok', 'Article supprimé.');
  }
  res.redirect('/admin/articles');
});

// ---------- Médiathèque (images pour le corps des articles) ----------
router.get('/medias', (req, res) => {
  const files = fs.readdirSync(UPLOAD_DIR).filter((f) => /\.(jpe?g|png|webp|gif)$/i.test(f))
    .map((f) => ({ name: f, url: `/uploads/${f}`, time: fs.statSync(path.join(UPLOAD_DIR, f)).mtimeMs }))
    .sort((a, b) => b.time - a.time).slice(0, 120);
  res.render('admin/medias', { title: 'Médiathèque', files });
});
router.post('/medias', uploadOne('file'), checkUploadCsrf, (req, res) => {
  flash(req, req.file ? 'ok' : 'error', req.file ? 'Image ajoutée. Copiez son code pour l’insérer dans un article.' : 'Choisissez une image JPG, PNG, WebP ou GIF.');
  res.redirect('/admin/medias');
});

// ---------- Agenda ----------
router.get('/agenda', (req, res) => {
  const edit = req.query.edit ? db.prepare('SELECT * FROM events WHERE id = ?').get(req.query.edit) : null;
  res.render('admin/agenda', { title: 'Agenda', events: db.prepare('SELECT * FROM events ORDER BY starts_on DESC').all(), edit });
});
router.post('/agenda', (req, res) => {
  const b = req.body;
  const v = [String(b.title || '').trim().slice(0, 200), b.starts_on, b.ends_on || null, String(b.place || '').slice(0, 150),
    String(b.description || '').slice(0, 2000), /^https?:\/\//.test(b.url || '') ? b.url.slice(0, 500) : ''];
  if (!v[0] || !/^\d{4}-\d{2}-\d{2}$/.test(b.starts_on || '')) { flash(req, 'error', 'Titre et date de début obligatoires.'); return res.redirect('/admin/agenda'); }
  if (b.id) db.prepare('UPDATE events SET title=?, starts_on=?, ends_on=?, place=?, description=?, url=? WHERE id=?').run(...v, b.id);
  else db.prepare('INSERT INTO events(title, starts_on, ends_on, place, description, url) VALUES (?,?,?,?,?,?)').run(...v);
  flash(req, 'ok', 'Événement enregistré.');
  res.redirect('/admin/agenda');
});
router.post('/agenda/:id/supprimer', (req, res) => {
  db.prepare('DELETE FROM events WHERE id = ?').run(req.params.id);
  flash(req, 'ok', 'Événement supprimé.');
  res.redirect('/admin/agenda');
});

// ---------- Marchés + chiffre de la semaine ----------
router.get('/marches', (req, res) => res.render('admin/markets', {
  title: 'Marchés & chiffre de la semaine', markets: db.prepare('SELECT * FROM markets ORDER BY position, id').all(),
  figure: { value: getSetting('figure_value'), text: getSetting('figure_text') },
}));
router.post('/marches', (req, res) => {
  const b = req.body;
  const ids = [].concat(b.id || []);
  const upd = db.prepare('UPDATE markets SET name=?, value=?, change=?, direction=?, position=? WHERE id=?');
  db.transaction(() => {
    ids.forEach((id, i) => {
      const name = String([].concat(b.name)[i] || '').trim();
      if ([].concat(b.del || []).includes(id)) return db.prepare('DELETE FROM markets WHERE id=?').run(id);
      upd.run(name, [].concat(b.value)[i] || '', [].concat(b.change)[i] || '', [].concat(b.direction)[i] || 'flat', i + 1, id);
    });
    if (String(b.new_name || '').trim()) db.prepare('INSERT INTO markets(name, value, change, direction, position) VALUES (?,?,?,?,?)')
      .run(b.new_name.trim(), b.new_value || '', b.new_change || '', b.new_direction || 'flat', ids.length + 1);
  })();
  setSetting('figure_value', String(b.figure_value || '').slice(0, 30));
  setSetting('figure_text', String(b.figure_text || '').slice(0, 300));
  flash(req, 'ok', 'Indicateurs mis à jour.');
  res.redirect('/admin/marches');
});

// ---------- Compte ----------
router.get('/compte', (req, res) => res.render('admin/account', { title: 'Mon compte', me: db.prepare('SELECT * FROM users WHERE id=?').get(req.session.user.id) }));
router.post('/compte', (req, res) => {
  const me = db.prepare('SELECT * FROM users WHERE id=?').get(req.session.user.id);
  const { name, bio, current, password } = req.body;
  if (password) {
    if (!bcrypt.compareSync(String(current || ''), me.password_hash)) { flash(req, 'error', 'Mot de passe actuel incorrect.'); return res.redirect('/admin/compte'); }
    if (String(password).length < 8) { flash(req, 'error', 'Le nouveau mot de passe doit faire au moins 8 caractères.'); return res.redirect('/admin/compte'); }
    db.prepare('UPDATE users SET password_hash=? WHERE id=?').run(bcrypt.hashSync(password, 10), me.id);
  }
  db.prepare('UPDATE users SET name=?, bio=? WHERE id=?').run(String(name || me.name).trim().slice(0, 100), String(bio || '').slice(0, 600), me.id);
  req.session.user.name = String(name || me.name).trim().slice(0, 100);
  flash(req, 'ok', 'Compte mis à jour.');
  res.redirect('/admin/compte');
});

// ================= Admin uniquement =================
router.use(requireAdmin);

// ---------- Publicités ----------
router.get('/publicites', (req, res) => res.render('admin/ads', { title: 'Publicités', ads: db.prepare('SELECT * FROM ads').all() }));
router.post('/publicites/:slot', uploadOne('image'), checkUploadCsrf, (req, res, next) => {
  const ad = db.prepare('SELECT * FROM ads WHERE slot=?').get(req.params.slot);
  if (!ad) return next();
  let image = ad.image;
  if (req.file) { removeUpload(ad.image); image = `/uploads/${req.file.filename}`; }
  else if (req.body.remove_image) { removeUpload(ad.image); image = ''; }
  const url = /^https?:\/\//.test(req.body.url || '') ? req.body.url.slice(0, 500) : '';
  db.prepare('UPDATE ads SET image=?, url=?, active=? WHERE slot=?').run(image, url, req.body.active && image ? 1 : 0, ad.slot);
  flash(req, 'ok', `Emplacement « ${ad.label} » mis à jour.`);
  res.redirect('/admin/publicites');
});

// ---------- Rubriques ----------
router.get('/rubriques', (req, res) => res.render('admin/categories', {
  title: 'Rubriques',
  categories: db.prepare('SELECT c.*, (SELECT COUNT(*) FROM articles a WHERE a.category_id=c.id) n FROM categories c ORDER BY position, name').all(),
}));
router.post('/rubriques', (req, res) => {
  const b = req.body;
  const name = String(b.name || '').trim().slice(0, 80);
  if (!name) { flash(req, 'error', 'Nom obligatoire.'); return res.redirect('/admin/rubriques'); }
  const fields = [name, String(b.description || '').slice(0, 400), b.in_menu ? 1 : 0, parseInt(b.position, 10) || 100];
  if (b.id) db.prepare('UPDATE categories SET name=?, description=?, in_menu=?, position=? WHERE id=?').run(...fields, b.id);
  else {
    let slug = h.slugify(name), n = 2;
    while (db.prepare('SELECT 1 FROM categories WHERE slug=?').get(slug)) slug = `${h.slugify(name)}-${n++}`;
    db.prepare('INSERT INTO categories(name, description, in_menu, position, slug) VALUES (?,?,?,?,?)').run(...fields, slug);
  }
  flash(req, 'ok', 'Rubrique enregistrée.');
  res.redirect('/admin/rubriques');
});
router.post('/rubriques/:id/supprimer', (req, res) => {
  db.prepare('DELETE FROM categories WHERE id=?').run(req.params.id);
  flash(req, 'ok', 'Rubrique supprimée (ses articles sont conservés, sans rubrique).');
  res.redirect('/admin/rubriques');
});

// ---------- Utilisateurs ----------
router.get('/utilisateurs', (req, res) => res.render('admin/users', {
  title: 'Équipe', users: db.prepare('SELECT u.*, (SELECT COUNT(*) FROM articles a WHERE a.author_id=u.id) n FROM users u ORDER BY name').all(),
}));
router.post('/utilisateurs', (req, res) => {
  const { name, email, role, password } = req.body;
  const mail = String(email || '').trim().toLowerCase();
  if (!String(name || '').trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail) || String(password || '').length < 8) {
    flash(req, 'error', 'Nom, e-mail valide et mot de passe de 8 caractères minimum requis.'); return res.redirect('/admin/utilisateurs');
  }
  try {
    db.prepare('INSERT INTO users(name, email, password_hash, role) VALUES (?,?,?,?)')
      .run(name.trim().slice(0, 100), mail, bcrypt.hashSync(password, 10), role === 'admin' ? 'admin' : 'redacteur');
    flash(req, 'ok', `Compte créé pour ${name}. Transmettez-lui son mot de passe de façon sécurisée.`);
  } catch (e) { flash(req, 'error', 'Cet e-mail est déjà utilisé.'); }
  res.redirect('/admin/utilisateurs');
});
router.post('/utilisateurs/:id', (req, res) => {
  const id = Number(req.params.id);
  const { role, password, remove } = req.body;
  if (id === req.session.user.id && (remove || role === 'redacteur')) { flash(req, 'error', 'Vous ne pouvez pas retirer votre propre accès administrateur.'); return res.redirect('/admin/utilisateurs'); }
  if (remove) { db.prepare('DELETE FROM users WHERE id=?').run(id); flash(req, 'ok', 'Compte supprimé (ses articles sont conservés).'); return res.redirect('/admin/utilisateurs'); }
  if (role) db.prepare('UPDATE users SET role=? WHERE id=?').run(role === 'admin' ? 'admin' : 'redacteur', id);
  if (password) {
    if (String(password).length < 8) { flash(req, 'error', 'Mot de passe trop court (8 caractères minimum).'); return res.redirect('/admin/utilisateurs'); }
    db.prepare('UPDATE users SET password_hash=? WHERE id=?').run(bcrypt.hashSync(password, 10), id);
  }
  flash(req, 'ok', 'Compte mis à jour.');
  res.redirect('/admin/utilisateurs');
});

// ---------- Newsletter & messages ----------
router.get('/newsletter', (req, res) => res.render('admin/subscribers', { title: 'Newsletter', subscribers: db.prepare('SELECT * FROM subscribers ORDER BY created_at DESC').all() }));
router.get('/newsletter.csv', (req, res) => {
  const rows = db.prepare('SELECT email, created_at FROM subscribers ORDER BY created_at').all();
  res.attachment('abonnes-newsletter.csv').type('text/csv')
    .send('﻿email;date_inscription\n' + rows.map((r) => `${r.email};${r.created_at}`).join('\n'));
});
router.post('/newsletter/:id/supprimer', (req, res) => { db.prepare('DELETE FROM subscribers WHERE id=?').run(req.params.id); res.redirect('/admin/newsletter'); });
router.get('/messages', (req, res) => res.render('admin/messages', { title: 'Messages reçus', messages: db.prepare('SELECT * FROM messages ORDER BY created_at DESC LIMIT 200').all() }));
router.post('/messages/:id/supprimer', (req, res) => { db.prepare('DELETE FROM messages WHERE id=?').run(req.params.id); res.redirect('/admin/messages'); });

// ---------- Réglages ----------
const SETTING_KEYS = ['site_name', 'tagline', 'contact_email', 'facebook', 'linkedin', 'x', 'youtube', 'page_a-propos', 'page_mentions-legales', 'page_publicite'];
router.get('/reglages', (req, res) => {
  const s = {}; SETTING_KEYS.forEach((k) => { s[k] = getSetting(k); });
  res.render('admin/settings', { title: 'Réglages du site', s });
});
router.post('/reglages', (req, res) => {
  SETTING_KEYS.forEach((k) => {
    let v = String(req.body[k] || '').slice(0, 20000);
    if (['facebook', 'linkedin', 'x', 'youtube'].includes(k) && v && !/^https?:\/\//.test(v)) v = '';
    setSetting(k, v);
  });
  flash(req, 'ok', 'Réglages enregistrés.');
  res.redirect('/admin/reglages');
});

module.exports = router;
