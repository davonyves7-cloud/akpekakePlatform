export const CONFIRMATION = {
  pending: ['En attente', 'gray'], message_sent: ['Message envoyé', 'blue'], awaiting_reply: ['En attente de réponse', 'blue'],
  confirmed: ['Confirmée', 'green'], to_verify: ['À vérifier', 'orange'], cancelled: ['Annulée', 'red'], expired: ['Expirée', 'red'],
};
export const DELIVERY = {
  not_prepared: ['Non préparée', 'gray'], ready: ['Prête', 'blue'], assigned: ['Affectée', 'blue'], out_for_delivery: ['En cours de livraison', 'blue'],
  delivered: ['Livrée', 'green'], failed: ['Échec de livraison', 'red'], returned: ['Retour vendeur', 'orange'],
};
export const RISK = { low: ['Risque faible', 'green'], medium: ['Risque moyen', 'orange'], high: ['Risque élevé', 'red'] };
export const CHANNELS = { manual: 'Saisie manuelle', whatsapp: 'WhatsApp', facebook: 'Facebook', instagram: 'Instagram', tiktok: 'TikTok', form: 'Formulaire externe', api: 'API' };
export const AVAILABILITY = { morning: 'Matin', afternoon: 'Après-midi', evening: 'Soir', other: 'Autre moment' };
export const FAILURE = {
  courier_absent: 'Absence du livreur',
  bad_address: 'Mauvaise adresse',
  absent: 'Client absent',
  refused: 'Refus de livraison',
  loading_problem: 'Problème de chargement',
  other: 'Autre incident',
};
export const PAYMENT = { pending: ['En attente', 'orange'], paid: ['Payé', 'green'], failed: ['Échoué', 'red'], expired: ['Expiré', 'gray'], refunded: ['Remboursé', 'blue'] };
export const MSG_STATUS = { queued: 'En file', sent: 'Envoyé', delivered: 'Distribué', read: 'Lu', failed: 'Échec', simulated: 'Simulé', received: 'Reçu' };
