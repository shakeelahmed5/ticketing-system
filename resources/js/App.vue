<template>
  <div id="app" :class="{ 'theme--dark': isDarkTheme }">
    <nav class="nav">
      <div class="nav__container">
        <h1 class="nav__title">Smart Ticket Triage</h1>
        <div class="nav__actions">
          <button 
            @click="toggleTheme" 
            class="nav__theme-toggle"
            :title="isDarkTheme ? 'Switch to light theme' : 'Switch to dark theme'"
          >
            {{ isDarkTheme ? '☀️' : '🌙' }}
          </button>
        </div>
      </div>
    </nav>

    <nav class="nav-secondary">
      <div class="nav-secondary__container">
        <router-link to="/tickets" class="nav-secondary__link">
          Tickets
        </router-link>
        <router-link to="/dashboard" class="nav-secondary__link">
          Dashboard
        </router-link>
      </div>
    </nav>

    <main class="main">
      <router-view />
    </main>
  </div>
</template>

<script>
export default {
  name: 'App',
  data() {
    return {
      isDarkTheme: false
    }
  },
  mounted() {
    // Load theme preference from localStorage
    const savedTheme = localStorage.getItem('theme');
    this.isDarkTheme = savedTheme === 'dark';
  },
  methods: {
    toggleTheme() {
      this.isDarkTheme = !this.isDarkTheme;
      localStorage.setItem('theme', this.isDarkTheme ? 'dark' : 'light');
    }
  }
}
</script>
