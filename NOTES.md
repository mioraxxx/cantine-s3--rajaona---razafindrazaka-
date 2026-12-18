# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | Rajaona Miorasoa Malala | ETU4771 | mioraxxx |
| Étudiant B | Razafindrazaka Ramasitera Sitraka | ETU4908 | Sitraka1326 |

Adresse du dépôt public : https://github.com/mioraxxx/cantine-s3--rajaona---razafindrazaka-.git

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur ne suffisent pas, parce qu'ils se trouvent chez l'utilisateur et qu'on ne maîtrise pas ce qu'il envoie. Quelqu'un peut les contourner en modifiant la page avec l'outil développeur, en envoyant sa demande avec `curl`, ou en utilisant un vieux navigateur qui ne les gère pas. Le serveur reçoit alors n'importe quoi, comme « abc » ou « 2026-02-30 ». Et ici, les champs sont en texte libre justement pour qu'on puisse tester ces valeurs. Le seul endroit où on peut être sûr que la règle s'applique, c'est le code PHP, côté serveur. Les contrôles du navigateur servent au confort de l'utilisateur, pas à la sécurité.

2. Dans notre code, la règle est appliquée dans la requête SQL de R4 (écrite par Sitraka dans T3) : on ne additionne que les réservations avec `statut = 'confirmee'`. Les annulées sont donc exclues dès le départ, sans traitement à part.Si on l'oubliait, Mme Hanta verrait des jours « complets » alors que des clients ont annulé : elle refuserait des réservations à tort, alors que la cuisine a de la place. Par exemple, le 2026-03-10, la réservation annulée de 40 couverts continuerait de bloquer des places.

3. Un ordre fixe garantit que, pour une même saisie, on obtient toujours le même message, et qu'on ne contrôle pas des données déjà fausses. Par exemple, R3 et R4 calculent avec les dates : si on les testait avant que R2 ait vérifié que ces dates existent, le code pourrait planter ou donner un résultat absurde. Donc on valide d'abord le format des données (R1, R2), puis les règles qui s'appuient dessus (R3, R4). Exemple de saisie qui viole deux règles : un client avec le nom vide, et une date de fin avant la date de début. Le nom vide viole R1, les dates violent R2. C'est R1 qui s'affiche, parce qu'on s'arrête au premier refus. L'utilisateur corrige son nom, puis découvre le problème de dates à l'envoi suivant.

### Niveau 2

1. Les nombres à virgule sont stockés en binaire et la plupart ne tombent pas juste : 0,1 ou 0,2 sont des valeurs approchées. En PHP, `0.1 + 0.2 == 0.3` donne `false`, parce que la somme vaut en réalité 0,30000000000000004. Sur de l'argent, ces petits écarts feraient des montants faux ou des comparaisons ratées. Avec des entiers en Ariary, les calculs sont exacts, et `intdiv` donne une division entière sans virgule.

2. Si on supprimait la ligne, on perdrait l'historique : on ne saurait plus qu'une réservation a existé ni à quel client elle était. On perdrait aussi les informations de l'annulation, comme la date d'annulation et le montant remboursé, et le montant d'origine. Avec le statut « annulée », la ligne reste, Mme Hanta peut vérifier un remboursement, et les places sont libérées pour R4.

3. Avec l'horloge du serveur, le résultat changerait chaque jour : un cas qui passe aujourd'hui échouerait demain, car les écarts de R3, R5 et R8 dépendraient de la date réelle. Avec la date en paramètre, les tests sont d'abord reproductibles : tous les jeux d'essai utilisent le 2026-03-02 et donnent toujours le même résultat. Ensuite, on peut tester n'importe quelle situation (une annulation à 5 jours, ou une réservation déjà commencée) en changeant simplement la date du formulaire, sans attendre ni modifier l'ordinateur.
