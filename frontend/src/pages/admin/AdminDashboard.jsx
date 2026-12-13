import { useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Card, Empty, LinkButton, Notice, PageHeader } from '../../components/ui';
import { dateTime } from '../../format';

const ACTION_LABELS = {
  'auth.failed': 'Connexion échouée',
  'auth.login': 'Connexion réussie',
  'auth.logout': 'Déconnexion',
  'security.access_denied': 'Accès refusé',
  'admin.business_suspended': 'Boutique suspendue',
  'admin.business_active': 'Boutique réactivée',
  'admin.payment_recorded': 'Paiement enregistré',
};

function actionLabel(action) {
  return ACTION_LABELS[action] || action.replaceAll('_', ' ').replaceAll('.', ' · ');
}

export default function AdminDashboard() {
  const stats = useFetch('/admin/stats');
  const businesses = useFetch('/admin/businesses', { page: 1 });
  const services = useFetch('/admin/services');
  const logs = useFetch('/admin/logs', { page: 1, per_page: 4 });
  const [message, setMessage] = useState(null);
  const [busy, setBusy] = useState(null);

  const toggleBusiness = async (business) => {
    const status = business.status === 'active' ? 'suspended' : 'active';
    const label = status === 'active' ? 'réactiver' : 'suspendre';
    if (!window.confirm(`Confirmer la demande pour ${label} ${business.name} ?`)) return;
    setBusy(business.id);
    setMessage(null);
    try {
      await api.put(`/admin/businesses/${business.id}/status`, { status });
      setMessage({ tone: 'green', text: status === 'active' ? 'Boutique réactivée.' : 'Boutique suspendue.' });
      businesses.reload();
      stats.reload();
    } catch (error) {
      setMessage({ tone: 'red', text: errMsg(error) });
    } finally {
      setBusy(null);
    }
  };

  return (
    <>
      <PageHeader title="Vue générale" subtitle="Suivi de la plateforme ORDERPILOT." />
      {message && <Notice tone={message.tone}>{message.text}</Notice>}

      <Async q={stats}>
        {(data) => (
          <div className="grid g2 admin-overview-stats">
            <Card className="kpi"><div className="l">Vendeurs actifs</div><div className="v">{data.active_businesses}</div></Card>
            <Card className="kpi"><div className="l">Abonnements payés</div><div className="v">{data.paid_subscriptions}</div></Card>
          </div>
        )}
      </Async>

      <Card className="mt">
        <div className="row between">
          <div><h2>Vendeurs</h2><p className="muted sm">État du compte et offre active.</p></div>
          <LinkButton to="/admin/vendeurs" variant="outline">Gérer</LinkButton>
        </div>
        <Async q={businesses} isEmpty={(data) => data.data.length === 0} empty={<Empty title="Aucun vendeur enregistré" />}>
          {(data) => (
            <div className="stack admin-business-list">
              {data.data.slice(0, 4).map((business) => (
                <article className="admin-business-row" key={business.id}>
                  <div className="admin-business-info">
                    <strong>{business.name}</strong>
                    <span className="muted sm">{business.plan || 'Aucun abonnement actif'} · {business.owner?.name || 'Propriétaire non renseigné'}</span>
                  </div>
                  <Badge tone={business.status === 'active' ? 'green' : 'red'}>{business.status === 'active' ? 'Actif' : 'Suspendu'}</Badge>
                  <Button
                    variant={business.status === 'active' ? 'danger' : 'outline'}
                    loading={busy === business.id}
                    onClick={() => toggleBusiness(business)}
                  >
                    {business.status === 'active' ? 'Suspendre' : 'Réactiver'}
                  </Button>
                </article>
              ))}
            </div>
          )}
        </Async>
      </Card>

      <div className="grid g2 mt admin-overview-sections">
        <Card>
          <h2>Confidentialité</h2>
          <p>Les conversations et les données clients restent privées. L’administration n’accède pas aux échanges des boutiques.</p>
          <p className="muted sm">Les statistiques d’ensemble sont limitées à des compteurs et à l’état technique des connexions.</p>
        </Card>
        <Card>
          <div className="row between">
            <div><h2>Services externes</h2><p className="muted sm">État de configuration; aucun secret n’est affiché.</p></div>
            <Link to="/admin/services">Configurer</Link>
          </div>
          <Async q={services}>
            {(items) => (
              <div className="stack admin-service-list">
                {items.filter((service) => ['whatsapp_app_secret', 'mobile_money'].includes(service.key)).map((service) => (
                  <div className="row between" key={service.key}>
                    <span>{service.key === 'whatsapp_app_secret' ? 'Secret WhatsApp Meta' : 'Mobile Money (Flooz / TMoney)'}</span>
                    <Badge tone={service.configured ? 'green' : 'orange'}>
                      {service.configured ? 'Configuré' : service.message ? 'Indisponible' : 'À configurer'}
                    </Badge>
                  </div>
                ))}
                {items.find((service) => service.key === 'mobile_money')?.message && (
                  <p className="muted sm">{items.find((service) => service.key === 'mobile_money').message}</p>
                )}
              </div>
            )}
          </Async>
        </Card>
      </div>

      <Card className="mt">
        <div className="row between">
          <div><h2>Journaux de sécurité</h2><p className="muted sm">Connexions, accès refusés et actions sensibles.</p></div>
          <LinkButton to="/admin/journaux" variant="outline">Tout voir</LinkButton>
        </div>
        <Async q={logs} isEmpty={(data) => data.data.length === 0} empty={<Empty title="Aucun événement enregistré" />}>
          {(data) => (
            <ul className="admin-log-list">
              {data.data.map((log) => (
                <li key={log.id}>
                  <span><strong>{actionLabel(log.action)}</strong><small>{log.user?.email || 'Utilisateur inconnu'}</small></span>
                  <time dateTime={log.created_at}>{dateTime(log.created_at)}</time>
                </li>
              ))}
            </ul>
          )}
        </Async>
      </Card>
    </>
  );
}
