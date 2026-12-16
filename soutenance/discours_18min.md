# Discours de soutenance — 18 minutes (dont 4 min de démonstration vidéo)

Calé sur les 15 slides actuels de **"Slide Presentation-ETU002237-HARINIAINA Ambinintsoa Jonathan.pptx"** et cohérent avec le mémoire. Ce même texte est aussi intégré tel quel dans les notes du **dernier slide** du fichier `(v6-speech).pptx`, pour l'avoir sous la main dans PowerPoint. Chaque bloc indique le minutage cumulé à ne pas dépasser — garde un œil dessus pendant les répétitions, pas pendant l'oral.

---

## Slide 1 — Page de titre (0:00 → 0:25)

Bonjour à toutes et à tous, mesdames et messieurs les membres du jury.

Je m'appelle HARINIAINA Ambinintsoa Jonathan Allys, et je suis à la fois heureux et un peu ému de vous présenter aujourd'hui mon mémoire de licence, intitulé « Gestion des Ressources Humaines », réalisé durant mon stage de trois mois au sein de l'entreprise ZANOVA.

## Slide 2 — Sommaire (0:25 → 0:55)

Avant de commencer, laissez-moi vous présenter rapidement le déroulé de cette présentation. Elle s'articule en huit parties : le contexte de mon stage, à l'IT University et chez ZANOVA ; la problématique, l'analyse des besoins et les choix de design du projet ; les besoins fonctionnels et les choix technologiques ; l'architecture de l'application ; les modules développés ; une démonstration vidéo ; les difficultés rencontrées ; et enfin, le bilan et les perspectives.

## Slide 3 — Contexte : l'IT University & ZANOVA (0:55 → 2:10)

Commençons par le contexte. L'IT University est une université privée malgache, fondée en 2011 et spécialisée dans les formations en informatique — une licence professionnalisante en trois ans, et un master en cinq ans. Elle entretient des partenariats industriels solides, qui permettent à ses étudiants d'effectuer de vrais stages en entreprise, avec de vraies responsabilités.

C'est dans ce cadre que j'ai rejoint ZANOVA pendant trois mois, de janvier à mars 2026. ZANOVA est une jeune startup malgache spécialisée dans l'accompagnement à la transformation digitale des entreprises. Et la mission qui m'a été confiée était, d'une certaine manière, un bel exercice de mise en abyme : concevoir et développer le système de gestion des ressources humaines de l'entreprise qui m'accueillait elle-même.

## Slide 4 — Problématique & objectifs (2:10 → 3:25)

Le constat de départ était assez simple, et je pense que beaucoup de jeunes entreprises s'y reconnaîtront : ZANOVA ne disposait d'aucun système RH formalisé. La gestion des congés, de la paie, des absences ou du recrutement reposait sur des fichiers Excel disparates, des échanges par email, et parfois tout simplement du papier. Ce qui génère, vous vous en doutez, des erreurs, une perte de temps, et surtout un manque de traçabilité des informations.

L'objectif de mon stage a donc été clair : concevoir une application web centralisée, sécurisée et évolutive, capable de piloter l'ensemble de la gestion du personnel. Et j'ai structuré ce travail autour de quatre axes : centraliser l'information, automatiser les tâches répétitives, sécuriser les données sensibles, et permettre à l'application d'évoluer dans le temps.

## Slide 5 — Pourquoi une application web ? (3:25 → 4:15)

Une question légitime se pose alors : pourquoi une application web, plutôt que de simplement mieux organiser les fichiers Excel existants ?

La réponse tient en quelques limites bien concrètes. Le papier et les tableurs disjoints imposent une ressaisie manuelle des mêmes données, ne donnent aucune vue d'ensemble, et exposent à un risque d'erreur direct sur la paie — ce qui n'est jamais anodin. À l'inverse, une application web accessible depuis un simple navigateur permet un accès multi-utilisateurs simultané, depuis n'importe où, avec une source de données unique et sécurisée. Le tableau que vous voyez résume cette comparaison point par point. Le choix du web s'est donc imposé naturellement.

## Slide 6 — Design du projet (4:15 → 5:00)

Avant de rentrer dans les détails techniques, je voulais aussi vous dire un mot du design de l'application elle-même, puisque l'expérience utilisateur fait partie intégrante du travail fourni.

La palette de couleurs reprend un bleu marine pour l'identité visuelle, puis un code couleur sémantique — vert, jaune, rouge — directement appliqué aux statuts réels de congés, d'avances et de présences, pour qu'un utilisateur comprenne une situation d'un simple coup d'œil. Côté typographie, j'ai fait le choix d'une seule famille de police, Inter, déclinée sur plusieurs graisses, de 400 à 900 : cela suffit à hiérarchiser l'information, des montants de paie aux simples libellés de navigation, tout en gardant une cohérence visuelle sur l'ensemble de l'interface.

## Slide 7 — Exigences fonctionnelles & non fonctionnelles (5:00 → 6:10)

Passons maintenant aux besoins, qui ont guidé l'ensemble de mes choix techniques.

Sur le plan fonctionnel, l'application devait couvrir la gestion des employés et de leurs documents, les congés et les absences, la paie avec ses primes et ses cotisations, le recrutement et la gestion des stagiaires, ainsi que les équipes, les projets et les navettes de transport du personnel.

Sur le plan non fonctionnel, quatre exigences m'ont particulièrement guidé : la performance, pour supporter au moins deux cents employés connectés simultanément ; la sécurité des données sensibles, notamment financières ; la maintenabilité et l'évolutivité du code, pour que l'application puisse grandir avec l'entreprise ; et enfin l'ergonomie, avec une interface responsive, accessible depuis différents types d'écrans.

## Slide 8 — Symfony, MySQL & Twig (6:10 → 7:30)

Pour répondre à ces besoins, je me suis tourné vers trois technologies principales.

Symfony, d'abord, pour le backend : c'est un framework PHP orienté MVC, qui structure solidement l'architecture d'un projet multi-module comme celui-ci, avec une sécurité et un ORM — Doctrine — intégrés nativement.

MySQL, ensuite, pour le stockage relationnel de mes vingt-neuf tables, avec le moteur InnoDB : performant, fiable, et surtout transactionnel — un point indispensable pour des opérations aussi sensibles que le calcul de la paie.

Et Twig, enfin, comme moteur de templates pour mes cinquante-deux écrans : il sépare clairement la vue de la logique métier, et protège nativement contre les failles d'injection de code dans les pages, comme le cross-site scripting.

## Slide 9 — Une architecture 3-tiers, orientée services (7:30 → 8:50)

L'organisation globale de l'application repose sur une architecture trois tiers, orientée services.

La couche présentation s'appuie sur Twig, et compte cinquante-deux écrans. La couche contrôle gère le routage et l'orchestration des traitements, répartie sur quinze contrôleurs. Et la couche données repose sur Doctrine ORM couplé à MySQL, avec mes vingt-neuf tables qui constituent le modèle physique de données.

Cette séparation stricte, c'est elle qui me permet de faire évoluer chaque couche indépendamment des autres. Concrètement, cela veut dire que je peux ajouter un nouvel écran demain sans jamais toucher à la logique de calcul de la paie.

## Slide 10 — 16 modules couvrant tout le cycle RH (8:50 → 10:00)

L'application compte au total seize modules, qui couvrent l'intégralité du cycle de vie RH : l'authentification et la gestion des rôles, un tableau de bord avec des indicateurs globaux, la structure organisationnelle de l'entreprise, les groupes et équipes, la gestion du personnel et des stagiaires, les congés, le recrutement et la gestion des talents, les absences et les retards, le planning, les KPI et primes, la paie, les avances sur salaire, les cotisations et l'IRSA, les navettes de transport, et enfin les états et statistiques.

C'est, je dois le dire, le module qui m'a demandé le plus de temps et de rigueur — et c'est aussi celui dont je suis le plus fier.

## Slide 11 — Paie, cotisations & primes : le cœur automatisé (10:00 → 11:20)

Justement, arrêtons-nous un instant sur ce cœur automatisé : la paie.

Premièrement, le calcul de la paie est entièrement automatique : le salaire net est obtenu à partir du salaire de base, des primes, des cotisations IRSA, CNAPS et OSTIE, et des retenues, le tout intégré dans un seul calcul cohérent.

Deuxièmement, les KPI et les primes : les primes individuelles et collectives sont calculées à partir de formules basées sur des indicateurs de performance, eux-mêmes configurables par l'administrateur.

Et troisièmement, les avances sur salaire : les demandes sont encadrées par deux règles métier appliquées automatiquement — un plafond de cinquante pour cent du salaire de base, et un maximum de deux avances approuvées par mois et par employé. Deux garde-fous simples, mais qui protègent à la fois le salarié et l'entreprise.

## Slide 12 — Démonstration vidéo (11:20 → 15:50, dont 4 min de vidéo)

Et maintenant, plutôt que de continuer à vous en parler, laissez-moi vous montrer l'application en fonctionnement, à travers une vidéo de quatre minutes.

**[VIDÉO — 4 minutes]**

> Script suggéré pour la vidéo (à adapter selon ce qui est déjà enregistré) :
> 1. *(0:00–0:45)* Connexion en tant qu'administrateur : vue d'ensemble du tableau de bord, avec les graphiques de masse salariale et de congés.
> 2. *(0:45–1:30)* Création rapide d'une fiche employé (avec génération du compte utilisateur et du mot de passe), puis navigation dans la structure organisationnelle et les groupes.
> 3. *(1:30–2:20)* Déconnexion, connexion en tant qu'employé : menu restreint (pas de bouton créer/modifier sur Structure, Groupe, Stagiaire), fiche personnelle uniquement visible sur Employés. Soumission d'une demande de congé, verrouillée sur son propre nom.
> 4. *(2:20–3:00)* Retour en administrateur : validation de la demande de congé. Reconnexion employé : notification reçue dans la cloche, statut « Approuvé » visible sans bouton d'action.
> 5. *(3:00–3:35)* Aperçu du module Navettes, et d'une demande d'avance sur salaire.
> 6. *(3:35–4:00)* Retour rapide sur le tableau de bord, pour refermer la boucle.

*(reprise après la vidéo)*

Vous venez de voir les deux visages de l'application : un accès administrateur complet, et un accès employé volontairement restreint à la consultation et à ses propres demandes — une séparation stricte, pensée dès le départ pour garantir la confidentialité des données de chacun.

## Slide 13 — Trois défis techniques majeurs (15:50 → 16:50)

Ce projet n'a pas été sans difficultés, et je préfère être honnête là-dessus plutôt que de vous donner l'impression que tout s'est fait sans accroc.

Trois défis techniques m'ont particulièrement marqué. D'abord, la modélisation des données : structurer vingt-neuf tables cohérentes et évolutives, sans créer de dépendances trop rigides entre elles. Ensuite, le calcul de la paie lui-même : des règles fiscales variables, des cotisations appliquées par tranches, et des primes basées sur des KPI configurables — un enchaînement de règles qu'il fallait rendre à la fois exact et modifiable sans toucher au code. Et enfin, la gestion des congés et des absences, avec le calcul proratisé des soldes selon l'ancienneté, et la détection automatique des retards.

Face à ces défis, j'ai fait le choix d'une architecture orientée services, appuyée sur les bonnes pratiques de Symfony, pour garantir que l'ensemble reste maintenable et évolutif.

## Slide 14 — Un bilan positif, une application qui peut encore grandir (16:50 → 17:50)

Pour conclure, je dirais que le bilan de ce stage est résolument positif.

Pour l'entreprise d'abord : ZANOVA dispose aujourd'hui d'un outil concret, déjà fonctionnel en interne, qui fluidifie réellement la gestion de son personnel. Pour moi ensuite : ces trois mois m'ont permis une vraie montée en compétences, pas seulement techniques, mais aussi en gestion de projet et en travail d'équipe — des compétences qu'aucun cours magistral ne peut vraiment enseigner.

Et pour l'avenir, deux perspectives se dessinent assez naturellement : pousser plus loin l'automatisation, notamment la génération des fiches de paie et la planification des entretiens ; et explorer l'apport de l'intelligence artificielle comme aide à la décision pour les responsables RH.

## Slide 15 — Merci de votre attention (17:50 → 18:00)

Je vous remercie chaleureusement de votre attention, et je me tiens à votre entière disposition pour répondre à vos questions.

---

### Repères de minutage

| Repère | Temps cumulé |
|---|---|
| Fin slide 11 (avant vidéo) | 11:20 |
| **Vidéo de démonstration** | **11:20 → 15:20** |
| Fin slide 15 | 18:00 |

Total : **18 minutes**, dont 4 minutes de vidéo.
