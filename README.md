# Pourboire

Application web de pourboires par QR code pour un établissement (café, restaurant, salon, hôtel). Le client scanne le QR code posé sur sa table, choisit un montant et, s'il le souhaite, l'employé à remercier, puis paie par carte via Stripe Checkout. Le gérant suit les pourboires depuis un tableau de bord.

> Projet de portfolio. Stripe fonctionne **uniquement en mode test** : aucun paiement réel.

| Page client (mobile) | Remerciement animé | Tableau de bord |
| --- | --- | --- |
| ![Page de pourboire](docs/screenshots/tip-page.png) | ![Page de remerciement](docs/screenshots/thank-you.png) | ![Tableau de bord](docs/screenshots/dashboard.png) |

## Fonctionnalités

**Côté client** (page publique `/t/{token}`, pensée pour mobile, sans compte)

- Montants proposés (2 €, 5 €, 10 €) ou montant libre de 1 € à 200 €.
- Choix facultatif d'un employé, sinon le pourboire va à la cagnotte commune.
- Note de 1 à 5 et petit message facultatifs.
- Paiement par Stripe Checkout, puis page de remerciement animée affichant le statut réel du paiement.

**Côté gérant** (connexion requise)

- Tableau de bord : totaux du jour, de la semaine et du mois, répartition par employé, derniers messages.
- Liste des pourboires filtrable par période, destinataire et statut.
- Remboursement complet d'un pourboire en un clic.
- Gestion des employés et des QR codes (création, activation, téléchargement du QR code en PNG).
- Profil de l'établissement avec aperçu en direct du message de remerciement.

## Stack

- Laravel 13, PHP 8.3, MySQL
- Inertia.js 3, Vue 3 (Composition API), TypeScript, Tailwind CSS 4
- Stripe PHP SDK 23 (Checkout Sessions et webhooks, sans Laravel Cashier)
- `chillerlan/php-qrcode` pour les QR codes (aucune dépendance externe, sortie SVG et PNG)
- Pest 4 pour les tests

## Comment le paiement fonctionne

```
Client ── formulaire ──> Laravel : crée le Tip (pending) + la Checkout Session
                         │
                         └──> redirection vers Stripe Checkout ──> paiement
                                                                      │
Stripe ── webhook signé ──> /stripe/webhook : Tip → paid / expired / failed / refunded
```

- **Le webhook fait foi**, pas la redirection : la page de remerciement se contente d'afficher le statut et se rafraîchit brièvement tant qu'il est « en attente ».
- Chaque webhook est **vérifié par signature** et **traité une seule fois** : l'identifiant de l'événement est enregistré dans `stripe_events` (contrainte unique), dans la même transaction que la mise à jour du pourboire.
- Un pourboire **ne revient jamais en arrière** : `pending → paid → refunded`, ou `pending → expired / failed`.
- Le montant est toujours **relu côté serveur** et stocké en centimes (entiers).
- Les paiements différés (prélèvement bancaire, etc.) sont gérés : un pourboire n'est payé que lorsque Stripe confirme `payment_status = paid`.

Les choix techniques détaillés sont consignés dans [docs/BRIEF.md](docs/BRIEF.md), section « Décisions ».

## Installation

Prérequis : PHP 8.3 (extensions `gd`, `intl`, `pdo_mysql`), Composer, Node.js 22, MySQL 8.

```bash
git clone <url-du-dépôt> pourboire && cd pourboire
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Créez une base MySQL `bmc` (ou adaptez `DB_DATABASE` dans `.env`), puis :

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

L'application est disponible sur http://localhost:8000.

Le seeder crée un établissement de démonstration, deux employés, deux QR codes et le compte du gérant défini dans `.env` :

```dotenv
MANAGER_EMAIL=gerant@example.com
MANAGER_PASSWORD=password
```

## Configuration de Stripe (mode test)

1. Dans le [dashboard Stripe](https://dashboard.stripe.com/test/apikeys), en **mode test**, copiez vos clés dans `.env`. Stripe recommande une clé restreinte (`rk_test_…`) plutôt que la clé secrète :

   ```dotenv
   STRIPE_KEY=pk_test_...
   STRIPE_SECRET=sk_test_...
   ```

2. Installez [Stripe CLI](https://docs.stripe.com/stripe-cli) et relayez les webhooks vers l'application locale :

   ```bash
   stripe listen --forward-to localhost:8000/stripe/webhook
   ```

   La commande affiche un secret `whsec_…` : copiez-le dans `STRIPE_WEBHOOK_SECRET`. Laissez-la tourner pendant vos tests, sinon les pourboires resteront « en attente ».

   Ce secret peut changer d'une session à l'autre. Si un paiement réussi reste « en attente », `stripe listen` affiche `[400]` en face de l'événement et `storage/logs/laravel.log` contient « Stripe webhook rejected » : recopiez le nouveau secret (`stripe listen --print-secret`).

3. Ouvrez la page d'un QR code depuis le menu « QR codes » et payez avec une carte de test :

   | Carte | Résultat |
   | --- | --- |
   | `4242 4242 4242 4242` | Paiement réussi |
   | `4000 0025 0000 3155` | Authentification 3D Secure demandée |
   | `4000 0000 0000 0002` | Carte refusée |

   N'importe quelle date d'expiration future et n'importe quel CVC conviennent.

> Les QR codes encodent l'adresse avec laquelle vous ouvrez le tableau de bord. Pour les scanner avec un vrai téléphone connecté au même Wi-Fi, lancez `php artisan serve --host=0.0.0.0`, ouvrez le tableau de bord via l'adresse IP locale de votre ordinateur (par exemple `http://192.168.1.20:8000`), puis téléchargez ou affichez les QR codes depuis cette adresse.

## Tests

```bash
php artisan test
```

La suite couvre notamment le webhook Stripe : événement valide, signature invalide, événement en double, événement inconnu, paiements différés, remboursements, transitions interdites. Les appels à l'API Stripe passent par un faux client HTTP branché sur le SDK ([tests/Support/FakeStripeHttpClient.php](tests/Support/FakeStripeHttpClient.php)) : aucune requête ne part sur le réseau.

## Captures d'écran

| Liste des pourboires | QR codes |
| --- | --- |
| ![Liste des pourboires](docs/screenshots/tips.png) | ![QR codes](docs/screenshots/qr-codes.png) |

| Établissement | Mode sombre |
| --- | --- |
| ![Établissement](docs/screenshots/establishment.png) | ![Tableau de bord en mode sombre](docs/screenshots/dashboard-dark.png) |

| Connexion |
| --- |
| ![Connexion](docs/screenshots/login.png) |
