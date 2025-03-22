<template>
    <header class="header">
      <div class="container">
        <div class="logo-wrapper">
          <img src="../assets/images/logo.png" alt="TruckLink Logo" class="logo" />
          <h1 class="company-name">TruckLink</h1>
        </div>
        <nav class="main-nav">
          <ul class="nav-links">
            <li><a href="#hero" class="nav-link">{{ $t('header.home') }}</a></li>
            <li><a href="#features" class="nav-link">{{ $t('header.features') }}</a></li>
            <li><a href="#why-us" class="nav-link">{{ $t('header.whyUs') }}</a></li>
            <li><a href="#faq" class="nav-link">{{ $t('header.faq') }}</a></li>
            <li><a href="#contact" class="nav-link">{{ $t('header.contact') }}</a></li>
          </ul>
        </nav>
        <div class="auth-buttons">
          <button class="btn btn-outline">{{ $t('header.login') }}</button>
        </div>
        <div class="mobile-menu-toggle">
          <i class="fas fa-bars"></i>
        </div>
      </div>
    </header>
  </template>
  
  <script>
  export default {
    name: 'HeaderComponent',
    data() {
      return {
        mobileMenuOpen: false
      }
    },
    methods: {
      toggleMobileMenu() {
        this.mobileMenuOpen = !this.mobileMenuOpen
      }
    }
  }
  </script>
  
  <style scoped>
  @import '../assets/styles/colors.css';
  
  .header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    background-color: var(--white);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    direction: rtl;
  }
  
  .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 2rem;
    max-width: 1200px;
    margin: 0 auto;
  }
  
  .logo-wrapper {
    display: flex;
    align-items: center;
  }
  
  .logo {
    height: 40px;
    margin-left: 0.5rem;
  }
  
  .company-name {
    font-size: var(--font-size-xl);
    font-weight: 700;
    color: var(--primary);
    margin: 0;
  }
  
  .main-nav {
    display: flex;
  }
  
  .nav-links {
    display: flex;
    list-style: none;
    margin: 0;
    padding: 0;
  }
  
  .nav-link {
    color: var(--dark);
    text-decoration: none;
    font-weight: 500;
    padding: 0.5rem 1rem;
    transition: color 0.3s ease;
  }
  
  .nav-link:hover {
    color: var(--primary);
  }
  
  .auth-buttons {
    display: flex;
    gap: 0.5rem;
  }
  
  .btn {
    padding: 0.5rem 1rem;
    border-radius: 4px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
  }
  
  .btn-primary {
    background-color: var(--primary);
    color: var(--white);
  }
  
  .btn-primary:hover {
    background-color: var(--primary-dark);
  }
  
  .btn-outline {
    background-color: transparent;
    border: 1px solid var(--primary);
    color: var(--primary);
  }
  
  .btn-outline:hover {
    background-color: var(--primary-light);
    color: var(--white);
  }
  
  .mobile-menu-toggle {
    display: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--dark);
  }
  
  @media (max-width: 768px) {
    .main-nav, .auth-buttons {
      display: none;
    }
    
    .mobile-menu-toggle {
      display: block;
    }
  }
  </style>