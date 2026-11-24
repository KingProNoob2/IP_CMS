<template>
  <div class="cms-toast-container">
    <div 
      v-for="toast in toasts" 
      :key="toast.id" 
      class="cms-toast" 
      :class="`cms-toast--${toast.type}`"
    >
      <span>{{ toast.type === 'success' ? '✅' : toast.type === 'error' ? '❌' : 'ℹ️' }}</span>
      <span style="flex: 1;">{{ toast.message }}</span>
      <button 
        type="button" 
        class="button-text" 
        style="font-size: 16px; opacity: 0.7; cursor: pointer;"
        @click="remove(toast.id)"
      >
        ×
      </button>
    </div>
  </div>
</template>

<script setup>
import { useToast } from '../composables/useToast';

const { toasts, remove } = useToast();
</script>
