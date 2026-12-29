# TradingPlatform - Installation (XAMPP / MySQL)

1. Démarrer Apache et MySQL, puis créer la base `trading_platform` dans phpMyAdmin.
2. `composer install`
3. `copy .env.example .env` (Linux/macOS : `cp`)
4. `php artisan key:generate`
5. `php artisan migrate --seed`
6. `php artisan serve` puis ouvrir http://127.0.0.1:8000
7. Facultatif, synchroniser Binance : `php artisan schedule:work`

Erreur SSL sous Windows : télécharger cacert.pem (curl.se) et le déclarer dans `php.ini`
(`curl.cainfo`, `openssl.cafile`) ou dans `.env` (`SCRAPER_CA_FILE`, scraping seulement).

## Cours réels de Casablanca
Saisir les cours dans un fichier CSV (voir `database/casablanca_exemple.csv`, valeurs fictives), puis :
`php artisan market:import-casablanca database/casablanca_exemple.csv`

## Limites
- Trading et dépôts simulés ; les ordres en attente ne sont pas réexécutés automatiquement.
- Les prix de Casablanca (et les prix initiaux crypto) sont des valeurs de démonstration.
- Le scraping récupère la page de la Bourse mais n'extrait pas encore les cours.
- Temps réel : WebSocket Binance dans le navigateur pour la liste des cryptos.

Base de données : `database/trading_platform.sql` (tables et requêtes demandées).
