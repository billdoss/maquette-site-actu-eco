<?php
// Contenus de départ : rubriques, indicateurs, emplacements pub, réglages.

function seed_base(): void {
    if ((int)val('SELECT COUNT(*) FROM categories') === 0) {
        $cats = [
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
        foreach ($cats as $c) q('INSERT INTO categories(slug, name, description, in_menu, position) VALUES (?,?,?,?,?)', $c);
    }
    // Rubriques ajoutées après la première version : créées si elles manquent sur un site déjà installé.
    foreach ([['international', 'International', 'Actualité économique et géopolitique mondiale, grandes puissances, marchés internationaux et institutions.', 1, 3],
              ['culture', 'Culture', 'Industries culturelles et créatives, musique, cinéma, mode, livres, festivals et patrimoine.', 1, 5],
              ['sport', 'Sport', 'Football, compétitions, clubs, économie du sport et grands événements sportifs.', 1, 6]] as $c) {
        if (!one('SELECT id FROM categories WHERE slug = ?', [$c[0]])) q('INSERT INTO categories(slug, name, description, in_menu, position) VALUES (?,?,?,?,?)', $c);
    }
    if ((int)val('SELECT COUNT(*) FROM markets') === 0) {
        $m = [['BRVM Composite', '—', '—', 'flat', 1], ['BRVM 30', '—', '—', 'flat', 2], ['EUR / XOF', '655,96', 'Parité fixe', 'flat', 3], ['Cacao (t)', '—', '—', 'flat', 4], ['Brent', '—', '—', 'flat', 5]];
        foreach ($m as $r) q('INSERT INTO markets(name, value, change_txt, direction, position) VALUES (?,?,?,?,?)', $r);
    }
    foreach ([['leaderboard', 'Bannière en-tête 728 × 90'], ['mpu', 'Pavé 300 × 250 (colonne droite)'], ['billboard', 'Billboard 970 × 250 (milieu de page)'], ['article', 'Pavé dans les articles 300 × 250']] as [$slot, $label]) {
        if (!one('SELECT slot FROM ads WHERE slot = ?', [$slot])) q('INSERT INTO ads(slot, label) VALUES (?, ?)', [$slot, $label]);
    }
    $defaults = ['site_name' => 'CommerceInfo', 'tagline' => "L'information économique de la Côte d'Ivoire et de l'Afrique",
        'figure_value' => '', 'figure_text' => '', 'contact_email' => '', 'facebook' => '', 'linkedin' => '', 'x' => '', 'youtube' => '',
        'page_a-propos' => '', 'page_publicite' => '', 'page_mentions-legales' => ''];
    foreach ($defaults as $k => $v) if (!one('SELECT skey FROM settings WHERE skey = ?', [$k])) q('INSERT INTO settings(skey, value) VALUES (?, ?)', [$k, $v]);
}

function seed_demo(int $authorId): void {
    if ((int)val('SELECT COUNT(*) FROM articles') > 0) return;
    $cat = fn($slug) => (int)val('SELECT id FROM categories WHERE slug = ?', [$slug]);
    $body = "*Ceci est un article d'exemple, créé pour montrer la mise en page. Remplacez-le ou supprimez-le depuis l'espace de rédaction.*\n\n"
        . "Le chapô résume l'information. Le corps de l'article développe ensuite les faits, le contexte et les réactions, en paragraphes courts et faciles à lire sur mobile.\n\n"
        . "## Un intertitre pour structurer\n\nLes intertitres aident le lecteur à parcourir l'article. L'éditeur accepte le **gras**, l'*italique*, les listes et les liens :\n\n"
        . "- un premier point clé ;\n- un deuxième point clé ;\n- un troisième point clé.\n\n"
        . "> Une citation mise en avant peut illustrer le propos d'un acteur interrogé.\n\n## Ce qu'il faut retenir\n\nLa conclusion rappelle les enjeux et les prochaines étapes à suivre.";
    $items = [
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
    foreach ($items as $i => [$title, $c, $kind, $featured, $breaking]) {
        $when = date('Y-m-d H:i:s', time() - ($i * 47 + 20) * 60);
        $iv = $kind === 'interview';
        q('INSERT INTO articles(title, slug, summary, body, category_id, author_id, kind, status, featured, breaking, interviewee, interviewee_role, quote, published_at, created_at, updated_at)
           VALUES (?,?,?,?,?,?,?,\'published\',?,?,?,?,?,?,?,?)', [
            $title, slugify($title) . '-' . ($i + 1), "Chapô de l'article : l'essentiel de l'information en une ou deux phrases pour donner envie de lire la suite.",
            $body, $cat($c), $authorId, $kind, $featured, $breaking,
            $iv ? '[Nom du dirigeant]' : '', $iv ? '[Fonction, entreprise]' : '', $iv ? 'Une citation forte extraite de l’entretien, mise en avant sur la page d’accueil.' : '',
            $when, $when, $when]);
    }
    $d = fn($n) => date('Y-m-d', time() + $n * 86400);
    q('INSERT INTO events(title, starts_on, place, description) VALUES (?,?,?,?)', ['Exemple : forum économique', $d(10), 'Abidjan', "Événement d'exemple à remplacer."]);
    q('INSERT INTO events(title, starts_on, place, description) VALUES (?,?,?,?)', ['Exemple : salon professionnel', $d(24), 'Abidjan', "Événement d'exemple à remplacer."]);
    q('INSERT INTO events(title, starts_on, place, description) VALUES (?,?,?,?)', ['Exemple : rencontres B2B', $d(40), 'Yamoussoukro', "Événement d'exemple à remplacer."]);
    set_setting('figure_value', 'XX %');
    set_setting('figure_text', "Exemple : l'indicateur clé de la semaine expliqué en une phrase.");
}
