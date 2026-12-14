# Questions probables du jury — préparation à la soutenance

Organisé par thème. Pour chaque question : l'angle que peut prendre le jury, et les points clés à mentionner dans ta réponse (pas un script à réciter — reformule avec tes mots).

---

## 1. Contexte, entreprise, cahier des charges

**Q1. Pourquoi ZANOVA avait-elle besoin de cette application ? Qu'est-ce qui existait avant ?**
- Avant : gestion dispersée (fichiers Excel, échanges par email, dossiers papier), pas de traçabilité centralisée.
- Le besoin : centraliser et numériser les opérations RH (personnel, congés, paie, présence).

**Q2. Quel a été le périmètre exact de ton stage ? As-tu travaillé seul ?**
- Stage de 3 mois (janvier-mars 2026), à préciser si tu as travaillé seul ou en équipe, et ton rôle précis (conception + développement full-stack).

**Q3. Si c'était à refaire, qu'est-ce que tu changerais dans le cahier des charges initial ?**
- Question ouverte — prépare une réponse honnête (ex: mieux spécifier les règles métier comme le taux de congé ou le plafond d'avance dès le départ, plutôt que les découvrir en cours de route).

---

## 2. Méthodologie et conception

**Q4. Quelle méthodologie de développement as-tu suivie (Agile, cycle en V, etc.) ?**
- À adapter selon ce que tu as réellement suivi — sois cohérent avec ce qui est écrit dans le mémoire.

**Q5. Peux-tu présenter le modèle conceptuel de données (MCD) ? Combien d'entités, combien de tables ?**
- 26 entités Doctrine, 29 tables en base (y compris les tables de jointure ManyToMany et les 2 tables ajoutées récemment : `notification` et `parametre_rh`).

**Q6. Pourquoi ce découpage en modules (16 modules) ? Comment as-tu priorisé ?**
- Modules socles (Structure, Groupe, Employé) d'abord car tout le reste en dépend, puis modules métier (Congé, Présence, Avance), puis finance (Paie, KPI, Cotisations, IRSA), puis logistique/recrutement.

---

## 3. Architecture technique

**Q7. Pourquoi Symfony plutôt que Laravel ou un autre framework ?**
- Piège à connaître : ton mémoire mentionnait à tort "Eloquent" (ORM de Laravel) — tu utilises bien **Doctrine ORM**, le composant natif de Symfony. Ne te trompe pas à l'oral sur ce point, c'était une erreur déjà corrigée dans le document.
- Arguments valables : architecture MVC stricte, injection de dépendances native, écosystème de bundles, Doctrine comme ORM mature, communauté/documentation.

**Q8. Explique l'architecture MVC de ton application avec un exemple concret.**
- Exemple simple à préparer : la demande de congé — `CongeController` (contrôleur) → `CongeType` (formulaire) → `Conge` (entité/modèle) → `conge/new.html.twig` (vue Twig).

**Q9. Qu'est-ce que Doctrine ORM apporte par rapport à des requêtes SQL manuelles ?**
- Mapping objet-relationnel, migrations versionnées (`doctrine:migrations:diff`), QueryBuilder/DQL, évite l'injection SQL par défaut (requêtes préparées).

**Q10. Comment gères-tu les migrations de base de données ?**
- Doctrine Migrations : chaque changement de schéma génère un fichier de migration versionné et horodaté, appliqué via `doctrine:migrations:migrate`. Permet de reproduire la base sur n'importe quel environnement sans script SQL manuel.

**Q11. Quel moteur de template utilises-tu côté front, et pourquoi ?**
- Twig (moteur natif Symfony), avec Turbo (Hotwire) pour la navigation sans rechargement complet de page, et Stimulus pour les petites interactions JS (dropdown, notifications, thème clair/sombre).

**Q12. As-tu utilisé une API REST ou tout est-il rendu côté serveur ?**
- Essentiellement du rendu serveur (Twig) ; quelques endpoints JSON ponctuels (ex: recherche d'employé pour affectation à une navette) consommés en AJAX/Turbo, pas une API REST complète.

---

## 4. Sécurité et gestion des droits (RBAC)

**C'est la partie la plus récemment travaillée — attends-toi à des questions pointues.**

**Q13. Comment as-tu géré la différenciation entre un compte admin et un compte employé ?**
- Rôles Symfony (`ROLE_ADMIN`, `ROLE_EMPLOYE`, `ROLE_USER`) dérivés d'une table `role` en base.
- Gardes d'accès réelles côté serveur avec l'attribut `#[IsGranted(...)]` sur chaque contrôleur/action — pas seulement des boutons cachés côté affichage (Twig), ce qui serait contournable en tapant l'URL directement.

**Q14. Un employé peut-il voir la fiche d'un autre employé en modifiant l'URL ?**
- Non : un **Voter** Symfony personnalisé (`EmployeVoter`) vérifie que l'utilisateur consulté correspond à l'utilisateur connecté, sinon retourne une erreur 403 — y compris en accès direct par URL.

**Q15. Comment empêches-tu un employé de modifier le champ "employé" d'une demande de congé pour la soumettre au nom de quelqu'un d'autre ?**
- Le champ `employe` du formulaire est verrouillé côté serveur (option `locked_employe` : champ désactivé et restreint à un seul choix possible). Un champ désactivé n'est de toute façon jamais pris en compte dans les données soumises par Symfony, donc même une manipulation du HTML côté client ne suffit pas à le contourner.

**Q16. Comment calcules-tu le solde de congé disponible d'un employé ?**
- `ancienneté en mois × taux de congé mensuel (2.5 jours par défaut, configurable par l'admin)` moins les jours déjà pris ou en attente de validation. Si la demande dépasse le solde, elle est rejetée avec un message d'erreur explicite (HTTP 422).

**Q17. Pourquoi avoir rendu le taux de congé configurable plutôt que fixe dans le code ?**
- Règle métier susceptible de changer (convention collective, politique RH) : il est préférable qu'un admin puisse l'ajuster sans intervention d'un développeur. Stocké dans une table dédiée (`parametre_rh`), modifiable via un écran d'administration protégé.

**Q18. Comment fonctionne le système de notifications ?**
- Entité `Notification` persistée en base (type, message, lu/non lu, date) liée à un utilisateur. Quand l'admin approuve/refuse un congé ou une avance, une notification est créée pour l'employé concerné, en plus de l'email existant. Un bouton "Tout marquer comme lu" appelle une route dédiée qui met à jour la base (bug corrigé récemment : ce bouton ne faisait au départ qu'une mise à jour visuelle, sans toucher la base).

**Q19. As-tu testé que la sécurité fonctionne vraiment, ou seulement visuellement ?**
- Bonne question à anticiper honnêtement : tests fonctionnels via requêtes HTTP authentifiées (admin et employé) confirmant les codes 200/403 attendus sur chaque route, en plus de la vérification visuelle.

---

## 5. Modules métier spécifiques

**Q20. Comment calcules-tu la paie d'un employé ? Détaille les étapes.**
- Salaire de base (lié au poste) + primes calculées depuis les KPI → salaire brut → déduction des cotisations (CNAPS, OSTIE) + IRSA (impôt sur le revenu) + avances en cours → salaire net.

**Q21. Qu'est-ce que CNAPS et OSTIE ? Pourquoi ces taux sont-ils en base plutôt que codés en dur ?**
- CNAPS = cotisation de prévoyance sociale (retraite), OSTIE = assurance santé — taux réels malgaches. Stockés dans une table `cotisation` générique (code, nom, taux, plafond, seuil) pour pouvoir changer un taux sans toucher au code si la réglementation évolue.

**Q22. Comment fonctionne le barème IRSA (impôt) ? Est-ce un vrai calcul par tranches progressives ?**
- ⚠️ **Question piège à bien anticiper.** Le code trouve la tranche correspondant au salaire brut (`findTrancheForSalaire`) et applique **le taux de cette tranche à l'intégralité du salaire brut** — ce n'est **pas** un calcul marginal tranche par tranche (où seule la portion du salaire dans chaque tranche serait taxée à son propre taux). C'est une simplification assumée du barème réel. Si le jury pose la question, l'honnêteté est la meilleure stratégie : reconnaître la simplification et expliquer que ce serait une amélioration possible (calcul marginal complet) listée en perspective d'évolution.

**Q23. Quelle est la règle sur les avances sur salaire ? Pourquoi ce plafond ?**
- Une avance ne peut pas dépasser 50 % du salaire de base de l'employé — règle de protection contre le surendettement du salarié, rejetée côté serveur avec message d'erreur si dépassée.

**Q24. Comment valides-tu la cohérence d'un KPI (valeur min/max) ?**
- Validation côté serveur empêchant d'enregistrer un KPI dont la valeur minimale serait supérieure à la valeur maximale — contrôle ajouté suite à un bug constaté en test.

**Q25. Comment fonctionne le module Navette/Logistique ?**
- Gestion d'axes de navette avec une capacité, et affectation d'employés à un axe ; un employé voit la liste des navettes mais pas le détail des personnes affectées à un axe (restriction RBAC).

**Q26. Comment distingues-tu un stagiaire d'un employé dans le modèle de données ?**
- (À vérifier/préciser selon ton modèle réel — relation avec `Employe` ou entité distincte, champs spécifiques comme la durée de stage ou l'établissement d'origine.)

---

## 6. Difficultés rencontrées et solutions

**Q27. Quelle a été la difficulté technique la plus importante du projet ?**
- Exemples réels à mobiliser : la mise en cohérence des règles métier (congé, avance) avec des contraintes de sécurité serveur réelles (pas seulement visuelles) ; la gestion de données financières sensibles avec des règles de validation strictes.

**Q28. As-tu rencontré des bugs significatifs ? Comment les as-tu résolus ?**
- Exemple concret et honnête : un écran qui autorisait de définir une valeur KPI minimale supérieure à la maximale, corrigé par une validation serveur ; un bouton de notification qui ne persistait pas son état, corrigé en ajoutant une route dédiée.

---

## 7. Bilan et perspectives d'évolution

**Q29. Quelles compétences as-tu acquises durant ce stage ?**
- Développement full-stack avec Symfony/Doctrine, conception de modèle de données relationnel, mise en place de règles métier et de sécurité serveur réelles (RBAC, Voters), gestion de migrations de base de données.

**Q30. Quelles sont les limites actuelles de l'application ?**
- À assumer honnêtement, par exemple : calcul IRSA simplifié (non marginal), pas d'API REST pour une éventuelle application mobile, pas de tests automatisés (unitaires/fonctionnels) formalisés si c'est le cas.

**Q31. Quelles évolutions futures envisages-tu ?**
- Calcul IRSA marginal complet, export de bulletins de paie en PDF, application mobile pour les employés, tableau de bord analytique plus poussé, tests automatisés.

---

## 8. Questions transverses / pièges classiques de jury

- **"Pourquoi ce choix technique plutôt qu'un autre ?"** — toujours avoir au moins 2 arguments (technique + contexte du stage/contrainte de l'entreprise).
- **"Qu'est-ce qui se passe si [cas limite] ?"** — relis les règles métier que tu as implémentées (solde de congé insuffisant, avance > 50 %, KPI min > max) : ce sont exactement les cas limites qu'un jury aime tester à l'oral.
- **"As-tu testé ton application ?"** — répondre avec des exemples concrets de vérifications faites (manuelles et/ou automatisées), pas juste "oui ça marche".
- **Ne jamais dire "Laravel" ou "Eloquent"** en parlant de l'ORM — c'est Symfony/Doctrine.
- Si tu ne connais pas la réponse exacte à une question très pointue sur une ligne de code précise : il vaut mieux dire "je vérifierais ce point précis dans le code, mais le principe général est..." que d'inventer une réponse fausse.

---

*Document généré à partir du code réel de l'application (entités, contrôleurs, services) pour éviter les approximations — à relire et annoter avec tes propres mots avant la soutenance.*
