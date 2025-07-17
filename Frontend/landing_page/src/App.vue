<template>
    <div id="app" :dir="getDirection()">
      <Header />
      <Main />
      <Footer />
      <div class="language-switcher">
        <button @click="changeLanguage('en')" :class="{ active: getCurrentLocale() === 'en' }">English</button>
        <button @click="changeLanguage('ar')" :class="{ active: getCurrentLocale() === 'ar' }">العربية</button>
      </div>
    </div>
  </template>
  
  <script>
  import Header from '@/layouts/Header.vue'
  import Main from '@/layouts/Main.vue'
  import Footer from '@/layouts/Footer.vue'
  import { initSmoothScrolling, initActiveNavigation } from '@/utils/scrollNavigation'

  export default {
    name: 'App',
    components: {
      Header,
      Main,
      Footer
    },
    methods: {
      changeLanguage(locale) {
        try {
          if (this.$i18n && this.$i18n.locale) {
            // Vue I18n 9.x with Composition API
            if (typeof this.$i18n.locale === 'object' && this.$i18n.locale.value !== undefined) {
              this.$i18n.locale.value = locale;
            } 
            // Vue I18n 9.x with Options API or Vue I18n 8.x
            else if (typeof this.$i18n.locale === 'string' || typeof this.$i18n.locale === 'function') {
              this.$i18n.locale = locale;
            }
            document.documentElement.lang = locale;
            document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';
            localStorage.setItem('userLanguage', locale);
            window.location.reload();
          }
        } catch (e) {
          console.warn('Failed to change language:', e);
          localStorage.setItem('userLanguage', locale);
          window.location.reload();
        }
      },
      getDirection() {
        try {
          if (this.$i18n && this.$i18n.locale) {
            const locale = this.getCurrentLocale();
            return locale === 'ar' ? 'rtl' : 'ltr';
          }
        } catch (e) {
          console.warn('Failed to get direction:', e);
        }
        // Default to LTR if i18n is not available or error occurs
        return 'ltr';
      },
      getCurrentLocale() {
        try {
          if (this.$i18n && this.$i18n.locale) {
            // Vue I18n 9.x with Composition API
            if (typeof this.$i18n.locale === 'object' && this.$i18n.locale.value !== undefined) {
              return this.$i18n.locale.value;
            }
            // Vue I18n 9.x with Options API or Vue I18n 8.x
            else if (typeof this.$i18n.locale === 'string') {
              return this.$i18n.locale;
            }
            else if (typeof this.$i18n.locale === 'function') {
              return this.$i18n.locale();
            }
          }
        } catch (e) {
          console.warn('Failed to get current locale:', e);
        }
        
        // Fall back to localStorage or default
        return localStorage.getItem('userLanguage') || 'en';
      }
    },
    created() {
    // Load saved language preference or default to English
    const savedLanguage = localStorage.getItem('userLanguage')
    if (savedLanguage) {
      this.$i18n.locale = savedLanguage
      document.documentElement.lang = savedLanguage
      document.documentElement.dir = savedLanguage === 'ar' ? 'rtl' : 'ltr'
    } else {
      // Default to English
      document.documentElement.lang = 'en'
      document.documentElement.dir = 'ltr'
    }
  },
  mounted() {
    // Initialize smooth scrolling for navigation links
    initSmoothScrolling()
    
    // Initialize active section tracking
    initActiveNavigation()
  }
}

  
  </script>
  
  <style>
  @import '@/assets/styles/colors.css';
  @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap');
  @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css');
  
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }
  
  body {
    font-family: 'Tajawal', sans-serif;
    color: var(--dark);
    background-color: var(--white);
    line-height: 1.6;
  }
  
  #app {
    text-align: right;
  }
  
  h1, h2, h3, h4, h5, h6 {
    font-weight: 700;
    line-height: 1.2;
    margin-bottom: 1rem;
  }
  
  a {
    text-decoration: none;
    color: inherit;
  }
  
  .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
  }
  
  .section {
    padding: 5rem 0;
  }
  
  .section-title {
    font-size: var(--font-size-2xl);
    text-align: center;
    margin-bottom: 2rem;
    position: relative;
    padding-bottom: 1rem;
  }
  
  .section-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 3px;
    background-color: var(--primary);
  }
  
  .section-subtitle {
    text-align: center;
    font-size: var(--font-size-lg);
    color: var(--gray);
    margin-bottom: 3rem;
    max-width: 700px;
    margin-left: auto;
    margin-right: auto;
  }
  
  .btn {
    display: inline-block;
    padding: 0.75rem 1.5rem;
    border-radius: 4px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
    border: none;
  }
  
  .btn-lg {
    padding: 1rem 2rem;
    font-size: var(--font-size-lg);
  }
  
  .btn-primary {
    background-color: var(--primary);
    color: var(--white);
  }
  
  .btn-primary:hover {
    background-color: var(--primary-dark);
  }
  
  .btn-outline {
    background-color: transparent;
    border: 1px solid var(--primary);
    color: var(--primary);
  }
  
  .btn-outline:hover {
    background-color: var(--primary-light);
    color: var(--white);
  }
  
  .btn-white {
    background-color: var(--white);
    color: var(--primary);
  }
  
  .btn-white:hover {
    background-color: var(--gray-light);
  }
  
  .text-primary {
    color: var(--primary);
  }
  
  .bg-primary {
    background-color: var(--primary);
  }
  
  .bg-light {
    background-color: var(--gray-light);
  }
  
  .bg-dark {
    background-color: var(--dark);
  }
  
  @media (max-width: 768px) {
    .section {
      padding: 4rem 0;
    }
    
    .section-title {
      font-size: var(--font-size-xl);
    }
    
    .section-subtitle {
      font-size: var(--font-size-md);
    }
  }
  
  .language-switcher {
    position: fixed;
    bottom: 20px;
    right: 20px;
    display: flex;
    gap: 5px;
    z-index: 1000;
  }
  
  .language-switcher button {
    padding: 8px 12px;
    border-radius: 4px;
    border: 1px solid var(--primary);
    background-color: var(--white);
    color: var(--primary);
    cursor: pointer;
    transition: all 0.3s ease;
  }
  
  .language-switcher button.active {
    background-color: var(--primary);
    color: var(--white);
  }
  
  .language-switcher button:hover {
    background-color: var(--primary-light);
    color: var(--white);
  }
  </style>