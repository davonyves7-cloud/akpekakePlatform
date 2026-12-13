import { useState } from 'react';
import api, { errMsg, fieldErrors } from '../../api';
import { Button, Input, Textarea, Notice, Card } from '../../components/ui';

export default function Contact() {
  const [f, setF] = useState({ name: '', email: '', message: '' });
  const [st, setSt] = useState({ loading: false, ok: null, err: null, fields: {} });
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const submit = async (e) => {
    e.preventDefault();
    setSt({ loading: true, ok: null, err: null, fields: {} });
    try { const { data } = await api.post('/public/contact', f); setSt({ loading: false, ok: data.message, err: null, fields: {} }); setF({ name: '', email: '', message: '' }); }
    catch (x) { setSt({ loading: false, ok: null, err: errMsg(x), fields: fieldErrors(x) }); }
  };
  return (
    <div className="auth-box"><h1>Contact</h1>
      <Card className="mt"><form onSubmit={submit} noValidate>
        {st.ok && <Notice tone="green">{st.ok}</Notice>}{st.err && <Notice tone="red">{st.err}</Notice>}
        <Input id="n" label="Nom" value={f.name} onChange={set('name')} error={st.fields.name?.[0]} required />
        <Input id="e" label="Email" type="email" value={f.email} onChange={set('email')} error={st.fields.email?.[0]} required />
        <Textarea id="m" label="Message" value={f.message} onChange={set('message')} error={st.fields.message?.[0]} required />
        <Button type="submit" loading={st.loading} className="btn-block">Envoyer</Button>
      </form></Card></div>
  );
}
