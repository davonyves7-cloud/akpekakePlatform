import { useState } from 'react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Card, Empty, Notice, PageHeader, Pager, Textarea } from '../../components/ui';
import { CLAIM_STATUS, CLAIM_CAT } from '../vendor/Claims';
import { dateTime } from '../../format';

function Detail({ id, onBack }) {
  const q = useFetch(`/admin/claims/${id}`);
  const [body, setBody] = useState('');
  const [msg, setMsg] = useState(null);
  const send = async (e) => { e.preventDefault(); if (!body.trim()) return; try { await api.post(`/admin/claims/${id}/messages`, { body }); setBody(''); q.reload(); } catch (x) { setMsg(errMsg(x)); } };
  const setStatus = async (status) => { try { await api.put(`/admin/claims/${id}/status`, { status }); q.reload(); } catch (x) { setMsg(errMsg(x)); } };
  return (<Async q={q}>{(c) => (<Card><Button variant="ghost" onClick={onBack}>← Retour</Button>
    <div className="row between"><div><strong>{c.number} · {c.subject}</strong><div className="muted sm">{c.business?.name} · {CLAIM_CAT[c.category]}</div></div><Badge tone={CLAIM_STATUS[c.status][1]}>{CLAIM_STATUS[c.status][0]}</Badge></div>
    <div className="row mt">{['open', 'in_progress', 'resolved'].map((s) => <Button key={s} variant={c.status === s ? 'primary' : 'outline'} onClick={() => setStatus(s)}>{CLAIM_STATUS[s][0]}</Button>)}</div>
    <div className="stack mt">{c.messages.map((m) => <div key={m.id} className={`bubble ${m.author_role === 'admin' ? 'out' : 'in'}`}>{m.body}<div className="meta">{m.author_role === 'admin' ? 'Support' : m.user?.name} · {dateTime(m.created_at)}</div></div>)}</div>
    {msg && <Notice tone="red">{msg}</Notice>}
    <form onSubmit={send} className="mt"><Textarea id="ar" label="Réponse au vendeur" value={body} onChange={(e) => setBody(e.target.value)} /><Button type="submit">Répondre</Button></form>
    <p className="muted sm mt">Cet écran n’affiche jamais les conversations privées du vendeur avec ses clients.</p></Card>)}</Async>);
}

export default function AdminClaims() {
  const [f, setF] = useState({ status: '', page: 1 });
  const [sel, setSel] = useState(null);
  const q = useFetch('/admin/claims', f);
  if (sel) return <Detail id={sel} onBack={() => { setSel(null); q.reload(); }} />;
  return (<><PageHeader title="Réclamations" />
    <div className="tabs">{[['', 'Toutes'], ['open', 'Ouvertes'], ['in_progress', 'En cours'], ['resolved', 'Résolues']].map(([k, l]) => <button key={k} className={`tab ${f.status === k ? 'on' : ''}`} onClick={() => setF({ status: k, page: 1 })}>{l}</button>)}</div>
    <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune réclamation" text="Les demandes des vendeurs apparaîtront ici." />}>{(d) => (<><div className="stack">{d.data.map((c) => (
      <button key={c.id} className="card" style={{ textAlign: 'left', cursor: 'pointer' }} onClick={() => setSel(c.id)}><div className="row between"><strong>{c.number} · {c.business?.name}</strong><Badge tone={CLAIM_STATUS[c.status][1]}>{CLAIM_STATUS[c.status][0]}</Badge></div><div>{c.subject}</div><span className="muted sm">{dateTime(c.created_at)} · {c.messages_count} message(s)</span></button>))}</div>
      <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} /></>)}</Async></>);
}
