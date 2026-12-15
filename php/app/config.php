<?php
// Configuration de CommerceInfo.
// Par défaut, la base est un fichier SQLite dans le dossier data/ : rien à régler.
// Pour utiliser MySQL (souvent fourni par l'hébergeur), mettez 'driver' => 'mysql' et remplissez la section mysql.
return [
    'db' => [
        'driver' => 'sqlite',                       // 'sqlite' ou 'mysql'
        'sqlite_path' => __DIR__ . '/../data/commerceinfo.sqlite',
        'mysql' => [
            'host' => 'localhost',
            'port' => 3306,
            'name' => 'commerceinfo',
            'user' => 'utilisateur',
            'password' => 'mot-de-passe',
        ],
    ],
    // Taille maximale d'une image envoyée (en octets)
    'max_upload' => 5 * 1024 * 1024,
    // Afficher les erreurs PHP (à laisser sur false en ligne)
    'debug' => false,
];
