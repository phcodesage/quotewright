import { useState } from 'react';
import { Link } from 'react-router';
import { roughMoney } from '../lib/money';
import { useApi } from '../lib/useApi';
import { Await, Pager } from '../parts/ui';

export default function Customers() {
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const request = useApi(`customers?${new URLSearchParams({ search, page })}`);

    return (
        <div className="page">
            <div className="head"><h1>Customers</h1><Link className="btn" to="/enquiries/new">Take a call</Link></div>
            <div className="filters"><input type="search" aria-label="Search customers" placeholder="Search by name, suburb or phone" value={search} onChange={(e) => { setSearch(e.target.value); setPage(1); }} /></div>
            <Await request={request} what="customers">
                {(customers) => customers.length === 0 ? <p className="empty">No customers match.</p> : (
                    <>
                        <ul className="ledger people">
                            {customers.map((customer) => (
                                <li key={customer.id}><Link to={`/customers/${customer.id}`}>
                                    <span className="ledger-main"><strong>{customer.name}</strong><span>{customer.suburb}</span></span>
                                    <span className="ledger-when">{customer.quotes_count} {customer.quotes_count === 1 ? 'quote' : 'quotes'}</span>
                                    <b>{customer.accepted_cents ? `${roughMoney(customer.accepted_cents)} accepted` : ''}</b>
                                </Link></li>
                            ))}
                        </ul>
                        <Pager meta={request.json.meta} onPage={setPage} />
                    </>
                )}
            </Await>
        </div>
    );
}
