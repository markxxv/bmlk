<?php

// Content approved by the Qualiopi certification inspector (mockup of 07/12/2026).
// Wording must follow the approved PDF strictly: do not paraphrase.
$contact = 'formation.blackmilk@outlook.fr';
$phone = '07 44 83 81 87';

$documents = [
    'qualiopi' => ['title' => 'Certificat Qualiopi', 'meta' => 'PDF · émis le 28/10/2026', 'url' => 'https://drive.google.com/file/d/1Zvhwjy4URoWDiDGCSo-S2YQr8BAXicPZ/view?usp=drivesdk'],
    'reglement' => ['title' => 'Règlement intérieur', 'meta' => 'PDF · mis à jour le 10/11/2026', 'url' => 'https://drive.google.com/file/d/1fql1BnvBer6h14ScKqciIvA_GukdNan_/view'],
    'livret' => ['title' => 'Livret d\'accueil', 'meta' => 'PDF · mis à jour le 10/11/2026', 'url' => 'https://drive.google.com/file/d/1MRYzk1hzB-0tJMuN99J_E7u6vFPyspLZ/view'],
    'handicap' => ['title' => 'Politique handicap', 'meta' => 'PDF · mis à jour le 10/11/2026', 'url' => 'https://drive.google.com/file/d/1ATtIPb4GjaaG4r5buAJpkpLwZ2IDyQIa/view'],
    'programme_live' => ['title' => 'Programme Wax Manicure 2.0 – présentiel', 'meta' => 'PDF · version 2 du 07/12/2026', 'url' => 'https://drive.google.com/file/d/1IDrf_62JKKOoIQN6yGrO5JRQaOrVzCL4/view?usp=sharing'],
    'programme_online' => ['title' => 'Programme Wax Manicure 2.0 – en ligne', 'meta' => 'PDF · version 2 du 07/12/2026', 'url' => 'https://drive.google.com/file/d/1hA-k3qDN10p7D37MzN653HSSZ2DTAyNR/view?usp=sharing'],
];

$qualiopiCaption = 'La certification qualité a été délivrée au titre de la catégorie d\'actions suivante : actions de formation.';

$audience = [
    'Wax Manicure 2.0 – Manucure Liquide et pose express. Niveau avancé.',
    'Prothésistes ongulaires, techniciennes en manucure et formatrices qui souhaitent réduire la durée de leurs prestations sans perdre en qualité et prendre en charge les ongles à problèmes.',
];

$prerequis = ['Aucun prérequis. La formation est de niveau avancé : un questionnaire de positionnement est rempli avant l\'entrée en formation pour connaître votre pratique et adapter l\'accompagnement à votre niveau.'];

$objectifs = [
    ['p', 'À l\'issue de la formation, vous serez capable de :'],
    ['list', [
        'réaliser une Manucure Liquide avec le produit signature BLACK MILK, en respectant ses limites et ses contre-indications ;',
        'expliquer la réaction des tissus kératinisés aux actions chimiques et mécaniques, et adapter sa technique pour préserver la peau et la tablette de l\'ongle ;',
        'diagnostiquer un ongle à problème (onycholyse, ongle sec ou cassant, ongle après brûlure) et identifier ce qui relève ou non de la compétence de la technicienne ;',
        'réaliser une pose express sur chablon supérieur et une pose au gel sans limage, sans liquides de préparation ni base rubber ;',
        'appliquer le protocole adapté à chaque type d\'ongle à problème ;',
        'chronométrer ses prestations, contrôler la qualité de son travail et corriger les erreurs fréquentes ;',
        'pour les formatrices : structurer ces techniques pour les transmettre.',
    ]],
];

$partie1 = [
    'Physiologie sans fraise : les tissus kératinisés et leur réaction aux actions chimiques et mécaniques',
    'Pourquoi le travail mécanique traumatise, même avec une technique correcte',
    'Le produit signature BLACK MILK : composition, action, temps de pose',
    'Limites et contre-indications du produit',
    'La technique pas à pas : application, travail des tissus, retrait',
    'Polissage final à la fraise et cire pour fixer le résultat',
    'Chronométrage : où se gagne le temps',
    'Protocoles express selon le type de peau, travail à deux mains',
];

$partie2 = [
    'Onycholyse : structure, causes, diagnostic',
    'Ongles secs et cassants, brûlures thermiques et chimiques',
    'Ce que la technicienne peut faire et ne peut pas faire',
    'Chablon supérieur express sans liquides de préparation ni base rubber : choix du chablon, application, retrait, finition',
    'Gel sans limage : l\'adhérence expliquée par la chimie des matériaux',
    'Protocoles pour l\'onycholyse, les ongles secs et les ongles après brûlure',
    'Contrôle qualité et analyse de ses propres travaux, erreurs fréquentes et corrections',
    'Pour les formatrices : structurer les techniques pour les transmettre',
];

$documentsDelivres = [
    ['p', 'Certificat de réalisation et attestation de fin de formation précisant les objectifs atteints.'],
    ['p', 'Formation non certifiante : elle ne délivre ni diplôme, ni titre, ni certification enregistrée au RNCP ou au Répertoire spécifique.'],
];

$financements = [
    ['list', [
        ['Financement personnel', ' : règlement par la stagiaire ou son entreprise, à l\'inscription.'],
        ['FAFCEA', ' : pour les artisans, demande de prise en charge à déposer avant le début de la formation, sous réserve d\'acceptation.'],
        ['OPCO EP', ' : pour les salariés des entreprises de proximité, demande déposée par l\'employeur avant le début de la formation, sous réserve d\'acceptation.'],
    ]],
    ['p', 'Formation non éligible au CPF.'],
];

$handicapBase = 'Formation accessible aux personnes en situation de handicap. Signalez vos besoins dès l\'inscription, de façon confidentielle : un entretien individuel permet d\'étudier les adaptations possibles (rythme, supports, poste de travail, évaluation).';

$sections = function (array $specific) use ($audience, $prerequis, $objectifs, $documentsDelivres, $financements, $contact, $phone): array {
    return [
        ['n' => '01', 'title' => 'Intitulé et public visé', 'blocks' => [['p', $audience[0]], ['p', $audience[1]]]],
        ['n' => '02', 'title' => 'Prérequis', 'blocks' => [['p', $prerequis[0]]]],
        ['n' => '03', 'title' => 'Objectifs pédagogiques', 'blocks' => $objectifs],
        ['n' => '04', 'title' => 'Format et durée', 'blocks' => $specific['format']],
        ['n' => '05', 'title' => 'Contenu de la formation', 'blocks' => $specific['contenu']],
        ['n' => '06', 'title' => 'Méthodes mobilisées', 'blocks' => $specific['methodes']],
        ['n' => '07', 'title' => 'Suivi et évaluation', 'blocks' => $specific['suivi']],
        ['n' => '08', 'title' => 'Documents délivrés', 'blocks' => $documentsDelivres],
        ['n' => '09', 'title' => 'Modalités et délais d\'accès', 'blocks' => $specific['acces']],
        ['n' => '10', 'title' => 'Tarif', 'blocks' => [['p', $specific['tarif']], ['p', 'Cire BLACK MILK et cutter offerts.']]],
        ['n' => '11', 'title' => 'Financements', 'blocks' => $financements],
        ['n' => '12', 'title' => 'Accessibilité handicap', 'blocks' => $specific['handicap']],
        ['n' => '13', 'title' => 'Contact', 'blocks' => [['p', 'Elena SMIRNOVA'], ['contact']]],
        ['n' => '14', 'title' => 'Indicateurs de résultats', 'blocks' => [['indicators', ['Taux de satisfaction', 'Taux d\'atteinte des objectifs', 'Taux de recommandation']], ['p', 'Résultats communiqués après les premières sessions de 2027.']]],
        ['n' => '15', 'title' => 'Date de mise à jour', 'blocks' => [['p', 'Programme : version 2 du 07/12/2026.'], ['updated']]],
    ];
};

$handicapRef = [['strong', 'Référente handicap', ' : Elena SMIRNOVA – formation.blackmilk@outlook.fr – 07 44 83 81 87'], ['handicap-pdf']];

return [
    'contact' => ['name' => 'Elena SMIRNOVA', 'email' => $contact, 'phone' => $phone],
    'qualiopi' => [
        'logo' => '/storage/KuBlppffVwBhWBvZnLbZuqHoRLEM5bfS57DHPBgl.png',
        'caption' => $qualiopiCaption,
        'certificate' => 'Certificat n° CERT_S1026_1397, délivré par CEVA SOLUTION, valable du 28.10.2026 au 27.10.2029. Déclaration d\'activité n° 11771046777 auprès du préfet de la région Île-de-France.',
    ],
    'elena_photo' => '/storage/682/conversions/Kh3Nxso6ohtLznVNv2m2gbqTUh0Ur8sYQYwyFnfI-editorial.webp',
    'documents' => $documents,
    // Catalogue: documents shown under "Documents à télécharger" on /formations.
    'catalogue_documents' => ['qualiopi', 'reglement', 'livret', 'handicap', 'programme_live', 'programme_online'],

    // Keyed by course slug.
    'courses' => [
        'wax-manicure-2-live' => [
            'eyebrow' => 'En présentiel',
            'hero_eyebrow' => 'Formation en présentiel · 2 jours · 14 heures',
            'name' => ['Wax Manicure', '2.0'],
            'card_lines' => ['2 jours, soit 14 heures.', 'Manucure Liquide, pose express et ongles à problèmes.'],
            'intro' => 'Manucure Liquide, pose express et ongles à problèmes, avec Elena Smirnova, auteure de la technique de manucure à la cire.',
            'price' => 700,
            'programme_doc' => 'programme_live',
            'documents' => ['qualiopi', 'reglement', 'livret', 'handicap', 'programme_live'],
            'sections' => $sections([
                'format' => [
                    ['p', 'Présentiel, avec pratique sur modèle. Sessions organisées toute l\'année.'],
                    ['p', '2 jours, soit 14 heures (7 heures par jour), de 9 h à 17 h avec 1 h de pause déjeuner.'],
                    ['p', 'De 1 à 10 stagiaires par session. L\'adresse de la salle est indiquée dans la convocation.'],
                ],
                'contenu' => [
                    ['strong', 'Partie I – Manucure Liquide', ' (jour 1, 7 h)'],
                    ['list', $partie1],
                    ['strong', 'Partie II – Pose express et ongles à problèmes', ' (jour 2, 7 h)'],
                    ['list', $partie2],
                ],
                'methodes' => [
                    ['list', [
                        'Apports théoriques : physiologie de l\'ongle et chimie des matériaux.',
                        'Démonstration en macro sur modèle.',
                        'Pratique sur modèle encadrée par la formatrice, avec corrections individuelles.',
                        'Protocoles écrits de chaque technique remis en PDF.',
                        'Analyse de ses propres travaux et chronométrage.',
                    ]],
                    ['p', 'BLACK MILK fournit les gels, bases, tops, ciseaux et embouts de ponceuse. Chaque stagiaire apporte sa ponceuse électrique et sa lampe UV/LED.'],
                ],
                'suivi' => [['list', [
                    'Positionnement : questionnaire avant l\'entrée en formation.',
                    'Évaluation formative : observation de la pratique sur modèle et corrections individuelles.',
                    'Évaluation finale : réalisation sur modèle évaluée par la formatrice à l\'aide d\'une grille.',
                    'Assiduité : feuille d\'émargement signée par demi-journée.',
                    'Satisfaction : questionnaire rempli le dernier jour.',
                ]]],
                'acces' => [
                    ['ol', [
                        'Demande via le formulaire d\'inscription du site ou auprès d\'Elena SMIRNOVA.',
                        'Envoi du questionnaire de positionnement et recueil d\'éventuels besoins d\'adaptation.',
                        'Confirmation de l\'inscription, signature du contrat ou de la convention, puis envoi de la convocation.',
                    ]],
                    ['p', 'Délai d\'accès : 14 jours maximum entre la demande et l\'entrée en formation, selon le mode de financement et les places disponibles.'],
                ],
                'tarif' => '700 € HT par stagiaire, exonéré de TVA (article 261-4-4° a du CGI).',
                'handicap' => array_merge(
                    [['p', $handicapBase.' L\'accessibilité de la salle est vérifiée avant chaque session.']],
                    $handicapRef
                ),
            ]),
        ],
        'wax-manicure-2' => [
            'eyebrow' => 'En ligne · À votre rythme',
            'hero_eyebrow' => 'Formation en ligne · 4 heures estimées · Accès illimité',
            'name' => ['Wax Manicure', '2.0'],
            'card_lines' => ['4 heures estimées, accès illimité à vie.', 'Manucure Liquide, pose express et ongles à problèmes.'],
            'intro' => 'Manucure Liquide, pose express et ongles à problèmes, avec Elena Smirnova, auteure de la technique de manucure à la cire.',
            'price' => 250,
            'programme_doc' => 'programme_online',
            'documents' => ['qualiopi', 'reglement', 'livret', 'handicap', 'programme_online'],
            'sections' => $sections([
                'format' => [
                    ['p', '100 % en ligne, en autonomie (formation à distance asynchrone). Inscription toute l\'année.'],
                    ['p', '4 heures estimées (2 h de théorie et 2 h de pratique), accès illimité à vie.'],
                    ['p', 'Plateforme : canal Telegram privé, accessible 24 h/24 sur ordinateur, tablette ou téléphone.'],
                    ['p', 'Assistance technique et pédagogique du lundi au vendredi, de 10 h à 17 h, réponse sous 48 heures ouvrées.'],
                ],
                'contenu' => [
                    ['strong', 'Partie I – Manucure Liquide', ' (2 h, e-learning)'],
                    ['list', $partie1],
                    ['strong', 'Partie II – Pose express et ongles à problèmes', ' (2 h, e-learning)'],
                    ['list', $partie2],
                ],
                'methodes' => [
                    ['list', [
                        'Vidéos de théorie : physiologie de l\'ongle et chimie des matériaux.',
                        'Démonstrations en macro sur modèle.',
                        'Protocoles écrits de chaque technique en PDF.',
                        'Quiz de fin de partie.',
                        'Retour personnalisé de la formatrice sur une vidéo de pratique de 2 minutes.',
                    ]],
                    ['p', 'Matériel nécessaire : une connexion internet, votre équipement, vos instruments et vos produits de manucure. Cire BLACK MILK et cutter expédiés par La Poste dans les 7 jours suivant l\'inscription.'],
                ],
                'suivi' => [['list', [
                    'Positionnement : questionnaire avant l\'accès à la formation.',
                    'Évaluation formative : quiz à la fin de chaque partie.',
                    'Évaluation finale : vidéo de pratique sur modèle de 2 minutes, évaluée par la formatrice.',
                    'Assiduité : suivi des échanges pédagogiques et de la remise de la vidéo de pratique.',
                    'Satisfaction : questionnaire de fin de formation.',
                ]]],
                'acces' => [
                    ['ol', [
                        'Inscription via le formulaire du site ou auprès d\'Elena SMIRNOVA.',
                        'Envoi du questionnaire de positionnement et recueil d\'éventuels besoins d\'adaptation.',
                        'Paiement ou accord de financement, puis transmission du lien d\'accès au canal Telegram.',
                    ]],
                    ['p', 'Délai d\'accès : 14 jours maximum entre la demande et l\'accès à la plateforme, selon le mode de financement.'],
                ],
                'tarif' => '250 € HT par stagiaire, exonéré de TVA (article 261-4-4° a du CGI).',
                'handicap' => array_merge(
                    [['p', $handicapBase.' À distance, les adaptations portent aussi sur les outils numériques (sous-titres, supports accessibles, lecteur d\'écran).']],
                    $handicapRef
                ),
            ]),
        ],
    ],
];
