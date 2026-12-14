# CampusLink

CampusLink aide les étudiants à proposer leur aide ou à en demander à d'autres étudiants.

## Démarrer avec XAMPP

1. Démarrer Apache et MySQL.
2. Importer `database/campuslink.sql` dans phpMyAdmin.
3. Vérifier les identifiants dans `database.php`.
4. Ouvrir `http://localhost/CampusLink/`.

## Organisation des fichiers

```text
CampusLink/
├── index.php       Accueil, recherche et liste des annonces
├── auth.php        Inscription, connexion et déconnexion
├── dashboard.php   Espace étudiant et annonces personnelles
├── post.php        Ajout, modification et suppression d'une annonce
├── requests.php    Détail d'une annonce et demandes d'entraide
├── database.php    Connexion PDO à MySQL
├── assets/
│   └── style.css   Mise en forme du site
└── database/
    └── campuslink.sql  Création des tables et catégories
```

## Comment fonctionne le site ?

### Connexion à MySQL

`database.php` contient la fonction `db()`. Elle crée une connexion PDO et la garde en mémoire. Exemple :

```php
$pdo = db();
$posts = $pdo->query('SELECT * FROM posts')->fetchAll();
```

### Comptes étudiants

`auth.php` affiche le formulaire d'inscription ou de connexion. Lors d'une inscription, `password_hash()` transforme le mot de passe avant de l'enregistrer dans `users`. Lors d'une connexion, `password_verify()` compare le mot de passe saisi avec celui enregistré. La session mémorise ensuite l'identifiant de l'étudiant.

### Annonces

`index.php` lit les annonces actives avec une requête `SELECT`. Elle relie `posts` à `users` et `categories` pour afficher le titre, l'auteur et la catégorie. La recherche et les filtres ajoutent des paramètres à une requête préparée. `index.php?id=1` affiche le détail d'une annonce et son formulaire de contact.

`post.php?action=create` ajoute une annonce avec `INSERT`. `post.php?action=edit&id=1` utilise `UPDATE`. Les requêtes d'édition et de suppression vérifient l'identifiant de l'annonce et celui du propriétaire. La suppression n'accepte que les formulaires envoyés avec POST.

`dashboard.php` affiche les annonces du compte connecté. `requests.php` affiche les demandes reçues et envoyées.

### Sécurité des formulaires et des pages

Les formulaires qui modifient des données contiennent un jeton CSRF créé avec `random_bytes()`. Le serveur compare le jeton reçu avec `hash_equals()` avant de continuer. Chaque valeur dynamique affichée dans une page HTML passe par `htmlspecialchars()` pour éviter qu'un texte soit interprété comme du code HTML. Les pages personnelles vérifient la session; les annonces modifiables sont recherchées avec l'identifiant du compte connecté.

## Les tables de la base de données

- `users` contient les comptes étudiants.
- `categories` contient les catégories d'annonces.
- `posts` contient les annonces. `user_id` relie chaque annonce à son auteur et `category_id` à sa catégorie.
- `requests` contient les messages. `post_id` indique l'annonce concernée et `requester_id` l'étudiant qui a envoyé le message.
