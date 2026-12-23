import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router';
import { untilText } from '../lib/dates';
import { money } from '../lib/money';
import { useBusiness } from '../lib/session';
import { useApi } from '../lib/useApi';
import { Await, Number, Pager, Status } from '../parts/ui';

const FILTERS = [['', 'All'], ['draft', 'Drafts'], ['sent', 'With customers'], ['accepted', 'Accepted'], ['declined', 'Declined'], ['expired', 'Ran out']];

export default function Quotes() {
    const [params, setParams] = useSearchParams();
    const { today } = useBusiness();
    const [text, setText] = useState(params.get('search') ?? '');
    const status = params.get('status') ?? '';

    const change = (changes) => setParams((now) => {
        const next = new URLSearchParams(now);
        next.delete('page');
        Object.entries(changes).forEach(([key, value]) => (value ? next.set(key, value) : next.delete(key)));
        return next;
    }, { replace: true });

    useEffect(() => {
        if (text === (params.get('search') ?? '')) return;
        const wait = setTimeout(() => change({ search: text }), 250);
        return () => clearTimeout(wait);
    }, [text]);

    const request = useApi(`quotes?${params}`);

    return (
        <div className="page">
            <div className="head">
                <h1>Quotes</h1>
                <Link className="btn primary" to="/quotes/new">New quote</Link>
            </div>
            <div className="filters">
                <input type="search" aria-label="Search quotes" placeholder="Search by job, customer or number" value={text} onChange={(e) => setText(e.target.value)} />
                <div className="chips" role="group" aria-label="Show">
                    {FILTERS.map(([value, label]) => (
                        <button key={value} aria-pressed={status === value} onClick={() => change({ status: value })}>{label}</button>
                    ))}
                </div>
            </div>
            <Await request={request} what="quotes">
                {(quotes) => quotes.length === 0 ? <p className="empty">No quotes match. Try another word or show all.</p> : (
                    <>
                        <ul className="ledger">
                            {quotes.map((quote) => (
                                <li key={quote.id}>
                                    <Link to={`/quotes/${quote.id}`}>
                                        <Number value={quote.number} />
                                        <span className="ledger-main"><strong>{quote.title}</strong><span>{quote.customer.name}</span></span>
                                        <span className="ledger-when">{quote.status === 'sent' ? untilText(quote.valid_until, today) : ''}</span>
                                        <Status value={quote.status} />
                                        <b>{money(quote.total_cents)}</b>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                        <Pager meta={request.json.meta} onPage={(page) => change({ page })} />
                    </>
                )}
            </Await>
        </div>
    );
}
