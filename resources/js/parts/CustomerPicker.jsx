import { useEffect, useState } from 'react';
import { api, send } from '../lib/api';
import { Field } from './ui';

/** Type to find a customer, or add the name you typed as a new one. */
export default function CustomerPicker({ value, onChange, error }) {
    const [text, setText] = useState('');
    const [found, setFound] = useState([]);
    const [problem, setProblem] = useState(null);

    useEffect(() => {
        if (value) return;
        const controller = new AbortController();
        const wait = setTimeout(() => {
            api(`customers?search=${encodeURIComponent(text)}`, { signal: controller.signal })
                .then(({ data }) => setFound(data.slice(0, 6)))
                .catch(() => {});
        }, 200);
        return () => { clearTimeout(wait); controller.abort(); };
    }, [text, value]);

    if (value) {
        return (
            <div className="field">
                <span className="field-label">Customer</span>
                <span className="picked"><strong>{value.name}</strong>{value.suburb && ` ${value.suburb}`} <button type="button" className="link" onClick={() => onChange(null)}>Change</button></span>
            </div>
        );
    }

    const add = async () => {
        try {
            onChange((await send('POST', 'customers', { name: text.trim() })).data);
        } catch (failure) {
            setProblem(failure.message);
        }
    };

    return (
        <div className="picker">
            <Field label="Customer" error={problem ?? error}>
                <input value={text} onChange={(e) => setText(e.target.value)} placeholder="Start typing a name or suburb" autoComplete="off" />
            </Field>
            <ul>
                {found.map((customer) => <li key={customer.id}><button type="button" onClick={() => onChange(customer)}><strong>{customer.name}</strong> {customer.suburb}</button></li>)}
                {text.trim() && <li><button type="button" onClick={add}>Add “{text.trim()}” as a new customer</button></li>}
            </ul>
        </div>
    );
}
