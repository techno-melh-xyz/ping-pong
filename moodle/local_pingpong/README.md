# Plugin Moodle local_pingpong 0.2.0-alpha

Installer le dossier `local_pingpong` sous le nom `pingpong` dans le dossier `local/` de Moodle (Moodle 5.3 : sous `public/local/` si le site utilise le nouveau document root), puis ouvrir Administration du site > Notifications. Pour un ZIP Moodle, le dossier racine doit être `pingpong/`.

Le bouton Ping-Pong ouvre https://enseignement.techno-melh.xyz/local/pingpong/index.php. Moodle gère la connexion et les inscriptions, puis propose les cours. Dans un cours, la navigation contient **Leçons réseau Ping-Pong**. Les enseignants éditeurs et gestionnaires disposent de `local/pingpong:manage` au contexte du cours ; les administrateurs Moodle ont également accès. Les étudiants ne reçoivent que les leçons publiées. Les leçons et leur ordre sont stockés dans la base Moodle ; aucun rebuild Github n'est nécessaire. Les positions déterminent l'ordre (égalité : ID).

Le formulaire Moodle conserve le Markdown brut (pas de conversion TinyMCE). Les blocs sim, goal, tip, quiz mc et evaluate sont interprétés dans Ping-Pong. Pour les simulations, choisir `url=/sims/lesson-1.2.3.btsim` ou `empty` (fichiers prédéfinis du site). HTML brut et images désactivés pour les contenus Moodle ; les QCM sont formatifs, leurs réponses ne constituent pas une note sécurisée. Pas de transmission de notes : les travaux enregistrés sur le serveur sont conservés dans Moodle.

L'API des leçons en lecture seule autorise exclusivement l'origine HTTPS https://ping-pong.techno-melh.xyz avec le cookie de session de Moodle. Les deux sous-domaines doivent rester sur le même site HTTPS (`techno-melh.xyz`), et le navigateur doit autoriser les cookies nécessaires. Ne pas configurer un CORS générique dans Apache. Vérifier la connexion, la réponse 401/403 sans droits, l'accès étudiant, la modification enseignante, la suppression et les QCM avant usage en classe. Ce plugin est indépendant de local_appaccess : aucune nouvelle configuration OAuth ou clé GitHub requise. Sauvegarde/restauration Moodle des leçons non implémentée à ce stade ; inclure la base du site dans les sauvegardes.

## Enregistrements des élèves (0.2.0-alpha)

Après mise à jour, les tables existantes de leçons sont conservées et une table de sauvegardes est créée.
Dans Ping-Pong, Enregistrer propose un fichier local (.btsim) ou le serveur de technologie.
Le serveur exige une session Moodle et une inscription active au cours (ou des droits d'administration appropriés).
Le choix du cours rattache le projet à la classe et au compte connecté, jamais à un nom envoyé par le navigateur.
Le bouton Ouvrir permet de retrouver ses travaux personnels. Limites initiales : 30 travaux par compte et cours,
2 Mio par travail, 2 000 objets maximum, nom de 120 caractères. Le remplacement d'un nom existant exige confirmation.

Dans Moodle, ouvrir le cours de la classe, puis Leçons réseau Ping-Pong > Travaux Ping-Pong des élèves.
Les enseignants autorisés consultent les travaux et les téléchargent au format .btsim, avec filtre par groupe.
Les groupes séparés sont respectés sauf droit Moodle de consulter tous les groupes.
Les élèves n'accèdent qu'à leurs propres travaux, et peuvent en supprimer depuis Mes enregistrements.
Les enregistrements ne sont pas publiés sur GitHub : ils restent dans la base Moodle.
L'API d'écriture impose l'origine exacte, le cookie Moodle, les droits du cours et le sesskey Moodle.
Les demandes de confidentialité Moodle peuvent exporter et supprimer les travaux; la suppression d'un cours les efface.
Les sauvegardes de cours Moodle individuelles ne restaurent pas encore ces travaux : prévoir la sauvegarde de la base du site.
Avant une utilisation avec de vrais élèves, tester sur un cours de démonstration deux élèves, deux classes et
des groupes séparés : sauvegarde, remplacement, réouverture, suppression, téléchargement, refus d'accès croisé,
expiration de session et accès sans authentification. Vérifier également la politique de conservation et de sauvegarde
de l'établissement. Les limites PHP post_max_size doivent accepter les requêtes encodées (au moins 8 Mio).
