import { Component } from 'react';

/** If a screen fails to draw, say so and offer a way back instead of a blank page. */
export default class CrashScreen extends Component {
    state = { crashed: false };

    static getDerivedStateFromError() {
        return { crashed: true };
    }

    render() {
        if (!this.state.crashed) return this.props.children;

        return (
            <main className="page">
                <h1>This screen stopped working</h1>
                <p className="lede">Your saved quotes and jobs are safe.</p>
                <p><a className="btn primary" href="/">Go to the board</a></p>
            </main>
        );
    }
}
