<template>
    <header class="header" :class="{ 'scrolled': isScrolled }">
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
            <!-- <li><a href="#contact" class="nav-link">{{ $t('header.contact') }}</a></li> -->
          </ul>
        </nav>
        <div class="auth-buttons">
          <button class="btn btn-outline">{{ $t('header.login') }}</button>
          <button class="btn btn-primary">{{ $t('header.register') }}</button>
        </div>
        <div class="mobile-menu-toggle" @click="toggleMobileMenu">
          <i class="fas fa-bars"></i>
        </div>
      </div>
      <div class="mobile-menu" :class="{ 'active': mobileMenuOpen }">
        <ul class="mobile-nav-links">
          <li><a href="#hero" class="mobile-nav-link" @click="closeMobileMenu">{{ $t('header.home') }}</a></li>
          <li><a href="#features" class="mobile-nav-link" @click="closeMobileMenu">{{ $t('header.features') }}</a></li>
          <li><a href="#why-us" class="mobile-nav-link" @click="closeMobileMenu">{{ $t('header.whyUs') }}</a></li>
          <li><a href="#faq" class="mobile-nav-link" @click="closeMobileMenu">{{ $t('header.faq') }}</a></li>
          <li><a href="#contact" class="mobile-nav-link" @click="closeMobileMenu">{{ $t('header.contact') }}</a></li>
          <li class="mobile-buttons">
            <button class="btn btn-outline">{{ $t('header.login') }}</button>
            <button class="btn btn-primary">{{ $t('header.register') }}</button>
          </li>
        </ul>
      </div>
    </header>
  </template>
  
  <script>
  export default {
    name: 'HeaderComponent',
    data() {
      return {
        mobileMenuOpen: false,
        isScrolled: false
      }
    },
    methods: {
      toggleMobileMenu() {
        this.mobileMenuOpen = !this.mobileMenuOpen
        if (this.mobileMenuOpen) {
          document.body.style.overflow = 'hidden'
        } else {
          document.body.style.overflow = ''
        }
      },
      closeMobileMenu() {
        this.mobileMenuOpen = false
        document.body.style.overflow = ''
      },
      handleScroll() {
        this.isScrolled = window.scrollY > 50
      }
    },
    mounted() {
      window.addEventListener('scroll', this.handleScroll)
      this.handleScroll() // Check initial scroll position
    },
    beforeUnmount() {
      window.removeEventListener('scroll', this.handleScroll)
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
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    z-index: 1000;
    transition: all 0.3s ease;
    padding: 1rem 0;
    direction: rtl;
  }
  
  .header.scrolled {
    padding: 0.6rem 0;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    background-color: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
  }
  
  .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 2rem;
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
    transition: all 0.3s ease;
  }
  
  .header.scrolled .logo {
    height: 35px;
  }
  
  .company-name {
    font-size: var(--font-size-xl);
    font-weight: 700;
    color: var(--primary);
    margin: 0;
    transition: all 0.3s ease;
  }
  
  .header.scrolled .company-name {
    font-size: calc(var(--font-size-xl) - 0.15rem);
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
    border-bottom: 2px solid transparent;
    transition: all 0.3s ease;
    position: relative;
  }
  
  .nav-link:hover {
    color: var(--primary);
  }
  
  .nav-link.active {
    color: var(--primary);
    font-weight: 600;
  }
  
  .nav-link.active::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 1rem;
    right: 1rem;
    height: 2px;
    background-color: var(--primary);
    border-radius: 2px;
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
  
  .mobile-menu {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100vh;
    background-color: var(--white);
    padding: 2rem;
    transform: translateX(-100%);
    transition: transform 0.3s ease;
    z-index: 999;
    overflow-y: auto;
  }
  
  .mobile-menu.active {
    transform: translateX(0);
  }
  
  .mobile-nav-links {
    list-style: none;
    padding: 0;
    margin: 2rem 0;
  }
  
  .mobile-nav-link {
    display: block;
    padding: 1rem 0;
    font-size: 1.2rem;
    color: var(--dark);
    text-decoration: none;
    border-bottom: 1px solid var(--gray-light);
  }
  
  .mobile-nav-link:hover {
    color: var(--primary);
  }
  
  .mobile-buttons {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-top: 2rem;
  }
  
  .mobile-buttons .btn {
    width: 100%;
    padding: 0.75rem;
    text-align: center;
  }
  
  @media (max-width: 768px) {
    .main-nav, .auth-buttons {
      display: none;
    }
    
    .mobile-menu-toggle {
      display: block;
    }
    
    .mobile-menu {
      display: block;
    }
  }
  </style>