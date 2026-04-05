=== AQA for WordPress ===
Contributors: ailabssolutions
Tags: faq, schema, json-ld, structured-data, seo, ai, aqa
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Implémentez le standard AQA (AI Question Answer) sur votre site WordPress. Enrichissez vos FAQ avec des métadonnées exploitables par les IA.

== Description ==

**AQA for WordPress** est le plugin officiel pour implémenter le standard [AQA (AI Question Answer)](https://github.com/sarsator/aqa-specification) sur votre site WordPress.

AQA est une surcouche sur schema.org qui enrichit les FAQ avec des métadonnées essentielles pour les systèmes d'intelligence artificielle :

* **Dates par question** — dateCreated et dateModified individuels
* **Citations avec extraits** — sources vérifiables avec abstract verbatim
* **Historique des modifications** — changelog automatique à chaque mise à jour
* **Versioning sémantique** — suivi des versions par question
* **Fréquence de mise à jour** — déclaration de la cadence de révision
* **Sources de veille** — déclaration des sources surveillées
* **Classification sectorielle** — codes NACE, NAF, SIC
* **Auteur avec credentials** — par question, avec titre et affiliation

= Fonctionnalités =

* **Custom Post Type dédié** — Interface intuitive pour créer et gérer vos FAQ AQA
* **Génération JSON-LD automatique** — Conforme à la spécification AQA, injecté dans le `<head>`
* **Validation intégrée** — Score /100 et niveau de conformité (Basic, Standard, Full)
* **Changelog automatique** — Détection des changements et génération automatique des entrées
* **Shortcode [aqa_faq]** — Affichez vos FAQ n'importe où avec filtrage par ID, catégorie ou niveau
* **Block Gutenberg** — Intégration native dans l'éditeur de blocs
* **API REST** — Endpoints complets pour l'accès programmatique
* **Import/Export** — Importez depuis JSON-LD, URL ou ancien FAQPage ; exportez en .jsonld ou .zip
* **Badge de conformité** — SVG inline avec position configurable
* **Compatibilité SEO** — Détection et désactivation des FAQPage de Yoast, Rank Math, AIOSEO
* **Multilingue** — Traductions fr_FR, en_US, es_ES, de_DE incluses
* **HTML Redundancy** — Métadonnées visibles en HTML pour les scrapers

= Trois niveaux de conformité AQA =

1. **Basic** — Dates + citations par question
2. **Standard** — + changelog + version + fréquence + classification sectorielle
3. **Full** — + sources de veille (≥2) + auteur par question avec credentials

= Liens =

* [Spécification AQA](https://github.com/sarsator/aqa-specification)
* [AI Labs Audit](https://ailabsaudit.com)
* [Support](https://github.com/sarsator/aqa-specification/issues)

== Installation ==

1. Uploadez le dossier `aqa-for-wordpress` dans `/wp-content/plugins/`
2. Activez le plugin via le menu Extensions
3. Allez dans **AQA FAQ > Réglages** pour configurer vos informations par défaut
4. Créez votre première FAQ via **AQA FAQ > Ajouter**

== Frequently Asked Questions ==

= Qu'est-ce que le standard AQA ? =

AQA (AI Question Answer) est un standard ouvert qui enrichit les FAQ structurées (schema.org FAQPage) avec des métadonnées exploitables par les IA : dates individuelles, citations, changelog, versioning, sources de veille, classification sectorielle.

= Le plugin est-il compatible avec Yoast / Rank Math ? =

Oui. Le plugin détecte si un plugin SEO génère déjà un schema FAQPage et propose de le désactiver pour éviter les doublons.

= Comment atteindre le niveau Full ? =

Il faut remplir tous les champs : au moins 2 sources de veille, un auteur avec credentials (titre/poste) pour chaque question, et une URL source sur chaque entrée changelog.

= Puis-je importer mes anciennes FAQ ? =

Oui. Le plugin supporte l'import depuis des fichiers .jsonld, des URLs, et la migration depuis l'ancien format FAQPage standard.

== Screenshots ==

1. Création d'une FAQ AQA avec le repeater de questions
2. Validation avec score et niveau de conformité
3. Page de réglages avec onglets
4. Rendu front avec métadonnées HTML et badge

== Changelog ==

= 1.0.0 =
* Version initiale
* Custom Post Type AQA FAQ
* Génération JSON-LD conforme à la spec AQA
* Validateur intégré (Basic/Standard/Full)
* Shortcode [aqa_faq]
* Block Gutenberg
* API REST complète
* Import/Export (JSON-LD, URL, FAQPage)
* Badge de conformité SVG
* Compatibilité Yoast, Rank Math, AIOSEO
* Traductions fr_FR, en_US, es_ES, de_DE
