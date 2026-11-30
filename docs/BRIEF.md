# Brief — Application de pourboires par QR code

> Emplacement prévu : `docs/BRIEF.md`
> Nom du produit : à définir. Utiliser « l'application » en attendant.

## 1. Le produit

Une application web qui permet aux clients d'un établissement (restaurant, café, salon de coiffure, hôtel) de laisser un pourboire par carte bancaire en scannant un QR code.

Le gérant suit les pourboires reçus depuis un tableau de bord.

Projet destiné à un portfolio personnel. Stripe est utilisé **uniquement en mode test**. Aucun paiement réel.

## 2. Périmètre V1

### Décisions prises

- **Un seul établissement.** Pas de multi-tenant, pas de Stripe Connect en V1.
- Les paiements arrivent sur le compte Stripe (test) de l'établissement.
- **Pas de compte client.** Le client paie sans s'inscrire.
- Le client peut **choisir un employé** (facultatif). Sinon, le pourboire va dans la **cagnotte commune**.
- **Pas de calcul de répartition** entre employés en V1.
- Marché : France. Langue : français. Devise : EUR. Fuseau : Europe/Paris.

### Côté client (page publique, mobile en priorité)

URL : `/t/{token}` (le token vient du QR code scanné).

- Nom de l'établissement et libellé du QR code (ex. « Table 5 »).
- Montants proposés : 2 €, 5 €, 10 €, ou montant libre (minimum 1 €, maximum 200 €).
- Choix facultatif d'un employé actif.
- Message facultatif (280 caractères max).
- Note de satisfaction facultative (1 à 5).
- Bouton de paiement → Stripe Checkout.
- Page de remerciement après paiement.
- Page d'abandon si le client annule.

### Côté gérant (dashboard, connexion requise)

- Connexion / déconnexion.
- Profil de l'établissement : nom, message de remerciement.
- Employés : ajouter, renommer, activer / désactiver (pas de suppression si l'employé a des pourboires).
- QR codes : créer avec un libellé, activer / désactiver, afficher et télécharger le QR code (PNG ou PDF imprimable).
- Pourboires : liste avec filtres (période, employé, statut).
- Totaux : jour, semaine, mois, et total par employé.
- Remboursement d'un pourboire payé (total uniquement en V1).

### Hors périmètre V1

- Plusieurs établissements, Stripe Connect, commission plateforme.
- Répartition automatique des pourboires.
- Versements aux employés.
- Comptes employés.
- Remboursement partiel.
- Notifications par email (facultatif, seulement s'il reste du temps).

## 3. Paiement Stripe

### Flux

1. Le client valide le formulaire.
2. Laravel crée un `Tip` au statut `pending`, puis une **Checkout Session** (mode `payment`, montant en centimes, devise EUR) avec `tip_id` dans les `metadata`. Utiliser une clé d'idempotence.
3. Le client est redirigé vers Stripe Checkout.
4. Stripe redirige vers `success_url` ou `cancel_url`.
5. **Le webhook fait foi**, pas la redirection :
    - `checkout.session.completed` → `Tip` passe à `paid`, enregistrer le `payment_intent`.
    - `checkout.session.expired` → `Tip` passe à `expired`.
    - `charge.refunded` → `Tip` passe à `refunded`.
6. La page de remerciement affiche le statut réel du `Tip`. S'il est encore `pending`, elle l'indique et se rafraîchit brièvement.

### Règles obligatoires

- Vérifier la signature de chaque webhook (`STRIPE_WEBHOOK_SECRET`).
- **Idempotence** : enregistrer l'identifiant de chaque événement Stripe dans `stripe_events` (contrainte unique) et ignorer un événement déjà traité.
- Un `Tip` ne revient jamais en arrière (ex. `refunded` ne redevient pas `paid`).
- Le montant payé est toujours calculé côté serveur, jamais lu depuis le navigateur sans validation.
- Le remboursement passe par l'API Stripe ; le statut local change à réception du webhook.
- Les clés Stripe restent dans `.env`. La clé secrète n'est jamais exposée au frontend.

### Tests Stripe

- Stripe CLI : `stripe listen --forward-to localhost:8000/stripe/webhook`.
- Cartes de test : paiement réussi, 3D Secure requis, carte refusée.
- Tests Pest sur le contrôleur de webhook : événement valide, signature invalide, événement en double, événement inconnu.

## 4. Modèle de données

- `users` : le gérant (authentification Laravel standard).
- `establishments` : nom, message de remerciement. Une seule ligne en V1, mais la table existe pour préparer la V2.
- `employees` : `establishment_id`, nom, `is_active`.
- `qr_codes` : `establishment_id`, libellé, `token` (unique, aléatoire, non devinable), `is_active`.
- `tips` : `establishment_id`, `qr_code_id`, `employee_id` (nullable), `amount` (centimes, entier), `currency`, `message`, `rating`, `status` (`pending`, `paid`, `expired`, `refunded`), `stripe_checkout_session_id` (unique), `stripe_payment_intent_id`, `paid_at`, `refunded_at`.
- `stripe_events` : `stripe_event_id` (unique), `type`, `processed_at`.

Les montants sont stockés en **centimes (entiers)**, jamais en décimales.

## 5. Stack

- Laravel 13, PHP 8.3+.
- Inertia.js, Vue 3 (Composition API), TypeScript.
- Tailwind CSS 4.
- MySQL en local.
- Stripe PHP SDK (`stripe/stripe-php`). Pas de Laravel Cashier.
- Une librairie de génération de QR code (à proposer, en justifiant le choix).
- Pest pour les tests.
- Pas de Redis. Pas de queue obligatoire en V1.

## 6. Design

- Page client : mobile en priorité, très simple, rapide, chaleureuse. Le client doit pouvoir laisser un pourboire en moins de 30 secondes.
- Dashboard : sobre et lisible.
- Éviter le look « template SaaS généré » : pas de dégradés violets, pas de glassmorphism, pas de fausses statistiques.
- Accessibilité de base : contrastes, libellés de formulaire, navigation clavier.

## 7. Étapes de développement

Travailler dans cet ordre. **À la fin de chaque étape, s'arrêter, résumer ce qui a été fait et attendre ma validation.**

1. **Installation** : projet Laravel + Inertia + Vue + TypeScript + Tailwind, authentification du gérant, migrations, seeders (un établissement, deux employés, deux QR codes).
2. **Employés et QR codes** : gestion dans le dashboard, génération et téléchargement des QR codes.
3. **Page publique** : formulaire de pourboire complet, sans paiement (création du `Tip` en `pending`).
4. **Stripe** : Checkout Session, webhooks, idempotence, pages de succès et d'annulation, tests Pest.
5. **Dashboard** : liste, filtres, totaux, remboursement.
6. **Finitions** : états vides, erreurs, responsive, README (installation, configuration Stripe, captures d'écran).

## 8. Méthode

- Avant l'étape 1, présente un plan court et signale tout ce qui te paraît ambigu ou contradictoire dans ce brief. Ne code pas avant ma validation.
- Pour Stripe et Laravel, appuie-toi sur la documentation officielle actuelle. N'invente pas d'API.
- Garde le code simple. Pas d'abstraction ni de dépendance inutile.
- Toute décision importante prise en cours de route est ajoutée en fin de ce fichier, dans une section « Décisions ».
- À la fin de l'étape 1, installer Laravel Boost (laravel/boost, php artisan boost:install) ; utiliser les skills du plugin Stripe officiel pour toute la partie paiement.

## Décisions

- **Starter kit officiel Laravel Vue** (Inertia, Vue 3, TypeScript, Tailwind 4, Fortify). Inscription publique désactivée, fonctionnalités inutiles retirées. Le compte gérant est créé par seeder à partir de variables `.env`.
- **QR codes** : `chillerlan/php-qrcode`. Téléchargement en **PNG** uniquement.
- **Local** : `php artisan serve` sur `localhost:8000`, base MySQL `bmc`.
- **Langue** : code, tables et commentaires en anglais ; interface en français.
- **Stripe Checkout** : carte uniquement ; `payment_status === 'paid'` vérifié avant de passer un `Tip` à `paid` ; `expires_at` à 30 minutes.
- `tip_id` est placé dans les metadata de la Checkout Session **et** dans `payment_intent_data.metadata`, pour retrouver le `Tip` depuis `charge.refunded` quel que soit l'ordre d'arrivée des webhooks.
- `charge.refunded` ne passe le `Tip` à `refunded` que si la charge est remboursée en totalité.
- Transitions autorisées : `pending→paid`, `pending→expired`, `paid→refunded`. Toute autre transition est ignorée.
- Traitement d'un webhook et insertion dans `stripe_events` dans la même transaction (en cas d'échec, Stripe renvoie l'événement).
- La page de remerciement retrouve le `Tip` via `{CHECKOUT_SESSION_ID}` (pas d'identifiant séquentiel dans l'URL).
- Création de pourboire limitée par `throttle` sur la page publique.
- **Totaux** : périodes calendaires en Europe/Paris (semaine du lundi au dimanche), `Tip` `paid` uniquement, indépendants des filtres de la liste.
- Un employé sans pourboire peut être supprimé ; un QR code ne peut être que désactivé.
- Note et message affichés uniquement dans la liste des pourboires (pas de statistiques).
- Mail : driver `log` en local (réinitialisation de mot de passe).
- Starter kit installé depuis la branche `main` (version publiée sur Packagist obsolète : Laravel 12, Tailwind 3). Fonctionnalités d'authentification retirées : inscription, vérification d'email, 2FA, passkeys, confirmation de mot de passe, suppression de compte. Conservées : connexion, mot de passe oublié, profil, changement de mot de passe, apparence.
- `/` redirige vers `/dashboard`.
- Fuseau applicatif `Europe/Paris` (`config/app.php`) : les dates sont stockées et affichées en heure de Paris.
- Pest 4 (Pest 5 exige PHP 8.4). Tests en SQLite en mémoire, base de développement en MySQL.
- Traductions françaises Laravel publiées dans `lang/fr` (via `laravel-lang`, retiré ensuite pour ne pas garder la dépendance).
- `qr_codes.token` : 32 caractères aléatoires générés à la création du modèle.
- Clés étrangères des `tips` vers `employees` et `qr_codes` en `restrictOnDelete`.
- Laravel Boost installé (guidelines et skills pour l’assistant de code) ; ses fichiers restent ignorés par git (choix par défaut du starter kit).
- Étape 2 : la page « Établissement » (nom, message de remerciement) est faite avec les employés et les QR codes, puisque c'est de la gestion depuis le dashboard.
- Le QR code encode `APP_URL/t/{token}`. Avec `APP_URL=http://localhost:8000`, un téléphone ne peut pas l'ouvrir : pour tester avec un vrai téléphone, mettre l'IP locale du PC (ou un tunnel) dans `APP_URL`. Le token ne change jamais, même si on renomme le QR code.
- PNG de 820×820 px, correction d'erreur niveau M. Aperçu en SVG dans le dashboard.
- Pas de suppression de QR code (désactivation seulement) ; un employé n'est supprimable que s'il n'a aucun pourboire (vérifié côté serveur, et clé étrangère `restrict` en filet de sécurité).
- Les tests désactivent Vite (`withoutVite()`) pour ne pas dépendre d'un build front.
- Étape 3 : le navigateur envoie le montant en centimes (entier). Le serveur le valide (entier entre 100 et 20 000) et ignore tout autre champ (statut, établissement…). Le montant libre accepte « 7 », « 7,5 » ou « 7,50 ».
- Montant présélectionné : 5 €. Destinataire par défaut : la cagnotte commune. La section « Pour qui ? » est masquée s'il n'y a aucun employé actif.
- QR code inconnu ou désactivé : même page « QR code non actif », en 404.
- Création de pourboire limitée à 10 requêtes par minute et par IP.
- En attendant Stripe, l'envoi du formulaire crée le `Tip` en `pending` puis revient sur la page avec une confirmation temporaire. L'étape 4 la remplace par la redirection vers Checkout.
- **Étape 4 — révision imposée par les skills Stripe officiels** : la décision « carte uniquement » est abandonnée. `payment_method_types` n'est jamais passé : Stripe affiche les moyens de paiement activés dans le dashboard. Conséquence : les paiements différés sont gérés (`checkout.session.async_payment_succeeded` / `async_payment_failed`) et un `Tip` n'est payé que si `payment_status === 'paid'`.
- Nouveau statut `failed` (paiement différé refusé, ou erreur de l'API Stripe à la création de la session). Transitions : `pending→paid|expired|failed`, `paid→refunded`.
- API Stripe `2026-11-18.endive`, `stripe/stripe-php` 23.x, un `StripeClient` unique dans le conteneur. Sessions taguées avec `integration_identifier`. Clé d'idempotence `tip-{id}-checkout`. Expiration à 31 minutes (minimum Stripe 30, plus une marge pour la latence).
- `charge.refunded` arrivé avant la confirmation du paiement : le webhook répond 500, rien n'est enregistré et Stripe renvoie l'événement plus tard. Si le `payment_intent` n'est pas encore connu, le `Tip` est retrouvé via les metadata du PaymentIntent.
- Webhook refusé (500) si `STRIPE_WEBHOOK_SECRET` est vide, pour qu'un secret vide ne permette pas de signer de faux événements.
- Tests : les appels sortants passent par un faux client HTTP branché sur le SDK (`tests/Support/FakeStripeHttpClient.php`), donc aucune requête réseau. Les webhooks de test sont signés comme le fait Stripe.
- Recommandations Stripe non appliquées en V1 (mode test seulement) : utiliser une clé restreinte `rk_` au lieu de `sk_`, et un sandbox dédié plutôt que le mode test partagé.
- Étape 5 : les **totaux** (aujourd'hui, semaine, mois) portent sur `paid_at` et ne comptent que les `Tip` `paid`. Le « total par employé » est donné pour le mois en cours et depuis le début, cagnotte commune incluse. Chaque total renvoie vers la liste filtrée correspondante.
- **Liste** : filtrée sur la date du pourboire (`created_at`), puisque les pourboires non payés n'ont pas de `paid_at`. Période par défaut : ce mois-ci. Périodes : aujourd'hui, cette semaine, ce mois-ci, tout, ou dates personnalisées (bornes incluses). Filtres destinataire (tous, cagnotte commune, employé) et statut. 20 lignes par page.
- **Remboursement** : bouton visible uniquement sur un `Tip` `paid` ayant un `payment_intent`. Appel `refunds->create` avec la clé d'idempotence `tip-{id}-refund`. Le statut ne change qu'à la réception de `charge.refunded`. En cas de refus de Stripe, un message d'erreur s'affiche et l'exception est signalée.
- **Étape 6 — identité visuelle** « café chaleureux » : fond crème, barre latérale expresso, accent terracotta, couleurs vives (ambre, menthe, ciel, rose) pour les totaux et les avatars. Pas de dégradé violet ni de glassmorphism. Titres en Bricolage Grotesque, texte en Instrument Sans (Bunny Fonts). Mode sombre décliné en tons expresso. Nouveau logo (une pièce et un cœur) et favicon.
- Avatar coloré par personne : la couleur est dérivée du nom, donc stable d'une page à l'autre. La cagnotte commune a son propre avatar orange.
- Page de remerciement animée en CSS pur, sans dépendance : confettis, cercle qui apparaît en rebondissant, coche dessinée, textes en fondu. Tout est désactivé si le visiteur a choisi de réduire les animations.
- Liste des pourboires en cartes centrées (largeur max. 4xl) au lieu d'un tableau pleine largeur. Périodes sous forme de pastilles.
- Tableau de bord : ajout des 5 derniers pourboires payés avec leur message, et d'une barre de répartition par destinataire (proportionnelle au meilleur du mois).
- Page « Établissement » : aperçu en direct du message de remerciement.
- Pages d'erreur Inertia (403, 404, 500, 503) quand `APP_DEBUG=false`. Erreur 419 : retour à la page avec un message. Le webhook Stripe garde ses réponses brutes.
- CSRF : `preventRequestForgery(except: ['stripe/webhook'])`, la méthode de Laravel 13 (`validateCsrfTokens` est dépréciée).
- Captures du README générées avec Chrome headless, piloté via le protocole DevTools (aucune dépendance ajoutée au projet).
