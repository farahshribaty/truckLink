<template>
    <footer class="footer">
      <div class="container">
        <div class="footer-content">
          <div class="footer-section about">
            <div class="logo-wrapper">
              <img src="@/assets/images/logo-white.png" alt="TruckLink Logo" class="logo" />
              <!-- <h2 class="company-name">TruckLink</h2> -->
            </div>
            <p class="about-text">
              {{ $t('footer.about') }}
            </p>
            <div class="social-links">
              <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
              <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
              <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
              <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
            </div>
          </div>
          
          <div class="footer-section links">
            <h3 class="footer-title">{{ $t('footer.quickLinks') }}</h3>
            <ul class="footer-links">
              <li><a href="#hero">{{ $t('header.home') }}</a></li>
              <li><a href="#features">{{ $t('header.features') }}</a></li>
              <li><a href="#why-us">{{ $t('header.whyUs') }}</a></li>
              <li><a href="#faq">{{ $t('header.faq') }}</a></li>
              <li><a href="#contact">{{ $t('header.contact') }}</a></li>
            </ul>
          </div>
          
          <div class="footer-section contact">
            <h3 class="footer-title">{{ $t('footer.contactUs') }}</h3>
            <div class="contact-info">
              <div class="contact-item">
                <i class="fas fa-map-marker-alt"></i>
                <span>{{ $t('footer.address') }}</span>
              </div>
              <div class="contact-item">
                <i class="fas fa-phone"></i>
                <span>+966 12 345 6789</span>
              </div>
              <div class="contact-item">
                <i class="fas fa-envelope"></i>
                <span>info@tradinos.com</span>
              </div>
            </div>
          </div>
          
          <div class="footer-section newsletter">
            <h3 class="footer-title">{{ $t('footer.newsletter') }}</h3>
            <p>{{ $t('footer.subscribeMessage') }}</p>
            <form class="newsletter-form">
              <input type="email" :placeholder="$t('subscribe.placeholder')" class="newsletter-input" />
              <button type="submit" class="newsletter-button">{{ $t('footer.subscribe') }}</button>
            </form>
          </div>
        </div>
        
        <div class="footer-bottom">
          <p>&copy; 2025 Tradinos. {{ $t('footer.rights') }}</p>
          <div class="footer-bottom-links">
            <a href="#">{{ $t('footer.privacy') }}</a>
            <a href="#">{{ $t('footer.terms') }}</a>
          </div>
        </div>
      </div>
    </footer>
  </template>
  
  <script>
  export default {
    name: 'FooterComponent'
  }
  </script>
  
  <style scoped>
  @import '../assets//styles//colors.css';
  
  .footer {
    background-color: var(--dark);
    color: var(--white);
    padding: 4rem 0 1rem;
    direction: rtl;
  }
  
  .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
  }
  
  .footer-content {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 2rem;
    margin-bottom: 3rem;
  }
  
  .footer-section {
    display: flex;
    flex-direction: column;
  }
  
  .logo-wrapper {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
  }
  
  .logo {
    height: 100px;
    margin-left: 0.5rem;
  }
  
  .company-name {
    font-size: var(--font-size-lg);
    font-weight: 700;
    color: var(--white);
    margin: 0;
  }
  
  .about-text {
    margin-bottom: 1.5rem;
    line-height: 1.6;
  }
  
  .social-links {
    display: flex;
    gap: 1rem;
  }
  
  .social-link {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    background-color: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    color: var(--white);
    transition: all 0.3s ease;
  }
  
  .social-link:hover {
    background-color: var(--primary);
  }
  
  .footer-title {
    font-size: var(--font-size-lg);
    margin-bottom: 1.5rem;
    position: relative;
    padding-bottom: 0.5rem;
  }
  
  .footer-title::after {
    content: '';
    position: absolute;
    right: 0;
    bottom: 0;
    height: 2px;
    width: 50px;
    background-color: var(--primary);
  }
  
  .footer-links {
    list-style: none;
    padding: 0;
    margin: 0;
  }
  
  .footer-links li {
    margin-bottom: 0.75rem;
  }
  
  .footer-links a {
    color: var(--gray-light);
    text-decoration: none;
    transition: color 0.3s ease;
  }
  
  .footer-links a:hover {
    color: var(--primary);
  }
  
  .contact-info {
    display: flex;
    flex-direction: column;
    gap: 1rem;
  }
  
  .contact-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
  }
  
  .contact-item i {
    color: var(--primary);
  }
  
  .newsletter-form {
    display: flex;
    margin-top: 1rem;
  }
  
  .newsletter-input {
    flex: 1;
    padding: 0.75rem;
    border: none;
    border-radius: 4px 0 0 4px;
    outline: none;
  }
  
  .newsletter-button {
    background-color: var(--primary);
    color: var(--white);
    border: none;
    padding: 0 1.5rem;
    border-radius: 0 4px 4px 0;
    cursor: pointer;
    transition: background-color 0.3s ease;
  }
  
  .newsletter-button:hover {
    background-color: var(--primary-dark);
  }
  
  .footer-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 2rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
  }
  
  .footer-bottom p {
    margin: 0;
  }
  
  .footer-bottom-links {
    display: flex;
    gap: 1.5rem;
  }
  
  .footer-bottom-links a {
    color: var(--gray-light);
    text-decoration: none;
    transition: color 0.3s ease;
  }
  
  .footer-bottom-links a:hover {
    color: var(--primary);
  }
  
  @media (max-width: 991px) {
    .footer-content {
      grid-template-columns: repeat(2, 1fr);
    }
  }
  
  @media (max-width: 576px) {
    .footer-content {
      grid-template-columns: 1fr;
    }
    
    .footer-bottom {
      flex-direction: column;
      gap: 1rem;
      text-align: center;
    }
  }
  </style>