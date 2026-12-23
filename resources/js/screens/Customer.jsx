import { useState } from 'react';
import { Link, useParams } from 'react-router';
import { send } from '../lib/api';
import { money } from '../lib/money';
import { useApi } from '../lib/useApi';
import { Await, Back, Field, Number, Status } from '../parts/ui';

export default function Customer() {
    const { id } = useParams();
    const request = useApi(`customers/${id}`);
    const [editing, setEditing] = useState(false);

    return (
        <div className="page">
            <Back to="/customers">Customers</Back>
            <Await request={request} what="the customer">
                {(customer) => (
                    <>
                        <div className="head"><h1>{customer.name}</h1><Link className="btn primary" to={`/quotes/new?customer=${customer.id}`}>New quote</Link></div>
                        {editing ? <Details customer={customer} done={() => { setEditing(false); request.reload(); }} cancel={() => setEditing(false)} /> : (
                            <address className="contact">
                                {customer.phone && <a href={`tel:${customer.phone.replace(/[^\d+]/g, '')}`}>{customer.phone}</a>}
                                {customer.email && <a href={`mailto:${customer.email}`}>{customer.email}</a>}
                                <span>{[customer.street, customer.suburb].filter(Boolean).join(', ')}</span>
                                <button className="link" onClick={() => setEditing(true)}>Edit details</button>
                            </address>
                        )}
                        <h2>Quotes</h2>
                        {customer.quotes.length === 0 ? <p className="empty">No quotes yet.</p> : (
                            <ul className="ledger">
                                {customer.quotes.map((quote) => (
                                    <li key={quote.id}><Link to={`/quotes/${quote.id}`}>
                                        <Number value={quote.number} /><span className="ledger-main"><strong>{quote.title}</strong></span><span className="ledger-when" />
                                        <Status value={quote.status} /><b>{money(quote.total_cents)}</b>
                                    </Link></li>
                                ))}
                            </ul>
                        )}
                    </>
                )}
            </Await>
        </div>
    );
}

function Details({ customer, done, cancel }) {
    const [form, setForm] = useState({ name: customer.name, phone: customer.phone ?? '', email: customer.email ?? '', street: customer.street ?? '', suburb: customer.suburb ?? '' });
    const [error, setError] = useState(null);
    const bind = (name) => ({ value: form[name], onChange: (e) => setForm({ ...form, [name]: e.target.value }) });
    const fields = error?.fields ?? {};

    const save = async (event) => {
        event.preventDefault();
        try {
            await send('PUT', `customers/${customer.id}`, form);
            done();
        } catch (problem) {
            setError(problem);
        }
    };

    return (
        <form className="slip form" onSubmit={save} noValidate>
            <div className="row">
                <Field label="Name" error={fields.name}><input {...bind('name')} /></Field>
                <Field label="Phone" error={fields.phone}><input type="tel" {...bind('phone')} /></Field>
                <Field label="Email" error={fields.email}><input type="email" {...bind('email')} /></Field>
            </div>
            <div className="row">
                <Field label="Street" error={fields.street}><input {...bind('street')} /></Field>
                <Field label="Suburb" error={fields.suburb}><input {...bind('suburb')} /></Field>
            </div>
            {error && !Object.keys(fields).length && <p className="field-error" role="alert">{error.message}</p>}
            <div className="actions"><button className="btn primary">Save</button><button type="button" className="btn quiet" onClick={cancel}>Cancel</button></div>
        </form>
    );
}
