# Ping-Pong — activité Moodle (mod_pingpong 0.1.0-alpha)

Dépendance : local_pingpong 0.2.0-alpha ou ultérieur. Moodle 4.5+ (incluant le document root public des versions récentes).
Installer le ZIP contenant le dossier racine pingpong/ via Administration du site > Plugins > Installer des plugins, ou placer ce dossier dans mod/pingpong (public/mod/pingpong si le site utilise le nouveau document root).
Ne pas remplacer local/pingpong : ce sont deux composants indépendants. Les enregistrements généraux déjà existants ne sont pas migrés et restent accessibles dans local_pingpong.

## Enseignant

Activer le mode édition du cours > Ajouter une activité ou une ressource > Ping-Pong.
Indiquer le nom, les consignes dans l'éditeur Moodle, puis copier éventuellement une leçon de la bibliothèque de ce cours ou rédiger du Markdown avec les boutons Simulation, Objectif, Conseil, QCM et Vérifier. La copie d'une leçon reste propre à l'activité ; une modification ultérieure de l'original ne modifie pas cette copie. L'éditeur Markdown conserve les directives sans les transformer en HTML.

Une simulation de départ peut être définie par :::sim (empty ou url=/sims/lesson-1.2.3.btsim) ou un fichier exporté par Ping-Pong (.btsim/.json de 2 Mio maximum, 2 000 objets maximum). Le fichier importé prime sur la directive. Pour remplacer un fichier, sélectionner le nouveau ; pour revenir à la directive, cocher Supprimer la simulation de départ personnalisée existante.

Ajouter les conditions de réussite et la note maximale (20 par défaut, 0 sans note, jusqu'à 100). Le QCM est formatif, pas une évaluation sécurisée. Il ne propose pas de note automatique au carnet de notes. Le professeur peut noter et ajouter du feedback pour chaque élève depuis l'activité. Le gradebook Moodle reçoit la note numérique ; les notes verrouillées ou surchargées dans le gradebook ne sont pas modifiées. La note maximale est figée dans l'activité après la première note.

## Élève

Ouvrir l'activité dans Moodle, puis cliquer Ouvrir l'activité dans Ping-Pong. Un nouvel onglet ouvre la leçon et son réseau de départ. Le contexte de l'activité est conservé dans l'URL, et le serveur Moodle vérifie l'identifiant de module, le cours, l'inscription, les restrictions d'accès et les capacités.
Enregistrer > Sur le serveur de technologie : le travail est associé au compte et à cette activité (pas de choix de cours). Le bouton Charger de la leçon permet de retrouver les simulations enregistrées. Les sauvegardes locales restent possibles. Depuis l'activité Moodle, l'élève peut télécharger ou supprimer ses fichiers.
Limites initiales : 30 simulations par élève et par activité ; 2 Mio par simulation. Enregistrer n'est pas une soumission finale verrouillée : l'élève peut modifier son travail après avoir reçu une note.

## Enseignant : suivi

La page de l'activité liste les élèves actifs, même sans travail, sous réserve des capacités et des groupes séparés. Télécharger les fichiers .btsim pour ouvrir et inspecter les réseaux dans Ping-Pong. La note est par élève et activité, pas par fichier. Les notes scolaires et travaux restent dans Moodle ; aucun envoi à GitHub.

## Vérification avant usage réel

Le plugin est en version alpha. Tester sur une copie de Moodle (4.5/5.x) avant les cours : installation, édition, lancement, utilisation des directives, upload du réseau de départ, authentification, quotas, réouverture et suppression, droits de plusieurs élèves dans deux groupes et deux activités, notes et verrouillage du carnet. Les gestionnaires peuvent exporter ou supprimer les données selon l'API de confidentialité. Sauvegarde/restauration Moodle prévue avec les fichiers d'introduction et, si explicitement sélectionné, les travaux et notes élèves ; vérifier aussi la duplication sans données utilisateur. Sauvegarder la base Moodle avant installation. La protection de la session Moodle et les restrictions de groupes sont gérées côté serveur ; conserver uniquement l'origine HTTPS exacte https://ping-pong.techno-melh.xyz, ne pas activer un CORS générique dans Apache.
