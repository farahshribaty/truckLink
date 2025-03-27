<template>
    <section :id="id" class="how-it-works-section section">
      <div class="container">
        <h2 class="section-title">{{ $t('howItWorks.title') }}</h2>
        <p class="section-subtitle">{{ $t('howItWorks.subtitle') }}</p>
        
        <div class="tabs">
          <div class="tab-buttons">
            <button 
              class="tab-button" 
              :class="{ active: activeTab === 'factory' }" 
              @click="activeTab = 'factory'"
            >
              {{ $t('howItWorks.forFactories') }}
            </button>
            <button 
              class="tab-button" 
              :class="{ active: activeTab === 'shipping' }" 
              @click="activeTab = 'shipping'"
            >
              {{ $t('howItWorks.forShippingCompanies') }}
            </button>
          </div>
          
          <div class="tab-content">
            <!-- Factory Tab -->
            <div v-if="activeTab === 'factory'" class="tab-pane">
              <div class="steps">
                <div class="step">
                  <div class="step-number">1</div>
                  <div class="step-content">
                    <h3 class="step-title">{{ $t('howItWorks.factory.step1.title') }}</h3>
                    <p class="step-description">{{ $t('howItWorks.factory.step1.description') }}</p>
                  </div>
                </div>
                
                <div class="step">
                  <div class="step-number">2</div>
                  <div class="step-content">
                    <h3 class="step-title">{{ $t('howItWorks.factory.step2.title') }}</h3>
                    <p class="step-description">{{ $t('howItWorks.factory.step2.description') }}</p>
                  </div>
                </div>
                
                <div class="step">
                  <div class="step-number">3</div>
                  <div class="step-content">
                    <h3 class="step-title">{{ $t('howItWorks.factory.step3.title') }}</h3>
                    <p class="step-description">{{ $t('howItWorks.factory.step3.description') }}</p>
                  </div>
                </div>
                
                <div class="step">
                  <div class="step-number">4</div>
                  <div class="step-content">
                    <h3 class="step-title">{{ $t('howItWorks.factory.step4.title') }}</h3>
                    <p class="step-description">{{ $t('howItWorks.factory.step4.description') }}</p>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Shipping Tab -->
            <div v-if="activeTab === 'shipping'" class="tab-pane">
              <div class="steps">
                <div class="step">
                  <div class="step-number">1</div>
                  <div class="step-content">
                    <h3 class="step-title">{{ $t('howItWorks.shipping.step1.title') }}</h3>
                    <p class="step-description">{{ $t('howItWorks.shipping.step1.description') }}</p>
                  </div>
                </div>
                
                <div class="step">
                  <div class="step-number">2</div>
                  <div class="step-content">
                    <h3 class="step-title">{{ $t('howItWorks.shipping.step2.title') }}</h3>
                    <p class="step-description">{{ $t('howItWorks.shipping.step2.description') }}</p>
                  </div>
                </div>
                
                <div class="step">
                  <div class="step-number">3</div>
                  <div class="step-content">
                    <h3 class="step-title">{{ $t('howItWorks.shipping.step3.title') }}</h3>
                    <p class="step-description">{{ $t('howItWorks.shipping.step3.description') }}</p>
                  </div>
                </div>
                
                <div class="step">
                  <div class="step-number">4</div>
                  <div class="step-content">
                    <h3 class="step-title">{{ $t('howItWorks.shipping.step4.title') }}</h3>
                    <p class="step-description">{{ $t('howItWorks.shipping.step4.description') }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </template>
  
  <script>
  export default {
    name: 'HowItWorksSection',
    props: {
      id: {
        type: String,
        default: 'how-it-works'
      }
    },
    data() {
      return {
        activeTab: 'factory'
      }
    }
  }
  </script>
  
  <style scoped>
  @import '@/assets/styles/colors.css';
  
  .tabs {
    margin-top: 3rem;
  }
  
  .tab-buttons {
    display: flex;
    justify-content: center;
    margin-bottom: 3rem;
  }
  
  .tab-button {
    padding: 1rem 2rem;
    background-color: transparent;
    border: none;
    border-bottom: 2px solid var(--gray-light);
    font-size: var(--font-size-lg);
    font-weight: 600;
    color: var(--gray);
    cursor: pointer;
    transition: all 0.3s ease;
  }
  
  .tab-button.active {
    color: var(--primary);
    border-bottom-color: var(--primary);
  }
  
  .steps {
    display: flex;
    flex-direction: column;
    gap: 2rem;
    max-width: 800px;
    margin: 0 auto;
  }
  
  .step {
    display: flex;
    gap: 1.5rem;
    align-items: flex-start;
  }
  
  .step-number {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
    background-color: var(--primary);
    color: var(--white);
    border-radius: 50%;
    font-size: var(--font-size-lg);
    font-weight: 700;
    flex-shrink: 0;
  }
  
  .step-content {
    flex: 1;
  }
  
  .step-title {
    font-size: var(--font-size-lg);
    margin-bottom: 0.5rem;
    color: var(--dark);
  }
  
  .step-description {
    color: var(--gray);
    margin-bottom: 0;
  }
  
  @media (max-width: 576px) {
    .tab-buttons {
      flex-direction: column;
      gap: 1rem;
    }
    
    .tab-button {
      padding: 0.75rem 1rem;
      border: 1px solid var(--gray-light);
      border-radius: 4px;
    }
    
    .tab-button.active {
      background-color: var(--primary);
      color: var(--white);
      border-color: var(--primary);
    }
  }
  </style>