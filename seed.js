// Initialise la base : rubriques, réglages, emplacements pub, compte admin.
// `node seed.js --demo` ajoute aussi des articles d'exemple (à supprimer avant le lancement).
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { db, getSetting, setSetting } = require('./db');
const { slugify, nowSql } = require('./lib/helpers');

function seedBase() {
  const cats = [
    ['cote-divoire', "Côte d'Ivoire", 'Économie nationale, réformes, politiques économiques, finances publiques et développement.', 1, 1],
    ['afrique', 'Afrique', 'Actualités économiques des pays africains, intégration régionale et dynamiques continentales.', 1, 2],
    ['economie', 'Économie', 'Croissance, inflation, PIB, dette, commerce extérieur et indicateurs macroéconomiques.', 1, 4],
    ['international', 'International', "Actualité économique et géopolitique mondiale, grandes puissances, marchés internationaux et institutions.", 1, 3],
    ['culture', 'Culture', "Industries culturelles et créatives, musique, cinéma, mode, livres, festivals et patrimoine.", 1, 5],
    ['sport', 'Sport', "Football, compétitions, clubs, économie du sport et grands événements sportifs.", 1, 6],
    ['finance', 'Finance & Banque', 'Banques, assurances, microfinance, crédits, BRVM, marchés financiers et inclusion financière.', 0, 10],
    ['entreprises', 'Entreprises', 'Actualités des entreprises, grandes sociétés, PME, stratégies et performances.', 0, 11],
    ['investir', 'Investir', "Opportunités d'affaires, partenariats, financement et projets structurants.", 1, 7],
    ['analyses', 'Analyses & Opinions', "Décryptages, chroniques, tribunes, études et contributions d'experts.", 1, 8],
    ['interviews', 'Interviews', 'Entretiens avec dirigeants, responsables institutionnels, experts et entrepreneurs.', 0, 12],
    ['agriculture', 'Agriculture & Agro-industrie', 'Filières agricoles, transformation locale, chaînes de valeur et exportations.', 0, 20],
    ['industrie-mines', 'Industrie & Mines', 'Industrie, énergie, pétrole, gaz, mines et transformation des ressources.', 0, 21],
    ['commerce', 'Commerce & Import-Export', 'Commerce international, douanes, exportations, importations et logistique.', 0, 22],
    ['pme', 'Entrepreneuriat & PME', "Création et gestion d'entreprises, accompagnement des PME et startups.", 0, 23],
    ['digital', 'Technologies & Digital', 'Fintech, intelligence artificielle, innovation et économie numérique.', 0, 24],
    ['emploi', 'Emploi & Formation', 'Recrutement, métiers, compétences, formation professionnelle et marché du travail.', 0, 25],
    ['marches-publics', 'Marchés publics & Opportunités', "Appels d'offres, marchés, projets et opportunités professionnelles.", 0, 26],
    ['diaspora', 'Diaspora & Investissement', "Initiatives et possibilités d'investissement de la diaspora.", 0, 27],
    ['communiques', 'Communiqués & Annonces', 'Informations institutionnelles, annonces professionnelles et avis.', 0, 28],
  ];
  const insCat = db.prepare('INSERT OR IGNORE INTO categories(slug, name, description, in_menu, position) VALUES (?,?,?,?,?)');
  cats.forEach((c) => insCat.run(...c));

  if (!db.prepare('SELECT COUNT(*) n FROM markets').get().n) {
    const m = db.prepare('INSERT INTO markets(name, value, change, direction, position) VALUES (?,?,?,?,?)');
    m.run('BRVM Composite', '—', '—', 'flat', 1);
    m.run('BRVM 30', '—', '—', 'flat', 2);
    m.run('EUR / XOF', '655,96', 'Parité fixe', 'flat', 3);
    m.run('Cacao (t)', '—', '—', 'flat', 4);
    m.run('Brent', '—', '—', 'flat', 5);
  }

  const ad = db.prepare('INSERT OR IGNORE INTO ads(slot, label) VALUES (?, ?)');
  ad.run('leaderboard', 'Bannière en-tête 728 × 90');
  ad.run('mpu', 'Pavé 300 × 250 (colonne droite)');
  ad.run('billboard', 'Billboard 970 × 250 (milieu de page)');
  ad.run('article', 'Pavé dans les articles 300 × 250');

  const defaults = {
    site_name: 'CommerceInfo',
    tagline: "L'information économique de la Côte d'Ivoire et de l'Afrique",
    figure_value: '',
    figure_text: '',
    contact_email: 'contact@commerceinfo.ci',
    facebook: '', linkedin: '', x: '', youtube: '',
  };
  for (const [k, v] of Object.entries(defaults)) if (!db.prepare('SELECT 1 FROM settings WHERE key=?').get(k)) setSetting(k, v);

  if (!db.prepare("SELECT COUNT(*) n FROM users").get().n) {
    const email = process.env.ADMIN_EMAIL || 'admin@commerceinfo.ci';
    const password = process.env.ADMIN_PASSWORD || crypto.randomBytes(9).toString('base64url');
    db.prepare("INSERT INTO users(name, email, password_hash, role) VALUES (?,?,?, 'admin')")
      .run('Administrateur', email.toLowerCase(), bcrypt.hashSync(password, 10));
    console.log('\n=== Compte administrateur créé ===');
    console.log(`E-mail       : ${email}`);
    console.log(`Mot de passe : ${password}`);
    console.log('Changez-le après la première connexion (Mon compte).\n');
  }
}

function seedDemo() {
  if (db.prepare('SELECT COUNT(*) n FROM articles').get().n) return;
  const admin = db.prepare("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1").get();
  const cat = (slug) => db.prepare('SELECT id FROM categories WHERE slug=?').get(slug).id;
  const body = `*Ceci est un article d'exemple, créé pour montrer la mise en page. Remplacez-le ou supprimez-le depuis l'espace de rédaction.*

Le chapô résume l'information. Le corps de l'article développe ensuite les faits, le contexte et les réactions, en paragraphes courts et faciles à lire sur mobile.

## Un intertitre pour structurer

Les intertitres aident le lecteur à parcourir l'article. L'éditeur accepte le **gras**, l'*italique*, les listes et les liens :

- un premier point clé ;
- un deuxième point clé ;
- un troisième point clé.

> Une citation mise en avant peut illustrer le propos d'un acteur interrogé.

## Ce qu'il faut retenir

La conclusion rappelle les enjeux et les prochaines étapes à suivre.`;
  const items = [
    ['Exemple : le grand titre économique du jour, mis en avant en Une', 'cote-divoire', 'article', 1, 1],
    ['Exemple : un article sur le secteur bancaire et l’inclusion financière', 'finance', 'article', 0, 0],
    ['Exemple : une grande entreprise ivoirienne présente sa stratégie', 'entreprises', 'article', 0, 0],
    ['Exemple : transformation locale et filière cacao', 'agriculture', 'article', 0, 0],
    ['Exemple : intégration régionale et commerce en Afrique de l’Ouest', 'afrique', 'article', 0, 0],
    ['Exemple : indicateurs macroéconomiques, ce qu’il faut savoir', 'economie', 'article', 0, 0],
    ['Exemple : énergie et ressources, les projets à suivre', 'industrie-mines', 'article', 0, 0],
    ['Exemple : fintech et paiement mobile, l’innovation en marche', 'digital', 'article', 0, 0],
    ['Exemple : opportunités d’investissement pour la diaspora', 'investir', 'article', 0, 0],
    ['Exemple : « Une citation forte du dirigeant interviewé »', 'interviews', 'interview', 0, 0],
    ['Exemple : décryptage d’un enjeu économique africain', 'analyses', 'analyse', 0, 0],
    ['Exemple : PME et startups, comment se financer', 'pme', 'article', 0, 0],
    ['Exemple : ce que la conjoncture mondiale change pour l’Afrique', 'international', 'article', 0, 0],
    ['Exemple : les industries culturelles, un secteur économique en plein essor', 'culture', 'article', 0, 0],
    ['Exemple : l’économie du football et des grandes compétitions', 'sport', 'article', 0, 0],
  ];
  const ins = db.prepare(`INSERT INTO articles(title, slug, summary, body, category_id, author_id, kind, status, featured, breaking,
    interviewee, interviewee_role, quote, published_at) VALUES (?,?,?,?,?,?,?,'published',?,?,?,?,?,?)`);
  items.forEach(([title, c, kind, featured, breaking], i) => {
    const when = new Date(Date.now() - (i * 47 + 20) * 60000).toISOString().slice(0, 19).replace('T', ' ');
    ins.run(title, slugify(title) + '-' + (i + 1),
      "Chapô de l'article : l'essentiel de l'information en une ou deux phrases pour donner envie de lire la suite.",
      body, cat(c), admin.id, kind, featured, breaking,
      kind === 'interview' ? '[Nom du dirigeant]' : '', kind === 'interview' ? '[Fonction, entreprise]' : '',
      kind === 'interview' ? 'Une citation forte extraite de l’entretien, mise en avant sur la page d’accueil.' : '', when);
  });
  const ev = db.prepare('INSERT INTO events(title, starts_on, place, description) VALUES (?,?,?,?)');
  const d = (n) => new Date(Date.now() + n * 86400000).toISOString().slice(0, 10);
  ev.run('Exemple : forum économique', d(10), 'Abidjan', "Événement d'exemple à remplacer.");
  ev.run('Exemple : salon professionnel', d(24), 'Abidjan', "Événement d'exemple à remplacer.");
  ev.run('Exemple : rencontres B2B', d(40), 'Yamoussoukro', "Événement d'exemple à remplacer.");
  setSetting('figure_value', 'XX %');
  setSetting('figure_text', "Exemple : l'indicateur clé de la semaine expliqué en une phrase.");
}

module.exports = { seedBase, seedDemo };

if (require.main === module) {
  seedBase();
  if (process.argv.includes('--demo')) { seedDemo(); console.log('Contenus d’exemple ajoutés.'); }
  console.log('Base prête.');
}
