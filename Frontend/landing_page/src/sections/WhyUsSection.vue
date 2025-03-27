<template>
    <section :id="id" class="why-us-section section">
      <div class="container">
        <h2 class="section-title">{{ $t('whyUs.title') }}</h2>
        <p class="section-subtitle">{{ $t('whyUs.subtitle') }}</p>
        
        <div class="reasons-grid">
          <div 
            v-for="(reason, index) in $t('whyUs.reasons')" 
            :key="index"
            class="reason-card"
          >
            <div class="reason-icon">
              <i :class="getIconClass(index)"></i>
            </div>
            <h3 class="reason-title">{{ reason.title }}</h3>
            <p class="reason-description">{{ reason.description }}</p>
          </div>
        </div>
        
        <div class="stats-container">
          <div class="stats-card">
            <div class="stat-row">
                <div class="stat-item">
              <div class="stat-number"><AnimatedCounter :end="98" suffix="%" /></div>
              <div class="stat-label">{{ $i18n.locale === 'ar' ? 'رضا العملاء' : 'Customer Satisfaction' }}</div>
            </div>
            <div class="stat-item">
              <div class="stat-number"><AnimatedCounter :end="30" suffix="%" :delay="200" /></div>
              <div class="stat-label">{{ $i18n.locale === 'ar' ? 'توفير التكاليف' : 'Cost Savings' }}</div>
            </div>
            <div class="stat-item">
              <div class="stat-number">24/7</div>
              <div class="stat-label">{{ $i18n.locale === 'ar' ? 'دعم العملاء' : 'Customer Support' }}</div>
            </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </template>
  
  <script>
import languageMixin from '@/mixins/languageMixin'
import AnimatedCounter from '@/components/AnimatedCounter.vue'

export default {
  name: 'WhyUsSection',
  components: {
    AnimatedCounter
  },
  mixins: [languageMixin],
  props: {
    id: {
      type: String,
      default: 'why-us'
    }
  },
  methods: {
    getIconClass(index) {
      // Different icons for each reason
      const icons = [
        'fas fa-network-wired',
        'fas fa-money-bill-wave',
        'fas fa-microchip',
        'fas fa-award'
      ];
      
      return icons[index % icons.length];
    }
  }
}
  </script>
  
  <style scoped>
  @import '@/assets/styles/colors.css';
  
  .reasons-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 2rem;
    margin-top: 3rem;
  }
  
  .reason-card {
    background-color: var(--white);
    border-radius: 8px;
    padding: 2rem;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    text-align: center;
  }
  
  .reason-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
  }
  
  .reason-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 70px;
    height: 70px;
    background-color: rgba(89, 165, 44, 0.1);
    border-radius: 50%;
    margin: 0 auto 1.5rem;
  }
  
  .reason-icon i {
    font-size: 28px;
    color: var(--primary);
  }
  
  .reason-title {
    font-size: var(--font-size-lg);
    margin-bottom: 1rem;
    color: var(--dark);
  }
  
  .reason-description {
    color: var(--gray);
    margin-bottom: 0;
  }
  
  .stats-container {
    margin-top: 4rem;
  }
  
  .stats-card {
    background-color: var(--primary);
    border-radius: 8px;
    padding: 2rem;
    box-shadow: 0 5px 20px rgba(89, 165, 44, 0.2);
    color: var(--white);
  }
  
  .stat-row {
    display: flex;
    justify-content: space-around;
    align-items: center;
    flex-wrap: wrap;
  }
  
  .stat-item {
    text-align: center;
    padding: 1rem;
  }
  
  .stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
  }
  
  .stat-label {
    font-size: 1rem;
    opacity: 0.9;
  }
  
  @media (max-width: 991px) {
    .reasons-grid {
      grid-template-columns: 1fr;
    }
  }
  
  @media (max-width: 768px) {
    .stat-row {
      flex-direction: column;
      gap: 2rem;
    }
  }
  </style>