// Import translation files directly to check them
import enMessages from './locales/en.json'
import arMessages from './locales/ar.json'

// Function to check if keys exist in translation files
export function checkTranslations() {
  console.log('Checking translation files...');
  
  // Check English translations
  console.log('English translations:');
  console.log('- header.home:', enMessages.header?.home);
  console.log('- features.title:', enMessages.features?.title);
  console.log('- whyUs.title:', enMessages.whyUs?.title);
  console.log('- faq.title:', enMessages.faq?.title);
  
  // Check Arabic translations
  console.log('Arabic translations:');
  console.log('- header.home:', arMessages.header?.home);
  console.log('- features.title:', arMessages.features?.title);
  console.log('- whyUs.title:', arMessages.whyUs?.title);
  console.log('- faq.title:', arMessages.faq?.title);
  
  return {
    en: enMessages,
    ar: arMessages
  };
}

// Export the translation objects directly for inspection
export const translations = {
  en: enMessages,
  ar: arMessages
};