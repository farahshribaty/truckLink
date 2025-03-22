<template>
    <section :id="id" class="download-section section bg-light">
      <div class="container">
        <div class="download-container">
          <div class="download-content">
            <h2 class="download-title">{{ $t('download.title') }}</h2>
            <p class="download-description">{{ $t('download.subtitle') }}</p>
            <div class="download-buttons">
              <a href="#" class="download-button">
                <i class="fab fa-google-play"></i>
                <span class="button-text">
                  <span class="small-text">{{ $t('download.android') }}</span>
                </span>
              </a>
              <!-- <a href="#" class="download-button">
                <i class="fab fa-apple"></i>
                <span class="button-text">
                  <span class="small-text">{{ $t('download.ios') }}</span>
                </span>
              </a> -->
            </div>
          </div>
          <div class="download-image">
            <!-- <img src="@/assets/images/mobile-app.png" alt="Tradinos Mobile App" /> -->
          </div>
        </div>
      </div>
    </section>
  </template>
  
  <script>
  export default {
    name: 'DownloadSection',
    props: {
      id: {
        type: String,
        default: 'download'
      }
    }
  }
  </script>
  
  <style scoped>
  @import '../assets/styles/colors.css';
  
  .download-container {
    display: flex;
    align-items: center;
    gap: 3rem;
  }
  
  .download-content {
    flex: 1;
  }
  
  .download-title {
    font-size: var(--font-size-2xl);
    margin-bottom: 1rem;
    color: var(--dark);
  }
  
  .download-description {
    margin-bottom: 2rem;
    color: var(--gray);
    max-width: 500px;
  }
  
  .download-buttons {
    display: flex;
    gap: 1rem;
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
    transition: background-color 0.3s ease;
  }
  
  .download-button:hover {
    background-color: var(--gray-dark);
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
  
  .download-image {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
  }
  
  .download-image img {
    max-width: 100%;
    max-height: 500px;
    object-fit: contain;
  }
  
  @media (max-width: 991px) {
    .download-container {
      flex-direction: column-reverse;
      text-align: center;
    }
    
    .download-description {
      margin-left: auto;
      margin-right: auto;
    }
    
    .download-buttons {
      justify-content: center;
    }
  }
  
  @media (max-width: 576px) {
    .download-buttons {
      flex-direction: column;
      align-items: center;
    }
    
    .download-button {
      width: 100%;
      justify-content: center;
    }
  }
  </style>