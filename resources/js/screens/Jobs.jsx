import { useState } from 'react';
import { Link, useSearchParams } from 'react-router';
import { send } from '../lib/api';
import { addDays, day, localInput } from '../lib/dates';
import { money } from '../lib/money';
import { useBusiness } from '../lib/session';
import { useApi } from '../lib/useApi';
import { Await, Field, Number, Status } from '../parts/ui';
import { Week } from './Board';

export default function Jobs() {
    const [params, setParams] = useSearchParams();
    const { today } = useBusiness();
    const week = params.get('week');
    const request = useApi(`jobs${week ? `?week=${week}` : ''}`);
    const pick = (id) => setParams((now) => {
        const next = new URLSearchParams(now);
        if (id) next.set('book', id); else next.delete('book');
        return next;
    }, { replace: true });

    return (
        <div className="page wide">
            <Await request={request} what="jobs">
                {(jobs) => {
                    const { monday, to_book: toBook } = request.json.meta;
                    const open = [...jobs, ...toBook].find((job) => String(job.id) === params.get('book'));
                    const go = (days) => setParams({ week: addDays(monday, days) });
                    return (
                        <>
                            <div className="head">
                                <h1>Jobs, {day(monday)} to {day(addDays(monday, 6))}</h1>
                                <div className="actions">
                                    <button className="btn" onClick={() => go(-7)}>Week before</button>
                                    {week && <button className="btn" onClick={() => setParams({})}>This week</button>}
                                    <button className="btn" onClick={() => go(7)}>Week after</button>
                                </div>
                            </div>
                            {open && <JobForm key={open.id} job={open} done={() => { pick(null); request.reload(); }} close={() => pick(null)} />}
                            {toBook.some((job) => job !== open) && (
                                <section className="to-book">
                                    <h2>To book <span className="count">{toBook.filter((job) => job !== open).length}</span></h2>
                                    <ul>
                                        {toBook.filter((job) => job !== open).map((job) => (
                                            <li key={job.id}><button className="slip copy-accepted" onClick={() => pick(job.id)}>
                                                <Number value={job.quote_number} /><strong>{job.title}</strong><span>{job.customer.name}, {job.customer.suburb}</span>
                                                <span className="slip-foot"><span>Pick a day</span><b>{money(job.total_cents)}</b></span>
                                            </button></li>
                                        ))}
                                    </ul>
                                </section>
                            )}
                            <Week jobs={jobs} monday={monday} today={today} onPick={(job) => pick(job.id)} />
                        </>
                    );
                }}
            </Await>
        </div>
    );
}

function JobForm({ job, done, close }) {
    const { timezone } = useBusiness();
    const [form, setForm] = useState({ starts_at_local: localInput(job.starts_at, timezone), crew: job.crew ?? '', notes: job.notes ?? '' });
    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);
    const fields = error?.fields ?? {};
    const bind = (name) => ({ value: form[name], onChange: (e) => setForm({ ...form, [name]: e.target.value }) });

    const save = async (changes = {}) => {
        setBusy(true);
        setError(null);
        try {
            await send('PATCH', `jobs/${job.id}`, { ...form, starts_at_local: form.starts_at_local || null, crew: form.crew || null, notes: form.notes || null, ...changes });
            done();
        } catch (problem) {
            setError(problem);
            setBusy(false);
        }
    };

    const next = { booked: ['in_progress', 'Start job'], in_progress: ['done', 'Mark as done'] }[job.status];

    return (
        <form className={`slip form job-form copy-${job.status}`} onSubmit={(e) => { e.preventDefault(); save(); }}>
            <div className="head">
                <div><h2>{job.title}</h2><p>{job.customer.name}, {[job.customer.street, job.customer.suburb].filter(Boolean).join(', ')}{job.customer.phone && `. ${job.customer.phone}`}</p></div>
                <Status value={job.status} />
            </div>
            <div className="row">
                <Field label="Starts" error={fields.starts_at_local}><input type="datetime-local" {...bind('starts_at_local')} /></Field>
                <Field label="Who's going" error={fields.crew}><input {...bind('crew')} /></Field>
            </div>
            <Field label="Notes for the crew" error={fields.notes}><textarea rows="2" {...bind('notes')} /></Field>
            {error && !Object.keys(fields).length && <p className="field-error" role="alert">{error.message}</p>}
            <div className="actions">
                <button className={`btn${next ? '' : ' primary'}`} disabled={busy}>{job.starts_at ? 'Save' : 'Book it'}</button>
                {next && <button type="button" className="btn primary" disabled={busy} onClick={() => save({ status: next[0] })}>{next[1]}</button>}
                <Link className="btn" to={`/quotes/${job.quote_id}`}>Quote {job.quote_number}</Link>
                <button type="button" className="btn quiet" onClick={close}>Close</button>
            </div>
        </form>
    );
}
