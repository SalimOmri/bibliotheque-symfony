# 📚 Bibliothèque ISET — Gestion de bibliothèque et emprunt de livres

Application web développée avec **Symfony** pour gérer une bibliothèque universitaire : catalogue de livres, réservations, emprunts et retours, avec deux espaces (agent de bibliothèque et étudiant) et un **agent IA** intégré via `symfony/ai-bundle`.

> Mini-projet — Atelier Framework Web Avancé  
> Institut Supérieur des Études Technologiques de Sfax — Département Technologies de l'Informatique  
> Classe MP DSIR – GLNT 21 et 22 — Semestre 1, 2026/2027

---

## ✨ Fonctionnalités

### 👨‍💼 Agent de bibliothèque (`ROLE_AGENT`)
- Tableau de bord : nombre de livres, catégories, auteurs, éditeurs, réservations actives, emprunts en cours, retards, derniers emprunts.
- CRUD complet : **catégories, éditeurs, auteurs, livres**.
- Consulter les **réservations actives** et **enregistrer l'emprunt** (un livre non réservé ne peut pas être emprunté).
- Consulter les **emprunts et retours**, et **enregistrer le retour** d'un livre.
- Consulter la liste des **livres non retournés** (retards signalés en rouge).
- Consulter la liste des **utilisateurs**.
- **Assistant IA d'analyse du catalogue** (questions en langage naturel).

### 🎓 Étudiant (`ROLE_ETUDIANT`)
- Consulter le catalogue avec la disponibilité de chaque livre.
- Rechercher par **titre, catégorie, auteur ou éditeur**.
- **Réserver** un livre : la réservation est **annulée automatiquement après 24 h** si le livre n'est pas emprunté.
- Consulter et annuler ses réservations.

### 🤖 Agents IA (Symfony AI + Ollama)
| Agent | Rôle |
| --- | --- |
| **Analyse du catalogue** (espace agent) | Répond aux questions sur la répartition par catégorie, les éditeurs les plus représentés, les statistiques et les catégories peu couvertes. |
| **Recommandation de livres** (espace étudiant) | Comprend une demande en langage naturel et recommande des livres **présents dans le catalogue** (les identifiants renvoyés par le modèle sont vérifiés en base). |

---

## 🛠️ Technologies

- PHP **8.3+**, Symfony, Doctrine ORM, Twig, Symfony Security (CSRF activé)
- MariaDB / MySQL (XAMPP)
- Template **SB Admin 2** (Bootstrap 4) + DataTables
- `symfony/ai-bundle`, `symfony/ai-agent`, `symfony/ai-ollama-platform`
- **Ollama** en local avec le modèle `llama3.2`

---

## 🚀 Installation

### Prérequis
PHP 8.3+, Composer, Symfony CLI, MySQL/MariaDB (par exemple XAMPP) et, pour les agents IA, [Ollama](https://ollama.com).

### Étapes

```bash
# 1. Récupérer le projet
git clone https://github.com/<votre-compte>/<votre-depot>.git
cd <votre-depot>

# 2. Installer les dépendances
composer install
```

3. Créer le fichier **`.env.local`** (non versionné) à la racine :

```dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/bibliotheque?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
OLLAMA_HOST_URL=http://127.0.0.1:11434
```

> Adaptez `serverVersion` à votre serveur (MariaDB 10.x ou MySQL 8).

```bash
# 4. Créer la base et les tables
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force

# 5. Charger les données de démonstration (comptes + catalogue)
php bin/console doctrine:fixtures:load
# Si les emprunts d'exemple n'apparaissent pas :
php bin/console doctrine:fixtures:load --append --group=catalogue

# 6. Lancer le serveur
symfony server:start
```

Application disponible sur `https://127.0.0.1:8000`.

### Agents IA (Ollama)

```bash
ollama pull llama3.2
```

Vérifiez qu'Ollama répond sur `http://127.0.0.1:11434`. Configuration de l'agent dans `config/packages/ai.yaml` :

```yaml
ai:
    platform:
        ollama:
            endpoint: '%env(OLLAMA_HOST_URL)%'
    agent:
        catalogue:
            platform: 'ai.platform.ollama'
            model: 'llama3.2'
            tools: false
```

---

## 🔑 Comptes de démonstration

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| Agent | `agent@biblio.tn` | `agent123` |
| Étudiant | `etudiant1@biblio.tn` | `etu123` |
| Étudiant | `etudiant2@biblio.tn` | `etu123` |

> Il n'y a pas d'inscription publique : les comptes sont créés par les fixtures.

---

## 🧱 Modèle de données

- **User** : email, roles, password, nom, prenom
- **Categorie** : libelle, description
- **Editeur** : nom, pays, adresse, telephone
- **Auteur** : nom, prenom, biographie
- **Livre** : titre, isbn, année, nombre de pages, nombre d'exemplaires, prix, description — relié à une catégorie, un éditeur et plusieurs auteurs
- **Reservation** : livre, étudiant, date de réservation, date d'expiration (+24 h), statut (`active`, `annulee`, `empruntee`)
- **Emprunt** : livre, étudiant, réservation, date d'emprunt, retour prévu (+15 jours), retour effectif

**Disponibilité d'un livre** = exemplaires − réservations actives − emprunts non retournés.

---

## 📂 Structure principale

```
src/
  Controller/      # Livre, Categorie, Editeur, Auteur, Catalogue, Gestion, Dashboard, Assistant, Security...
  Entity/          # User, Categorie, Editeur, Auteur, Livre, Reservation, Emprunt
  Form/            # Formulaires des entités
  Repository/
  DataFixtures/    # Comptes et catalogue de démonstration
templates/
  admin/           # Layout SB Admin 2 (menus agent / étudiant)
  catalogue/       # Espace étudiant : catalogue, recommandations
  gestion/         # Espace agent : réservations, emprunts, utilisateurs, assistant IA
  security/        # Page de connexion
config/packages/ai.yaml   # Configuration des agents IA
public/assets/            # Fichiers statiques SB Admin 2
```

---

## 🔒 Sécurité

- Authentification par formulaire, mots de passe hachés, protection CSRF sur toutes les actions `POST`.
- `access_control` : les pages de gestion (`/livre`, `/categorie`, `/editeur`, `/auteur`, `/gestion`, `/dashboard`) sont réservées à `ROLE_AGENT` ; le catalogue et les réservations à `ROLE_ETUDIANT`.

---

## 👤 Auteur

**[Votre nom]** — [Votre classe / groupe]  
Encadrant : Faiez CHARFI
