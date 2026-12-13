import { Navigate, Route, Routes } from 'react-router-dom';
import AppLayout, { PublicLayout } from './components/Layouts';
import RequireRole, { RequirePerm } from './components/Guards';
import { EmptyNotFound } from './components/NotFound';
import Landing from './pages/public/Landing';
import Features from './pages/public/Features';
import Pricing from './pages/public/Pricing';
import Faq from './pages/public/Faq';
import Contact from './pages/public/Contact';
import Login from './pages/public/Login';
import Register from './pages/public/Register';
import Forgot from './pages/public/Forgot';
import Reset from './pages/public/Reset';
import Dashboard from './pages/vendor/Dashboard';
import Orders from './pages/vendor/Orders';
import OrderForm from './pages/vendor/OrderForm';
import OrderDetail from './pages/vendor/OrderDetail';
import Customers from './pages/vendor/Customers';
import Products from './pages/vendor/Products';
import Couriers from './pages/vendor/Couriers';
import Deliveries from './pages/vendor/Deliveries';
import Conversations from './pages/vendor/Conversations';
import Automations from './pages/vendor/Automations';
import Reports from './pages/vendor/Reports';
import Subscription from './pages/vendor/Subscription';
import Settings from './pages/vendor/Settings';
import Team from './pages/vendor/Team';
import Notifications from './pages/vendor/Notifications';
import CourierHome from './pages/courier/CourierHome';
import CourierDelivery from './pages/courier/CourierDelivery';
import CourierHistory from './pages/courier/CourierHistory';
import CourierAccount from './pages/courier/CourierAccount';
import AdminDashboard from './pages/admin/AdminDashboard';
import AdminBusinesses from './pages/admin/AdminBusinesses';
import AdminUsers from './pages/admin/AdminUsers';
import AdminPlans from './pages/admin/AdminPlans';
import AdminPayments from './pages/admin/AdminPayments';
import AdminLogs from './pages/admin/AdminLogs';
import AdminServices from './pages/admin/AdminServices';
import AdminClaims from './pages/admin/AdminClaims';
import AdminMessages from './pages/admin/AdminMessages';
import AdminSubscriptions from './pages/admin/AdminSubscriptions';
import Claims from './pages/vendor/Claims';

const P = ({ perm, children }) => <RequirePerm perm={perm}>{children}</RequirePerm>;

export default function App() {
  return (
    <Routes>
      <Route element={<PublicLayout />}>
        <Route index element={<Landing />} />
        <Route path="fonctionnalites" element={<Features />} />
        <Route path="tarifs" element={<Pricing />} />
        <Route path="faq" element={<Faq />} />
        <Route path="contact" element={<Contact />} />
        <Route path="connexion" element={<Login />} />
        <Route path="inscription" element={<Register />} />
        <Route path="mot-de-passe-oublie" element={<Forgot />} />
        <Route path="reinitialiser-mot-de-passe" element={<Reset />} />
      </Route>

      <Route path="app" element={<RequireRole roles={['owner', 'manager']}><AppLayout kind="vendor" /></RequireRole>}>
        <Route index element={<P perm="orders.view"><Dashboard /></P>} />
        <Route path="orders" element={<P perm="orders.view"><Orders /></P>} />
        <Route path="orders/new" element={<P perm="orders.manage"><OrderForm /></P>} />
        <Route path="orders/:id" element={<P perm="orders.view"><OrderDetail /></P>} />
        <Route path="orders/:id/edit" element={<P perm="orders.manage"><OrderForm /></P>} />
        <Route path="customers" element={<P perm="customers.manage"><Customers /></P>} />
        <Route path="products" element={<P perm="products.manage"><Products /></P>} />
        <Route path="couriers" element={<P perm="couriers.manage"><Couriers /></P>} />
        <Route path="deliveries" element={<P perm="deliveries.manage"><Deliveries /></P>} />
        <Route path="conversations" element={<P perm="conversations.manage"><Conversations /></P>} />
        <Route path="automations" element={<P perm="automations.manage"><Automations /></P>} />
        <Route path="reports" element={<P perm="reports.view"><Reports /></P>} />
        <Route path="subscription" element={<Subscription />} />
        <Route path="claims" element={<P perm="settings.manage"><Claims /></P>} />
        <Route path="team" element={<Team />} />
        <Route path="settings" element={<Settings />} />
        <Route path="notifications" element={<Notifications />} />
      </Route>

      <Route path="livreur" element={<RequireRole roles={['courier']}><AppLayout kind="courier" /></RequireRole>}>
        <Route index element={<CourierHome />} />
        <Route path="livraison/:id" element={<CourierDelivery />} />
        <Route path="historique" element={<CourierHistory />} />
        <Route path="compte" element={<CourierAccount />} />
      </Route>

      <Route path="admin" element={<RequireRole roles={['admin']}><AppLayout kind="admin" /></RequireRole>}>
        <Route index element={<AdminDashboard />} />
        <Route path="vendeurs" element={<AdminBusinesses />} />
        <Route path="comptes" element={<AdminUsers />} />
        <Route path="abonnements" element={<AdminSubscriptions />} />
        <Route path="offres" element={<AdminPlans />} />
        <Route path="messages" element={<AdminMessages />} />
        <Route path="reclamations" element={<AdminClaims />} />
        <Route path="paiements" element={<AdminPayments />} />
        <Route path="journaux" element={<AdminLogs />} />
        <Route path="services" element={<AdminServices />} />
      </Route>

      <Route path="home" element={<Navigate to="/" replace />} />
      <Route path="*" element={<EmptyNotFound />} />
    </Routes>
  );
}
