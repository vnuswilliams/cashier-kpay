je veux créer un nouvelle dépendance laravel, j'ai une base qui est 2 depedance que j'ai déjà eu a créer et cette dependance ci, ne dependra pas de ces 2 autre mais s'inspirera de ce qui a été fait dedans pour eviter d'avoir a tout recoder tu prendra ces code (les features) la cequi le necessaire pour créer ce nouveau package

* vnuswilliams/laravel-subscription : est un package créer pour gerer et manager des subscription plans et features renouvellement etc sans features de paiement
* vnuswilliams/laravel-kpay : est un package qui gere les paiement grace a l'aggregateur de paiement kpay mais sans subscription etc

ce package je veux qu'il s'appele cashier-kpay il ressemblera un peut a laravel/cashier mais en respectant les consignes que j'ai definie

le nouveau package sera a cheval entre les 2 permettre de suivre les subscription et les paiements voici les features de ce nouveau package que je veux

* lorsque le user souscris a un plan l'enregistrer dans la base de données mais comme inactive ou suspend par exple et initialiser une paiement via le package kpay une fois le paiement complete et effectuer alors passer la subscription a active
* il y'a des event dans le package de subscription et de kpay les utiliser si besoin,
* ce nouveau package est creer a partir des 2 autres packages precedents ce nouveau package ce sert d'eux mais tu doit comprendre que ces 2 package doivent exister independament de l'autres et ce nouveau package est un mix entre les 2 qui utilise les 2 avec des nouvelles features pour utilser les 2 packages
* ce nouveau package ajoute les mails avec les traductions en et fr, qui sont publish et utiliser lorsque le paiement est complete alors un mail pour dire que tout est okay, ces mails peut etre publier pour que le user puisse les modifier
* proposer un job qui checkera les ssubscription qui sont entrain de terminer pour envoyer des mails de relance ou d'avertissement avant l'expiration et apres l'expiration tjrs dans la meme lance ces mails peuvent etre publier avec des traduction en en et fr
* avoir peut etre un job qui initie les paiements a partir du provider ussd lorsqu'ils sont expirer pour que les paiements se et s'il valider et le numero du user si c'est possible d'avoir le numero grace au dernier paiement fait par cet user mais c'est une features qui sera dans activable ou non dans la config, et aussi pour les mails de relance etc il peuvent etre activer ou desactiver dans la config  de ce package
* lorsque le user fera un switch vers un autre plan on passe le plan qu'il avait a expired et creer un nouvel abonnement je veux que le prix du nouveau plan soit calculer au prorata du nbres de jours restant si c'est mmonthly alors s'il reste 10 alors il ne doit payer que pour les 10 restants



contraintes :

* ecrire des tests
* ne pas oublier la phpDocs
* ne pas oublier les best pratice laravel
* mettre un readme.md explicite
* pose moi toutes les questions dont tu as besoin
* ces 2 package sont je les ai mis en local C:\\Users\\NGAMENI\\Desktop\\laravel-subscription et C:\\Users\\NGAMENI\\Desktop\\laravel-kpay tu te servra de cela pour prendre les code necessaire pour créer ce nouveau package et tu rajoutera le trait cashierKpay ou tout autre que tu jugera jolie comme nom pour et ce traits posseedera les methode de subscriotn switch etc initialisation de paiement bref tout cela tu comprends un peu la logique

