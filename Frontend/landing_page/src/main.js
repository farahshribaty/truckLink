import { createApp } from 'vue'
import App from './App.vue'
import i18n from './i18n' // Use the primary i18n implementation
import { checkTranslations } from './i18n/checkTranslations'

// Check if translations are loaded properly
console.log('Available translations:', checkTranslations());

// Check i18n instance
console.log('i18n global messages:', i18n.global?.messages);
console.log('i18n available locales:', i18n.global?.availableLocales);

const app = createApp(App)
app.use(i18n)
app.mount('#app')