// Language change mixin to help components refresh when language changes
export default {
    mounted() {
      // Listen for language change events from App.vue
      window.addEventListener('languageChanged', this.onLanguageChanged);
      // Listen for i18n native events
      window.addEventListener('i18n-locale-changed', this.onLanguageChanged);
    },
    beforeUnmount() {
      // Clean up listeners
      window.removeEventListener('languageChanged', this.onLanguageChanged);
      window.removeEventListener('i18n-locale-changed', this.onLanguageChanged);
    },
    methods: {
      onLanguageChanged() {
        // Force the component to re-render
        this.$forceUpdate();
      }
    }
  }