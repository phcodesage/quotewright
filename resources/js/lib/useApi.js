import { useCallback, useEffect, useState } from 'react';
import { api } from './api';

/**
 * Loads a path and keeps the last result on screen while the next one loads.
 * Changing the path cancels the request in flight, so a slow old answer can
 * never replace a newer one.
 */
export function useApi(path) {
    const [state, setState] = useState({ json: null, error: null, loading: true });
    const [version, setVersion] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setState((now) => ({ ...now, loading: true }));

        api(path, { signal: controller.signal })
            .then((json) => setState({ json, error: null, loading: false }))
            .catch((error) => {
                if (error.name !== 'AbortError') setState((now) => ({ ...now, error, loading: false }));
            });

        return () => controller.abort();
    }, [path, version]);

    const reload = useCallback(() => setVersion((n) => n + 1), []);

    return { ...state, data: state.json?.data ?? null, reload };
}
