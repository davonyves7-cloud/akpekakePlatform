import { Navigate, useLocation } from 'react-router-dom';
import { useAuth, homeFor } from '../auth';
import { Loading } from './ui';

/** Réserve une zone à un ou plusieurs rôles ; redirige sinon. La vraie protection reste côté API. */
export default function RequireRole({ roles, children }) {
  const { user, loading } = useAuth();
  const loc = useLocation();
  if (loading) return <Loading label="Vérification de la session…" />;
  if (!user) return <Navigate to="/connexion" replace state={{ from: loc.pathname }} />;
  if (!roles.includes(user.role)) return <Navigate to={homeFor(user.role)} replace />;
  return children;
}

export function RequirePerm({ perm, children }) {
  const { can } = useAuth();
  return can(perm) ? children : <div className="state state-error" role="alert">Vous n’avez pas la permission d’accéder à cette page.</div>;
}
