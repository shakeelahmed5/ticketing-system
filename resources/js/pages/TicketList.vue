<template>
  <div class="ticket-list">
    <div class="ticket-list__header">
      <h2 class="ticket-list__title">Tickets</h2>
      <button @click="showNewTicketModal = true" class="btn btn--primary">
        New Ticket
      </button>
    </div>

    <!-- Filters -->
    <div class="ticket-list__filters">
      <div class="filter-group">
        <input
          v-model="filters.search"
          @input="debouncedSearch"
          type="text"
          placeholder="Search tickets..."
          class="filter-group__input"
        />
      </div>
      
      <div class="filter-group">
        <select v-model="filters.status" @change="loadTickets" class="filter-group__select">
          <option value="">All Statuses</option>
          <option value="new">New</option>
          <option value="open">Open</option>
          <option value="pending">Pending</option>
          <option value="resolved">Resolved</option>
          <option value="closed">Closed</option>
        </select>
      </div>

      <div class="filter-group">
        <select v-model="filters.category" @change="loadTickets" class="filter-group__select">
          <option value="">All Categories</option>
          <option value="billing">Billing</option>
          <option value="technical">Technical</option>
          <option value="account">Account</option>
          <option value="sales">Sales</option>
          <option value="other">Other</option>
        </select>
      </div>

      <button @click="exportTickets" class="btn btn--secondary">
        Export CSV
      </button>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="ticket-list__loading">
      Loading tickets...
    </div>

    <!-- Tickets Table -->
    <div v-else class="ticket-list__table-container">
      <table class="ticket-table">
        <thead>
          <tr>
            <th>Subject</th>
            <th>Status</th>
            <th>Category</th>
            <th>Confidence</th>
            <th>Created</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="ticket in tickets.data" :key="ticket.id" class="ticket-table__row">
            <td class="ticket-table__subject">
              <router-link :to="`/tickets/${ticket.id}`" class="ticket-table__link">
                {{ ticket.subject }}
              </router-link>
              <span v-if="ticket.note" class="ticket-table__note-badge" title="Has note">📝</span>
            </td>
            <td>
              <span class="status-badge" :class="`status-badge--${ticket.status}`">
                {{ ticket.status }}
              </span>
            </td>
            <td>
              <div v-if="ticket.category" class="category-info">
                <span class="category-info__label">{{ getCategoryLabel(ticket.category) }}</span>
                <span 
                  v-if="ticket.category_explanation" 
                  class="category-info__tooltip"
                  :title="ticket.category_explanation"
                >
                  ℹ️
                </span>
              </div>
              <span v-else class="category-info__unclassified">Unclassified</span>
            </td>
            <td>
              <span v-if="ticket.category_confidence" class="confidence">
                {{ (ticket.category_confidence * 100).toFixed(1) }}%
              </span>
              <span v-else>-</span>
            </td>
            <td class="ticket-table__date">
              {{ formatDate(ticket.created_at) }}
            </td>
            <td>
              <button 
                v-if="!ticket.classified_at"
                @click="classifyTicket(ticket.id)"
                :disabled="classifyingTickets.includes(ticket.id)"
                class="btn btn--small btn--secondary"
              >
                {{ classifyingTickets.includes(ticket.id) ? 'Classifying...' : 'Classify' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="tickets.last_page > 1" class="pagination">
        <button 
          @click="changePage(tickets.current_page - 1)"
          :disabled="tickets.current_page === 1"
          class="pagination__btn"
        >
          Previous
        </button>
        
        <span class="pagination__info">
          Page {{ tickets.current_page }} of {{ tickets.last_page }}
        </span>
        
        <button 
          @click="changePage(tickets.current_page + 1)"
          :disabled="tickets.current_page === tickets.last_page"
          class="pagination__btn"
        >
          Next
        </button>
      </div>
    </div>

    <!-- New Ticket Modal -->
    <div v-if="showNewTicketModal" class="modal" @click="closeModal">
      <div class="modal__content" @click.stop>
        <div class="modal__header">
          <h3>Create New Ticket</h3>
          <button @click="closeModal" class="modal__close">&times;</button>
        </div>
        
        <form @submit.prevent="createTicket" class="modal__form">
          <div class="form-group">
            <label for="subject" class="form-group__label">Subject</label>
            <input
              id="subject"
              v-model="newTicket.subject"
              type="text"
              required
              class="form-group__input"
              placeholder="Enter ticket subject..."
            />
          </div>
          
          <div class="form-group">
            <label for="body" class="form-group__label">Description</label>
            <textarea
              id="body"
              v-model="newTicket.body"
              required
              rows="5"
              class="form-group__textarea"
              placeholder="Enter ticket description..."
            ></textarea>
          </div>
          
          <div class="modal__actions">
            <button type="button" @click="closeModal" class="btn btn--secondary">
              Cancel
            </button>
            <button type="submit" :disabled="creating" class="btn btn--primary">
              {{ creating ? 'Creating...' : 'Create Ticket' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import { ticketApi } from '../api.js';

export default {
  name: 'TicketList',
  data() {
    return {
      tickets: { data: [], current_page: 1, last_page: 1 },
      loading: false,
      creating: false,
      showNewTicketModal: false,
      classifyingTickets: [],
      filters: {
        search: '',
        status: '',
        category: ''
      },
      newTicket: {
        subject: '',
        body: ''
      },
      searchTimeout: null
    }
  },
  mounted() {
    this.loadTickets();
  },
  methods: {
    async loadTickets(page = 1) {
      this.loading = true;
      try {
        const response = await ticketApi.getTickets({
          ...this.filters,
          page,
          per_page: 15
        });
        this.tickets = response.data;
      } catch (error) {
        console.error('Failed to load tickets:', error);
        alert('Failed to load tickets');
      } finally {
        this.loading = false;
      }
    },

    debouncedSearch() {
      clearTimeout(this.searchTimeout);
      this.searchTimeout = setTimeout(() => {
        this.loadTickets();
      }, 500);
    },

    changePage(page) {
      this.loadTickets(page);
    },

    async createTicket() {
      this.creating = true;
      try {
        await ticketApi.createTicket(this.newTicket);
        this.closeModal();
        this.loadTickets();
        this.newTicket = { subject: '', body: '' };
      } catch (error) {
        console.error('Failed to create ticket:', error);
        alert('Failed to create ticket');
      } finally {
        this.creating = false;
      }
    },

    async classifyTicket(ticketId) {
      this.classifyingTickets.push(ticketId);
      try {
        await ticketApi.classifyTicket(ticketId);
        
        // Poll for classification completion
        this.pollForClassification(ticketId);
      } catch (error) {
        console.error('Failed to classify ticket:', error);
        alert('Failed to classify ticket');
        this.classifyingTickets = this.classifyingTickets.filter(id => id !== ticketId);
      }
    },

    async pollForClassification(ticketId) {
      const maxAttempts = 30; // 30 seconds max
      let attempts = 0;
      
      const poll = async () => {
        try {
          const response = await ticketApi.getTicket(ticketId);
          const ticket = response.data;
          
          if (ticket.classified_at) {
            // Classification complete
            this.classifyingTickets = this.classifyingTickets.filter(id => id !== ticketId);
            this.loadTickets(this.tickets.current_page);
            return;
          }
          
          attempts++;
          if (attempts < maxAttempts) {
            setTimeout(poll, 1000);
          } else {
            // Timeout
            this.classifyingTickets = this.classifyingTickets.filter(id => id !== ticketId);
            alert('Classification timed out');
          }
        } catch (error) {
          this.classifyingTickets = this.classifyingTickets.filter(id => id !== ticketId);
          console.error('Failed to poll ticket status:', error);
        }
      };
      
      poll();
    },

    async exportTickets() {
      try {
        const response = await ticketApi.exportTickets(this.filters);
        const blob = new Blob([response.data], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `tickets_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
      } catch (error) {
        console.error('Failed to export tickets:', error);
        alert('Failed to export tickets');
      }
    },

    closeModal() {
      this.showNewTicketModal = false;
      this.newTicket = { subject: '', body: '' };
    },

    getCategoryLabel(category) {
      const labels = {
        billing: 'Billing',
        technical: 'Technical',
        account: 'Account',
        sales: 'Sales',
        other: 'Other'
      };
      return labels[category] || category;
    },

    formatDate(dateString) {
      return new Date(dateString).toLocaleDateString();
    }
  }
}
</script>
