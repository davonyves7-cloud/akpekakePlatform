import { useEffect } from 'react';
import { Link } from 'react-router-dom';
import { Loader2, AlertTriangle, Inbox } from 'lucide-react';
import { money } from '../format';

export function Button({ variant = 'primary', loading, children, as: As = 'button', className = '', ...p }) {
  return (
    <As className={`btn btn-${variant} ${className}`} disabled={loading || p.disabled} {...p}>
      {loading && <Loader2 className="spin" size={16} aria-hidden="true" />} {children}
    </As>
  );
}
export const LinkButton = ({ variant = 'primary', className = '', ...p }) => <Link className={`btn btn-${variant} ${className}`} {...p} />;

export function Field({ label, error, hint, children, id }) {
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      {children}
      {hint && !error && <span className="hint">{hint}</span>}
      {error && <span className="field-error" role="alert">{error}</span>}
    </div>
  );
}
export const Input = ({ id, label, error, hint, ...p }) => (
  <Field id={id} label={label} error={error} hint={hint}><input id={id} className={`input ${error ? 'invalid' : ''}`} aria-invalid={!!error} {...p} /></Field>
);
export const Select = ({ id, label, error, children, ...p }) => (
  <Field id={id} label={label} error={error}><select id={id} className={`input ${error ? 'invalid' : ''}`} {...p}>{children}</select></Field>
);
export const Textarea = ({ id, label, error, ...p }) => (
  <Field id={id} label={label} error={error}><textarea id={id} rows={3} className={`input ${error ? 'invalid' : ''}`} {...p} /></Field>
);

export const Badge = ({ tone = 'gray', children }) => <span className={`badge badge-${tone}`}>{children}</span>;
export const StatusBadge = ({ map, value }) => { const [l, t] = map[value] || [value, 'gray']; return <Badge tone={t}>{l}</Badge>; };
export const Card = ({ children, className = '', ...p }) => <section className={`card ${className}`} {...p}>{children}</section>;
export const Money = ({ v }) => <>{money(v)}</>;

export function PageHeader({ title, subtitle, actions }) {
  return (
    <div className="page-header">
      <div><h1>{title}</h1>{subtitle && <p className="muted">{subtitle}</p>}</div>
      {actions && <div className="actions">{actions}</div>}
    </div>
  );
}

export const Loading = ({ label = 'Chargement…' }) => (
  <div className="state" role="status" aria-live="polite"><Loader2 className="spin" size={22} aria-hidden="true" /> <span>{label}</span></div>
);
export const ErrorBox = ({ message, onRetry, children }) => (
  <div className="state state-error" role="alert"><AlertTriangle size={22} aria-hidden="true" /><p>{message}</p>{children}{onRetry && <Button variant="outline" onClick={onRetry}>Réessayer</Button>}</div>
);
export const Empty = ({ title, text, action }) => (
  <div className="state"><Inbox size={26} aria-hidden="true" /><strong>{title}</strong>{text && <p className="muted">{text}</p>}{action}</div>
);
export const Notice = ({ tone = 'blue', children }) => <div className={`notice notice-${tone}`} role={tone === 'red' ? 'alert' : 'status'}>{children}</div>;

/** Affiche chargement / erreur / vide / contenu. */
export function Async({ q, empty, children, isEmpty }) {
  if (q.loading && !q.data) return <Loading />;
  if (q.error) return <ErrorBox message={q.error} onRetry={q.reload}>{q.code === 'feature_locked' && <LinkButton to="/app/subscription" variant="primary">Voir les offres</LinkButton>}</ErrorBox>;
  if (isEmpty ? isEmpty(q.data) : false) return empty;
  return children(q.data);
}

export function Pager({ page, last, onChange }) {
  if (!last || last <= 1) return null;
  return (
    <nav className="pager" aria-label="Pagination">
      <Button variant="outline" disabled={page <= 1} onClick={() => onChange(page - 1)}>Précédent</Button>
      <span className="muted">Page {page} / {last}</span>
      <Button variant="outline" disabled={page >= last} onClick={() => onChange(page + 1)}>Suivant</Button>
    </nav>
  );
}

/** Tableau sur ordinateur/tablette, cartes sur téléphone (CSS via data-label). */
export function Table({ columns, rows, rowKey = 'id', onRow }) {
  return (
    <div className="table-wrap">
      <table className="table">
        <thead><tr>{columns.map((c) => <th key={c.label}>{c.label}</th>)}</tr></thead>
        <tbody>
          {rows.map((r) => (
            <tr key={r[rowKey]} onClick={onRow ? () => onRow(r) : undefined} className={onRow ? 'clickable' : ''}>
              {columns.map((c) => <td key={c.label} data-label={c.label}>{c.render ? c.render(r) : r[c.key]}</td>)}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

export function Modal({ title, onClose, children }) {
  useEffect(() => {
    const h = (e) => e.key === 'Escape' && onClose();
    document.addEventListener('keydown', h);
    return () => document.removeEventListener('keydown', h);
  }, [onClose]);
  return (
    <div className="modal-backdrop" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div className="modal" role="dialog" aria-modal="true" aria-label={title}>
        <div className="modal-head"><h2>{title}</h2><button className="icon-btn" onClick={onClose} aria-label="Fermer">×</button></div>
        {children}
      </div>
    </div>
  );
}

export const Toggle = ({ checked, onChange, label, disabled = false }) => (
  <button type="button" role="switch" aria-checked={checked} aria-label={label} className={`switch ${checked ? 'on' : ''}`} disabled={disabled} onClick={() => onChange(!checked)}><span /></button>
);
