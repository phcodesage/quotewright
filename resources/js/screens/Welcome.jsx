import { useState } from 'react';

const COPIES = [
    ['draft', 'White', 'You write it up.'],
    ['sent', 'Yellow', 'It goes to the customer.'],
    ['accepted', 'Green', "They said yes. Book it in."],
];

export default function Welcome({ start, notice }) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    const open = async () => {
        setBusy(true);
        setError(null);
        try {
            await start();
        } catch (problem) {
            setError(problem.message);
            setBusy(false);
        }
    };

    return (
        <main className="welcome">
            <div className="welcome-words">
                <p className="wordmark">Quotewright</p>
                <h1>From the first call to the job done, on one docket.</h1>
                <p>Quotes and jobs for a small trade business. Your demo is a made-up electrician with its own sample customers, so change anything you like. It clears after a day.</p>
                {notice && <p className="notice" role="status">{notice}</p>}
                <button className="btn primary big" onClick={open} disabled={busy}>{busy ? 'Setting up your demo…' : 'Open the demo'}</button>
                {error && <p className="field-error" role="alert">{error}</p>}
                <p className="fine">No sign-up and nothing to fill in.</p>
            </div>
            <ol className="copies">
                {COPIES.map(([status, name, line], i) => (
                    <li key={status} className={`slip copy-${status}`} style={{ '--i': i }}>
                        <span className="stamp">1040</span>
                        <strong>{name} copy</strong>
                        <span>{line}</span>
                    </li>
                ))}
            </ol>
        </main>
    );
}
