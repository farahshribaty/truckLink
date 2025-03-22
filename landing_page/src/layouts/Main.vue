<template>
    <main class="main-content">
      <HeroSection id="hero" />
      <FeaturesSection id="features" />
      <WhyUsSection id="why-us" />
      <FaqSection id="faq" />
      <!-- <SubscribeSection id="subscribe" /> -->
      <DownloadSection id="download" />
    </main>
  </template>
  
  <script>
  import HeroSection from '../sections/HeroSection.vue'
  import FeaturesSection from '../sections/FeaturesSection.vue'
  import WhyUsSection from '../sections/WhyUsSection.vue'
  import FaqSection from '../sections/FaqSection.vue'
  import SubscribeSection from '../sections/SubscribeSection.vue'
  import DownloadSection from '../sections/DownloadSection.vue'
  
  export default {
    name: 'MainContent',
    components: {
      HeroSection,
      FeaturesSection,
      WhyUsSection,
      FaqSection,
      SubscribeSection,
      DownloadSection
    }
  }
  </script>
  
  <style scoped>
  .main-content {
    margin-top: 80px; /* To account for the fixed header */
    overflow: hidden;
  }
  </style>