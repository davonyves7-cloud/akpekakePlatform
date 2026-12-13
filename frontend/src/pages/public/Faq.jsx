import { Card } from '../../components/ui';

const Q = [
  ['Faut-il avoir des livreurs ?', 'Non. AKPEKAKA est un logiciel. Vous pouvez utiliser vos propres livreurs, ajoutés dans l’application.'],
  ['Les messages WhatsApp sont-ils réellement envoyés ?', 'Seulement si vous connectez votre numéro via l’API officielle WhatsApp Business. Sinon l’application fonctionne en mode simulation, clairement indiqué, sans aucun envoi.'],
  ['Une commande est-elle confirmée automatiquement ?', 'Non. Elle ne passe à « Confirmée » qu’après la réponse explicite du client (ou votre validation manuelle).'],
  ['Mes données sont-elles séparées de celles des autres vendeurs ?', 'Oui. Chaque boutique a ses données isolées, et l’administrateur de la plateforme n’a pas accès au contenu de vos conversations.'],
  ['Comment payer mon abonnement ?', 'Par Mobile Money dès que le prestataire est activé ; en attendant, le paiement est enregistré manuellement par l’équipe.'],
  ['Que se passe-t-il si mon abonnement expire ?', 'Vos données sont conservées et restent consultables, mais l’application passe en lecture seule jusqu’au renouvellement.'],
];
export default function Faq() {
  return (
    <>
      <h1>Questions fréquentes</h1>
      <div className="stack mt">{Q.map(([q, a]) => <Card key={q}><details><summary><strong>{q}</strong></summary><p className="muted mt">{a}</p></details></Card>)}</div>
    </>
  );
}
