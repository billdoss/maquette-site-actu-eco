require('./lib/env');
const path = require('path');
const fs = require('fs');
const express = require('express');
const session = require('express-session');
const SqliteStore = require('better-sqlite3-session-store')(session);
const helmet = require('helmet');
const crypto = require('crypto');

const { db, getSetting, DATA_DIR } = require('./db');
const { seedBase, seedDemo } = require('./seed');
const h = require('./lib/helpers');
const { csrf } = require('./lib/security');

seedBase();
if (process.env.DEMO_CONTENT === '1') seedDemo();

const app = express();
const PORT = process.env.PORT || 3000;
const UPLOAD_DIR = path.join(DATA_DIR, 'uploads');
fs.mkdirSync(UPLOAD_DIR, { recursive: true });

app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));
app.set('trust proxy', 1);

app.use(helmet({
  contentSecurityPolicy: {
    directives: {
      defaultSrc: ["'self'"],
      styleSrc: ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'],
      fontSrc: ["'self'", 'https://fonts.gstatic.com'],
      imgSrc: ["'self'", 'data:', 'https:'],
      scriptSrc: ["'self'"],
      frameSrc: ["'self'", 'https://www.youtube.com', 'https://www.youtube-nocookie.com'],
    },
  },
}));
app.use(express.urlencoded({ extended: false, limit: '2mb' }));
app.use('/static', express.static(path.join(__dirname, 'public'), { maxAge: '7d' }));
app.use('/uploads', express.static(UPLOAD_DIR, { maxAge: '30d' }));

// Session secret: from env, else generated once and kept in the data folder.
let secret = process.env.SESSION_SECRET;
if (!secret) {
  const f = path.join(DATA_DIR, '.session-secret');
  if (!fs.existsSync(f)) fs.writeFileSync(f, crypto.randomBytes(32).toString('hex'), { mode: 0o600 });
  secret = fs.readFileSync(f, 'utf8');
}
app.use(session({
  store: new SqliteStore({ client: db, expired: { clear: true, intervalMs: 3600000 } }),
  secret,
  resave: false,
  saveUninitialized: false,
  name: 'ci.sid',
  cookie: { httpOnly: true, sameSite: 'lax', secure: process.env.NODE_ENV === 'production' && process.env.COOKIE_SECURE !== '0', maxAge: 1000 * 60 * 60 * 12 },
}));
app.use(csrf);

// Shared data for every page
app.use((req, res, next) => {
  res.locals.h = h;
  res.locals.site = {
    name: getSetting('site_name', 'CommerceInfo'),
    tagline: getSetting('tagline'),
    contact: getSetting('contact_email'),
    social: { facebook: getSetting('facebook'), linkedin: getSetting('linkedin'), x: getSetting('x'), youtube: getSetting('youtube') },
  };
  res.locals.currentUser = req.session.user || null;
  res.locals.path = req.path;
  res.locals.flash = req.session.flash || null;
  delete req.session.flash;
  next();
});

app.use('/admin', require('./routes/admin'));
app.use('/', require('./routes/public'));

app.use((req, res) => res.status(404).render('404', { title: 'Page introuvable' }));
app.use((err, req, res, next) => {
  console.error(err);
  res.status(500).send('Une erreur est survenue.');
});

if (require.main === module) {
  app.listen(PORT, () => console.log(`CommerceInfo en ligne sur http://localhost:${PORT}`));
}
module.exports = app;
