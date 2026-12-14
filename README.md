# CampusLink

Site simple pour partager des compétences et demander de l’aide à d’autres étudiants.

## Démarrer avec XAMPP

1. Démarrer Apache et MySQL.
2. Ouvrir phpMyAdmin : `http://localhost/phpmyadmin/`.
3. Importer `database/campuslink.sql`.
4. Ouvrir `http://localhost/CampusLink/`.
5. Créer un compte pour publier une annonce.

La connexion à MySQL se règle dans `config/database.php`.

## Fichiers principaux

- `index.php` : page d’accueil.
- `register.php` et `login.php` : comptes étudiants.
- `posts/` : liste et détails des annonces.
- `student/` : espace personnel et demandes de contact.
- `database/campuslink.sql` : tables de la base de données.
