import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router';
import App from './App';
import CrashScreen from './parts/CrashScreen';

createRoot(document.getElementById('app')).render(
    <StrictMode>
        <BrowserRouter>
            <CrashScreen>
                <App />
            </CrashScreen>
        </BrowserRouter>
    </StrictMode>,
);
