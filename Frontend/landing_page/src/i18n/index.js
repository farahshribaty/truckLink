// Simple i18n implementation without relying on createI18n
import enMessages from './locales/en.json'
import arMessages from './locales/ar.json'

// Log the messages to confirm they're loading correctly
console.log('Loading i18n messages:', { 
  en_keys: Object.keys(enMessages),
  ar_keys: Object.keys(arMessages)
});

const messages = {
  en: enMessages,
  ar: arMessages
}

// Create a simple i18n plugin
const i18n = {
  install: (app) => {
    // Initial locale from localStorage or default to English
    const savedLanguage = localStorage.getItem('userLanguage') || 'en';
    
    // Create reactive properties for i18n
    app.config.globalProperties.$i18n = {
      locale: savedLanguage,
      messages: messages,
      
      // Add a refresh method
      refreshAll() {
        const event = new CustomEvent('i18n-locale-changed');
        window.dispatchEvent(event);
      }
    };
    
    // Add translation function
    app.config.globalProperties.$t = function(key) {
      const locale = app.config.globalProperties.$i18n.locale;
      const keys = key.split('.');
      let result = messages[locale];
      
      for (const k of keys) {
        if (!result || !result[k]) {
          // Fall back to English if key is missing
          let fallback = messages['en'];
          for (const fk of keys) {
            if (!fallback || !fallback[fk]) {
              return key; // Return the key if nothing is found
            }
            fallback = fallback[fk];
          }
          return fallback;
        }
        result = result[k];
      }
      
      return result;
    };
  }
};

export default i18n