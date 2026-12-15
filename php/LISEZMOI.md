# CommerceInfo – version PHP

La même application que la version Node.js (site public + espace de rédaction), en **PHP 8** sans aucune dépendance.
Elle fonctionne sur un **hébergement mutualisé classique** (cPanel, Plesk, Hostinger, o2switch, LWS, hébergeurs ivoiriens…), sans VPS.

## Ce qu'il faut chez l'hébergeur
- PHP **8.0 ou plus récent** (8.2 ou 8.3 conseillé), avec PDO SQLite **ou** PDO MySQL (presque toujours activés).
- Apache ou LiteSpeed avec la réécriture d'adresses (`mod_rewrite`), comme sur la plupart des offres mutualisées.

## Installation en 4 étapes
1. **Téléversez** tout le contenu de ce dossier `php/` dans le dossier web de votre domaine (souvent `public_html/`), avec le gestionnaire de fichiers de l'hébergeur ou un logiciel FTP (FileZilla). N'oubliez pas les fichiers cachés `.htaccess`.
2. **Droits d'écriture** : les dossiers `data/` et `uploads/` doivent être modifiables par PHP (droits `755` ou `775` ; c'est le cas par défaut chez la plupart des hébergeurs).
3. **Ouvrez votre site** dans le navigateur : la page **Installation** s'affiche. Saisissez le nom du média, votre nom, votre e-mail et un mot de passe. Cochez « articles d'exemple » si vous voulez une démonstration.
4. C'est prêt : l'espace de rédaction est à l'adresse `votre-site/admin`.

Le site peut aussi être installé dans un sous-dossier (par exemple `votre-site.com/commerceinfo/`).

## Utiliser MySQL au lieu de SQLite (facultatif)
Par défaut, la base est un simple fichier (`data/commerceinfo.sqlite`) : rien à régler, et c'est suffisant pour un média qui démarre.
Pour utiliser la base MySQL fournie par l'hébergeur : créez une base et un utilisateur dans le panneau (cPanel › Bases de données MySQL), puis dans `app/config.php` mettez `'driver' => 'mysql'` et renseignez `host`, `name`, `user`, `password`, **avant** d'ouvrir le site pour la première fois. Les tables sont créées automatiquement.

## HTTPS
Activez le certificat SSL gratuit (Let's Encrypt) dans le panneau de l'hébergeur, puis décommentez les deux lignes « forcer le HTTPS » au début du fichier `.htaccess`.

## Sauvegardes
Tout le contenu est dans deux dossiers : `data/` (articles, comptes, réglages) et `uploads/` (images). Téléchargez-les régulièrement, ou activez les sauvegardes automatiques de l'hébergeur. Avec MySQL, exportez la base depuis phpMyAdmin.

## Sécurité intégrée
Mots de passe chiffrés, protection CSRF sur tous les formulaires, limitation des tentatives de connexion, texte des articles nettoyé (aucun HTML ni script accepté), contrôle réel du contenu des images envoyées, exécution de code interdite dans `uploads/`, dossiers `app/` et `data/` inaccessibles depuis le web, champ anti-robots sur les formulaires publics.

## Si une page affiche une erreur
- **Erreur 500 juste après l'envoi des fichiers** : vérifiez la version de PHP (panneau › « Sélecteur de version PHP »).
- **« Page introuvable » sur toutes les pages sauf l'accueil** : le fichier `.htaccess` n'a pas été envoyé, ou `mod_rewrite` n'est pas actif.
- **L'installation signale « uploads/ » ou l'enregistrement échoue** : donnez les droits d'écriture aux dossiers `data/` et `uploads/`.
- Pour voir le détail d'une erreur, mettez temporairement `'debug' => true` dans `app/config.php`.
