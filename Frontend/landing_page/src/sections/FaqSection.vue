<template>
    <section :id="id" class="faq-section section bg-light">
      <div class="container">
        <h2 class="section-title">{{ $t('faq.title') }}</h2>
        <p class="section-subtitle">{{ $t('faq.subtitle') }}</p>
        
        <div class="accordion">
          <div 
            v-for="(item, index) in $t('faq.questions')" 
            :key="index" 
            class="accordion-item"
          >
            <div 
              class="accordion-header" 
              :class="{ active: activeIndex === index }" 
              @click="toggleAccordion(index)"
            >
              <h3 class="accordion-title">{{ item.question }}</h3>
              <span class="accordion-icon">
                <i class="fas" :class="activeIndex === index ? 'fa-minus' : 'fa-plus'"></i>
              </span>
            </div>
            <div 
              class="accordion-content" 
              :class="{ active: activeIndex === index }"
            >
              <p>{{ item.answer }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </template>
  
  <script>
  import languageMixin from '@/mixins/languageMixin'
  
  export default {
    name: 'FaqSection',
    mixins: [languageMixin],
    props: {
      id: {
        type: String,
        default: 'faq'
      }
    },
    data() {
      return {
        activeIndex: null
      }
    },
    methods: {
      toggleAccordion(index) {
        this.activeIndex = this.activeIndex === index ? null : index
      }
    }
  }
  </script>
  
  <style scoped>
  @import '@/assets/styles/colors.css';
  
  .accordion {
    max-width: 800px;
    margin: 3rem auto 0;
  }
  
  .accordion-item {
    background-color: var(--white);
    border-radius: 8px;
    margin-bottom: 1rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    overflow: hidden;
  }
  
  .accordion-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    cursor: pointer;
    transition: background-color 0.3s ease;
  }
  
  .accordion-header.active {
    background-color: var(--primary);
  }
  
  .accordion-title {
    margin: 0;
    font-size: var(--font-size-lg);
    font-weight: 600;
    transition: color 0.3s ease;
  }
  
  .accordion-header.active .accordion-title {
    color: var(--white);
  }
  
  .accordion-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    transition: transform 0.3s ease;
  }
  
  .accordion-icon i {
    color: var(--primary);
    transition: color 0.3s ease;
  }
  
  .accordion-header.active .accordion-icon i {
    color: var(--white);
  }
  
  .accordion-content {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
  }
  
  .accordion-content.active {
    max-height: 200px; /* Adjust as needed */
  }
  
  .accordion-content p {
    padding: 0 1.5rem 1.5rem;
    margin-top: 10px;
    color: var(--gray);
  }
  </style>