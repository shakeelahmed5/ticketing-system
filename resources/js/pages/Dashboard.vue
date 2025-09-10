<template>
  <div class="dashboard">
    <h2 class="dashboard__title">Dashboard</h2>

    <div v-if="loading" class="dashboard__loading">
      Loading statistics...
    </div>

    <div v-else class="dashboard__content">
      <!-- Summary Cards -->
      <div class="dashboard__summary">
        <div class="summary-card">
          <div class="summary-card__icon">📊</div>
          <div class="summary-card__content">
            <h3 class="summary-card__title">Total Tickets</h3>
            <p class="summary-card__value">{{ stats.total_tickets }}</p>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-card__icon">✅</div>
          <div class="summary-card__content">
            <h3 class="summary-card__title">Classified</h3>
            <p class="summary-card__value">{{ stats.classified_tickets }}</p>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-card__icon">⏳</div>
          <div class="summary-card__content">
            <h3 class="summary-card__title">Unclassified</h3>
            <p class="summary-card__value">{{ stats.unclassified_tickets }}</p>
          </div>
        </div>
      </div>

      <!-- Charts Section -->
      <div class="dashboard__charts">
        <!-- Status Chart -->
        <div class="chart-container">
          <h3 class="chart-container__title">Tickets by Status</h3>
          <canvas ref="statusChart" class="chart-container__canvas"></canvas>
        </div>

        <!-- Category Chart -->
        <div class="chart-container">
          <h3 class="chart-container__title">Tickets by Category</h3>
          <canvas ref="categoryChart" class="chart-container__canvas"></canvas>
        </div>
      </div>

      <!-- Detailed Stats -->
      <div class="dashboard__details">
        <div class="stats-table">
          <h3>Status Breakdown</h3>
          <table class="stats-table__table">
            <thead>
              <tr>
                <th>Status</th>
                <th>Count</th>
                <th>Percentage</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="status in stats.status_counts" :key="status.status">
                <td>
                  <span class="status-badge" :class="`status-badge--${status.status}`">
                    {{ status.label }}
                  </span>
                </td>
                <td>{{ status.count }}</td>
                <td>{{ getPercentage(status.count, stats.total_tickets) }}%</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="stats-table">
          <h3>Category Breakdown</h3>
          <table class="stats-table__table">
            <thead>
              <tr>
                <th>Category</th>
                <th>Count</th>
                <th>Percentage</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="category in stats.category_counts" :key="category.category">
                <td>{{ category.label }}</td>
                <td>{{ category.count }}</td>
                <td>{{ getPercentage(category.count, stats.total_tickets) }}%</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { statsApi } from '../api.js';
import Chart from 'chart.js/auto';

export default {
  name: 'Dashboard',
  data() {
    return {
      stats: {
        status_counts: [],
        category_counts: [],
        total_tickets: 0,
        classified_tickets: 0,
        unclassified_tickets: 0
      },
      loading: false,
      statusChart: null,
      categoryChart: null
    }
  },
  mounted() {
    this.loadStats();
  },
  beforeUnmount() {
    if (this.statusChart) {
      this.statusChart.destroy();
    }
    if (this.categoryChart) {
      this.categoryChart.destroy();
    }
  },
  methods: {
    async loadStats() {
      this.loading = true;
      try {
        const response = await statsApi.getStats();
        this.stats = response.data;
        
        // Create charts after data is loaded and DOM is updated
        this.$nextTick(() => {
          setTimeout(() => {
            console.log('Creating charts with data:', this.stats);
            this.createStatusChart();
            this.createCategoryChart();
          }, 100);
        });
      } catch (error) {
        console.error('Failed to load stats:', error);
        alert('Failed to load statistics');
      } finally {
        this.loading = false;
      }
    },

    createStatusChart() {
      try {
        console.log('Creating status chart...');
        if (!this.$refs.statusChart) {
          console.error('Status chart canvas not found');
          return;
        }

        const ctx = this.$refs.statusChart.getContext('2d');
        console.log('Status chart data:', this.stats.status_counts);
        
        if (this.statusChart) {
          this.statusChart.destroy();
        }

        this.statusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: this.stats.status_counts.map(s => s.label),
          datasets: [{
            data: this.stats.status_counts.map(s => s.count),
            backgroundColor: [
              '#3B82F6', // blue
              '#10B981', // green
              '#F59E0B', // yellow
              '#8B5CF6', // purple
              '#EF4444'  // red
            ],
            borderWidth: 2,
            borderColor: 'var(--color-background)'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          aspectRatio: 1.5,
          plugins: {
            legend: {
              position: 'bottom',
              labels: {
                color: '#3b82f6',
                padding: 15,
                boxWidth: 12
              }
            }
          }
        }
      });
      } catch (error) {
        console.error('Error creating status chart:', error);
      }
    },

    createCategoryChart() {
      try {
        console.log('Creating category chart...');
        if (!this.$refs.categoryChart) {
          console.error('Category chart canvas not found');
          return;
        }

        const ctx = this.$refs.categoryChart.getContext('2d');
        console.log('Category chart data:', this.stats.category_counts);
        
        if (this.categoryChart) {
          this.categoryChart.destroy();
        }

        this.categoryChart = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: this.stats.category_counts.map(c => c.label),
          datasets: [{
            label: 'Tickets',
            data: this.stats.category_counts.map(c => c.count),
            backgroundColor: '#3B82F6',
            borderColor: '#2563EB',
            borderWidth: 1
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          aspectRatio: 1.5,
          plugins: {
            legend: {
              display: false
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                color: '#3b82f6',
                maxTicksLimit: 6
              },
              grid: {
                color: 'var(--color-border)'
              }
            },
            x: {
              ticks: {
                color: '#3b82f6',
                maxRotation: 45
              },
              grid: {
                color: 'var(--color-border)'
              }
            }
          }
        }
      });
      } catch (error) {
        console.error('Error creating category chart:', error);
      }
    },

    getPercentage(count, total) {
      if (total === 0) return 0;
      return ((count / total) * 100).toFixed(1);
    }
  }
}
</script>
