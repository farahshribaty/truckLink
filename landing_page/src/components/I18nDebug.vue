<template>
    <div class="i18n-debug" v-if="visible">
      <h3>I18n Debug Info</h3>
      <div class="debug-info">
        <p><strong>Current Locale:</strong> {{ localeInfo }}</p>
        <p><strong>Legacy Mode:</strong> {{ legacyMode }}</p>
        <p><strong>Vue Version:</strong> {{ vueVersion }}</p>
        <p><strong>Vue I18n Version:</strong> {{ i18nVersion }}</p>
        <hr>
        <p>Sample translation: {{ sampleTranslation }}</p>
        <div class="buttons">
          <button @click="testLocaleEn">Test EN</button>
          <button @click="testLocaleAr">Test AR</button>
          <button @click="close">Close</button>
        </div>
      </div>
    </div>
  </template>
  
  <script>
  import { version as vueVersion } from 'vue'
  
  export default {
    name: 'I18nDebug',
    data() {
      return {
        visible: true,
        i18nVersion: 'Unknown',
        sampleTranslation: 'None'
      }
    },
    computed: {
      localeInfo() {
        try {
          const locale = this.$i18n.locale
          return `${locale} (${typeof locale})`
        } catch (error) {
          return `Error: ${error.message}`
        }
      },
      legacyMode() {
        try {
          return this.$i18n.mode === 'legacy' ? 'Yes' : 'No'
        } catch (error) {
          return `Error: ${error.message}`
        }
      },
      vueVersion() {
        return vueVersion
      }
    },
    methods: {
      testLocaleEn() {
        try {
          this.$i18n.locale = 'en'
          this.updateSampleTranslation()
        } catch (error) {
          console.error('Error setting locale to EN:', error)
          this.sampleTranslation = `Error: ${error.message}`
        }
      },
      testLocaleAr() {
        try {
          this.$i18n.locale = 'ar'
          this.updateSampleTranslation()
        } catch (error) {
          console.error('Error setting locale to AR:', error)
          this.sampleTranslation = `Error: ${error.message}`
        }
      },
      updateSampleTranslation() {
        try {
          this.sampleTranslation = this.$t('header.home')
        } catch (error) {
          this.sampleTranslation = `Error: ${error.message}`
        }
      },
      close() {
        this.visible = false
      },
      detectI18nVersion() {
        try {
          // Try to determine vue-i18n version
          const compositionApi = typeof this.$i18n.global !== 'undefined'
          this.i18nVersion = compositionApi ? '9.x (Composition API)' : '9.x (Legacy/Options API)'
        } catch (error) {
          this.i18nVersion = `Detection error: ${error.message}`
        }
      }
    },
    mounted() {
      this.detectI18nVersion()
      this.updateSampleTranslation()
    }
  }
  </script>
  
  <style scoped>
  .i18n-debug {
    position: fixed;
    bottom: 10px;
    left: 10px;
    background-color: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px;
    font-size: 14px;
    max-width: 400px;
    z-index: 9999;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  }
  
  h3 {
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 16px;
  }
  
  .debug-info p {
    margin: 5px 0;
  }
  
  .buttons {
    margin-top: 10px;
    display: flex;
    gap: 10px;
  }
  
  button {
    padding: 5px 10px;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
  }
  
  button:hover {
    background-color: #0069d9;
  }
  </style>