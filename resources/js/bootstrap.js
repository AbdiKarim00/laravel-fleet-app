import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Set up dynamic CSRF token for axios requests
window.axios.interceptors.request.use(
    (config) => {
        // Get fresh CSRF token for each request
        const token = document.head.querySelector('meta[name="csrf-token"]');
        if (token) {
            config.headers['X-CSRF-TOKEN'] = token.content;
        } else {
            console.error('CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token');
        }
        return config;
    },
    (error) => {
        return Promise.reject(error);
    }
);

// Initial check
const initialToken = document.head.querySelector('meta[name="csrf-token"]');
if (initialToken) {
    console.log('✅ Dynamic CSRF token configured for axios requests');
} else {
    console.error('CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token');
}

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

console.log('VITE_REVERB_APP_KEY:', import.meta.env.VITE_REVERB_APP_KEY);
console.log('VITE_REVERB_HOST:', import.meta.env.VITE_REVERB_HOST);
console.log('VITE_REVERB_PORT:', import.meta.env.VITE_REVERB_PORT);
console.log('VITE_REVERB_SCHEME:', import.meta.env.VITE_REVERB_SCHEME);

const forceTLS = (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https';
console.log('Computed forceTLS:', forceTLS);

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT,
    wssPort: import.meta.env.VITE_REVERB_PORT,
    forceTLS: forceTLS,
    enabledTransports: ['ws', 'wss'],
});

// Import and configure Ziggy for route generation
import { Ziggy } from './ziggy';
window.Ziggy = Ziggy;

// Add the route helper function - use ziggy-js package
import { route } from 'ziggy-js';
window.route = (name, params, absolute) => route(name, params, absolute, Ziggy);

