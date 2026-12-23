import { Link, useNavigate } from 'react-router';
import { addDays, agoText, day, dayOf, time, untilText } from '../lib/dates';
import { roughMoney } from '../lib/money';
import { useBusiness } from '../lib/session';
import { useApi } from '../lib/useApi';
import { Await, Number, Status } from '../parts/ui';

function Slip({ to, copy, number, title, customer, foot, amount }) {
    return (
        <li>
            <Link to={to} className={`slip copy-${copy}`}>
                {number && <Number value={number} />}
                <strong>{title}</strong>
                <span>{customer.name}{customer.suburb && `, ${customer.suburb}`}</span>
                <span className="slip-foot"><span>{foot}</span>{amount !== undefined && <b>{roughMoney(amount)}</b>}</span>
            </Link>
        </li>
    );
}

function Lane({ title, lane, empty, all, children }) {
    return (
        <section className="lane">
            <h2>{title} <span className="count">{lane.count}</span></h2>
            {lane.items.length ? <ul>{lane.items.map(children)}</ul> : <p className="empty">{empty}</p>}
            {lane.count > 0 && <Link className="more" to={all}>See all{lane.count > lane.items.length && ` ${lane.count}`}<span className="sr"> in {title.toLowerCase()}</span></Link>}
        </section>
    );
}

export function Week({ jobs, monday, today, onPick }) {
    const { timezone } = useBusiness();
    const days = Array.from({ length: 7 }, (_, i) => addDays(monday, i));

    return (
        <ol className="week">
            {days.map((date) => {
                const here = jobs.filter((job) => dayOf(job.starts_at, timezone) === date);
                return (
                    <li key={date} className={`${date === today ? 'is-today' : ''}${here.length ? '' : ' is-free'}`}>
                        <h3><span>{day(date, { weekday: 'short' })}</span> {day(date, { day: 'numeric' })}</h3>
                        {here.map((job) => (
                            <button key={job.id} className={`slip small copy-${job.status}`} onClick={() => onPick(job)}>
                                <span className="slip-foot"><b>{time(job.starts_at, timezone)}</b><Status value={job.status} /></span>
                                <strong>{job.title}</strong>
                                <span>{job.customer.suburb}{job.crew && `, ${job.crew}`}</span>
                            </button>
                        ))}
                        {!here.length && <p>Free</p>}
                    </li>
                );
            })}
        </ol>
    );
}

export default function Board() {
    const request = useApi('board');

    return (
        <div className="page wide">
            <Await request={request} what="your board">{(board) => <Sheet board={board} />}</Await>
        </div>
    );
}

function Sheet({ board }) {
    const { lanes, summary, today } = board;
    const toDo = lanes.enquiries.count + lanes.to_book.count;

    return (
        <>
            <div className="head">
                <div>
                    <h1>{day(today, { weekday: 'long', day: 'numeric', month: 'long' })}</h1>
                    <p className="lede">
                        {toDo ? `${lanes.enquiries.count} to quote and ${lanes.to_book.count} to book.` : 'Nothing is waiting on you.'}
                        {' '}{roughMoney(summary.waiting_cents)} is with customers
                        {summary.ending_soon > 0 && `, and ${summary.ending_soon} of those ${summary.ending_soon === 1 ? 'quotes runs' : 'quotes run'} out this week`}.
                        {summary.accepted_this_month_cents > 0 && ` ${roughMoney(summary.accepted_this_month_cents)} accepted this month.`}
                    </p>
                </div>
                <div className="actions">
                    <Link className="btn" to="/enquiries/new">Take a call</Link>
                    <Link className="btn primary" to="/quotes/new">New quote</Link>
                </div>
            </div>
            <div className="lanes">
                <Lane title="To quote" lane={lanes.enquiries} empty="No new requests." all="/enquiries">
                    {(e) => <Slip key={e.id} to={`/quotes/new?enquiry=${e.id}`} copy="enquiry" title={e.title} customer={e.customer} foot={`${agoText(e.received_at)}, ${e.source}`} />}
                </Lane>
                <Lane title="Drafts" lane={lanes.drafts} empty="No drafts." all="/quotes?status=draft">
                    {(q) => <Slip key={q.id} to={`/quotes/${q.id}`} copy="draft" number={q.number} title={q.title} customer={q.customer} foot="Not sent" amount={q.total_cents} />}
                </Lane>
                <Lane title="With customers" lane={lanes.waiting} empty="No quotes are out." all="/quotes?status=sent">
                    {(q) => <Slip key={q.id} to={`/quotes/${q.id}`} copy="sent" number={q.number} title={q.title} customer={q.customer} foot={untilText(q.valid_until, today)} amount={q.total_cents} />}
                </Lane>
                <Lane title="To book" lane={lanes.to_book} empty="Every accepted job has a date." all="/jobs">
                    {(j) => <Slip key={j.id} to={`/jobs?book=${j.id}`} copy="accepted" number={j.quote_number} title={j.title} customer={j.customer} foot="Accepted" amount={j.total_cents} />}
                </Lane>
            </div>
            <section>
                <div className="section-head"><h2>This week</h2><Link to="/jobs">Open jobs</Link></div>
                <WeekLinks board={board} />
            </section>
        </>
    );
}

function WeekLinks({ board }) {
    const navigate = useNavigate();
    return <Week jobs={board.week} monday={board.monday} today={board.today} onPick={(job) => navigate(`/jobs?book=${job.id}`)} />;
}
