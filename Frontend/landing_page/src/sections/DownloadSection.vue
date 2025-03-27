<template>
    <section :id="id" class="download-section section bg-light">
      <div class="container">
        <div class="centered-content">
          <div class="download-content">
            <h2 class="download-title">{{ $t('download.title') }}</h2>
            <p class="download-description">{{ $t('download.subtitle') }}</p>
            <div class="phone-mockups">
             
            </div>
            <div class="download-buttons">
              <a href="#" class="download-button">
                <i class="fab fa-google-play"></i>
                <span class="button-text">
                  <span class="small-text">{{ $t('download.android') }}</span>
                </span>
              </a>
          
            </div>
          </div>
        </div>
      </div>
    </section>
  </template>
  
  <script>
  import languageMixin from '@/mixins/languageMixin'
  
  export default {
    name: 'DownloadSection',
    mixins: [languageMixin],
    props: {
      id: {
        type: String,
        default: 'download'
      }
    }
  }
  </script>
  
  <style scoped>
  @import '@/assets/styles/colors.css';
  
  .download-section {
    padding: 5rem 0;
    background: linear-gradient(to bottom, var(--white), var(--gray-light));
  }
  
  .centered-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    max-width: 800px;
    margin: 0 auto;
  }
  
  .download-content {
    width: 100%;
  }
  
  .download-title {
    font-size: var(--font-size-2xl);
    margin-bottom: 1rem;
    color: var(--dark);
  }
  
  .download-description {
    margin-bottom: 2rem;
    color: var(--gray);
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
  }
  
  .phone-mockups {
    margin: 2rem 0;
    display: flex;
    justify-content: center;
  }
  
  .phone-mockup {
    position: relative;
    max-width: 300px;
    margin: 0 auto;
  }
  
  .app-image {
    width: 100%;
    height: auto;
    border-radius: 20px;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
  }
  
  .download-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
  }
  
  .download-button {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1.5rem;
    background-color: var(--dark);
    color: var(--white);
    border-radius: 8px;
    text-decoration: none;
    transition: background-color 0.3s ease, transform 0.3s ease;
  }
  
  .download-button:hover {
    background-color: var(--primary);
    transform: translateY(-3px);
  }
  
  .download-button i {
    font-size: 2rem;
  }
  
  .button-text {
    display: flex;
    flex-direction: column;
  }
  
  .small-text {
    font-size: var(--font-size-sm);
    line-height: 1.2;
  }
  
  @media (max-width: 576px) {
    .download-buttons {
      flex-direction: column;
      align-items: center;
      gap: 1rem;
    }
    
    .download-button {
      width: 100%;
      max-width: 220px;
      justify-content: center;
    }
  }
  </style>