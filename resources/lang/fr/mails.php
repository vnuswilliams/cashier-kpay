<?php

return [

    'payment_confirmed' => [
        'subject' => 'Paiement confirmé - :plan',
        'greeting' => 'Paiement confirmé !',
        'message' => 'Votre paiement pour le plan :plan a été confirmé avec succès.',
        'plan' => 'Plan',
        'amount' => 'Montant',
        'status' => 'Statut',
        'status_active' => 'Actif',
        'expires_at' => 'Expire le',
        'thanks' => 'Merci pour votre paiement !',
    ],

    'subscription_expiring' => [
        'subject' => 'Votre abonnement :plan expire dans :days jours',
        'greeting' => 'Abonnement bientôt expiré',
        'message' => 'Votre abonnement :plan expirera dans :days jours.',
        'plan' => 'Plan',
        'days' => 'jours',
        'days_remaining' => 'Jours restants',
        'expires_at' => 'Expire le',
        'renew_message' => 'Veuillez renouveler votre abonnement pour continuer à profiter de nos services.',
    ],

    'subscription_expired' => [
        'subject' => 'Votre abonnement :plan a expiré',
        'greeting' => 'Abonnement expiré',
        'message' => 'Votre abonnement :plan a expiré.',
        'plan' => 'Plan',
        'status' => 'Statut',
        'status_expired' => 'Expiré',
        'expired_at' => 'Expiré le',
        'renew_message' => 'Veuillez renouveler votre abonnement pour continuer à profiter de nos services.',
    ],

    'footer' => 'Cet email a été envoyé par CashierKPay.',

];
