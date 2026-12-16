const express = require('express');
const { rateLimit } = require('express-rate-limit');
const { db, getSetting } = require('../db');
const h = require('../lib/helpers');

const router = express.Router();

const BASE = `SELECT a.*, c.name AS cat_name, c.slug AS cat_slug, u.name AS author_name
  FROM articles a LEFT JOIN categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id
  WHERE a.status = 'published' AND a.published_at <= datetime('now')`;
const ORDER = ' ORDER BY a.published_at DESC';

const q = {
  latest: db.prepare(BASE + ORDER + ' LIMIT ?'),
  featured: db.prepare(BASE + ' AND a.featured = 1' + ORDER + ' LIMIT 1'),
  breaking: db.prepare(BASE + ' AND a.breaking = 1' + ORDER + ' LIMIT 1'),
  byCats: (slugs, limit, excludeIds) => db.prepare(BASE +
    ` AND c.slug IN (${slugs.map(() => '?').join(',')})` +
    (excludeIds.length ? ` AND a.id NOT IN (${excludeIds.map(() => '?').join(',')})` : '') + ORDER + ' LIMIT ?')
    .all(...slugs, ...excludeIds, limit),
  byKind: db.prepare(BASE + ' AND a.kind = ?' + ORDER + ' LIMIT ?'),
  menu: db.prepare('SELECT * FROM categories WHERE in_menu = 1 ORDER BY position, name'),
  allCats: db.prepare('SELECT * FROM categories ORDER BY position, name'),
  markets: db.prepare('SELECT * FROM markets ORDER BY position, id'),
  ads: db.prepare('SELECT * FROM ads'),
  events: db.prepare("SELECT * FROM events WHERE COALESCE(ends_on, starts_on) >= date('now') ORDER BY starts_on LIMIT ?"),
};

// Layout data for all public pages
router.use((req, res, next) => {
  res.locals.menu = q.menu.all();
  res.locals.allCats = q.allCats.all();
  res.locals.markets = q.markets.all();
  res.locals.breaking = q.breaking.get() || q.latest.get(1)[0] || null;
  const ads = {};
  q.ads.all().forEach((a) => { ads[a.slot] = a; });
  res.locals.ads = ads;
  res.locals.today = h.longDate(new Date());
  next();
});

router.get('/', (req, res) => {
  const featured = q.featured.get() || q.latest.get(1)[0] || null;
  const used = featured ? [featured.id] : [];
  const latest = q.latest.all(30);
  const secondary = latest.filter((a) => !used.includes(a.id) && a.kind === 'article').slice(0, 3);
  secondary.forEach((a) => used.push(a.id));
  const feed = latest.slice(0, 8);
  const zone = q.byCats(['cote-divoire', 'afrique', 'international', 'economie', 'industrie-mines', 'agriculture', 'commerce', 'digital'], 4, used);
  zone.forEach((a) => used.push(a.id));
  const culture = q.byCats(['culture', 'sport'], 4, used);
  culture.forEach((a) => used.push(a.id));
  const business = q.byCats(['entreprises', 'investir', 'pme', 'finance', 'diaspora'], 3, used);
  const interview = q.byKind.get('interview', 1);
  const analyses = q.byKind.all('analyse', 2);
  res.render('home', {
    title: null, featured, secondary, feed, zone, culture, business, interview, analyses,
    events: q.events.all(3),
    figure: { value: getSetting('figure_value'), text: getSetting('figure_text') },
  });
});

const PER_PAGE = 12;
function paginate(req) {
  const page = Math.max(1, parseInt(req.query.page, 10) || 1);
  return { page, offset: (page - 1) * PER_PAGE };
}

router.get('/rubrique/:slug', (req, res, next) => {
  const cat = db.prepare('SELECT * FROM categories WHERE slug = ?').get(req.params.slug);
  if (!cat) return next();
  const { page, offset } = paginate(req);
  const total = db.prepare(`SELECT COUNT(*) n FROM articles WHERE status='published' AND published_at <= datetime('now') AND category_id = ?`).get(cat.id).n;
  const articles = db.prepare(BASE + ' AND a.category_id = ?' + ORDER + ' LIMIT ? OFFSET ?').all(cat.id, PER_PAGE, offset);
  res.render('list', {
    title: cat.name, heading: cat.name, intro: cat.description, articles,
    page, pages: Math.max(1, Math.ceil(total / PER_PAGE)), baseUrl: `/rubrique/${cat.slug}`, activeSlug: cat.slug,
  });
});

router.get('/recherche', (req, res) => {
  const term = String(req.query.q || '').trim().slice(0, 100);
  const { page, offset } = paginate(req);
  let articles = [], total = 0;
  if (term) {
    const like = `%${term.replace(/[%_]/g, '')}%`;
    const where = ' AND (a.title LIKE ? OR a.summary LIKE ? OR a.body LIKE ?)';
    total = db.prepare(`SELECT COUNT(*) n FROM (${BASE + where})`).get(like, like, like).n;
    articles = db.prepare(BASE + where + ORDER + ' LIMIT ? OFFSET ?').all(like, like, like, PER_PAGE, offset);
  }
  res.render('list', {
    title: term ? `Recherche : ${term}` : 'Recherche', heading: 'Recherche',
    intro: term ? `${total} résultat${total > 1 ? 's' : ''} pour « ${term} »` : 'Saisissez un mot-clé.',
    articles, page, pages: Math.max(1, Math.ceil(total / PER_PAGE)),
    baseUrl: `/recherche?q=${encodeURIComponent(term)}`, term,
  });
});

router.get('/auteur/:id', (req, res, next) => {
  const author = db.prepare('SELECT id, name, bio FROM users WHERE id = ?').get(req.params.id);
  if (!author) return next();
  const { page, offset } = paginate(req);
  const total = db.prepare(`SELECT COUNT(*) n FROM articles WHERE status='published' AND published_at <= datetime('now') AND author_id = ?`).get(author.id).n;
  const articles = db.prepare(BASE + ' AND a.author_id = ?' + ORDER + ' LIMIT ? OFFSET ?').all(author.id, PER_PAGE, offset);
  res.render('list', { title: author.name, heading: author.name, intro: author.bio, articles, page, pages: Math.max(1, Math.ceil(total / PER_PAGE)), baseUrl: `/auteur/${author.id}` });
});

router.get('/article/:slug', (req, res, next) => {
  const a = db.prepare(BASE.replace(`WHERE a.status = 'published' AND a.published_at <= datetime('now')`, 'WHERE a.slug = ?')).get(req.params.slug);
  if (!a) return next();
  const isPreview = a.status !== 'published' || !a.published_at || h.parseDate(a.published_at) > new Date();
  if (isPreview && !req.session.user) return next();
  if (!isPreview) db.prepare('UPDATE articles SET views = views + 1 WHERE id = ?').run(a.id);
  const related = a.category_id
    ? db.prepare(BASE + ' AND a.category_id = ? AND a.id != ?' + ORDER + ' LIMIT 3').all(a.category_id, a.id) : [];
  const popular = db.prepare(BASE + " AND a.published_at >= datetime('now', '-30 days') ORDER BY a.views DESC LIMIT 5").all();
  res.render('article', {
    title: a.title, a, html: h.renderMarkdown(a.body), related, popular, isPreview,
    activeSlug: a.cat_slug, shareUrl: `${req.protocol}://${req.get('host')}/article/${a.slug}`,
  });
});

router.get('/agenda', (req, res) => {
  const upcoming = db.prepare("SELECT * FROM events WHERE COALESCE(ends_on, starts_on) >= date('now') ORDER BY starts_on").all();
  const past = db.prepare("SELECT * FROM events WHERE COALESCE(ends_on, starts_on) < date('now') ORDER BY starts_on DESC LIMIT 12").all();
  res.render('agenda', { title: 'Agenda économique', upcoming, past, activeSlug: 'agenda' });
});

const formLimiter = rateLimit({ windowMs: 15 * 60 * 1000, limit: 10, standardHeaders: true, legacyHeaders: false });
const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

router.post('/newsletter', formLimiter, (req, res) => {
  const email = String(req.body.email || '').trim().toLowerCase();
  if (EMAIL_RE.test(email) && email.length < 200) {
    db.prepare('INSERT OR IGNORE INTO subscribers(email) VALUES (?)').run(email);
    req.session.flash = { type: 'ok', text: 'Merci ! Votre inscription à la newsletter est enregistrée.' };
  } else {
    req.session.flash = { type: 'error', text: 'Adresse e-mail invalide.' };
  }
  const back = req.get('referer');
  res.redirect(back && back.startsWith(`${req.protocol}://${req.get('host')}`) ? back + '#newsletter' : '/#newsletter');
});

router.get('/contact', (req, res) => res.render('contact', { title: 'Contact', sent: false }));
router.post('/contact', formLimiter, (req, res) => {
  const { name = '', email = '', subject = '', body = '' } = req.body;
  if (!name.trim() || !EMAIL_RE.test(email.trim()) || body.trim().length < 5) {
    return res.status(400).render('contact', { title: 'Contact', sent: false, error: 'Merci de remplir tous les champs avec une adresse e-mail valide.', form: req.body });
  }
  db.prepare('INSERT INTO messages(name, email, subject, body) VALUES (?,?,?,?)')
    .run(name.trim().slice(0, 120), email.trim().slice(0, 200), subject.trim().slice(0, 200), body.trim().slice(0, 5000));
  res.render('contact', { title: 'Contact', sent: true });
});

router.get(['/a-propos', '/mentions-legales', '/publicite'], (req, res) => {
  const key = req.path.slice(1);
  const titles = { 'a-propos': 'À propos', 'mentions-legales': 'Mentions légales', publicite: 'Annoncer sur ' + res.locals.site.name };
  res.render('page', { title: titles[key], html: h.renderMarkdown(getSetting('page_' + key, '')) });
});

router.get('/rss.xml', (req, res) => {
  const base = `${req.protocol}://${req.get('host')}`;
  const esc = (s) => String(s || '').replace(/[<>&"']/g, (c) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;', "'": '&apos;' }[c]));
  const items = q.latest.all(30).map((a) => `<item><title>${esc(a.title)}</title><link>${base}/article/${a.slug}</link><guid>${base}/article/${a.slug}</guid><pubDate>${h.parseDate(a.published_at).toUTCString()}</pubDate><description>${esc(a.summary)}</description></item>`).join('');
  res.type('application/rss+xml').send(`<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>${esc(res.locals.site.name)}</title><link>${base}</link><description>${esc(res.locals.site.tagline)}</description><language>fr</language>${items}</channel></rss>`);
});

router.get('/sitemap.xml', (req, res) => {
  const base = `${req.protocol}://${req.get('host')}`;
  const arts = db.prepare(`SELECT slug, updated_at FROM articles WHERE status='published' AND published_at <= datetime('now') ORDER BY published_at DESC LIMIT 5000`).all();
  const urls = [`${base}/`, `${base}/agenda`, ...res.locals.allCats.map((c) => `${base}/rubrique/${c.slug}`)].map((u) => `<url><loc>${u}</loc></url>`)
    .concat(arts.map((a) => `<url><loc>${base}/article/${a.slug}</loc><lastmod>${a.updated_at.slice(0, 10)}</lastmod></url>`));
  res.type('application/xml').send(`<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${urls.join('')}</urlset>`);
});

router.get('/robots.txt', (req, res) => res.type('text/plain').send(`User-agent: *\nDisallow: /admin\nSitemap: ${req.protocol}://${req.get('host')}/sitemap.xml\n`));

module.exports = router;
