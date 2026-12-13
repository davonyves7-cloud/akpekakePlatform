import { Link } from 'react-router-dom';
import { CheckCircle2, ShieldAlert, Truck, BarChart3 } from 'lucide-react';
import { LinkButton, Card } from '../../components/ui';

export const FEATURES = [
  { icon: CheckCircle2, t: 'Confirmation automatique', d: 'Le client confirme, donne son quartier, son point de repère et sa disponibilité. Rien n’est « confirmé » sans sa réponse explicite.' },
  { icon: ShieldAlert, t: 'Risques expliqués', d: 'Numéro incomplet, adresse imprécise, pas de réponse : chaque alerte a une raison claire et vous gardez la décision finale.' },
  { icon: Truck, t: 'Livreurs et preuve de livraison', d: 'Chaque livreur ne voit que ses livraisons. La livraison est validée avec un code OTP donné par le client.' },
  { icon: BarChart3, t: 'Chiffres fiables', d: 'Statistiques calculées depuis vos données. Les mesures et les estimations sont toujours distinguées.' },
];

export default function Landing() {
  return (
    <>
      <section className="hero">
        <h1>Moins de livraisons échouées. Plus de commandes confirmées.</h1>
        <p>AKPEKAKA aide les vendeurs de Lomé et du Togo à confirmer, vérifier et suivre leurs commandes WhatsApp, Facebook, Instagram et TikTok depuis leur téléphone.</p>
        <div className="row mt"><LinkButton to="/inscription" variant="success" className="btn-lg">Essayer gratuitement</LinkButton><LinkButton to="/tarifs" variant="outline" className="btn-lg">Voir les tarifs</LinkButton></div>
        <p className="muted mt">AKPEKAKA est un logiciel : nous ne fournissons ni livreurs, ni transport.</p>
      </section>
      <div className="grid g2 stack-m">{FEATURES.map((f) => (
        <Card key={f.t}><f.icon aria-hidden="true" /><h3>{f.t}</h3><p className="muted">{f.d}</p></Card>
      ))}</div>
      <p className="mt"><Link to="/fonctionnalites">Découvrir toutes les fonctionnalités →</Link></p>
    </>
  );
}
