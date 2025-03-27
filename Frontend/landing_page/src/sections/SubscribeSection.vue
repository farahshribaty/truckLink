<template>
    <section :id="id" class="subscribe-section section">
      <div class="container">
        <div class="subscribe-card">
          <div class="subscribe-content">
            <h2 class="subscribe-title">{{ $t('subscribe.title') }}</h2>
            <p class="subscribe-description">{{ $t('subscribe.subtitle') }}</p>
            <form class="subscribe-form">
              <input type="email" :placeholder="$t('subscribe.placeholder')" class="subscribe-input" />
              <button type="submit" class="btn btn-primary">{{ $t('subscribe.button') }}</button>
            </form>
          </div>
          <div class="subscribe-illustration">
            <img src="../assets/images/newsletter-illustration.svg" alt="Stay Updated" />
          </div>
        </div>
      </div>
    </section>
  </template>
  
  <script>
  export default {
    name: 'SubscribeSection',
    props: {
      id: {
        type: String,
        default: 'subscribe'
      }
    }
  }
  </script>
  
  <style scoped>
  @import '../assets/styles/colors.css';
  
  .subscribe-section {
    padding-bottom: 3rem;
  }
  
  .subscribe-card {
    display: flex;
    align-items: center;
    background-color: var(--primary);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(89, 165, 44, 0.2);
  }
  
  .subscribe-content {
    flex: 1;
    padding: 3rem;
    color: var(--white);
  }
  
  .subscribe-title {
    font-size: var(--font-size-2xl);
    margin-bottom: 1rem;
  }
  
  .subscribe-description {
    margin-bottom: 2rem;
    opacity: 0.9;
  }
  
  .subscribe-form {
    display: flex;
    max-width: 500px;
  }
  
  .subscribe-input {
    flex: 1;
    padding: 0.75rem 1rem;
    border: none;
    border-radius: 4px 0 0 4px;
    font-size: var(--font-size-md);
    outline: none;
  }
  
  .subscribe-form .btn {
    border-radius: 0 4px 4px 0;
    background-color: var(--dark);
  }
  
  .subscribe-form .btn:hover {
    background-color: var(--gray-dark);
  }
  
  .subscribe-illustration {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 2rem;
  }
  
  .subscribe-illustration img {
    max-width: 100%;
    max-height: 300px;
  }
  
  @media (max-width: 991px) {
    .subscribe-card {
      flex-direction: column-reverse;
    }
    
    .subscribe-content {
      padding: 2rem;
      text-align: center;
    }
    
    .subscribe-form {
      margin: 0 auto;
    }
    
    .subscribe-illustration {
      padding: 2rem 2rem 0;
    }
  }
  
  @media (max-width: 576px) {
    .subscribe-form {
      flex-direction: column;
      width: 100%;
    }
    
    .subscribe-input {
      border-radius: 4px;
      margin-bottom: 1rem;
    }
    
    .subscribe-form .btn {
      border-radius: 4px;
      width: 100%;
    }
  }
  </style>