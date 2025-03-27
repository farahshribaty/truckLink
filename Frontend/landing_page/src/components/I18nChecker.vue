<template>
    <div class="i18n-checker" v-if="showDebug">
      <div class="debug-panel">
        <h3>I18n Debug Information</h3>
        <div class="info-item">
          <strong>Current Locale:</strong> {{ $i18n.locale }}
        </div>
        <div class="info-item">
          <strong>Available Languages:</strong> {{ availableLocales }}
        </div>
        <div class="info-item">
          <strong>Translation Test:</strong>
          <ul>
            <li>Header Home: {{ $t('header.home') }}</li>
            <li>Features Title: {{ $t('features.title') }}</li>
            <li>Why Us Title: {{ $t('whyUs.title') }}</li>
            <li>FAQ Title: {{ $t('faq.title') }}</li>
          </ul>
        </div>
        <div class="actions">
          <button @click="switchToEnglish">Test English</button>
          <button @click="switchToArabic">Test Arabic</button>
          <button @click="closeDebug">Close</button>
        </div>
      </div>
    </div>
  </template>
  
  <script>
  export default {
    name: 'I18nChecker',
    data() {
      return {
        showDebug: true
      }
    },
    computed: {
      availableLocales() {
        try {
          // Try to get locales from different possible i18n implementations
          return Object.keys(this.$i18n.messages || {}).join(', ') || 'Unknown';
        } catch (e) {
          return 'Error: ' + e.message;
        }
      }
    },
    methods: {
      switchToEnglish() {
        this.$i18n.locale = 'en';
        document.documentElement.dir = 'ltr';
        document.documentElement.lang = 'en';
      },
      switchToArabic() {
        this.$i18n.locale = 'ar';
        document.documentElement.dir = 'rtl';
        document.documentElement.lang = 'ar';
      },
      closeDebug() {
        this.showDebug = false;
      }
    }
  }
  </script>
  
  <style scoped>
  .i18n-checker {
    position: fixed;
    bottom: 10px;
    left: 10px;
    z-index: 9999;
  }
  
  .debug-panel {
    background-color: rgba(255, 255, 255, 0.95);
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 15px;
    width: 300px;
    font-size: 14px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  }
  
  h3 {
    margin-top: 0;
    margin-bottom: 10px;
    color: #333;
  }
  
  .info-item {
    margin-bottom: 10px;
  }
  
  .actions {
    display: flex;
    gap: 8px;
    margin-top: 15px;
  }
  
  button {
    padding: 5px 10px;
    background-color: #59a52c;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
  }
  
  button:hover {
    background-color: #437d21;
  }
  </style>