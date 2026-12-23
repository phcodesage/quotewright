import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router';
import { send } from '../lib/api';
import { day, dayOf, time, untilText } from '../lib/dates';
import { fromHundredths, money } from '../lib/money';
import { useBusiness } from '../lib/session';
import { useApi } from '../lib/useApi';
import { Await, Back, Number, Status } from '../parts/ui';

export default function Quote() {
    const { id } = useParams();
    const request = useApi(`quotes/${id}`);

    return (
        <div className="page">
            <Back to="/quotes">Quotes</Back>
            <Await request={request} what="the quote">{(quote) => <Docket quote={quote} reload={request.reload} />}</Await>
        </div>
    );
}

function Docket({ quote, reload }) {
    const business = useBusiness();
    const navigate = useNavigate();
    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);
    const [asking, setAsking] = useState(false);
    const on = (iso) => day(dayOf(iso, business.timezone));

    const act = async (work) => {
        setBusy(true);
        setError(null);
        try {
            await work();
        } catch (problem) {
            setError(problem.message);
        }
        setBusy(false);
    };

    return (
        <div className="docket-page">
            <article className={`docket copy-${quote.status}`}>
                <header>
                    <div><p className="docket-from">{business.name}</p><h1>{quote.title}</h1></div>
                    <Number value={quote.number} />
                </header>
                <dl className="docket-facts">
                    <div><dt>For</dt><dd><Link to={`/customers/${quote.customer.id}`}>{quote.customer.name}</Link></dd></div>
                    <div><dt>At</dt><dd>{[quote.customer.street, quote.customer.suburb].filter(Boolean).join(', ') || 'No address yet'}</dd></div>
                    <div><dt>Good until</dt><dd>{day(quote.valid_until, { day: 'numeric', month: 'long', year: 'numeric' })}</dd></div>
                </dl>
                <table className="lines">
                    <thead><tr><th>Work</th><th className="num">Qty</th><th className="num">Price</th><th className="num">Amount</th></tr></thead>
                    <tbody>
                        {quote.lines.map((line) => (
                            <tr key={line.id} className={line.is_selected ? '' : 'is-off'}>
                                <td>{line.description}{line.is_optional && <span className="tag">{line.is_selected ? 'Extra, added' : 'Optional extra'}</span>}</td>
                                <td className="num">{fromHundredths(line.quantity_hundredths)} {line.unit}</td>
                                <td className="num">{money(line.unit_price_cents)}</td>
                                <td className="num">{money(line.total_cents)}</td>
                            </tr>
                        ))}
                    </tbody>
                    <tfoot>
                        <tr><th colSpan="3">Subtotal</th><td className="num">{money(quote.subtotal_cents)}</td></tr>
                        <tr><th colSpan="3">GST</th><td className="num">{money(quote.gst_cents)}</td></tr>
                        <tr className="total"><th colSpan="3">Total</th><td className="num">{money(quote.total_cents)}</td></tr>
                    </tfoot>
                </table>
                {quote.notes && <p className="docket-notes">{quote.notes}</p>}
            </article>

            <aside className="beside">
                <Status value={quote.status} />
                {quote.status === 'draft' && (
                    <>
                        <button className="btn primary" disabled={busy} onClick={() => act(async () => { await send('POST', `quotes/${quote.id}/send`); reload(); })}>Mark as sent</button>
                        <Link className="btn" to={`/quotes/${quote.id}/edit`}>Edit</Link>
                        {asking ? (
                            <div className="confirm"><p>Delete this draft for good?</p>
                                <button className="btn danger" disabled={busy} onClick={() => act(async () => { await send('DELETE', `quotes/${quote.id}`); navigate('/quotes'); })}>Delete draft</button>
                                <button className="btn" onClick={() => setAsking(false)}>Keep it</button>
                            </div>
                        ) : <button className="btn quiet" onClick={() => setAsking(true)}>Delete draft</button>}
                        <p className="fine">Once it's marked as sent, you can open the customer's page. The demo doesn't send email.</p>
                    </>
                )}
                {quote.status === 'sent' && <p>{untilText(quote.valid_until, business.today)}</p>}
                {quote.customer_url && <a className="btn primary" href={quote.customer_url} target="_blank" rel="noopener">Open the customer's page</a>}
                {error && <p className="field-error" role="alert">{error}</p>}
                <ol className="trail">
                    <li>Written {on(quote.created_at)}</li>
                    {quote.sent_at && <li>Sent {on(quote.sent_at)}</li>}
                    {quote.decided_at && <li>{quote.status === 'accepted' ? 'Accepted' : 'Declined'} by {quote.decided_by}, {on(quote.decided_at)}</li>}
                    {quote.job && <li>{quote.job.starts_at ? `Booked for ${on(quote.job.starts_at)}, ${time(quote.job.starts_at, business.timezone)}` : 'Waiting for a date'}</li>}
                </ol>
                {quote.job && <Link className="btn" to={`/jobs?book=${quote.job.id}`}>{quote.job.starts_at ? 'See the job' : 'Book the job'}</Link>}
            </aside>
        </div>
    );
}
