<template>
  <section :id="id" class="features-section section bg-light">
    <div class="container">
      <h2 class="section-title">{{ $t('features.title') }}</h2>
      <p class="section-subtitle">{{ $t('features.subtitle') }}</p>
      
      <div class="features-grid">
        <div class="feature-card">
          <div class="feature-icon">
            <i class="fas fa-map-marker-alt"></i>
          </div>
          <h3 class="feature-title">{{ $t('features.tracking.title') }}</h3>
          <p class="feature-description">{{ $t('features.tracking.description') }}</p>
        </div>
        
        <div class="feature-card">
          <div class="feature-icon">
            <i class="fas fa-tags"></i>
          </div>
          <h3 class="feature-title">{{ $t('features.competitive.title') }}</h3>
          <p class="feature-description">{{ $t('features.competitive.description') }}</p>
        </div>
        
        <div class="feature-card">
          <div class="feature-icon">
            <i class="fas fa-shield-alt"></i>
          </div>
          <h3 class="feature-title">{{ $t('features.secure.title') }}</h3>
          <p class="feature-description">{{ $t('features.secure.description') }}</p>
        </div>
        
        <div class="feature-card">
          <div class="feature-icon">
            <i class="fas fa-tasks"></i>
          </div>
          <h3 class="feature-title">{{ $t('features.efficient.title') }}</h3>
          <p class="feature-description">{{ $t('features.efficient.description') }}</p>
        </div>
        
        <div class="feature-card">
          <div class="feature-icon">
            <i class="fas fa-star"></i>
          </div>
          <h3 class="feature-title">{{ $t('features.rating.title') }}</h3>
          <p class="feature-description">{{ $t('features.rating.description') }}</p>
        </div>
        
        <div class="feature-card">
          <div class="feature-icon">
            <i class="fas fa-headset"></i>
          </div>
          <h3 class="feature-title">{{ $t('features.support.title') }}</h3>
          <p class="feature-description">{{ $t('features.support.description') }}</p>
        </div>
      </div>
    </div>
  </section>
</template>

<script>
import languageMixin from '@/mixins/languageMixin'

export default {
  name: 'FeaturesSection',
  mixins: [languageMixin],
  props: {
    id: {
      type: String,
      default: 'features'
    }
  }
}
</script>

<style scoped>
@import '@/assets/styles/colors.css';

.features-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 2rem;
  margin-top: 3rem;
}

.feature-card {
  background-color: var(--white);
  border-radius: 8px;
  padding: 2rem;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  text-align: center;
}

.feature-card:hover {
  transform: translateY(-10px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}

.feature-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 70px;
  height: 70px;
  background-color: rgba(89, 165, 44, 0.1);
  border-radius: 50%;
  margin: 0 auto 1.5rem;
}

.feature-icon i {
  font-size: 28px;
  color: var(--primary);
}

.feature-title {
  font-size: var(--font-size-lg);
  margin-bottom: 1rem;
  color: var(--dark);
}

.feature-description {
  color: var(--gray);
  margin-bottom: 0;
}

@media (max-width: 991px) {
  .features-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 576px) {
  .features-grid {
    grid-template-columns: 1fr;
  }
}
</style>