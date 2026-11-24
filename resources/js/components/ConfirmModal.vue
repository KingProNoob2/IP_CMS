<template>
  <div class="cms-modal-backdrop" @click.self="$emit('cancel')">
    <div class="cms-modal" style="max-width: 460px;">
      <div class="cms-modal__header" style="background: #fdf2f2;">
        <h3 style="font-size: 1.15rem; margin: 0; color: #991b1b;">
          ⚠️ Potvrdit smazání
        </h3>
        <button type="button" class="button-text" style="font-size: 20px;" @click="$emit('cancel')">×</button>
      </div>

      <div class="cms-modal__body">
        <p style="margin: 0 0 10px; font-weight: 600;">
          Opravdu si přejete trvale odstranit tento článek?
        </p>
        <div class="notice" style="border-left-color: #991b1b; background: #fff5f5; font-size: 13px;">
          „{{ title }}“
        </div>
        <p style="margin: 12px 0 0; font-size: 12px; color: var(--muted);">
          Tuto akci nelze vrátit zpět. Článek bude trvale vymazán z databáze.
        </p>
      </div>

      <div class="cms-modal__footer">
        <button type="button" class="button button-outline" @click="$emit('cancel')">
          Zrušit
        </button>
        <button 
          type="button" 
          class="button" 
          style="background: #b91c1c; color: white;" 
          :disabled="isDeleting"
          @click="$emit('confirm')"
        >
          <span v-if="isDeleting" class="spinner" style="width: 14px; height: 14px; border-top-color: #fff;"></span>
          <span v-else>Ano, smazat článek</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    default: '',
  },
  isDeleting: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['confirm', 'cancel']);
</script>
