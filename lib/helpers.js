const { marked } = require('marked');
const sanitizeHtml = require('sanitize-html');

function slugify(str) {
  return String(str || '')
    .normalize('NFD').replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[’']/g, '-')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 90) || 'article';
}

function renderMarkdown(md) {
  const html = marked.parse(String(md || ''), { breaks: true });
  return sanitizeHtml(html, {
    allowedTags: sanitizeHtml.defaults.allowedTags.concat(['img', 'h1', 'h2', 'figure', 'figcaption']),
    allowedAttributes: {
      a: ['href', 'title', 'target', 'rel'],
      img: ['src', 'alt', 'title'],
    },
    allowedSchemes: ['http', 'https', 'mailto'],
    transformTags: {
      a: sanitizeHtml.simpleTransform('a', { rel: 'noopener noreferrer' }),
    },
  });
}

const MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const MONTHS_SHORT = ['JANV', 'FÉVR', 'MARS', 'AVR', 'MAI', 'JUIN', 'JUIL', 'AOÛT', 'SEPT', 'OCT', 'NOV', 'DÉC'];
const DAYS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

function parseDate(d) {
  if (!d) return null;
  if (d instanceof Date) return d;
  // SQLite datetime('now') is UTC "YYYY-MM-DD HH:MM:SS"
  const s = String(d).includes('T') || String(d).length <= 10 ? String(d) : String(d).replace(' ', 'T') + 'Z';
  const dt = new Date(s);
  return isNaN(dt) ? null : dt;
}

// Abidjan is UTC+0 all year, so UTC getters give local time.
function longDate(d = new Date()) {
  const dt = parseDate(d);
  if (!dt) return '';
  const day = DAYS[dt.getUTCDay()];
  return `${day.charAt(0).toUpperCase()}${day.slice(1)} ${dt.getUTCDate()} ${MONTHS[dt.getUTCMonth()]} ${dt.getUTCFullYear()}`;
}
function shortDate(d) {
  const dt = parseDate(d);
  if (!dt) return '';
  return `${dt.getUTCDate()} ${MONTHS[dt.getUTCMonth()]} ${dt.getUTCFullYear()}`;
}
function timeHM(d) {
  const dt = parseDate(d);
  if (!dt) return '';
  return `${String(dt.getUTCHours()).padStart(2, '0')}:${String(dt.getUTCMinutes()).padStart(2, '0')}`;
}
function feedTime(d) {
  const dt = parseDate(d);
  if (!dt) return '';
  const now = new Date();
  const sameDay = dt.toISOString().slice(0, 10) === now.toISOString().slice(0, 10);
  return sameDay ? timeHM(dt) : `${dt.getUTCDate()}/${String(dt.getUTCMonth() + 1).padStart(2, '0')}`;
}
function ago(d) {
  const dt = parseDate(d);
  if (!dt) return '';
  const min = Math.round((Date.now() - dt.getTime()) / 60000);
  if (min < 1) return "À l'instant";
  if (min < 60) return `Il y a ${min} min`;
  const h = Math.round(min / 60);
  if (h < 24) return `Il y a ${h} h`;
  return shortDate(dt);
}
function dayMonth(d) {
  const dt = parseDate(d);
  if (!dt) return { d: '', m: '' };
  return { d: String(dt.getUTCDate()).padStart(2, '0'), m: MONTHS_SHORT[dt.getUTCMonth()] };
}
function readingTime(text) {
  const words = String(text || '').split(/\s+/).filter(Boolean).length;
  return Math.max(1, Math.round(words / 220));
}
function nowSql() {
  return new Date().toISOString().slice(0, 19).replace('T', ' ');
}
function toInputDateTime(d) {
  const dt = parseDate(d);
  return dt ? dt.toISOString().slice(0, 16) : '';
}
function fromInputDateTime(v) {
  if (!v) return null;
  const dt = new Date(v + (v.length === 16 ? ':00Z' : ''));
  return isNaN(dt) ? null : dt.toISOString().slice(0, 19).replace('T', ' ');
}

const KIND_LABELS = { article: 'Article', interview: 'Interview', analyse: 'Analyse', sponsorise: 'Contenu sponsorisé' };

module.exports = {
  slugify, renderMarkdown, longDate, shortDate, timeHM, feedTime, ago, dayMonth,
  readingTime, nowSql, toInputDateTime, fromInputDateTime, parseDate, KIND_LABELS,
};
