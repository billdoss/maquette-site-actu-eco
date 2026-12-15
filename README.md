# CommerceInfo

Site d'actualités économiques **Côte d'Ivoire & Afrique**, avec un espace de rédaction pour publier les articles.

> **Version PHP disponible** : le dossier [`php/`](php/) contient la même application en PHP 8, à installer sur un simple hébergement mutualisé (envoi des fichiers par FTP, sans VPS). Voir [`php/LISEZMOI.md`](php/LISEZMOI.md).

## Ce que fait le site

**Partie publique**
- Accueil : article À la Une, fil des dernières actualités, indicateurs de marché (BRVM, devises, cacao…), Côte d'Ivoire & Afrique, Entreprises & Investissements, Interviews & Analyses, chiffre de la semaine, agenda, newsletter.
- Pages rubriques (avec pagination), page article (partage Facebook / LinkedIn / X / WhatsApp, « À lire aussi », « Les plus lus »), page auteur, recherche, agenda, contact.
- Bandeau « En continu », 4 emplacements publicitaires, flux RSS (`/rss.xml`), plan du site (`/sitemap.xml`), adapté au mobile.

**Espace rédaction** (`/admin`)
- Connexion sécurisée, deux rôles : **administrateur** et **rédacteur** (un rédacteur modifie seulement ses articles).
- Articles : brouillon, publication immédiate ou **programmée**, image principale avec légende, À la Une, bandeau En continu, types (article, interview, analyse, contenu sponsorisé), aperçu avant publication, barre de mise en forme.
- Médiathèque (images à insérer dans le texte), agenda, marchés et chiffre de la semaine.
- Administrateurs : publicités (visuel + lien), rubriques et menu, équipe, abonnés newsletter (export CSV), messages du formulaire de contact, réglages (nom, slogan, réseaux sociaux, pages À propos / Publicité / Mentions légales).

## Lancer le site sur un ordinateur

Il faut **Node.js 20 ou plus récent** (https://nodejs.org).

```bash
npm install
cp .env.example .env        # puis modifiez ADMIN_PASSWORD
npm run seed:demo           # facultatif : ajoute des articles d'exemple
npm start
```

Ouvrez http://localhost:3000 et l'espace de rédaction sur http://localhost:3000/admin.

Au premier démarrage, le compte administrateur est créé avec `ADMIN_EMAIL` et `ADMIN_PASSWORD`. Si vous n'avez pas mis de mot de passe, il est généré et affiché dans le terminal.

## Mettre le site en ligne

Le site a besoin d'un serveur Node.js et d'un **dossier persistant** pour la base de données et les images (`DATA_DIR`). Un hébergement de pages statiques (GitHub Pages, par exemple) ne suffit pas.

### Option 1 : un serveur VPS (le plus robuste)
Commandez un VPS sous **Ubuntu 24.04**, faites pointer votre domaine vers son adresse IP (enregistrements DNS `A` pour `@` et `www`), connectez-vous en SSH puis lancez :
```bash
curl -fsSL https://raw.githubusercontent.com/billdoss/maquette-site-actu-eco/main/deploy/install.sh -o install.sh
sudo bash install.sh commerceinfo.ci votre@email.com
```
Le script installe Node.js, Nginx, le pare-feu, le certificat HTTPS gratuit, le démarrage automatique et une sauvegarde chaque nuit (`/var/backups/commerceinfo`). Il affiche à la fin l'adresse du site et le mot de passe administrateur.
Sans nom de domaine, lancez simplement `sudo bash install.sh` : le site sera accessible par l'adresse IP, sans HTTPS.

Pour installer une nouvelle version : `sudo bash /opt/commerceinfo/deploy/update.sh`.

### Option 2 : Docker
```bash
docker build -t commerceinfo .
docker run -d -p 3000:3000 -v commerceinfo-data:/data \
  -e ADMIN_EMAIL=admin@commerceinfo.ci -e ADMIN_PASSWORD='un-mot-de-passe-solide' \
  -e SESSION_SECRET='une-longue-chaine-aleatoire' --name commerceinfo commerceinfo
```

### Option 3 : Render ou Railway
Créez un service web depuis ce dépôt GitHub (Docker détecté automatiquement), **ajoutez un disque/volume monté sur `/data`**, et renseignez les variables `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `SESSION_SECRET`. Sans disque persistant, les articles seraient effacés à chaque redémarrage.

> En production (`NODE_ENV=production`), les cookies de connexion exigent le HTTPS. Pour un test en HTTP simple, ajoutez `COOKIE_SECURE=0`.

## Sauvegardes
Tout le contenu est dans le dossier `DATA_DIR` : `commerceinfo.db` (articles, comptes, réglages) et `uploads/` (images). Sauvegardez ce dossier régulièrement.

## Avant le lancement
- Supprimez les articles et événements « Exemple » si vous avez lancé `seed:demo`.
- Renseignez les pages À propos, Annoncer chez nous et Mentions légales (Réglages).
- Changez le mot de passe administrateur (Mon compte) et créez les comptes des journalistes (Équipe).

## Technique
Node.js, Express, EJS, SQLite (better-sqlite3). Sécurité : mots de passe chiffrés (bcrypt), protection CSRF, en-têtes de sécurité (helmet), limitation des tentatives de connexion, texte des articles filtré contre le code malveillant, envois limités aux images de 5 Mo.
