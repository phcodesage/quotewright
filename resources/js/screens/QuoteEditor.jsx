import { useEffect, useRef, useState } from 'react';
import { Navigate, useNavigate, useParams, useSearchParams } from 'react-router';
import { api, send } from '../lib/api';
import { addDays } from '../lib/dates';
import { fromHundredths, lineCents, money, quoteTotals, toHundredths } from '../lib/money';
import { useBusiness } from '../lib/session';
import CustomerPicker from '../parts/CustomerPicker';
import { Back, Field, Loading, Problem } from '../parts/ui';

const UNITS = ['each', 'hour', 'metre', 'job'];
let nextKey = 0;
const blankLine = () => ({ key: nextKey++, description: '', quantity: '1', unit: 'each', price: '', is_optional: false });

const fromQuote = (quote) => ({
    customer: quote.customer,
    title: quote.title,
    notes: quote.notes ?? '',
    valid_until: quote.valid_until,
    lines: quote.lines.map((line) => ({
        key: nextKey++,
        description: line.description,
        quantity: fromHundredths(line.quantity_hundredths),
        unit: line.unit,
        price: fromHundredths(line.unit_price_cents),
        is_optional: line.is_optional,
    })),
});

/** Fetches whatever the form starts from: a draft, a customer's request, or nothing. */
export default function QuoteEditor() {
    const { id } = useParams();
    const [params] = useSearchParams();
    const { today } = useBusiness();
    const [start, setStart] = useState(null);
    const [error, setError] = useState(null);
    const enquiryId = params.get('enquiry');
    const customerId = params.get('customer');

    useEffect(() => {
        const blank = { customer: null, title: '', notes: '', valid_until: addDays(today, 30), lines: [blankLine()] };
        const load = async () => {
            if (id) {
                const { data } = await api(`quotes/${id}`);
                return data.status === 'draft' ? fromQuote(data) : 'locked';
            }
            if (enquiryId) {
                const { data } = await api(`enquiries/${enquiryId}`);
                return { ...blank, customer: data.customer, title: data.title, enquiry: data };
            }
            if (customerId) return { ...blank, customer: (await api(`customers/${customerId}`)).data };
            return blank;
        };
        load().then(setStart).catch(setError);
    }, [id, enquiryId, customerId, today]);

    if (error) return <div className="page"><Problem error={error} /></div>;
    if (!start) return <div className="page"><Loading what="the quote" /></div>;
    if (start === 'locked') return <Navigate to={`/quotes/${id}`} replace />;

    return <Form id={id} start={start} />;
}

function Form({ id, start }) {
    const business = useBusiness();
    const navigate = useNavigate();
    const [form, setForm] = useState(start);
    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);
    const lastLine = useRef(null);
    const fields = error?.fields ?? {};

    const set = (changes) => setForm((now) => ({ ...now, ...changes }));
    const setLine = (key, changes) => setForm((now) => ({
        ...now, lines: now.lines.map((line) => (line.key === key ? { ...line, ...changes } : line)),
    }));
    const addLine = () => {
        set({ lines: [...form.lines, blankLine()] });
        requestAnimationFrame(() => lastLine.current?.focus());
    };

    const amounts = form.lines.map((line) => ({
        quantity_hundredths: toHundredths(line.quantity) ?? 0,
        unit_price_cents: toHundredths(line.price) ?? 0,
        is_selected: !line.is_optional,
    }));
    const totals = quoteTotals(amounts, business.gst_basis_points);

    const save = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        try {
            const { data } = await send(id ? 'PUT' : 'POST', id ? `quotes/${id}` : 'quotes', {
                customer_id: form.customer?.id ?? null,
                enquiry_id: form.enquiry?.id ?? null,
                title: form.title,
                notes: form.notes || null,
                valid_until: form.valid_until,
                lines: form.lines.map((line) => ({
                    description: line.description,
                    quantity_hundredths: toHundredths(line.quantity),
                    unit: line.unit,
                    unit_price_cents: toHundredths(line.price),
                    is_optional: line.is_optional,
                })),
            });
            navigate(`/quotes/${data.id}`);
        } catch (problem) {
            setError(problem);
            setBusy(false);
        }
    };

    return (
        <div className="page">
            <Back to={id ? `/quotes/${id}` : '/quotes'}>{id ? 'Quote' : 'Quotes'}</Back>
            <h1>{id ? 'Edit quote' : 'New quote'}</h1>
            {form.enquiry?.details && <blockquote className="request"><p>{form.enquiry.details}</p><footer>{form.enquiry.customer.name}, by {form.enquiry.source}</footer></blockquote>}
            <form className="docket copy-draft editor" onSubmit={save} noValidate>
                <div className="row">
                    <CustomerPicker value={form.customer} onChange={(customer) => set({ customer })} error={fields.customer_id} />
                    <Field label="Good until" error={fields.valid_until}><input type="date" value={form.valid_until} min={business.today} onChange={(e) => set({ valid_until: e.target.value })} /></Field>
                </div>
                <Field label="Job" error={fields.title}><input value={form.title} onChange={(e) => set({ title: e.target.value })} placeholder="Switchboard replacement" /></Field>

                <fieldset className="edit-lines">
                    <legend>Work and materials</legend>
                    {form.lines.map((line, i) => {
                        const problem = (name) => fields[`lines.${i}.${name}`];
                        return (
                            <div className="edit-line" key={line.key}>
                                <Field label="Description" error={problem('description')}>
                                    <input ref={i === form.lines.length - 1 ? lastLine : null} value={line.description} onChange={(e) => setLine(line.key, { description: e.target.value })} />
                                </Field>
                                <Field label="Qty" error={problem('quantity_hundredths')}><input inputMode="decimal" className="num" value={line.quantity} onChange={(e) => setLine(line.key, { quantity: e.target.value })} /></Field>
                                <Field label="Unit"><select value={line.unit} onChange={(e) => setLine(line.key, { unit: e.target.value })}>{UNITS.map((unit) => <option key={unit}>{unit}</option>)}</select></Field>
                                <Field label="Price" error={problem('unit_price_cents')}><input inputMode="decimal" className="num" value={line.price} placeholder="0.00" onChange={(e) => setLine(line.key, { price: e.target.value })} /></Field>
                                <div className="edit-line-end">
                                    <b>{money(lineCents(amounts[i].quantity_hundredths, amounts[i].unit_price_cents))}</b>
                                    <label className="tick"><input type="checkbox" checked={line.is_optional} onChange={(e) => setLine(line.key, { is_optional: e.target.checked })} /> Optional extra</label>
                                    {form.lines.length > 1 && <button type="button" className="link" onClick={() => set({ lines: form.lines.filter((other) => other.key !== line.key) })}>Remove<span className="sr"> {line.description || `line ${i + 1}`}</span></button>}
                                </div>
                            </div>
                        );
                    })}
                    <button type="button" className="btn" onClick={addLine}>Add a line</button>
                </fieldset>

                <Field label="Notes for the customer" error={fields.notes}><textarea rows="3" value={form.notes} onChange={(e) => set({ notes: e.target.value })} /></Field>

                <div className="editor-foot">
                    <dl className="sums" aria-live="polite">
                        <div><dt>Subtotal</dt><dd>{money(totals.subtotal)}</dd></div>
                        <div><dt>GST</dt><dd>{money(totals.gst)}</dd></div>
                        <div className="total"><dt>Total</dt><dd>{money(totals.total)}</dd></div>
                    </dl>
                    {error && <p className="field-error" role="alert">{Object.keys(fields).length ? 'Fix the fields marked above, then save again.' : error.message}</p>}
                    <button className="btn primary" disabled={busy}>{busy ? 'Saving…' : 'Save draft'}</button>
                </div>
            </form>
        </div>
    );
}
