import { useAuth } from '../../auth';
import { Button, Card, PageHeader } from '../../components/ui';

export default function CourierAccount() {
  const { user, business, logout } = useAuth();
  return (<><PageHeader title="Mon compte" /><Card><p><strong>{user.name}</strong><br />{user.email}</p><p className="muted">Boutique : {business?.name}</p><Button variant="danger" onClick={logout}>Se déconnecter</Button></Card></>);
}
