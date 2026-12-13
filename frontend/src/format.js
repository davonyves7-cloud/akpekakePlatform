export const money = (n) => `${Number(n || 0).toLocaleString('fr-FR').replace(/\u202f/g, ' ')} FCFA`;
export const dateTime = (d) =>
  d ? new Date(d).toLocaleString('fr-FR', { timeZone: 'Africa/Lome', day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit' }) : '—';
export const dateShort = (d) => (d ? new Date(d).toLocaleDateString('fr-FR', { timeZone: 'Africa/Lome', day: '2-digit', month: 'short' }) : '');
export const pct = (v) => (v === null || v === undefined ? '—' : `${v} %`);
export const phoneIncomplete = (p) => String(p || '').replace(/\D/g, '').length < 8;
