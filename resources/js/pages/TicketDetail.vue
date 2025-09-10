<template>
  <div class="ticket-detail">
    <div v-if="loading" class="ticket-detail__loading">
      Loading ticket...
    </div>

    <div v-else-if="ticket" class="ticket-detail__content">
      <!-- Header -->
      <div class="ticket-detail__header">
        <div class="ticket-detail__navigation">
          <router-link to="/tickets" class="ticket-detail__back">
            ← Back to Tickets
          </router-link>
        </div>
        <h1 class="ticket-detail__title">{{ ticket.subject }}</h1>
        <div class="ticket-detail__meta">
          <span class="status-badge" :class="`status-badge--${ticket.status}`">
            {{ ticket.status }}
          </span>
          <span class="ticket-detail__id">ID: {{ ticket.id }}</span>
        </div>
      </div>

      <!-- Content -->
      <div class="ticket-detail__body">
        <div class="ticket-detail__description">
          <h3>Description</h3>
          <p class="ticket-detail__text">{{ ticket.body }}</p>
        </div>

        <!-- Classification Section -->
        <div class="ticket-detail__classification">
          <h3>Classification</h3>
          
          <div class="classification-form">
            <div class="form-group">
              <label for="category" class="form-group__label">Category</label>
              <select
                id="category"
                v-model="formData.category"
                @change="updateTicket"
                class="form-group__select"
              >
                <option value="">Select Category</option>
                <option value="billing">Billing</option>
                <option value="technical">Technical</option>
                <option value="account">Account</option>
                <option value="sales">Sales</option>
                <option value="other">Other</option>
              </select>
            </div>

            <div class="form-group">
              <label for="note" class="form-group__label">Note</label>
              <textarea
                id="note"
                v-model="formData.note"
                @blur="updateTicket"
                rows="3"
                class="form-group__textarea"
                placeholder="Add a note..."
              ></textarea>
            </div>

            <div class="classification-form__actions">
              <button 
                v-if="!ticket.classified_at"
                @click="classifyTicket"
                :disabled="classifying"
                class="btn btn--primary"
              >
                {{ classifying ? 'Classifying...' : 'Run Classification' }}
              </button>
            </div>
          </div>

          <!-- Classification Results -->
          <div v-if="ticket.classified_at" class="classification-results">
            <h4>Classification Results</h4>
            <div class="classification-results__grid">
              <div class="classification-results__item">
                <label>Category:</label>
                <span v-if="ticket.category" class="category-badge">
                  {{ getCategoryLabel(ticket.category) }}
                </span>
                <span v-else class="classification-results__unclassified">Unclassified</span>
              </div>
              
              <div v-if="ticket.category_explanation" class="classification-results__item">
                <label>Explanation:</label>
                <p class="classification-results__explanation">{{ ticket.category_explanation }}</p>
              </div>
              
              <div v-if="ticket.category_confidence" class="classification-results__item">
                <label>Confidence:</label>
                <span class="confidence-bar">
                  <span 
                    class="confidence-bar__fill"
                    :style="{ width: (ticket.category_confidence * 100) + '%' }"
                  ></span>
                  <span class="confidence-bar__text">
                    {{ (ticket.category_confidence * 100).toFixed(1) }}%
                  </span>
                </span>
              </div>
              
              <div class="classification-results__item">
                <label>Source:</label>
                <span class="source-badge" :class="`source-badge--${ticket.category_source}`">
                  {{ ticket.category_source === 'ai' ? 'AI' : 'User' }}
                </span>
              </div>
              
              <div class="classification-results__item">
                <label>Classified At:</label>
                <span>{{ formatDateTime(ticket.classified_at) }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Status Update -->
        <div class="ticket-detail__status">
          <h3>Status</h3>
          <div class="form-group">
            <select
              v-model="formData.status"
              @change="updateTicket"
              class="form-group__select"
            >
              <option value="new">New</option>
              <option value="open">Open</option>
              <option value="pending">Pending</option>
              <option value="resolved">Resolved</option>
              <option value="closed">Closed</option>
            </select>
          </div>
        </div>

        <!-- Timestamps -->
        <div class="ticket-detail__timestamps">
          <h3>Timestamps</h3>
          <div class="timestamps">
            <div class="timestamps__item">
              <label>Created:</label>
              <span>{{ formatDateTime(ticket.created_at) }}</span>
            </div>
            <div class="timestamps__item">
              <label>Updated:</label>
              <span>{{ formatDateTime(ticket.updated_at) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div v-else class="ticket-detail__error">
      Ticket not found
    </div>
  </div>
</template>

<script>
import { ticketApi } from '../api.js';

export default {
  name: 'TicketDetail',
  props: {
    id: {
      type: String,
      required: true
    }
  },
  data() {
    return {
      ticket: null,
      loading: false,
      classifying: false,
      formData: {
        status: '',
        category: '',
        note: ''
      }
    }
  },
  mounted() {
    this.loadTicket();
  },
  methods: {
    async loadTicket() {
      this.loading = true;
      try {
        const response = await ticketApi.getTicket(this.id);
        this.ticket = response.data;
        this.formData = {
          status: this.ticket.status,
          category: this.ticket.category || '',
          note: this.ticket.note || ''
        };
      } catch (error) {
        console.error('Failed to load ticket:', error);
        alert('Failed to load ticket');
      } finally {
        this.loading = false;
      }
    },

    async updateTicket() {
      try {
        const response = await ticketApi.updateTicket(this.id, this.formData);
        this.ticket = response.data;
      } catch (error) {
        console.error('Failed to update ticket:', error);
        alert('Failed to update ticket');
      }
    },

    async classifyTicket() {
      this.classifying = true;
      try {
        await ticketApi.classifyTicket(this.id);
        
        // Poll for classification completion
        this.pollForClassification();
      } catch (error) {
        console.error('Failed to classify ticket:', error);
        alert('Failed to classify ticket');
        this.classifying = false;
      }
    },

    async pollForClassification() {
      const maxAttempts = 30; // 30 seconds max
      let attempts = 0;
      
      const poll = async () => {
        try {
          const response = await ticketApi.getTicket(this.id);
          const updatedTicket = response.data;
          
          if (updatedTicket.classified_at && updatedTicket.classified_at !== this.ticket.classified_at) {
            // Classification complete
            this.ticket = updatedTicket;
            this.classifying = false;
            return;
          }
          
          attempts++;
          if (attempts < maxAttempts) {
            setTimeout(poll, 1000);
          } else {
            // Timeout
            this.classifying = false;
            alert('Classification timed out');
          }
        } catch (error) {
          this.classifying = false;
          console.error('Failed to poll ticket status:', error);
        }
      };
      
      poll();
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

    formatDateTime(dateString) {
      return new Date(dateString).toLocaleString();
    }
  }
}
</script>
