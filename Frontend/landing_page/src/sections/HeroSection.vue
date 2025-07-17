<template>
    <section :id="id" class="hero-section">
      <div class="hero-container">
        <div class="hero-content">
      
          
          <h1 class="hero-title" v-if="$i18n.locale === 'ar'">منصة <span class="text-primary">تراك لينك</span> لربط المصانع بشركات الشحن</h1>
          <h1 class="hero-title" v-else><span class="text-primary">TruckLink</span> {{ $t('hero.title') }}</h1>
          
          <p class="hero-subtitle">
            {{ $t('hero.subtitle') }}
          </p>

          <div class="hero-cta">
            <button class="btn btn-primary btn-lg" @click="onFactoryClick">
              {{$t('hero.joinFactory')}}
            </button>
            <button class="btn btn-outline btn-lg" @click="onShippingClick">
              {{$t('hero.joinShipping')}}
            </button>
          </div>
          
       
        </div>
        
        <div class="hero-image-container">
          <div class="hero-image">
            <img src="@/assets/images/hero-illustration.svg" alt="TruckLink Shipping" />
          </div>
          <div class="floating-stats">
            <div class="stats-card">
                <div class="hero-stats">
                    <div class="stat-item">
                <span class="stat-value"><AnimatedCounter :end="10000" suffix="+" /></span>
                <span class="stat-title">{{ $t('hero.stats.factories') || 'Factories' }}</span>
              </div>
              <div class="stat-item">
                <span class="stat-value"><AnimatedCounter :end="500" suffix="+" :delay="200" /></span>
                <span class="stat-title">{{ $t('hero.stats.shippingCompanies') || 'Shipping Companies' }}</span>
              </div>
              <div class="stat-item">
                <span class="stat-value"><AnimatedCounter :end="50000" suffix="+" :delay="400" /></span>
                <span class="stat-title">{{ $t('hero.stats.monthlyShipments') || 'Monthly Shipments' }}</span>
              </div>
          </div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- <div class="wave-shape">
        <svg viewBox="0 0 1200 120" preserveAspectRatio="none">
          <path d="M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z" opacity=".25" class="wave-fill"></path>
          <path d="M0,0V15.81C13,36.92,27.64,56.86,47.69,72.05,99.41,111.27,165,111,224.58,91.58c31.15-10.15,60.09-26.07,89.67-39.8,40.92-19,84.73-46,130.83-49.67,36.26-2.85,70.9,9.42,98.6,31.56,31.77,25.39,62.32,62,103.63,73,40.44,10.79,81.35-6.69,119.13-24.28s75.16-39,116.92-43.05c59.73-5.85,113.28,22.88,168.9,38.84,30.2,8.66,59,6.17,87.09-7.5,22.43-10.89,48-26.93,60.65-49.24V0Z" opacity=".5" class="wave-fill"></path>
          <path d="M0,0V5.63C149.93,59,314.09,71.32,475.83,42.57c43-7.64,84.23-20.12,127.61-26.46,59-8.63,112.48,12.24,165.56,35.4C827.93,77.22,886,95.24,951.2,90c86.53-7,172.46-45.71,248.8-84.81V0Z" class="wave-fill"></path>
        </svg>
      </div> -->
      
      <div class="hero-particles">
        <div v-for="n in 8" :key="n" :class="'particle particle-' + n"></div>
      </div>
    </section>
  </template>
  
  <script>
  import languageMixin from '@/mixins/languageMixin'
  import AnimatedCounter from '@/components/AnimatedCounter.vue'
  
  export default {
    name: 'HeroSection',
    components: {
      AnimatedCounter
    },
    mixins: [languageMixin],
    props: {
      id: {
        type: String,
        default: 'hero'
      }
    },
    methods: {
      onFactoryClick() {
        window.open('https://grad-trucklink-factory.8byteslab.com', '_blank');
      },
      onShippingClick() {
        window.open('https://grad-trucklink-shipping-company.8byteslab.com', '_blank');
      }
    }
  }
  </script>
  
  <style scoped>
  @import '@/assets/styles/colors.css';
  
  .hero-section {
    position: relative;
    padding: 8rem 0 12rem;
    background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
    color: var(--white);
    overflow: hidden;
  }
  
  .hero-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    align-items: center;
    position: relative;
    z-index: 10;
  }
  
  .badge-container {
    margin-bottom: 1.5rem;
  }
  
  .badge {
    display: inline-block;
    background-color: rgba(255, 255, 255, 0.15);
    border-radius: 50px;
    padding: 0.5rem 1rem;
    font-size: 0.9rem;
    font-weight: 500;
    backdrop-filter: blur(5px);
  }
  
  .hero-title {
    font-size: 3rem;
    font-weight: 800;
    margin-bottom: 1.5rem;
    line-height: 1.2;
    letter-spacing: -0.02em;
  }
  
  .hero-subtitle {
    font-size: var(--font-size-lg);
    margin-bottom: 2.5rem;
    opacity: 0.9;
    max-width: 600px;
    line-height: 1.6;
  }
  
  .hero-cta {
    display: flex;
    gap: 1rem;
    margin-bottom: 2.5rem;
  }
  
  .btn {
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    font-size: 1rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  
  .btn-lg {
    padding: 1rem 2rem;
    font-size: 1.1rem;
  }
  
  .btn-primary {
    background-color: var(--white);
    color: var(--primary);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
  }
  
  .btn-primary:hover {
    background-color: var(--gray-light);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
  }
  
  .btn-outline {
    background-color: transparent;
    border: 2px solid var(--white);
    color: var(--white);
  }
  
  .btn-outline:hover {
    background-color: var(--white);
    color: var(--primary);
    transform: translateY(-2px);
  }
  
  .trust-indicators {
    display: flex;
    gap: 1.5rem;
    margin-bottom: 2rem;
  }
  
  .trust-badge {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    opacity: 0.9;
  }
  
  .trust-badge i {
    font-size: 1rem;
    color: var(--white);
  }
  
  .hero-image-container {
    position: relative;
  }
  
  .hero-image {
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    z-index: 2;
  }
  
  .hero-image img {
    max-width: 100%;
    animation: float 6s ease-in-out infinite;
    filter: drop-shadow(0 20px 30px rgba(0, 0, 0, 0.15));
  }
  
  .floating-stats {
    position: absolute;
    bottom: -30px;
    left: 50%;
    transform: translateX(-50%);
    width: 90%;
    z-index: 3;
  }
  
  .stats-card {
    background-color: var(--white);
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
  }
  
  .hero-stats {
    display: flex;
    justify-content: space-around;
    gap: 2rem;
  }
  
  .stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
  }
  
  .stat-value {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 0.25rem;
  }
  
  .stat-title {
    font-size: var(--font-size-sm);
    color: var(--gray);
  }
  
  .wave-shape {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    overflow: hidden;
    line-height: 0;
    z-index: 1;
  }
  
  .wave-shape svg {
    position: relative;
    display: block;
    width: calc(100% + 1.3px);
    height: 150px;
  }
  
  /* .wave-fill {
    fill: var(--white);
  } */
  
  .hero-particles {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
    z-index: 0;
  }
  
  .particle {
    position: absolute;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    animation: float-particle 15s infinite linear;
  }
  
  .particle-1 {
    width: 80px;
    height: 80px;
    top: 15%;
    left: 10%;
    animation-duration: 25s;
  }
  
  .particle-2 {
    width: 60px;
    height: 60px;
    top: 25%;
    right: 5%;
    animation-duration: 30s;
    animation-delay: 2s;
  }
  
  .particle-3 {
    width: 40px;
    height: 40px;
    bottom: 30%;
    left: 20%;
    animation-duration: 20s;
    animation-delay: 4s;
  }
  
  .particle-4 {
    width: 100px;
    height: 100px;
    bottom: 40%;
    right: 15%;
    animation-duration: 22s;
    animation-delay: 6s;
  }
  
  .particle-5 {
    width: 50px;
    height: 50px;
    top: 60%;
    left: 5%;
    animation-duration: 18s;
    animation-delay: 1s;
  }
  
  .particle-6 {
    width: 70px;
    height: 70px;
    top: 40%;
    right: 25%;
    animation-duration: 28s;
    animation-delay: 3s;
  }
  
  .particle-7 {
    width: 90px;
    height: 90px;
    bottom: 10%;
    left: 30%;
    animation-duration: 35s;
    animation-delay: 5s;
  }
  
  .particle-8 {
    width: 40px;
    height: 40px;
    top: 30%;
    left: 40%;
    animation-duration: 26s;
    animation-delay: 7s;
  }
  
  @keyframes float-particle {
    0% {
      transform: translateY(0) rotate(0deg);
    }
    50% {
      transform: translateY(-30px) rotate(180deg);
    }
    100% {
      transform: translateY(0) rotate(360deg);
    }
  }
  
  @keyframes float {
    0% {
      transform: translateY(0px);
    }
    50% {
      transform: translateY(-20px);
    }
    100% {
      transform: translateY(0px);
    }
  }
  
  @media (max-width: 991px) {
    .hero-section {
      padding: 6rem 0 16rem;
    }
    
    .hero-container {
      grid-template-columns: 1fr;
      text-align: center;
    }
    
    .hero-content {
      order: 1;
    }
    
    .hero-subtitle {
      margin-left: auto;
      margin-right: auto;
    }
    
    .hero-cta {
      justify-content: center;
    }
    
    .trust-indicators {
      justify-content: center;
    }
    
    .hero-image-container {
      order: 0;
      margin-bottom: 2rem;
    }
    
    .hero-image img {
      max-width: 80%;
    }
    
    .floating-stats {
      bottom: -50px;
    }
  }
  
  @media (max-width: 767px) {
    .hero-title {
      font-size: 2.5rem;
    }
    
    .hero-stats {
      flex-direction: column;
      gap: 1.5rem;
    }
    
    .hero-section {
      padding: 6rem 0 12rem;
    }
  }
  
  @media (max-width: 576px) {
    .hero-title {
      font-size: 2rem;
    }
    
    .hero-cta {
      flex-direction: column;
      width: 100%;
    }
    
    .btn {
      width: 100%;
    }
    
    .trust-indicators {
      flex-direction: column;
      align-items: center;
      gap: 1rem;
    }
    
    .floating-stats {
      position: relative;
      margin-top: 2rem;
      bottom: auto;
      left: auto;
      transform: none;
      width: 100%;
    }
    
    .stats-card {
      padding: 1rem;
    }
  }
  
  [dir="rtl"] .hero-content {
    text-align: right;
  }
  
  [dir="rtl"] .trust-badge {
    flex-direction: row-reverse;
  }
  
  @media (max-width: 991px) {
    [dir="rtl"] .hero-content {
      text-align: center;
    }
  }
  </style>