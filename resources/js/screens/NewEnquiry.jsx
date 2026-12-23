import { useState } from 'react';
import { useNavigate } from 'react-router';
import { send } from '../lib/api';
import { Back, Field } from '../parts/ui';

const BLANK = { customer_name: '', customer_phone: '', suburb: '', title: '', details: '', source: 'phone' };

export default function NewEnquiry() {
    const [form, setForm] = useState(BLANK);
    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);
    const navigate = useNavigate();
    const bind = (name) => ({ value: form[name], onChange: (e) => setForm({ ...form, [name]: e.target.value }) });
    const fields = error?.fields ?? {};

    const save = async (next) => {
        setBusy(true);
        setError(null);
        try {
            const { data } = await send('POST', 'enquiries', form);
            navigate(next === 'quote' ? `/quotes/new?enquiry=${data.id}` : '/');
        } catch (problem) {
            setError(problem);
            setBusy(false);
        }
    };

    return (
        <div className="page">
            <Back to="/">Board</Back>
            <h1>Take a call</h1>
            <form className="slip form copy-enquiry" noValidate onSubmit={(e) => { e.preventDefault(); save('board'); }}>
                <div className="row">
                    <Field label="Customer" error={fields.customer_name}><input {...bind('customer_name')} autoComplete="off" /></Field>
                    <Field label="Phone" error={fields.customer_phone}><input {...bind('customer_phone')} type="tel" autoComplete="off" /></Field>
                    <Field label="Suburb" error={fields.suburb}><input {...bind('suburb')} autoComplete="off" /></Field>
                </div>
                <Field label="What do they need?" error={fields.title}><input {...bind('title')} autoComplete="off" /></Field>
                <Field label="Details" error={fields.details} hint="Access, best time to visit, anything you'd forget by Friday."><textarea rows="4" {...bind('details')} /></Field>
                <Field label="How did they reach you?">
                    <select {...bind('source')}><option value="phone">Phone</option><option value="website">Website</option><option value="referral">Referral</option></select>
                </Field>
                {error && !Object.keys(fields).length && <p className="field-error" role="alert">{error.message}</p>}
                <div className="actions">
                    <button className="btn primary" disabled={busy}>Save request</button>
                    <button className="btn" type="button" disabled={busy} onClick={() => save('quote')}>Save and quote it</button>
                </div>
            </form>
        </div>
    );
}
