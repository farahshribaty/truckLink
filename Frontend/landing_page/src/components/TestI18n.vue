<template>
    <div class="test-i18n">
      <h2>I18n Test</h2>
      <p>Current Locale: {{ $i18n.locale }}</p>
      <p>Translation Test: {{ $t('header.home') }}</p>
      
      <div class="buttons">
        <button @click="setLocale('en')">Switch to English</button>
        <button @click="setLocale('ar')">Switch to Arabic</button>
      </div>
    </div>
  </template>
  
  <script>
  export default {
    name: 'TestI18n',
    methods: {
      setLocale(locale) {
        this.$i18n.locale = locale
      }
    }
  }
  </script>
  
  <style scoped>
  .test-i18n {
    max-width: 500px;
    margin: 40px auto;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
    background-color: #f9f9f9;
  }
  
  .buttons {
    margin-top: 20px;
    display: flex;
    gap: 10px;
  }
  
  button {
    padding: 10px 15px;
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