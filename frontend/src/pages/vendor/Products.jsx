import { useState } from 'react';
import api, { errMsg, fieldErrors } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Empty, Input, Modal, Notice, PageHeader, Pager, Table, Textarea } from '../../components/ui';
import { money } from '../../format';

function Form({ item, onClose, onSaved }) {
  const [f, setF] = useState({ name: '', sku: '', description: '', price: 0, stock: '', is_available: true, ...item });
  const [file, setFile] = useState(null);
  const [st, setSt] = useState({ loading: false, err: null, fields: {} });
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const submit = async (e) => {
    e.preventDefault(); setSt({ loading: true, err: null, fields: {} });
    const fd = new FormData();
    ['name', 'sku', 'description', 'price', 'stock'].forEach((k) => { if (f[k] !== null && f[k] !== '' && f[k] !== undefined) fd.append(k, f[k]); });
    fd.append('is_available', f.is_available ? '1' : '0');
    if (file) fd.append('image', file);
    try { await api.post(item?.id ? `/products/${item.id}` : '/products', fd); onSaved(); }
    catch (x) { setSt({ loading: false, err: errMsg(x), fields: fieldErrors(x) }); }
  };
  const E = (k) => st.fields[k]?.[0];
  return (
    <Modal title={item?.id ? 'Modifier le produit' : 'Nouveau produit'} onClose={onClose}>
      <form onSubmit={submit} noValidate>{st.err && <Notice tone="red">{st.err}</Notice>}
        <Input id="n" label="Nom *" value={f.name} onChange={set('name')} error={E('name')} />
        <Input id="r" label="Référence" value={f.sku || ''} onChange={set('sku')} error={E('sku')} />
        <Input id="pr" label="Prix (FCFA) *" type="number" min="0" value={f.price} onChange={set('price')} error={E('price')} />
        <Input id="st" label="Stock (facultatif)" type="number" value={f.stock ?? ''} onChange={set('stock')} />
        <Textarea id="d" label="Description" value={f.description || ''} onChange={set('description')} />
        <Input id="im" label="Image (max 2 Mo)" type="file" accept="image/*" onChange={(e) => setFile(e.target.files[0])} error={E('image')} />
        <label className="row" style={{ marginBottom: '.8rem' }}><input type="checkbox" checked={!!f.is_available} onChange={(e) => setF({ ...f, is_available: e.target.checked })} style={{ width: 22, height: 22 }} /> Disponible à la vente</label>
        <Button type="submit" loading={st.loading} className="btn-block">Enregistrer</Button></form>
    </Modal>);
}

export default function Products() {
  const [f, setF] = useState({ q: '', page: 1 });
  const [edit, setEdit] = useState(null);
  const q = useFetch('/products', f);
  const del = async (p) => { if (!window.confirm(`Supprimer ${p.name} ?`)) return; try { await api.delete(`/products/${p.id}`); q.reload(); } catch (e) { window.alert(errMsg(e)); } };
  return (
    <>
      <PageHeader title="Produits" actions={<Button variant="success" onClick={() => setEdit({})}>+ Nouveau produit</Button>} />
      <Input id="s" label="Recherche" value={f.q} onChange={(e) => setF({ q: e.target.value, page: 1 })} />
      <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucun produit" text="Ajoutez vos produits pour créer des commandes plus vite." action={<Button onClick={() => setEdit({})}>Ajouter un produit</Button>} />}>{(d) => (<>
        <Table rows={d.data} columns={[
          { label: 'Image', render: (p) => p.image_url ? <img src={p.image_url} alt="" width="44" height="44" style={{ objectFit: 'cover', borderRadius: 8 }} /> : '—' },
          { label: 'Nom', render: (p) => <strong>{p.name}</strong> }, { label: 'Réf.', render: (p) => p.sku || '—' }, { label: 'Prix', render: (p) => money(p.price) },
          { label: 'Stock', render: (p) => p.stock ?? '—' }, { label: 'Statut', render: (p) => <Badge tone={p.is_available ? 'green' : 'gray'}>{p.is_available ? 'Disponible' : 'Indisponible'}</Badge> },
          { label: 'Actions', render: (p) => <span className="row"><Button variant="outline" onClick={() => setEdit(p)}>Modifier</Button><Button variant="danger" onClick={() => del(p)}>Supprimer</Button></span> }]} />
        <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} /></>)}</Async>
      {edit && <Form item={edit} onClose={() => setEdit(null)} onSaved={() => { setEdit(null); q.reload(); }} />}
    </>
  );
}
