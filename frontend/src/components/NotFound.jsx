import { LinkButton } from './ui';

export function EmptyNotFound() {
  return (<div className="state" style={{ minHeight: '60vh' }}><h1>Page introuvable</h1><p className="muted">Cette adresse n’existe pas.</p><LinkButton to="/">Retour à l’accueil</LinkButton></div>);
}
