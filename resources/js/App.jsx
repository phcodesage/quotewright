import { useCallback, useEffect, useState } from 'react';
import { Link, NavLink, Route, Routes, useLocation, useNavigate } from 'react-router';
import { api, send } from './lib/api';
import { SessionContext } from './lib/session';
import Board from './screens/Board';
import Customer from './screens/Customer';
import Customers from './screens/Customers';
import Enquiries from './screens/Enquiries';
import Jobs from './screens/Jobs';
import NewEnquiry from './screens/NewEnquiry';
import Quote from './screens/Quote';
import QuoteEditor from './screens/QuoteEditor';
import Quotes from './screens/Quotes';
import Welcome from './screens/Welcome';

const TABS = [['/', 'Board'], ['/quotes', 'Quotes'], ['/jobs', 'Jobs'], ['/customers', 'Customers']];

export default function App() {
    // undefined while we check, null when nobody is signed in
    const [session, setSession] = useState(undefined);
    const [notice, setNotice] = useState(null);
    const { pathname } = useLocation();
    const navigate = useNavigate();

    useEffect(() => {
        api('me').then(({ data }) => setSession(data)).catch((error) => {
            setSession(null);
            if (error.status !== 401) setNotice(error.message);
        });
    }, []);

    useEffect(() => {
        const signedOut = () => setSession((now) => {
            if (now) setNotice('That demo has been cleared. Start a new one to carry on.');
            return null;
        });
        window.addEventListener('signed-out', signedOut);
        return () => window.removeEventListener('signed-out', signedOut);
    }, []);

    // The braces matter. New versions of Chrome return a promise from scrollTo,
    // and React would try to call whatever an effect returns.
    useEffect(() => { window.scrollTo(0, 0); }, [pathname]);

    const start = useCallback(async () => {
        const { data } = await send('POST', 'demo');
        setNotice(null);
        setSession(data);
        navigate('/');
    }, [navigate]);

    const leave = async () => {
        await send('POST', 'logout').catch(() => {});
        setNotice(null);
        setSession(null);
        navigate('/');
    };

    if (session === undefined) return null;
    if (session === null) return <Welcome start={start} notice={notice} />;

    return (
        <SessionContext value={session}>
            <a className="skip" href="#main">Skip to content</a>
            <header className="bar">
                <Link to="/" className="wordmark">Quotewright</Link>
                <nav className="tabs" aria-label="Main">
                    {TABS.map(([to, label]) => <NavLink key={to} to={to} end={to === '/'}>{label}</NavLink>)}
                </nav>
                <div className="bar-end">
                    <span className="business">{session.business.name}</span>
                    <button className="bar-btn" onClick={leave}>Leave demo</button>
                </div>
            </header>
            <main id="main" tabIndex={-1}>
                <Routes>
                    <Route path="/" element={<Board />} />
                    <Route path="/enquiries" element={<Enquiries />} />
                    <Route path="/enquiries/new" element={<NewEnquiry />} />
                    <Route path="/quotes" element={<Quotes />} />
                    <Route path="/quotes/new" element={<QuoteEditor key="new" />} />
                    <Route path="/quotes/:id" element={<Quote />} />
                    <Route path="/quotes/:id/edit" element={<QuoteEditor key="edit" />} />
                    <Route path="/jobs" element={<Jobs />} />
                    <Route path="/customers" element={<Customers />} />
                    <Route path="/customers/:id" element={<Customer />} />
                    <Route path="*" element={<div className="page"><h1>Page not found</h1><p><Link to="/">Go to the board</Link></p></div>} />
                </Routes>
            </main>
        </SessionContext>
    );
}
