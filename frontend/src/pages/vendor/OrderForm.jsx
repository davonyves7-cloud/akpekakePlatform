import { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { Trash2 } from 'lucide-react';
import api, { errMsg, fieldErrors } from '../../api';
import useFetch from '../../useFetch';
import { Button, Card, Input, Select, Textarea, Notice, PageHeader, Loading, ErrorBox } from '../../components/ui';
import { CHANNELS, AVAILABILITY } from '../../labels';
import { money, phoneIncomplete } from '../../format';
import { useAuth } from '../../auth';

const blank = { customer_name: '', customer_phone: '', channel: 'manual', address: '', district: '', landmark: '', availability: '', delivery_fee: 0, notes: '', start_confirmation: false,
  items: [{ product_id: '', name: '', quantity: 1, unit_price: 0 }] };

export default function OrderForm() {
  const { id } = useParams();
  const nav = useNavigate();
  const { hasFeature } = useAuth();
  const existing = useFetch(id ? `/orders/${id}` : null);
  const products = useFetch('/products', { all: 1 });
  const [f, setF] = useState(blank);
  const [st, setSt] = useState({ loading: false, err: null, fields: {} });

  useEffect(() => {
    const o = existing.data;
    if (o) setF({ ...blank, ...o, availability: o.availability || '', address: o.address || '', district: o.district || '', landmark: o.landmark || '', notes: o.notes || '',
      items: o.items.map((i) => ({ product_id: i.product_id || '', name: i.name, quantity: i.quantity, unit_price: i.unit_price })) });
  }, [existing.data]);

  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const setItem = (i, patch) => setF({ ...f, items: f.items.map((it, j) => (j === i ? { ...it, ...patch } : it)) });
  const pick = (i, pid) => {
    const p = (products.data || []).find((x) => String(x.id) === pid);
    setItem(i, p ? { product_id: p.id, name: p.name, unit_price: p.price } : { product_id: '', name: '', unit_price: 0 });
  };
  const subtotal = f.items.reduce((s, it) => s + (Number(it.quantity) || 0) * (Number(it.unit_price) || 0), 0);
  const total = subtotal + (Number(f.delivery_fee) || 0);

  const submit = async (e) => {
    e.preventDefault();
    setSt({ loading: true, err: null, fields: {} });
    const body = { ...f, delivery_fee: Number(f.delivery_fee) || 0, availability: f.availability || null,
      items: f.items.map((i) => ({ product_id: i.product_id || null, name: i.name, quantity: Number(i.quantity), unit_price: Number(i.unit_price) })) };
    try {
      const { data } = id ? await api.put(`/orders/${id}`, body) : await api.post('/orders', body);
      nav(`/app/orders/${data.id}`, { state: { warning: data.warning } });
    } catch (x) { setSt({ loading: false, err: errMsg(x), fields: fieldErrors(x) }); }
  };

  if (id && existing.loading) return <Loading />;
  if (id && existing.error) return <ErrorBox message={existing.error} onRetry={existing.reload} />;
  const E = (k) => st.fields[k]?.[0];

  return (
    <>
      <PageHeader title={id ? `Modifier ${existing.data?.reference || ''}` : 'Nouvelle commande'} />
      <form onSubmit={submit} noValidate>
        {st.err && <Notice tone="red">{st.err}</Notice>}
        <div className="grid g2 stack-m">
          <Card><h2>Client</h2>
            <Input id="cn" label="Nom du client *" value={f.customer_name} onChange={set('customer_name')} error={E('customer_name')} required />
            <Input id="cp" label="Téléphone *" inputMode="tel" value={f.customer_phone} onChange={set('customer_phone')} error={E('customer_phone') || (f.customer_phone && phoneIncomplete(f.customer_phone) ? 'Numéro incomplet : la commande sera signalée à risque.' : null)} hint="Ex. 90 12 34 56 (le +228 est ajouté automatiquement)" required />
            <Select id="ch" label="Canal d’origine" value={f.channel} onChange={set('channel')}>{Object.entries(CHANNELS).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</Select>
          </Card>
          <Card><h2>Livraison</h2>
            <Input id="di" label="Quartier" value={f.district} onChange={set('district')} />
            <Input id="la" label="Point de repère" placeholder="Pharmacie, école, marché…" value={f.landmark} onChange={set('landmark')} />
            <Input id="ad" label="Adresse" value={f.address} onChange={set('address')} />
            <Select id="av" label="Disponibilité du client" value={f.availability} onChange={set('availability')}><option value="">Non renseignée</option>{Object.entries(AVAILABILITY).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</Select>
          </Card>
        </div>
        <Card className="mt"><h2>Produits</h2>
          {E('items') && <Notice tone="red">{E('items')}</Notice>}
          {f.items.map((it, i) => (
            <div className="grid g4 stack-m" key={i} style={{ alignItems: 'end' }}>
              <Select id={`p${i}`} label="Produit" value={it.product_id} onChange={(e) => pick(i, e.target.value)}><option value="">Article libre</option>{(products.data || []).map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}</Select>
              <Input id={`n${i}`} label="Désignation" value={it.name} onChange={(e) => setItem(i, { name: e.target.value })} error={E(`items.${i}.name`)} required />
              <Input id={`q${i}`} label="Quantité" type="number" min="1" value={it.quantity} onChange={(e) => setItem(i, { quantity: e.target.value })} error={E(`items.${i}.quantity`)} />
              <div className="row"><div className="grow"><Input id={`u${i}`} label="Prix unitaire" type="number" min="0" value={it.unit_price} onChange={(e) => setItem(i, { unit_price: e.target.value })} /></div>
                {f.items.length > 1 && <Button variant="danger" type="button" aria-label="Retirer la ligne" onClick={() => setF({ ...f, items: f.items.filter((_, j) => j !== i) })}><Trash2 size={16} /></Button>}</div>
            </div>))}
          <Button type="button" variant="outline" onClick={() => setF({ ...f, items: [...f.items, { product_id: '', name: '', quantity: 1, unit_price: 0 }] })}>+ Ajouter un produit</Button>
          <div className="grid g2 mt"><Input id="df" label="Frais de livraison (FCFA)" type="number" min="0" value={f.delivery_fee} onChange={set('delivery_fee')} />
            <div><div className="muted">Sous-total : {money(subtotal)}</div><div style={{ fontSize: '1.3rem', fontWeight: 700 }}>Total : {money(total)}</div></div></div>
          <Textarea id="no" label="Observations" value={f.notes} onChange={set('notes')} />
        </Card>
        {!id && (
          <Card className="mt"><label className="row"><input type="checkbox" disabled={!hasFeature('confirmation')} checked={f.start_confirmation} onChange={(e) => setF({ ...f, start_confirmation: e.target.checked })} style={{ width: 22, height: 22 }} />
            <span><strong>Lancer la confirmation automatique</strong><br /><span className="muted sm">{hasFeature('confirmation') ? 'Un message est envoyé au client (ou simulé si WhatsApp n’est pas connecté).' : 'Non inclus dans votre offre actuelle.'}</span></span></label></Card>)}
        <div className="row mt"><Button type="submit" variant="success" loading={st.loading} className="btn-lg">{id ? 'Enregistrer les modifications' : 'Enregistrer la commande'}</Button><Button type="button" variant="outline" onClick={() => nav(-1)}>Annuler</Button></div>
      </form>
    </>
  );
}
