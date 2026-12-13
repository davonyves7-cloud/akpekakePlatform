import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { vi } from 'vitest';

vi.mock('../api', async () => {
  const actual = await vi.importActual('../api');
  return { ...actual, default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() } };
});
import api from '../api';
import { AuthProvider } from '../auth';
import RequireRole from '../components/Guards';
import Login from '../pages/public/Login';
import Pricing from '../pages/public/Pricing';
import AdminDashboard from '../pages/admin/AdminDashboard';
import AdminSubscriptions from '../pages/admin/AdminSubscriptions';
import Automations from '../pages/vendor/Automations';
import Couriers from '../pages/vendor/Couriers';
import Settings from '../pages/vendor/Settings';
import Subscription from '../pages/vendor/Subscription';
import { money, phoneIncomplete } from '../format';

const wrap = (ui, path = '/') => render(<MemoryRouter initialEntries={[path]}><AuthProvider>{ui}</AuthProvider></MemoryRouter>);

beforeEach(() => { localStorage.clear(); vi.clearAllMocks(); });

test('format : FCFA et numéro incomplet', () => {
  expect(money(15000)).toMatch(/15\s?000 FCFA/);
  expect(phoneIncomplete('9012')).toBe(true);
  expect(phoneIncomplete('90 12 34 56')).toBe(false);
});

test('tarifs : affiche les quatre offres, la recommandation, la FAQ et les routes publiques', async () => {
  api.get.mockResolvedValue({ data: [
    { slug: 'decouverte', name: 'Découverte', description: 'Commandes manuelles, limitées', price_xof: 0, duration_days: 30 },
    { slug: 'starter', name: 'Starter', description: 'Assistant de confirmation, stats', price_xof: 5000, duration_days: 30 },
    { slug: 'business', name: 'Business', description: 'Automatisations, livreurs, rapports', price_xof: 10000, duration_days: 30 },
    { slug: 'equipe', name: 'Équipe', description: 'Multi-utilisateurs, permissions', price_xof: 15000, duration_days: 30 },
  ] });
  const { container } = wrap(<Pricing />, '/tarifs');

  expect(await screen.findByText('Commandes manuelles, limitées')).toBeInTheDocument();
  expect(container.querySelectorAll('.pricing-card')).toHaveLength(4);
  expect(Array.from(container.querySelectorAll('.pricing-price'), (price) => price.textContent.replace(/\s+/g, ' ')))
    .toEqual(['0 FCFA', '5 000 FCFA/mois', '10 000 FCFA/mois', '15 000 FCFA/mois']);
  expect(screen.getByText('Conseillé')).toBeInTheDocument();
  expect(screen.getByText('Faut-il des livreurs ?')).toBeInTheDocument();
  expect(screen.getByText('Les messages sont-ils réels ?')).toBeInTheDocument();
  expect(screen.getByRole('link', { name: '‹ Accueil' })).toHaveAttribute('href', '/');
  expect(screen.getByRole('link', { name: 'Créer mon compte' })).toHaveAttribute('href', '/inscription');
});

test('automatisations : affiche les quatre interrupteurs, le mode simulation et les règles', async () => {
  const scenario = {
    id: 8,
    key: 'confirmation',
    name: 'Confirmation de commande',
    is_active: true,
    config: { reminder_delay_minutes: 120, max_reminders: 2 },
    steps: [],
  };
  api.get.mockImplementation((url) => Promise.resolve({ data:
    url === '/automations' ? [scenario]
      : url === '/channels' ? [{ key: 'whatsapp', status: 'simulation' }]
        : [],
  }));
  api.put.mockResolvedValue({ data: scenario });

  wrap(<Automations />, '/app/automations');

  expect(await screen.findByRole('heading', { name: 'Automatisations' })).toBeInTheDocument();
  expect(screen.getByRole('switch', { name: 'Activer Confirmation de commande' })).toBeInTheDocument();
  expect(screen.getByRole('switch', { name: 'Activer Vérification de l’adresse' })).toBeInTheDocument();
  expect(screen.getByRole('switch', { name: 'Activer Disponibilité du client' })).toBeInTheDocument();
  expect(screen.getByRole('switch', { name: 'Activer Relance sans réponse' })).toHaveAttribute('aria-checked', 'false');
  expect(screen.queryByLabelText('Délai avant la première relance (heures)')).not.toBeInTheDocument();
  expect(screen.getByText('Aucune confirmation sans réponse explicite.')).toBeInTheDocument();
  expect(await screen.findByText('Non connecté · simulation')).toBeInTheDocument();

  await userEvent.click(screen.getByRole('switch', { name: 'Activer Vérification de l’adresse' }));
  await waitFor(() => expect(api.put).toHaveBeenCalledWith('/automations/8', {
    config: { address_verification_enabled: false },
  }));
});

test('livreurs : attribue une commande confirmée depuis la fiche du livreur', async () => {
  api.get.mockImplementation((url) => Promise.resolve({ data:
    url === '/couriers' ? [{
      id: 2, name: 'Kossi', phone: '+22891000000', is_active: true, active_deliveries: 0,
    }]
      : url === '/couriers/incidents' ? []
        : [{
          id: 19, reference: 'OP-19', customer_name: 'Ama', customer_phone: '+22890000000',
          district: 'Tokoin', landmark: 'Pharmacie', address: 'Rue 2', amount_due: 12000,
          delivery_status: 'ready',
        }],
  }));
  api.post.mockResolvedValue({ data: { id: 12 } });

  wrap(<Couriers />, '/app/couriers');

  expect(await screen.findByText('Kossi')).toBeInTheDocument();
  await userEvent.click(screen.getByRole('button', { name: 'Attribuer' }));
  await screen.findByRole('heading', { name: 'Attribuer une livraison' });
  await userEvent.selectOptions(await screen.findByLabelText('Commande à livrer'), '19');
  await userEvent.click(screen.getByRole('button', { name: 'Confirmer l’attribution' }));

  await waitFor(() => expect(api.post).toHaveBeenCalledWith('/orders/19/assign', { courier_id: 2 }));
  expect(await screen.findByText('Livraison attribuée.')).toBeInTheDocument();
});

test('réglages : ouvre directement l’onglet WhatsApp par son paramètre de route', () => {
  wrap(<Settings />, '/app/settings?tab=wa');
  expect(screen.getByRole('tab', { name: 'WhatsApp' })).toHaveAttribute('aria-selected', 'true');
});

test('abonnements admin : envoie une activation manuelle sans paiement', async () => {
  api.get.mockImplementation((url) => Promise.resolve({ data: url === '/admin/subscriptions' ? {
    data: [{
      business_id: 12, business: 'Boutique test', business_slug: 'boutique-test', owner: 'Owner',
      owner_email: 'owner@test.t', business_status: 'active', subscription_status: 'pending',
      activation_type: 'none', plan: null, plan_id: null, starts_at: null, ends_at: null,
    }],
    current_page: 1,
    last_page: 1,
  } : [{
    id: 3, slug: 'business', name: 'Business', description: 'Rapports et livreurs',
    price_xof: 10000, duration_days: 30, is_active: true,
  }] }));
  api.post.mockResolvedValue({ data: {} });

  wrap(<AdminSubscriptions />);
  await screen.findByText('Boutique test');
  await userEvent.click(screen.getByRole('button', { name: 'Activer manuellement' }));
  await userEvent.selectOptions(screen.getByLabelText('Forfait'), '3');
  await userEvent.click(screen.getByRole('button', { name: /confirmer l’activation/i }));

  await waitFor(() => expect(api.post).toHaveBeenCalledWith('/admin/businesses/12/subscription-activation', {
    action: 'activate',
    duration_days: 30,
    reason: 'trial',
    reason_details: null,
    comment: null,
    plan_id: 3,
  }));
  expect(await screen.findByText('Forfait activé manuellement.')).toBeInTheDocument();
});

test('abonnement vendeur : affiche l’état réel et ne lance pas un paiement non configuré', async () => {
  api.get.mockImplementation((url) => Promise.resolve({ data:
    url === '/subscription' ? {
      subscription: {
        plan: { name: 'Starter', price_xof: 5000, duration_days: 30 },
        starts_at: '2025-01-01T00:00:00Z',
        ends_at: '2025-01-31T00:00:00Z',
        activation_type: 'paid',
      },
      active: true,
      subscription_status: 'active',
      business_status: 'active',
      mobile_money_available: false,
      payments: {
        data: [{ id: 8, plan: { name: 'Starter' }, amount: 5000, provider: 'manual', status: 'paid', paid_at: '2025-01-01T00:00:00Z' }],
        current_page: 1,
        last_page: 1,
      },
    } : [{
      id: 2, name: 'Starter', price_xof: 5000, duration_days: 30,
    }],
  }));
  wrap(<Subscription />);

  expect(await screen.findByRole('heading', { name: 'Starter' })).toBeInTheDocument();
  expect(screen.getByText('Actif')).toBeInTheDocument();
  expect(screen.getByText('Paiement enregistré')).toBeInTheDocument();
  expect(screen.getByText(/Aucun prestataire Mobile Money/)).toBeInTheDocument();
  expect(screen.getByRole('button', { name: 'Payer avec Flooz' })).toBeDisabled();
  await userEvent.click(screen.getByRole('button', { name: 'Payer avec Flooz' }));
  expect(api.post).not.toHaveBeenCalledWith('/subscription/checkout', expect.anything());
});

test('tableau de bord admin : présente les compteurs requis et les actions vendeurs', async () => {
  api.get.mockImplementation((url) => Promise.resolve({ data:
    url === '/admin/stats' ? { active_businesses: 6, paid_subscriptions: 3 }
      : url === '/admin/businesses' ? { data: [{
        id: 12, name: 'Boutique test', status: 'active', plan: 'Business', owner: { name: 'Afi' },
      }] }
        : url === '/admin/services' ? [
          { key: 'whatsapp_app_secret', configured: false },
          { key: 'mobile_money', configured: false, message: 'Aucun adaptateur de paiement Mobile Money n’est disponible.' },
        ]
          : { data: [{ id: 4, action: 'auth.failed', user: { email: 'owner@test.t' }, created_at: '2025-01-01T00:00:00Z' }] },
  }));
  api.put.mockResolvedValue({ data: {} });
  vi.spyOn(window, 'confirm').mockReturnValue(true);
  wrap(<AdminDashboard />);

  expect(await screen.findByText('6')).toBeInTheDocument();
  expect(screen.getByText('Abonnements payés')).toBeInTheDocument();
  expect(screen.getByText('Boutique test')).toBeInTheDocument();
  expect(screen.getByText('Confidentialité')).toBeInTheDocument();
  expect(screen.getByText('Journaux de sécurité')).toBeInTheDocument();
  expect(screen.getByText('Connexion échouée')).toBeInTheDocument();
  await userEvent.click(screen.getByRole('button', { name: 'Suspendre' }));
  await waitFor(() => expect(api.put).toHaveBeenCalledWith('/admin/businesses/12/status', { status: 'suspended' }));
  vi.restoreAllMocks();
});

test('connexion : affiche le message d’erreur du serveur', async () => {
  api.post.mockRejectedValue({ response: { status: 422, data: { message: 'Email ou mot de passe incorrect.' } } });
  wrap(<Login />);
  await userEvent.type(screen.getByLabelText('Email'), 'a@b.co');
  await userEvent.type(screen.getByLabelText('Mot de passe'), 'xxxxxxxx');
  await userEvent.click(screen.getByRole('button', { name: /se connecter/i }));
  expect(await screen.findByRole('alert')).toHaveTextContent('Email ou mot de passe incorrect.');
});

test('connexion réussie : redirige un livreur vers son espace', async () => {
  api.post.mockResolvedValue({ data: { token: 't', user: { id: 1, name: 'L', role: 'courier' }, permissions: [] } });
  wrap(<Routes><Route path="/" element={<Login />} /><Route path="/livreur" element={<p>ESPACE LIVREUR</p>} /></Routes>);
  await userEvent.type(screen.getByLabelText('Email'), 'l@b.co');
  await userEvent.type(screen.getByLabelText('Mot de passe'), 'xxxxxxxx');
  await userEvent.click(screen.getByRole('button', { name: /se connecter/i }));
  expect(await screen.findByText('ESPACE LIVREUR')).toBeInTheDocument();
  expect(localStorage.getItem('ak_token')).toBe('t');
});

test('garde de rôle : un livreur ne peut pas ouvrir l’espace vendeur', async () => {
  localStorage.setItem('ak_token', 't');
  api.get.mockResolvedValue({ data: { user: { id: 1, role: 'courier', name: 'L' }, permissions: [] } });
  wrap(<Routes>
    <Route path="/app" element={<RequireRole roles={['owner', 'manager']}><p>ESPACE VENDEUR</p></RequireRole>} />
    <Route path="/livreur" element={<p>ESPACE LIVREUR</p>} /></Routes>, '/app');
  await waitFor(() => expect(screen.getByText('ESPACE LIVREUR')).toBeInTheDocument());
  expect(screen.queryByText('ESPACE VENDEUR')).not.toBeInTheDocument();
});

test('garde de rôle : visiteur anonyme renvoyé vers la connexion', async () => {
  wrap(<Routes><Route path="/app" element={<RequireRole roles={['owner']}><p>PRIVÉ</p></RequireRole>} /><Route path="/connexion" element={<p>PAGE CONNEXION</p>} /></Routes>, '/app');
  expect(await screen.findByText('PAGE CONNEXION')).toBeInTheDocument();
});
