# Réponse à la testeuse (commentaire du ticket #13)

---

Bonjour Élodie,

Merci pour votre signalement du 26/11 sur l'option prise pour **Le Cabinet des Ombres**. Voici le résultat de nos vérifications.

**Statut : défaut E1 non reproduit, protections vérifiées. L'écran trompeur est corrigé dans la version `v1.0`.**

### Ce que nous avons testé

Nous avons refait votre manipulation sur une copie de test de l'application, avec des groupes fictifs. Nous avons pris une option, laissé l'onglet ouvert **15 minutes et 20 secondes** sans y toucher, puis cliqué sur « Confirmer », sans aucune retouche de la base de données.

Nous avons fait 16 essais au total :
- une confirmation valide ;
- une confirmation depuis un onglet ancien ;
- une confirmation par une requête envoyée directement au serveur ;
- des confirmations à la seconde près, avant et après la fin du délai ;
- un autre groupe qui réserve le même créneau entre-temps.

Pour chaque essai, nous avons relevé l'heure, la réponse du serveur et l'état de la réservation dans la base, avant et après.

Conditions : PHP 8.5, MySQL 8.4, fuseau Europe/Paris, base de test avec des données fictives.

### Ce que nous avons constaté

- **Après 15 minutes, l'option expire et la confirmation est refusée** (erreur 409). Rien n'est enregistré : la réservation reste une option expirée. C'est très probablement ce qui vous est arrivé, puisque votre onglet était resté ouvert plus d'un quart d'heure.
- **Le créneau redevient libre** pour les autres groupes. Il était donc normal de le voir libre sur votre téléphone.
- **Une option confirmée dans les 15 minutes est bien enregistrée**, même 5 secondes avant la fin du délai. Dans aucun essai, deux groupes n'ont obtenu le même créneau.
- **L'heure de votre ordinateur**, en avance de 2 à 3 minutes, **n'a aucun effet** : l'application se fie uniquement à l'heure du serveur.

### Ce qui n'allait pas, et ce qui est corrigé

Votre doute était fondé : la page affichée après un refus **ressemblait à une confirmation**. Elle gardait le même titre, le récapitulatif et le code de suivi ; le refus n'apparaissait que dans un bandeau. De plus, le bouton « Libérer le créneau » restait affiché sur une option expirée, avec un message inexact.

Corrections apportées :
- en cas de refus, la page affiche clairement **« Réservation non enregistrée : option expirée »**, et indique si le créneau est encore libre ou s'il a été repris par un autre groupe ;
- le bouton « Libérer le créneau » n'apparaît plus sur une option expirée ;
- par précaution, l'enregistrement de la confirmation revérifie l'expiration au moment même de l'écriture en base. Une option qui expire pendant le clic ne peut donc pas passer.

Un test automatique (92 vérifications) protège désormais ce comportement. Les règles E1, E5 et E10 ont été revérifiées ensuite : tests automatiques et recette sur MySQL, tout est conforme.

**Version :** commit `b1d7d5e`, intégré dans `main` et livré dans la version **`v1.0`** du dépôt [TevaLT/Escapeops](https://github.com/TevaLT/Escapeops).

### Preuves

- Rapport d'incident complet (16 essais, hypothèses, diagnostic, correction) : [docs/incidents/INC-TEV-01.md](https://github.com/TevaLT/Escapeops/blob/v1.0/docs/incidents/INC-TEV-01.md)
- Traces des essais et vérifications en base : [docs/preuves/inc-tev-01/](https://github.com/TevaLT/Escapeops/tree/v1.0/docs/preuves/inc-tev-01)
- Test de non-régression : [starter-kit/tests/incident-inc-tev-01.php](https://github.com/TevaLT/Escapeops/blob/v1.0/starter-kit/tests/incident-inc-tev-01.php)

### Limites

Ces essais montrent que les protections fonctionnent dans les conditions testées. Ils ne prouvent pas une sécurité absolue. Deux cas n'ont pas pu être reproduits :
- deux clics exactement simultanés ;
- une session de navigation expirée.

Le premier est couvert par la vérification ajoutée au moment de l'écriture. Dans le second (onglet ouvert plus de 24 minutes), le clic affiche « Le formulaire a expiré » et aucune confirmation n'est possible.

### Pour la prochaine fois

Si quelque chose vous semble anormal, notez simplement :
- **l'heure** à laquelle vous avez pris l'option et celle du clic ;
- le **code de suivi** de la réservation (affiché sur sa page) ;
- une **capture d'écran** de la page qui s'est affichée.

Avec ces trois éléments, nous retrouvons tout de suite la réservation. Pour vérifier qu'une réservation est bien enregistrée, rouvrez sa page : l'état « Confirmée » doit y être affiché.

Merci encore pour ce retour, qui a permis d'améliorer l'application.

Cordialement,
Teva — équipe EscapeOps

---
