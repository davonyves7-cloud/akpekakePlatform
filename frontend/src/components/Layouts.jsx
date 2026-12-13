import { useState } from 'react';
import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import { Bell, LayoutDashboard, ShoppingBag, Users, Package, Truck, MessageSquare, Zap, BarChart3, CreditCard, Settings, UserCog, Menu, LogOut,
  Plus, Building2, Receipt, ScrollText, Plug, Layers, Home, History, ShieldCheck, LifeBuoy, Repeat, MessagesSquare } from 'lucide-react';
import { useAuth } from '../auth';
import useFetch from '../useFetch';
import { Button, LinkButton, Notice } from './ui';

const ICON = 20;
const VENDOR_NAV = [
  { to: '/app', end: true, label: 'Accueil', icon: LayoutDashboard, perm: 'orders.view' },
  { to: '/app/orders', label: 'Commandes', icon: ShoppingBag, perm: 'orders.view' },
  { to: '/app/deliveries', label: 'Livraisons', icon: Truck, perm: 'deliveries.manage' },
  { to: '/app/conversations', label: 'Conversations', icon: MessageSquare, perm: 'conversations.manage' },
  { to: '/app/customers', label: 'Clients', icon: Users, perm: 'customers.manage' },
  { to: '/app/products', label: 'Produits', icon: Package, perm: 'products.manage' },
  { to: '/app/couriers', label: 'Livreurs', icon: UserCog, perm: 'couriers.manage' },
  { to: '/app/automations', label: 'Automatisations', icon: Zap, perm: 'automations.manage' },
  { to: '/app/reports', label: 'Rapports', icon: BarChart3, perm: 'reports.view' },
  { to: '/app/claims', label: 'Réclamations', icon: LifeBuoy, perm: 'settings.manage' },
  { to: '/app/team', label: 'Équipe', icon: ShieldCheck, ownerOnly: true },
  { to: '/app/subscription', label: 'Abonnement', icon: CreditCard, ownerOnly: true },
  { to: '/app/settings', label: 'Paramètres', icon: Settings, perm: 'settings.manage', always: true },
];
const COURIER_NAV = [
  { to: '/livreur', end: true, label: 'Livraisons', icon: Truck },
  { to: '/livreur/historique', label: 'Historique', icon: History },
  { to: '/livreur/compte', label: 'Compte', icon: Settings },
];
const ADMIN_NAV = [
  { to: '/admin', end: true, label: 'Général', icon: LayoutDashboard },
  { to: '/admin/vendeurs', label: 'Vendeurs', icon: Building2 },
  { to: '/admin/comptes', label: 'Comptes', icon: Users },
  { to: '/admin/abonnements', label: 'Abonnements', icon: Repeat },
  { to: '/admin/offres', label: 'Offres', icon: Layers },
  { to: '/admin/paiements', label: 'Paiements', icon: Receipt },
  { to: '/admin/messages', label: 'Messages', icon: MessagesSquare },
  { to: '/admin/reclamations', label: 'Réclamations', icon: LifeBuoy },
  { to: '/admin/journaux', label: 'Journaux', icon: ScrollText },
  { to: '/admin/services', label: 'Services', icon: Plug },
];

function useNav(kind) {
  const { can, role } = useAuth();
  if (kind === 'courier') return COURIER_NAV;
  if (kind === 'admin') return ADMIN_NAV;
  return VENDOR_NAV.filter((n) => (n.ownerOnly ? role === 'owner' : can(n.perm)));
}

export default function AppLayout({ kind }) {
  const { user, business, logout, me } = useAuth();
  const nav = useNav(kind);
  const [sheet, setSheet] = useState(false);
  const navigate = useNavigate();
  const notif = useFetch(kind === 'vendor' ? '/notifications' : null);
  const unread = notif.data?.unread || 0;
  const main = nav.slice(0, 4);
  const rest = nav.slice(4);
  const out = async () => { await logout(); navigate('/'); };
  const expired = kind === 'vendor' && me?.subscription_active === false;

  const links = (items, cls) => items.map((n) => (
    <NavLink key={n.to} to={n.to} end={n.end} className={cls} onClick={() => setSheet(false)}>
      <n.icon size={ICON} aria-hidden="true" /><span className="label">{n.label}</span>
    </NavLink>
  ));

  return (
    <div className="shell">
      <aside className="sidebar" aria-label="Navigation principale">
        <Link to="/" className="brand"><span>AKPEKAKA</span></Link>
        <nav className="nav">{links(nav)}</nav>
        <div style={{ marginTop: 'auto' }} className="nav">
          <a href="#out" onClick={(e) => { e.preventDefault(); out(); }}><LogOut size={ICON} aria-hidden="true" /><span className="label">Déconnexion</span></a>
        </div>
      </aside>
      <div className="main-col">
        <header className="topbar">
          <strong>{kind === 'admin' ? 'Administration' : kind === 'courier' ? 'Espace livreur' : business?.name || 'AKPEKAKA'}</strong>
          <div className="row">
            {kind === 'vendor' && <Link className="icon-btn" to="/app/notifications" aria-label={`Notifications (${unread} non lues)`}><Bell size={ICON} />{unread > 0 && <span className="dot">{unread}</span>}</Link>}
          </div>
        </header>
        <div className="desk-bar">
          {kind === 'vendor' && <Link className="icon-btn" to="/app/notifications" aria-label={`Notifications (${unread} non lues)`} style={{ position: 'relative' }}><Bell size={ICON} />{unread > 0 && <span className="dot">{unread}</span>}</Link>}
          <span className="muted">{user?.name} · {business?.name || user?.role}</span>
        </div>
        <main className="content" id="main">
          {expired && <Notice tone="orange">Votre abonnement a expiré : l’application est en lecture seule. <Link to="/app/subscription">Renouveler</Link></Notice>}
          <Outlet />
        </main>
      </div>
      <nav className="bottom-nav" aria-label="Navigation mobile">
        {links(main)}
        <button onClick={() => setSheet(true)} aria-label="Plus d’options"><Menu size={ICON} aria-hidden="true" />Plus</button>
      </nav>
      {kind === 'vendor' && can_create(me) && <LinkButton to="/app/orders/new" className="fab" variant="success"><Plus size={18} aria-hidden="true" /> Commande</LinkButton>}
      {sheet && (
        <div className="modal-backdrop" onMouseDown={(e) => e.target === e.currentTarget && setSheet(false)}>
          <div className="modal sheet" role="dialog" aria-label="Menu">
            <div className="modal-head"><h2>Menu</h2><button className="icon-btn" onClick={() => setSheet(false)} aria-label="Fermer">×</button></div>
            <nav className="nav" style={{ color: 'var(--navy)' }}>
              {rest.map((n) => <NavLink key={n.to} to={n.to} onClick={() => setSheet(false)} className="btn btn-outline btn-block" style={{ justifyContent: 'flex-start' }}><n.icon size={ICON} aria-hidden="true" />{n.label}</NavLink>)}
            </nav>
            <Button variant="danger" className="btn-block" onClick={out}><LogOut size={ICON} aria-hidden="true" /> Déconnexion</Button>
          </div>
        </div>
      )}
    </div>
  );
}
const can_create = (me) => me?.user?.role === 'owner' || me?.permissions?.includes('orders.manage');

const PUB = [['/fonctionnalites', 'Fonctionnalités'], ['/tarifs', 'Tarifs'], ['/faq', 'FAQ'], ['/contact', 'Contact']];
export function PublicLayout() {
  const { user, role } = useAuth();
  const [open, setOpen] = useState(false);
  const home = { admin: '/admin', courier: '/livreur' }[role] || '/app';
  return (
    <>
      <header className="pub-head">
        <div className="in">
          <Link to="/" className="brand">AKPEKAKA</Link>
          <nav className="pub-nav" aria-label="Navigation">{PUB.map(([to, l]) => <NavLink key={to} to={to}>{l}</NavLink>)}</nav>
          <div className="row">
            {user ? <LinkButton to={home} variant="success">Mon espace</LinkButton> : <><LinkButton to="/connexion" variant="ghost" className="pub-nav" style={{ color: '#fff' }}>Connexion</LinkButton><LinkButton to="/inscription" variant="success">Essayer</LinkButton></>}
            <button className="icon-btn menu-btn" aria-label="Menu" onClick={() => setOpen(!open)}><Menu /></button>
          </div>
        </div>
        {open && <div className="mobile-menu">{PUB.map(([to, l]) => <Link key={to} to={to} onClick={() => setOpen(false)}>{l}</Link>)}{!user && <Link to="/connexion" onClick={() => setOpen(false)}>Connexion</Link>}</div>}
      </header>
      <main className="pub-main"><Outlet /></main>
      <footer className="pub-foot">© AKPEKAKA — Lomé, Togo · Prix en FCFA</footer>
    </>
  );
}
