<template>
    <span class="animated-counter">{{ displayValue }}</span>
  </template>
  
  <script>
  export default {
    name: 'AnimatedCounter',
    props: {
      end: {
        type: Number,
        required: true
      },
      duration: {
        type: Number,
        default: 2000
      },
      delay: {
        type: Number,
        default: 0
      },
      decimals: {
        type: Number,
        default: 0
      },
      suffix: {
        type: String,
        default: ''
      },
      startOnView: {
        type: Boolean,
        default: true
      }
    },
    data() {
      return {
        displayValue: 0,
        observer: null,
        hasAnimated: false,
        interval: null
      }
    },
    
    methods: {
      formatValue(value) {
        return Number(value).toFixed(this.decimals) + this.suffix
      },
      animate() {
        if (this.hasAnimated) return
        
        this.hasAnimated = true
        clearInterval(this.interval)
        
        const startValue = 0
        const endValue = this.end
        const stepValue = (endValue - startValue) / (this.duration / 16)
        let currentValue = startValue
        const startTime = Date.now()
        
        this.displayValue = this.formatValue(startValue)
        
        this.interval = setInterval(() => {
          const elapsed = Date.now() - startTime
          
          if (elapsed >= this.duration) {
            this.displayValue = this.formatValue(endValue)
            clearInterval(this.interval)
            return
          }
          
          // Easing function for a smoother animation
          const progress = elapsed / this.duration
          const easedProgress = this.easeOutExpo(progress)
          currentValue = startValue + easedProgress * (endValue - startValue)
          
          this.displayValue = this.formatValue(currentValue)
        }, 16)
      },
      easeOutExpo(x) {
        return x === 1 ? 1 : 1 - Math.pow(2, -10 * x)
      },
      setupIntersectionObserver() {
        if (!this.startOnView) {
          setTimeout(() => {
            this.animate()
          }, this.delay)
          return
        }
        
        // Use Intersection Observer to start animation when the element is in view
        this.observer = new IntersectionObserver((entries) => {
          const [entry] = entries
          if (entry.isIntersecting && !this.hasAnimated) {
            setTimeout(() => {
              this.animate()
            }, this.delay)
          }
        }, {
          threshold: 0.1
        })
        
        this.observer.observe(this.$el)
      }
    },
    mounted() {
      this.displayValue = this.formatValue(0)
      this.setupIntersectionObserver()
    },
    beforeUnmount() {
      if (this.observer) {
        this.observer.disconnect()
      }
      clearInterval(this.interval)
    }
  }
  </script>
  
  <style scoped>
  .animated-counter {
    font-weight: inherit;
    display: inline-block;
  }
  </style>