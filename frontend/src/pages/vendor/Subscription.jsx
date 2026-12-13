import { useState } from 'react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Card, Notice, PageHeader, Pager, Select, StatusBadge } from '../../components/ui';
import { PAYMENT } from '../../labels';
import { dateTime, money } from '../../format';

const SUBSCRIPTION_STATUS = {
  active: ['Actif', 'green'],
  expired: ['Expiré', 'red'],
  pending: ['En attente', 'orange'],
  cancelled: ['Annulé', 'gray'],
  none: ['Aucun abonnement', 'gray'],
};

const ACTIVATION_TYPE = {
  paid: 'Paiement enregistré',
  manual: 'Activation manuelle',
  registration: 'Offre d’inscription',
};
const PROVIDER_LABELS = { flooz: 'Flooz', tmoney: 'TMoney', manual: 'Règlement manuel' };

export default function Subscription() {
  const [page, setPage] = useState(1);
  const [planId, setPlanId] = useState('');
  const [provider, setProvider] = useState('flooz');
  const [msg, setMsg] = useState(null);
  const [busy, setBusy] = useState(false);
  const cur = useFetch('/subscription', { page });
  const plans = useFetch('/plans');

  const pay = async (plan) => {
    if (!cur.data?.mobile_money_available || !plan) return;
    setBusy(true);
    setMsg(null);
    try {
      await api.post('/subscription/checkout', { plan_id: plan.id, provider });
      setMsg({ tone: 'blue', text: 'La demande de paiement a été transmise au prestataire.' });
    } catch (error) {
      setMsg({ tone: 'orange', text: errMsg(error) });
    } finally {
      setBusy(false);
    }
  };

  return (
    <>
      <PageHeader title="Mon abonnement" subtitle="Votre offre, son statut et l’historique des paiements." />
      {msg && <Notice tone={msg.tone}>{msg.text}</Notice>}
      <Async q={cur}>
        {(data) => {
          const subscription = data.subscription;
          const [statusLabel, statusTone] = SUBSCRIPTION_STATUS[data.subscription_status] || ['—', 'gray'];
          return (
            <div className="subscription-page">
              <Card>
                <div className="row between subscription-heading">
                  <div>
                    <p className="muted sm">Offre actuelle</p>
                    <h2>{subscription?.plan?.name || 'Aucun abonnement'}</h2>
                    <p className="muted">
                      {subscription?.plan?.price_xof != null ? money(subscription.plan.price_xof) : 'Aucune offre active'}
                      {subscription?.plan?.price_xof > 0 ? ' / période' : ''}
                    </p>
                  </div>
                  <Badge tone={statusTone}>{statusLabel}</Badge>
                </div>
                <div className="grid g3 stack-m subscription-details">
                  <div><span className="muted sm">Début</span><strong>{dateTime(subscription?.starts_at)}</strong></div>
                  <div><span className="muted sm">Expiration</span><strong>{subscription?.ends_at ? dateTime(subscription.ends_at) : subscription ? 'Sans date de fin' : '—'}</strong></div>
                  <div><span className="muted sm">Activation</span><strong>{ACTIVATION_TYPE[subscription?.activation_type] || '—'}</strong></div>
                </div>
              </Card>

              <Notice tone={data.mobile_money_available ? 'green' : 'orange'}>
                {data.mobile_money_available
                  ? 'Le paiement Mobile Money est disponible.'
                  : 'Aucun prestataire Mobile Money n’est actuellement intégré. Aucun paiement ne sera simulé; demandez une activation à l’administrateur après règlement.'}
              </Notice>

              <Async
                q={plans}
                isEmpty={(items) => items.filter((plan) => plan.price_xof > 0).length === 0}
                empty={<Notice tone="orange">Aucune offre payante active n’est disponible.</Notice>}
              >
                {(items) => {
                  const paidPlans = items.filter((plan) => plan.price_xof > 0);
                  const selectedPlan = paidPlans.find((plan) => String(plan.id) === planId) || paidPlans[0];
                  return (
                    <Card className="subscription-checkout">
                      <h2>Renouveler ou changer d’offre</h2>
                      <p className="muted sm">Le montant affiché est indicatif. Le compte ne sera activé qu’après confirmation réelle du paiement.</p>
                      <div className="grid g2 stack-m mt">
                        <Select id="subscription-plan" label="Offre" value={selectedPlan?.id || ''} onChange={(event) => setPlanId(event.target.value)}>
                          {paidPlans.map((plan) => <option key={plan.id} value={plan.id}>{plan.name} — {money(plan.price_xof)}</option>)}
                        </Select>
                        <Select id="subscription-provider" label="Moyen de paiement" value={provider} onChange={(event) => setProvider(event.target.value)}>
                          <option value="flooz">Flooz</option>
                          <option value="tmoney">TMoney</option>
                        </Select>
                      </div>
                      <p className="subscription-amount">Montant : <strong>{selectedPlan ? money(selectedPlan.price_xof) : '—'}</strong></p>
                      <Button
                        variant="success"
                        className="btn-block btn-lg"
                        disabled={!data.mobile_money_available || !selectedPlan}
                        loading={busy}
                        onClick={() => pay(selectedPlan)}
                      >
                        Payer avec {provider === 'flooz' ? 'Flooz' : 'TMoney'}
                      </Button>
                    </Card>
                  );
                }}
              </Async>

              <Card className="mt">
                <h2>Historique des paiements</h2>
                {data.payments.data.length === 0 ? (
                  <p className="muted">Aucun paiement enregistré.</p>
                ) : (
                  <>
                    <div className="stack subscription-payments">
                      {data.payments.data.map((payment) => (
                        <article className="subscription-payment" key={payment.id}>
                          <div>
                            <strong>{payment.plan?.name || 'Offre'}</strong>
                            <p className="muted sm">{dateTime(payment.paid_at || payment.created_at)} · {PROVIDER_LABELS[payment.provider] || payment.provider || '—'}</p>
                          </div>
                          <div className="subscription-payment-meta">
                            <strong>{money(payment.amount)}</strong>
                            <StatusBadge map={PAYMENT} value={payment.status} />
                          </div>
                        </article>
                      ))}
                    </div>
                    <Pager page={data.payments.current_page} last={data.payments.last_page} onChange={setPage} />
                  </>
                )}
              </Card>
            </div>
          );
        }}
      </Async>
    </>
  );
}
