import axios from 'axios';

// Make axios available globally
window.axios = axios;

// Configure axios defaults
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * CSRF Token Configuration for Axios
 * 
 * Automatically includes CSRF token in all axios requests
 * Token is read from meta tag set by Laravel and refreshed for each request
 */

// Set up axios request interceptor to always use fresh CSRF token
window.axios.interceptors.request.use(
    (config) => {
        // Get fresh CSRF token for each request
        const csrfToken = document.head.querySelector('meta[name="csrf-token"]') as HTMLMetaElement;
        
        if (csrfToken) {
            config.headers['X-CSRF-TOKEN'] = csrfToken.content;
        } else {
            console.error('❌ CSRF token not found in meta tag for axios request');
        }
        
        return config;
    },
    (error) => {
        return Promise.reject(error);
    }
);

// Initial check for CSRF token presence
const initialCsrfToken = document.head.querySelector('meta[name="csrf-token"]') as HTMLMetaElement;
if (initialCsrfToken) {
    console.log('✅ Dynamic CSRF token configured for axios requests');
} else {
    console.error('❌ CSRF token not found in meta tag');
    console.error('Ensure <meta name="csrf-token" content="{{ csrf_token() }}"> is in your layout');
}
