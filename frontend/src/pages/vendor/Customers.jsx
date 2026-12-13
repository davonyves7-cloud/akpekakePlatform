import { useState } from 'react';
import api, { errMsg, fieldErrors } from '../../api';
import useFetch from '../../useFetch';
import { Async, Button, Empty, Input, Modal, Notice, PageHeader, Pager, Table, Textarea } from '../../components/ui';
import { dateTime } from '../../format';

function Form({ item, onClose, onSaved }) {
  const [f, setF] = useState({ name: '', phone: '', address: '', district: '', landmark: '', notes: '', ...item });
  const [st, setSt] = useState({ loading: false, err: null, fields: {} });
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value ?? '' });
  const submit = async (e) => {
    e.preventDefault(); setSt({ loading: true, err: null, fields: {} });
    try { item?.id ? await api.put(`/customers/${item.id}`, f) : await api.post('/customers', f); onSaved(); }
    catch (x) { setSt({ loading: false, err: errMsg(x), fields: fieldErrors(x) }); }
  };
  const E = (k) => st.fields[k]?.[0];
  return (
    <Modal title={item?.id ? 'Modifier le client' : 'Nouveau client'} onClose={onClose}>
      <form onSubmit={submit} noValidate>{st.err && <Notice tone="red">{st.err}</Notice>}
        <Input id="n" label="Nom *" value={f.name} onChange={set('name')} error={E('name')} />
        <Input id="p" label="Téléphone *" inputMode="tel" value={f.phone} onChange={set('phone')} error={E('phone')} />
        <Input id="d" label="Quartier" value={f.district || ''} onChange={set('district')} />
        <Input id="l" label="Point de repère" value={f.landmark || ''} onChange={set('landmark')} />
        <Input id="a" label="Adresse" value={f.address || ''} onChange={set('address')} />
        <Textarea id="no" label="Notes internes" value={f.notes || ''} onChange={set('notes')} />
        <Button type="submit" loading={st.loading} className="btn-block">Enregistrer</Button></form>
    </Modal>);
}

export default function Customers() {
  const [f, setF] = useState({ q: '', page: 1 });
  const [edit, setEdit] = useState(null);
  const q = useFetch('/customers', f);
  const del = async (c) => { if (!window.confirm(`Supprimer ${c.name} ?`)) return; try { await api.delete(`/customers/${c.id}`); q.reload(); } catch (e) { window.alert(errMsg(e)); } };
  return (
    <>
      <PageHeader title="Clients" actions={<Button variant="success" onClick={() => setEdit({})}>+ Nouveau client</Button>} />
      <Input id="s" label="Recherche" placeholder="Nom ou téléphone" value={f.q} onChange={(e) => setF({ q: e.target.value, page: 1 })} />
      <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucun client" text="Les clients sont créés automatiquement à chaque commande." />}>{(d) => (<>
        <Table rows={d.data} columns={[
          { label: 'Nom', render: (c) => <strong>{c.name}</strong> }, { label: 'Téléphone', key: 'phone' }, { label: 'Quartier', render: (c) => c.district || '—' },
          { label: 'Commandes', key: 'orders_count' }, { label: 'Dernière commande', render: (c) => dateTime(c.last_order_at) },
          { label: 'Actions', render: (c) => <span className="row"><Button variant="outline" onClick={() => setEdit(c)}>Modifier</Button><Button variant="danger" onClick={() => del(c)}>Supprimer</Button></span> }]} />
        <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} /></>)}</Async>
      {edit && <Form item={edit} onClose={() => setEdit(null)} onSaved={() => { setEdit(null); q.reload(); }} />}
    </>
  );
}
