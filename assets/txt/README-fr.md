# Biljartteams

- Contributors:      F.W. Dillema (info@biljartteller.nl)
- License:           GPLv3 or later
- License URI:       https://www.gnu.org/licenses/old-licenses/gpl-3.0.html

## Ce Que Fait Ce Plugin

Le plugin Biljartteams affiche les tableaux de Biljartteams sur les pages WordPress. Biljartteams est un système de gestion permettant d'organiser des compétitions et des tournois de billard ; il prend en charge aussi bien les compétitions individuelles que par équipes. Pour plus d'informations, rendez-vous sur: https://app.biljartmanager.nl et https://biljartteams.nl.

Biljartteams est un produit de Biljartteller (https://www.biljartteller.nl).

Il peut afficher :

- les informations de compétition
- les classements
- les classements des joueurs
- les résultats
- les calendriers
- les dispositions des tables pour les tournois
- les équipes et les joueurs
- les lieux de jeu
- les classements par période
- les changements
- les pages détaillées des équipes, des joueurs et des matchs

## Prérequis

Votre serveur WordPress doit disposer de :

- WordPress 6.0 ou plus récent
- PHP 8.1 ou plus récent
- un accès internet depuis le serveur vers :

```text
https://leagues.biljartmanager.nl/
```

## Services externes

L’extension récupère les données publiées des compétitions et tournois via l’API publique BiljartManager, exploitée par Biljartteller. Le serveur WordPress utilise par défaut https://leagues.biljartmanager.nl/ ou l’adresse d’API configurée par l’administrateur.

Lorsqu’un shortcode a besoin de données ou de paramètres et qu’aucune réponse n’est disponible dans le cache, le serveur interroge le point d’accès de l’API avec l’identifiant de l’activité. Selon le tableau et les filtres, il peut aussi transmettre un identifiant ou un nom d’équipe, un identifiant de joueur BiljartManager, un identifiant de match, un tour ou un segment. Ces paramètres servent à sélectionner des données existantes. L’extension ne transmet ni le nom, ni l’adresse e-mail, ni les informations du compte WordPress, ni l’adresse IP du navigateur du visiteur. L’API voit l’adresse IP du serveur WordPress.

L’ouverture d’un lien facultatif vers une liste de joueurs, y compris depuis son code QR, transmet l’identifiant de l’activité au même service. Pour la liste Biljartteller, le nom de l’activité est également transmis. Le simple affichage du lien ou du code QR ne déclenche aucun téléchargement.

Biljartteller publie ses [conditions générales](https://www.biljartteller.nl/algemene-voorwaarden/) et sa [politique de confidentialité](https://www.biljartteller.nl/privacy/).

## Installer Dans WordPress

1. Connectez-vous à WordPress en tant qu'administrateur.
2. Allez dans **Extensions > Ajouter une extension**.
3. Cliquez sur **Téléverser une extension**.
4. Choisissez `biljartteams.zip`.
5. Cliquez sur **Installer maintenant**.
6. Cliquez sur **Activer l'extension**.

Après l'activation, une page de réglages est disponible ici :

```text
Réglages > Biljartteams
```

## Configurer Les Activités

1. Allez dans **Réglages > Biljartteams**.
2. Cliquez sur **Ajouter une activité**.
3. Saisissez un **Nom** facile à reconnaître. Vous utiliserez ce nom dans les shortcodes WordPress.
4. Saisissez l'ID BiljartManager de la compétition ou du tournoi dans **Code BT**.
5. Laissez **Nom de l'équipe (facultatif)** vide, sauf si la page ne doit afficher qu'une seule équipe.
6. Cliquez sur **Enregistrer les modifications**.

Utilisez de nouveau **Ajouter une activité** pour configurer une autre compétition ou un autre tournoi. Vous pouvez modifier directement les activités existantes. Pour en supprimer une, cliquez sur **Supprimer** dans sa ligne, puis sur **Enregistrer les modifications**.

Cliquez sur **Archiver** à côté d'une activité actuelle pour copier son code BT dans **Activités archivées**. Cela ne modifie ni ne supprime l'activité actuelle ; mettez-la vous-même à jour au début d'une nouvelle saison. Une activité archivée n'a pas de nom saisi manuellement. Le plugin récupère sa configuration et utilise les valeurs `league` et `season` comme nom dans l'archive.

## Réglage Debug

Laissez **Debug** désactivé pour les visiteurs normaux.

Activez **Debug** uniquement pendant les tests si une page n'affiche rien. Des erreurs techniques de l'API peuvent être affichées sur le site public.

Désactivez de nouveau **Debug** après le dépannage.

## Ajouter Une Page De Compétition

Créez ou modifiez une page WordPress.

Ajoutez ce shortcode :

```text
[biljartteams nom="Main Competition"]
```

Cela affiche le tableau des résultats.

Pour ajouter des liens de navigation au-dessus du tableau, utilisez :

```text
[biljartteams_nav]

[biljartteams nom="Main Competition"]
```

Les visiteurs peuvent ensuite cliquer entre les tableaux disponibles.

## Ajouter Une Page D'Archive

Créez une page WordPress pour l'archive et ajoutez :

```text
[biljartteams_archive]
```

La page répertorie toutes les activités archivées configurées. Un clic ouvre les résultats et la navigation de l'activité sur la même page. Ajoutez ou supprimez les codes BT sous **Réglages > Biljartteams > Activités archivées**.

## Afficher Un Tableau Précis

Vous pouvez afficher un tableau précis en ajoutant l'option `tableau` :

```text
[biljartteams nom="Main Competition" tableau="teamranking"]
```

Les valeurs de tableau prises en charge sont :

```text
stats
results
schedule
teamranking
playerranking
periods
teams
locations
changes
team
player
result
```

En général, vous devriez placer directement sur les pages seulement ces valeurs :

```text
stats
results
schedule
teamranking
playerranking
periods
teams
locations
changes
```

Les vues `team`, `player` et `result` sont normalement ouvertes en cliquant sur des liens dans d'autres tableaux.

## Utiliser Directement Un BT-Code

Si vous ne voulez pas configurer une compétition d'abord, vous pouvez utiliser directement un BT-code :

```text
[biljartteams bt-code="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"]
```

Pour les rédacteurs habituels, les noms de compétition configurés sont plus faciles à gérer.

## Mise En Page Recommandée

Pour une page de compétition normale :

```text
[biljartteams_nav]

[biljartteams nom="Main Competition"]
```

Pour une page filtrée par club :

```text
[biljartteams_nav]

[biljartteams nom="BC Delft"]
```

Pour deux compétitions sur une même page, utilisez le même nom de compétition pour `pour` et `nom` :

```text
[biljartteams_nav pour="Main Competition"]

[biljartteams nom="Main Competition"]

[biljartteams_nav pour="BC Delft"]

[biljartteams nom="BC Delft"]
```

## Graphiques

Le plugin affiche des graphiques pour les vues d'équipe, de joueur et de résultat de match.

Biljartteams charge Chart.js automatiquement sur les pages où le shortcode de tableau `[biljartteams]` est utilisé. Vous n'avez pas besoin d'installer une autre extension ni de coller des balises script dans WordPress.

Les tableaux s'affichent toujours normalement si Chart.js ne peut pas être chargé. Dans ce cas, seuls les graphiques manquent.

## Mettre À Jour Le Plugin

Pour installer une version plus récente :

1. Faites une sauvegarde du site WordPress.
2. Notez les activités actuellement affichées sous **Réglages > Biljartteams**.
3. Allez dans **Extensions**.
4. Désactivez l'ancien plugin Biljartteams.
5. Supprimez l'ancien plugin Biljartteams.
6. Téléversez le nouveau `biljartteams.zip`.
7. Activez le plugin.
8. Vérifiez **Réglages > Biljartteams** et confirmez que les réglages sont toujours présents.

WordPress conserve normalement les options d'un plugin après sa suppression, mais effectuer d'abord une sauvegarde est plus sûr.

## Dépannage

Si rien n'apparaît sur la page :

1. Vérifiez que le shortcode utilise exactement le nom de compétition configuré.
2. Vérifiez que le BT-code est correct.
3. Allez dans **Réglages > Biljartteams**.
4. Activez **Debug**.
5. Rechargez la page.
6. Copiez tout message d'erreur visible pour le développeur.
7. Désactivez de nouveau **Debug**.

Si les tableaux apparaissent mais pas les graphiques :

- Vérifiez si le site bloque les fichiers JavaScript externes ou les fichiers CDN.
- Videz le cache d'une éventuelle extension de cache et rechargez la page.
- Les tableaux continuent de fonctionner même si les graphiques ne peuvent pas être chargés.

Si des libellés apparaissent comme ceci :

```text
[missing: key]
```

Cela signifie qu'une clé de traduction manque dans la réponse de l'API. C'est volontaire et cela aide à détecter des données API incomplètes.

## Segments (Avancé)

Les activités avec poules, tours préliminaires ou play-offs peuvent publier plusieurs segments de rencontres. Les tableaux `results`, `schedule` et `teamranking` affichent par défaut tous les segments dans l'ordre approprié et ajoutent des liens permettant au visiteur de sélectionner un segment. La présentation des activités existantes sans segments ne change pas.

Les clés de segment prises en charge sont `main`, `poule_1` à `poule_8`, `preround_1` à `preround_8` et `playoffs`. Utilisez `all` pour afficher tous les segments.

Vous pouvez limiter initialement un shortcode à un segment :

```text
[biljartteams nom="Main Competition" tableau="results" segment="poule_1"]
```

Les visiteurs peuvent effectuer la même sélection dans l'URL, par exemple `?segment=playoffs`. Lorsqu'une page contient plusieurs shortcodes Biljartteams, le plugin utilise automatiquement le nom de chaque compétition pour séparer les blocs. Pour `nom="Main Competition"`, le paramètre d'URL correspondant est par exemple `bt_maincompetition_segment=poule_2` ; ainsi la sélection d'un segment n'affecte pas les autres blocs.

## Clés Personnalisées (Avancé)

Normalement, vous n'avez pas besoin de `cle`. Une clé personnalisée est utile lorsque la même compétition apparaît plusieurs fois sur une page, lorsque deux noms de compétition sont simplifiés en une même valeur, ou pour les pages existantes qui utilisent déjà des clés.

Dans ce cas, reliez `pour` à la même valeur que `cle` :

```text
[biljartteams_nav pour="principal"]

[biljartteams nom="Main Competition" cle="principal"]

[biljartteams_nav pour="club"]

[biljartteams nom="BC Delft" cle="club"]
```

Pour `cle="principal"`, le plugin utilise des paramètres d'URL tels que `principal_tableau` et `bt_principal_segment`.

## Vérifier Le Plugin Dans Ce Dépôt

Depuis la racine du dépôt, un développeur peut exécuter :

```sh
php tests/smoke-render.php
```

Cela vérifie que tous les moteurs de rendu basés sur les fixtures produisent une sortie.
