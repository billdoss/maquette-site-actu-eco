const crypto = require('crypto');

const UPLOAD_ROUTES = /^\/admin\/(articles|articles\/\d+|publicites\/[a-z]+|medias)$/;

// CSRF: one random token per session, checked on every non-GET request.
function csrf(req, res, next) {
  if (!req.session.csrf) req.session.csrf = crypto.randomBytes(24).toString('hex');
  res.locals.csrf = req.session.csrf;
  if (['GET', 'HEAD', 'OPTIONS'].includes(req.method)) return next();
  // Multipart bodies are parsed later by multer: those routes call checkCsrf after the upload middleware.
  // Only the whitelisted upload routes may defer; any other multipart POST is checked (and fails) here.
  if (req.is('multipart/form-data') && UPLOAD_ROUTES.test(req.path)) { req.csrfPending = true; return next(); }
  return checkCsrf(req, res, next);
}

function checkCsrf(req, res, next) {
  const sent = String((req.body && req.body._csrf) || req.get('x-csrf-token') || '');
  const expected = req.session.csrf || '';
  if (sent && expected && sent.length === expected.length &&
      crypto.timingSafeEqual(Buffer.from(sent), Buffer.from(expected))) { req.csrfPending = false; return next(); }
  res.status(403).send('Jeton de sécurité invalide. Rechargez la page et réessayez.');
}

function requireLogin(req, res, next) {
  if (req.session.user) return next();
  req.session.returnTo = req.originalUrl;
  res.redirect('/admin/connexion');
}

function requireAdmin(req, res, next) {
  if (req.session.user && req.session.user.role === 'admin') return next();
  res.status(403).render('admin/error', { title: 'Accès refusé', message: "Cette section est réservée aux administrateurs." });
}

function flash(req, type, text) {
  req.session.flash = { type, text };
}

module.exports = { csrf, checkCsrf, requireLogin, requireAdmin, flash };
