<template>
  <section :id="id" class="download-section section bg-light">
    <div class="container">
      <div class="centered-content">
        <div class="download-content">
          <h2 class="download-title">{{$t('download.joinTitle')}}</h2>
          <p class="download-description">{{$t('download.joinSubtitle')}}</p>
          <div class="join-buttons">
            <a href="https://grad-trucklink-factory.8byteslab.com" target="_blank" class="btn btn-primary btn-lg join-btn">
              {{$t('download.joinFactory')}}
            </a>
            <a href="https://grad-trucklink-shipping-company.8byteslab.com" target="_blank" class="btn btn-outline btn-lg join-btn">
              {{$t('download.joinShipping')}}
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script>
import languageMixin from '@/mixins/languageMixin'

export default {
  name: 'DownloadSection',
  mixins: [languageMixin],
  props: {
    id: {
      type: String,
      default: 'download'
    }
  }
}
</script>

<style scoped>
@import '@/assets/styles/colors.css';

.download-section {
  padding: 5rem 0;
  background: linear-gradient(to bottom, var(--white), var(--gray-light));
}

.centered-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  max-width: 800px;
  margin: 0 auto;
}

.download-content {
  width: 100%;
}

.download-title {
  font-size: var(--font-size-2xl);
  margin-bottom: 1rem;
  color: var(--dark);
}

.download-description {
  margin-bottom: 2.5rem;
  color: var(--gray);
  max-width: 600px;
  margin-left: auto;
  margin-right: auto;
}

.join-buttons {
  display: flex;
  gap: 1.5rem;
  justify-content: center;
  margin-top: 2rem;
}

.join-btn {
  min-width: 220px;
  font-size: 1.1rem;
  padding: 1rem 2rem;
  border-radius: 8px;
  text-align: center;
}

@media (max-width: 576px) {
  .join-buttons {
    flex-direction: column;
    align-items: center;
    gap: 1rem;
  }
  .join-btn {
    width: 100%;
    max-width: 220px;
    justify-content: center;
  }
}
</style>