import { Card, LinkButton } from '../../components/ui';

const LIST = [
  ['Commandes multicanal', 'Saisie manuelle, WhatsApp, Facebook, Instagram, TikTok : la source de chaque commande est enregistrée. Seul WhatsApp (API officielle) envoie des messages ; les autres canaux servent à identifier l’origine.'],
  ['Assistant de confirmation', 'Scénario configurable : récapitulatif, adresse, point de repère, disponibilité. Relances limitées, historique horodaté, prise en main manuelle.'],
  ['Analyse de risque', 'Trois niveaux, critères configurables, validation humaine. Aucun client n’est qualifié de fraudeur sur la base d’un seul échec.'],
  ['Livreurs', 'Accès limité à leurs livraisons, appel du client, déclaration d’absence, mauvaise adresse ou refus, preuve par code OTP.'],
  ['Équipe et permissions', 'Ajoutez des gestionnaires et choisissez précisément ce qu’ils peuvent faire.'],
  ['Tableau de bord', 'Jour, semaine, mois. Commandes récupérées (mesuré) et pertes évitées (estimation, clairement indiquée).'],
];
export default function Features() {
  return (
    <>
      <h1>Fonctionnalités</h1>
      <div className="grid g2 stack-m mt">{LIST.map(([t, d]) => <Card key={t}><h3>{t}</h3><p className="muted">{d}</p></Card>)}</div>
      <div className="mt"><LinkButton to="/inscription" variant="success">Créer mon compte</LinkButton></div>
    </>
  );
}
