import { useState } from 'react';
import { Link } from 'react-router';
import { send } from '../lib/api';
import { agoText } from '../lib/dates';
import { useApi } from '../lib/useApi';
import { Await, Back, Pager } from '../parts/ui';

export default function Enquiries() {
    const [page, setPage] = useState(1);
    const [error, setError] = useState(null);
    const request = useApi(`enquiries?page=${page}`);

    const close = async (enquiry) => {
        setError(null);
        try {
            await send('POST', `enquiries/${enquiry.id}/close`);
            request.reload();
        } catch (problem) {
            setError(problem.message);
        }
    };

    return (
        <div className="page">
            <Back to="/">Board</Back>
            <div className="head"><h1>Requests to quote</h1><Link className="btn" to="/enquiries/new">Take a call</Link></div>
            {error && <p className="field-error" role="alert">{error}</p>}
            <Await request={request} what="requests">
                {(enquiries) => enquiries.length === 0 ? <p className="empty">Nothing is waiting for a quote.</p> : (
                    <>
                        <ul className="requests">
                            {enquiries.map((enquiry) => (
                                <li key={enquiry.id} className="slip form copy-draft">
                                    <div>
                                        <h2>{enquiry.title}</h2>
                                        <p>{enquiry.customer.name}{enquiry.customer.phone && `, ${enquiry.customer.phone}`}. {agoText(enquiry.received_at)}, {enquiry.source}.</p>
                                    </div>
                                    {enquiry.details && <p>{enquiry.details}</p>}
                                    <div className="actions">
                                        <Link className="btn primary" to={`/quotes/new?enquiry=${enquiry.id}`}>Quote it</Link>
                                        <button className="btn quiet" onClick={() => close(enquiry)}>Not for us</button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                        <Pager meta={request.json.meta} onPage={setPage} />
                    </>
                )}
            </Await>
        </div>
    );
}
