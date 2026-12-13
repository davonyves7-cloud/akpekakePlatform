import { useState } from 'react';
import api, { errMsg, fieldErrors } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Card, Empty, Input, Modal, Notice, PageHeader, Pager, Select, Textarea } from '../../components/ui';
import { dateTime } from '../../format';

export const CLAIM_STATUS = { open: ['Ouverte', 'orange'], in_progress: ['En cours', 'blue'], resolved: ['Résolue', 'green'] };
export const CLAIM_CAT = { payment: 'Paiement non pris en compte', whatsapp: 'Message WhatsApp non distribué', subscription: 'Problème d’abonnement', technical: 'Problème technique', other: 'Autre' };

function NewClaim({ onClose, onSaved }) {
  const [f, setF] = useState({ category: 'technical', subject: '', body: '' });
  const [st, setSt] = useState({ loading: false, err: null, fields: {} });
  const submit = async (e) => { e.preventDefault(); setSt({ loading: true, err: null, fields: {} }); try { await api.post('/claims', f); onSaved(); } catch (x) { setSt({ loading: false, err: errMsg(x), fields: fieldErrors(x) }); } };
  return (<Modal title="Nouvelle réclamation" onClose={onClose}><form onSubmit={submit} noValidate>{st.err && <Notice tone="red">{st.err}</Notice>}
    <Select id="cc" label="Catégorie" value={f.category} onChange={(e) => setF({ ...f, category: e.target.value })}>{Object.entries(CLAIM_CAT).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</Select>
    <Input id="cs" label="Sujet *" value={f.subject} onChange={(e) => setF({ ...f, subject: e.target.value })} error={st.fields.subject?.[0]} />
    <Textarea id="cb" label="Description *" value={f.body} onChange={(e) => setF({ ...f, body: e.target.value })} error={st.fields.body?.[0]} />
    <p className="muted sm">Ne joignez pas de conversations privées de vos clients : l’équipe ORDERPILOT n’y a pas accès.</p>
    <Button type="submit" loading={st.loading} className="btn-block">Envoyer</Button></form></Modal>);
}

function Thread({ id, onBack }) {
  const q = useFetch(`/claims/${id}`);
  const [body, setBody] = useState('');
  const [msg, setMsg] = useState(null);
  const send = async (e) => { e.preventDefault(); if (!body.trim()) return; try { await api.post(`/claims/${id}/messages`, { body }); setBody(''); q.reload(); } catch (x) { setMsg(errMsg(x)); } };
  return (<Async q={q}>{(c) => (<Card><Button variant="ghost" onClick={onBack}>← Retour</Button><div className="row between"><strong>{c.number} · {c.subject}</strong><Badge tone={CLAIM_STATUS[c.status][1]}>{CLAIM_STATUS[c.status][0]}</Badge></div>
    <div className="stack mt">{c.messages.map((m) => <div key={m.id} className={`bubble ${m.author_role === 'admin' ? 'in' : 'out'}`}>{m.body}<div className="meta">{m.author_role === 'admin' ? 'Support ORDERPILOT' : m.user?.name} · {dateTime(m.created_at)}</div></div>)}</div>
    {msg && <Notice tone="red">{msg}</Notice>}
    <form onSubmit={send} className="mt"><Textarea id="rb" label="Votre réponse" value={body} onChange={(e) => setBody(e.target.value)} /><Button type="submit">Envoyer</Button></form></Card>)}</Async>);
}

export default function Claims() {
  const [f, setF] = useState({ status: '', page: 1 });
  const [add, setAdd] = useState(false);
  const [sel, setSel] = useState(null);
  const q = useFetch('/claims', f);
  if (sel) return <Thread id={sel} onBack={() => { setSel(null); q.reload(); }} />;
  return (<><PageHeader title="Réclamations" actions={<Button variant="success" onClick={() => setAdd(true)}>+ Nouvelle réclamation</Button>} />
    <div className="tabs">{[['', 'Toutes'], ['open', 'Ouvertes'], ['in_progress', 'En cours'], ['resolved', 'Résolues']].map(([k, l]) => <button key={k} className={`tab ${f.status === k ? 'on' : ''}`} onClick={() => setF({ status: k, page: 1 })}>{l}</button>)}</div>
    <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune réclamation" text="Vos demandes au support apparaîtront ici." />}>{(d) => (<><div className="stack">{d.data.map((c) => (
      <button key={c.id} className="card" style={{ textAlign: 'left', cursor: 'pointer' }} onClick={() => setSel(c.id)}><div className="row between"><strong>{c.number}</strong><Badge tone={CLAIM_STATUS[c.status][1]}>{CLAIM_STATUS[c.status][0]}</Badge></div><div>{c.subject}</div><span className="muted sm">{CLAIM_CAT[c.category]} · {dateTime(c.created_at)} · {c.messages_count} message(s)</span></button>))}</div>
      <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} /></>)}</Async>
    {add && <NewClaim onClose={() => setAdd(false)} onSaved={() => { setAdd(false); q.reload(); }} />}</>);
}
