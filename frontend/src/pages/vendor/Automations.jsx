import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Card, Empty, Input, Notice, Textarea, Toggle } from '../../components/ui';
import { useAuth } from '../../auth';
import { dateTime } from '../../format';
import './VendorFeatureHeader.css';
import './Automations.css';

const STEP_LABEL = {
  confirm: 'Message 1 — Récapitulatif et confirmation',
  district: 'Message 2 — Quartier',
  landmark: 'Message 3 — Point de repère',
  availability: 'Message 4 — Disponibilité',
  done: 'Message 5 — Confirmation finale',
};

const FEATURES = [
  { key: 'confirmation', title: 'Confirmation de commande', description: 'Récapitulatif, confirmer / modifier / annuler.' },
  { key: 'address_verification_enabled', title: 'Vérification de l’adresse', description: 'Quartier et point de repère.' },
  { key: 'availability_enabled', title: 'Disponibilité du client', description: 'Matin, après-midi, soir.' },
  { key: 'reminders_enabled', title: 'Relance sans réponse', description: 'Relance uniquement si le client n’a pas répondu.' },
];

const HISTORY_LABELS = {
  'automation.updated': 'Paramètres modifiés',
  'automation.message': 'Message automatisé',
  'automation.response': 'Réponse du client',
  'automation.reminder': 'Relance',
};

const RESULT_LABELS = {
  simulated: 'Simulation — aucun envoi réel',
  sent: 'Envoyé par l’API officielle',
  failed: 'Échec d’envoi',
  confirmation_received: 'Confirmation explicite reçue',
  confirmed_by_customer: 'Commande confirmée après réponse du client',
  modification_requested: 'Modification demandée',
  cancelled_by_customer: 'Commande annulée par le client',
  district_saved: 'Quartier enregistré',
  landmark_saved: 'Point de repère enregistré',
  availability_saved: 'Disponibilité enregistrée',
  invalid_address_response: 'Réponse d’adresse à clarifier',
  invalid_availability_response: 'Disponibilité à clarifier',
  address_verification_skipped: 'Vérification de l’adresse désactivée',
  availability_skipped: 'Disponibilité désactivée',
  unrecognized_response: 'Réponse à clarifier',
};

const HISTORY_FIELD_LABELS = {
  is_active: 'Confirmation de commande',
  config: 'Configuration',
  steps: 'Messages',
};

function ScreenHeader({ title, backTo, backLabel }) {
  return (
    <header className="feature-header">
      <Link to={backTo}>‹ {backLabel}</Link>
      <h1>{title}</h1>
    </header>
  );
}

function normalizeScenario(s) {
  return {
    ...s,
    config: {
      address_verification_enabled: true,
      availability_enabled: true,
      reminders_enabled: false,
      reminder_delay_minutes: 120,
      max_reminders: 2,
      ...s.config,
    },
  };
}

function Scenario({ scenario, onSaved }) {
  const [form, setForm] = useState(() => normalizeScenario(scenario));
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState(null);

  useEffect(() => setForm(normalizeScenario(scenario)), [scenario]);

  const save = async (patch) => {
    setBusy(true);
    setNotice(null);
    try {
      const { data } = await api.put(`/automations/${scenario.id}`, patch);
      setForm(normalizeScenario(data));
      setNotice({ tone: 'green', text: 'Enregistré.' });
      onSaved();
    } catch (error) {
      setForm(normalizeScenario(scenario));
      setNotice({ tone: 'red', text: errMsg(error) });
    } finally {
      setBusy(false);
    }
  };

  const setFeature = (key, enabled) => {
    if (key === 'confirmation') {
      setForm((current) => ({ ...current, is_active: enabled }));
      save({ is_active: enabled });
      return;
    }
    setForm((current) => ({ ...current, config: { ...current.config, [key]: enabled } }));
    save({ config: { [key]: enabled } });
  };

  const setConfig = (key, value) => setForm((current) => ({
    ...current,
    config: { ...current.config, [key]: value },
  }));
  const delayHours = Math.max(0.5, (Number(form.config.reminder_delay_minutes) || 120) / 60);

  return (
    <div className="automation-stack">
      {FEATURES.map((feature) => {
        const checked = feature.key === 'confirmation'
          ? form.is_active
          : form.config[feature.key];
        return (
          <Card className="automation-card" key={feature.key}>
            <div className="automation-card-head">
              <div className="automation-copy">
                <h2>{feature.title}</h2>
                <p className="muted sm">{feature.key === 'reminders_enabled'
                  ? `Délai : ${delayHours} h - max : ${form.config.max_reminders}`
                  : feature.description}</p>
              </div>
              <Toggle
                label={`Activer ${feature.title}`}
                checked={!!checked}
                disabled={busy}
                onChange={(enabled) => setFeature(feature.key, enabled)}
              />
            </div>
            {feature.key === 'reminders_enabled' && checked && (
              <form className="automation-reminder-form" onSubmit={(event) => {
                event.preventDefault();
                save({ config: {
                  reminder_delay_minutes: Math.round(Number(delayHours) * 60),
                  max_reminders: Number(form.config.max_reminders),
                } });
              }}>
                <Input
                  id="reminder-delay"
                  label="Délai avant la première relance (heures)"
                  type="number"
                  min="0.5"
                  max="168"
                  step="0.5"
                  value={delayHours}
                  disabled={busy}
                  onChange={(event) => setConfig('reminder_delay_minutes', Math.round(Number(event.target.value) * 60))}
                />
                <Input
                  id="reminder-max"
                  label="Nombre maximal de relances"
                  type="number"
                  min="0"
                  max="5"
                  step="1"
                  value={form.config.max_reminders}
                  disabled={busy}
                  onChange={(event) => setConfig('max_reminders', Number(event.target.value))}
                />
                <Button type="submit" loading={busy}>Enregistrer les limites</Button>
              </form>
            )}
          </Card>
        );
      })}

      {notice && <Notice tone={notice.tone}>{notice.text}</Notice>}

      <Card className="automation-safety">
        <h2>Règles de sécurité</h2>
        <ul>
          <li>Aucune confirmation sans réponse explicite.</li>
          <li>Relances arrêtées si annulée ou confirmée.</li>
          <li>Pas de doublon, historique horodaté.</li>
        </ul>
      </Card>

      <WhatsAppStatus />

      <details className="automation-templates">
        <summary>Personnaliser les messages de confirmation</summary>
        <div className="stack mt">
          <p className="muted sm">Variables disponibles : {'{client} {boutique} {produits} {total}'}</p>
          {form.steps.map((step) => (
            <Textarea
              key={step.key}
              id={`template-${step.key}`}
              label={STEP_LABEL[step.key] || step.key}
              value={step.template}
              disabled={busy}
              onChange={(event) => setForm((current) => ({
                ...current,
                steps: current.steps.map((item) => item.key === step.key ? { ...item, template: event.target.value } : item),
              }))}
            />
          ))}
          <Button
            loading={busy}
            onClick={() => save({ steps: form.steps.map(({ key, template }) => ({ key, template })) })}
          >
            Enregistrer les messages
          </Button>
        </div>
      </details>
    </div>
  );
}

function WhatsAppStatus() {
  const channels = useFetch('/channels');
  const { can } = useAuth();

  return (
    <Card className="whatsapp-status">
      <Async q={channels}>
        {(items) => {
          const whatsapp = items.find((channel) => channel.key === 'whatsapp');
          const connected = whatsapp?.status === 'connected';
          const configured = whatsapp?.has_token && whatsapp?.phone_number_id;
          return (
            <>
              <div className="row between">
                <h2>WhatsApp Business</h2>
                <Badge tone={connected ? 'green' : 'orange'}>{connected ? 'Connecté · API officielle' : 'Non connecté · simulation'}</Badge>
              </div>
              <p className="muted sm">{connected
                ? 'Les messages réels passent par l’API WhatsApp Business officielle configurée.'
                : configured
                  ? 'Mode simulation. Les identifiants sont enregistrés, mais aucun envoi réel ne part tant que WhatsApp n’est pas connecté.'
                  : 'Identifiants API requis. Aucun envoi réel tant qu’ils manquent.'}</p>
              {can('settings.manage') && <Link to="/app/settings?tab=wa" className="whatsapp-settings-link">Configurer WhatsApp Business dans Réglages</Link>}
            </>
          );
        }}
      </Async>
    </Card>
  );
}

function AutomationHistory({ history }) {
  return (
    <Card className="automation-history">
      <h2>Historique des automatisations</h2>
      <Async
        q={history}
        isEmpty={(items) => items.length === 0}
        empty={<Empty title="Aucun événement" text="Les actions exécutées apparaîtront ici." />}
      >
        {(items) => (
          <ul className="timeline">
            {items.map((item) => (
              <li key={item.id}>
                <strong>{HISTORY_LABELS[item.action] || item.action}</strong>
                {item.meta?.step && <span> · {STEP_LABEL[item.meta.step] || item.meta.step}</span>}
                {item.meta?.fields?.length > 0 && <span> · {item.meta.fields.map((field) => HISTORY_FIELD_LABELS[field] || field).join(', ')}</span>}
                {item.meta?.result && <div className="muted sm">{RESULT_LABELS[item.meta.result] || item.meta.result}</div>}
                <div className="muted sm">{dateTime(item.created_at)}{item.user?.name ? ` · ${item.user.name}` : ' · automatique'}</div>
              </li>
            ))}
          </ul>
        )}
      </Async>
    </Card>
  );
}

export default function Automations() {
  const scenarios = useFetch('/automations');
  const history = useFetch('/automations/history');

  return (
    <>
      <ScreenHeader title="Automatisations" backTo="/app/settings" backLabel="Réglages" />
      <Async q={scenarios} isEmpty={(items) => items.length === 0} empty={<Empty title="Aucun scénario" />}>
        {(items) => {
          const scenario = items.find((item) => item.key === 'confirmation') || items[0];
          return <Scenario scenario={scenario} onSaved={() => { scenarios.reload(); history.reload(); }} />;
        }}
      </Async>
      <AutomationHistory history={history} />
    </>
  );
}
