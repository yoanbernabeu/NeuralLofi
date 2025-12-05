# 🎵 Neural Lofi

> **Générateur de musique Lo-Fi propulsé par l'Intelligence Artificielle**

---

## 📋 À propos

Ce projet est une implémentation du challenge **Neural_Lofi** proposé par [DevChallenges](https://devchallenges.yoandev.co/).

🎯 **Lien vers le challenge** : [github.com/yoanbernabeu/Specs_Neural_LoFi](https://github.com/yoanbernabeu/Specs_Neural_LoFi)

---

## ✨ Fonctionnalités

- 🎵 **Génération de musique Lo-Fi** via l'API MusicGPT
- 🎨 **5 styles musicaux** : Classic, Indian, African, Asian, Latino
- 🔊 **Textures sonores** : Rain, Vinyl, City, Typing
- 📚 **Bibliothèque** des morceaux générés (persistance filesystem)
- ▶️ **Lecteur audio avancé** avec crossfade et visualisation
- ⚡ **Suivi en temps réel** de la génération (ETA, polling)

---

## 🛠️ Stack Technique

| Technologie | Version |
|-------------|---------|
| **Symfony** | 8.0 |
| **PHP** | ≥ 8.4 |
| **MusicGPT Bundle** | `yoanbernabeu/music-gpt-bundle` |
| **Frontend** | HTML5, CSS3, JavaScript vanilla |
| **Audio** | Web Audio API |

### Architecture

- ✅ Approche **stateless sans base de données**
- ✅ Persistance via le **système de fichiers**
- ✅ Esthétique **cyberpunk/neural**

---

## 🚀 Installation

### Prérequis

- PHP 8.4 ou supérieur
- Composer
- Une clé API MusicGPT ([musicgpt.com/api](https://musicgpt.com/api))

### Étapes

1. **Cloner le repository**

```bash
git clone https://github.com/VOTRE_USERNAME/NeuralLofi.git
cd NeuralLofi
```

2. **Installer les dépendances**

```bash
composer install
```

3. **Configurer l'environnement**

Créer un fichier `.env.local` et ajouter votre clé API MusicGPT :

```env
MUSIC_GPT_API_KEY=votre_cle_api_ici
```

4. **Lancer le serveur de développement**

```bash
symfony server:start
```

5. **Accéder à l'application**

Ouvrir [http://localhost:8000](http://localhost:8000) dans votre navigateur.

---

## 📁 Structure du Projet

```
NeuralLofi/
├── assets/                 # Assets frontend (JS, CSS)
├── config/                 # Configuration Symfony
├── public/
│   └── generated/
│       └── music/          # Morceaux générés (source de vérité)
├── src/
│   ├── Controller/         # Contrôleurs (Home, API)
│   └── Service/            # Services (MusicGenerator, MusicLibrary)
├── templates/              # Templates Twig
└── tests/                  # Tests unitaires
```

---

## 🔌 API Endpoints

| Méthode | Endpoint | Description |
|---------|----------|-------------|
| `GET` | `/` | Page principale |
| `POST` | `/api/generate` | Lancer une génération |
| `GET` | `/api/status/{taskId}` | Vérifier le statut |
| `GET` | `/api/library` | Lister les morceaux |

---

## 🧪 Tests

```bash
php bin/phpunit
```

---

## 📖 Challenge DevChallenges

Ce projet fait partie des challenges hebdomadaires de [DevChallenges](https://devchallenges.yoandev.co/) :

- 🌐 **Plateforme** : [devchallenges.yoandev.co](https://devchallenges.yoandev.co/)
- 📋 **Spécifications** : [Specs_Neural_LoFi](https://github.com/yoanbernabeu/Specs_Neural_LoFi)
- 💬 **Communauté** : Commentez les solutions des autres participants !

---

## 📄 Licence

Ce projet est sous licence **MIT** — voir le fichier [LICENSE](LICENSE) pour plus de détails.

© 2025 Yoan Bernabeu

---

**Bon code ! 🚀**

*Challenge proposé par YoanDev — DevChallenges Community*

