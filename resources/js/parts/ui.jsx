import { Link } from 'react-router';

const STATUS = {
    draft: 'Draft',
    sent: 'With customer',
    accepted: 'Accepted',
    declined: 'Declined',
    expired: 'Ran out',
    to_book: 'To book',
    booked: 'Booked',
    in_progress: 'On site',
    done: 'Done',
};

export const Status = ({ value }) => <span className={`status copy-${value}`}>{STATUS[value]}</span>;

export const Number = ({ value }) => <span className="stamp"><span className="sr">Quote </span>{value}</span>;

export function Problem({ error, retry }) {
    return (
        <div className="problem" role="alert">
            <p>{error.message}</p>
            {retry && <button className="btn" onClick={retry}>Try again</button>}
        </div>
    );
}

export const Loading = ({ what }) => <p className="loading" role="status">Loading {what}…</p>;

/** Shows the first load, a failure, or the content. */
export function Await({ request, what, children }) {
    if (request.data === null) {
        return request.error ? <Problem error={request.error} retry={request.reload} /> : <Loading what={what} />;
    }
    return (
        <div aria-busy={request.loading}>
            {request.error && <Problem error={request.error} retry={request.reload} />}
            {children(request.data)}
        </div>
    );
}

export function Field({ label, error, hint, children }) {
    return (
        <label className={`field${error ? ' has-error' : ''}`}>
            <span className="field-label">{label}</span>
            {children}
            {hint && !error && <span className="field-hint">{hint}</span>}
            {error && <span className="field-error">{error}</span>}
        </label>
    );
}

export function Pager({ meta, onPage }) {
    if (!meta || meta.last_page < 2) return null;
    return (
        <nav className="pager" aria-label="Pages">
            <button className="btn" disabled={meta.current_page === 1} onClick={() => onPage(meta.current_page - 1)}>Newer</button>
            <span>Page {meta.current_page} of {meta.last_page}</span>
            <button className="btn" disabled={meta.current_page === meta.last_page} onClick={() => onPage(meta.current_page + 1)}>Older</button>
        </nav>
    );
}

export const Back = ({ to, children }) => <Link className="back" to={to}>← {children}</Link>;
