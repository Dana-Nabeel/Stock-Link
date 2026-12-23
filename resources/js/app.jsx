import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';

function App() {
    return (
        <main className="grid min-h-screen place-items-center p-6">
            <h1 className="text-2xl font-semibold">ستوك لينك</h1>
        </main>
    );
}

createRoot(document.getElementById('app')).render(
    <StrictMode>
        <App />
    </StrictMode>,
);
