import axios from 'axios';

// Create axios instance with base configuration
const api = axios.create({
    baseURL: '/api',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
});

// Request interceptor
api.interceptors.request.use(
    (config) => {
        return config;
    },
    (error) => {
        return Promise.reject(error);
    }
);

// Response interceptor
api.interceptors.response.use(
    (response) => {
        return response;
    },
    (error) => {
        console.error('API Error:', error.response?.data || error.message);
        return Promise.reject(error);
    }
);

// Ticket API methods
export const ticketApi = {
    // Get all tickets with optional filters
    getTickets(params = {}) {
        return api.get('/tickets', { params });
    },

    // Get single ticket
    getTicket(id) {
        return api.get(`/tickets/${id}`);
    },

    // Create new ticket
    createTicket(data) {
        return api.post('/tickets', data);
    },

    // Update ticket
    updateTicket(id, data) {
        return api.patch(`/tickets/${id}`, data);
    },

    // Classify ticket
    classifyTicket(id) {
        return api.post(`/tickets/${id}/classify`);
    },

    // Export tickets as CSV
    exportTickets(params = {}) {
        return api.get('/tickets', {
            params: { ...params, export: 'csv' },
            responseType: 'blob'
        });
    }
};

// Stats API methods
export const statsApi = {
    // Get dashboard statistics
    getStats() {
        return api.get('/stats');
    }
};

export default api;
