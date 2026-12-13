import { Link } from 'react-router-dom';
import { Async, Badge, Card, LinkButton } from '../../components/ui';
import useFetch from '../../useFetch';
import { money } from '../../format';
import './Pricing.css';

const OFFERS = [
  { slug: 'decouverte' },
  { slug: 'starter' },
  { slug: 'business', recommended: true },
  { slug: 'equipe' },
];

const FAQ = [
  ['Faut-il des livreurs ?', 'Non, ORDERPILOT est un logiciel, pas un service de transport.'],
  ['Les messages sont-ils réels ?', "Seulement via l'API WhatsApp officielle configurée."],
];

export default function Pricing() {
  const q = useFetch('/public/plans');

  return (
    <div className="pricing-page">
      <header className="pricing-header">
        <Link className="pricing-home" to="/">‹ Accueil</Link>
        <h1>Tarifs</h1>
        <p>Prix indicatifs en FCFA, modifiables par l'admin</p>
      </header>

      <Async q={q}>{(plans) => (
        <div className="pricing-grid">
          {OFFERS.map((offer) => {
            const plan = plans.find((item) => item.slug === offer.slug);
            if (!plan) return null;

            return (
              <Card
                key={offer.slug}
                className={`pricing-card${offer.recommended ? ' pricing-card-recommended' : ''}`}
              >
                <div className="pricing-info">
                  <div className="pricing-name">
                    <h2>{plan.name}</h2>
                    {offer.recommended && <Badge tone="green">Conseillé</Badge>}
                  </div>
                  <p className="muted">{plan.description}</p>
                </div>
                <p className="pricing-price">
                  {money(plan.price_xof)}{plan.price_xof > 0 && <span>{plan.duration_days === 30 ? '/mois' : `/${plan.duration_days} jours`}</span>}
                </p>
              </Card>
            );
          })}
        </div>
      )}</Async>

      <p className="pricing-payment">
        Paiement Mobile Money (Flooz, TMoney) selon disponibilité des prestataires.
      </p>

      <div className="pricing-action">
        <LinkButton to="/inscription" variant="success" className="btn-lg">
          Créer mon compte
        </LinkButton>
      </div>

      <section className="pricing-faq" aria-labelledby="pricing-faq-title">
        <h2 id="pricing-faq-title">FAQ</h2>
        <div className="pricing-faq-grid">
          {FAQ.map(([question, answer]) => (
            <Card key={question} className="pricing-faq-card">
              <h3>{question}</h3>
              <p className="muted">{answer}</p>
            </Card>
          ))}
        </div>
      </section>
    </div>
  );
}
