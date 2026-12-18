<template>
  <div>
    <div ref="layer" class="iz-modal-backdrop" @click.self="cancel">
      <div
        class="iz-modal mw-guard"
        role="alertdialog"
        aria-modal="true"
        :aria-labelledby="'mw-title-' + _uid"
        :aria-describedby="'mw-text-' + _uid"
      >
        <header class="iz-modal__header">
          <h3 :id="'mw-title-' + _uid" class="mw-guard__title">{{ t("{name} still owns work", { name: name }) }}</h3>
          <button
            class="iz-close iz-close--sm"
            type="button"
            :aria-label="t('Close')"
            :disabled="busy"
            @click="cancel"
          >&times;</button>
        </header>

        <div class="iz-modal__body mw-guard__body">
          <p :id="'mw-text-' + _uid" class="iz-modal__confirm-text">{{ message }}</p>
          <p v-if="ownedNames.length" class="mw-guard__list">{{ ownedNames.join(" · ") }}</p>
          <p v-if="error" class="mw-guard__error" role="alert">{{ error }}</p>
        </div>

        <footer class="iz-modal__footer">
          <button class="iz-btn" type="button" :disabled="busy" @click="cancel">{{ t("Cancel") }}</button>
          <button class="iz-btn iz-btn--danger-quiet" type="button" :disabled="busy" @click="$emit('remove')">
            {{ busy ? t("Removing…") : t("Remove anyway") }}
          </button>
          <button ref="primary" class="iz-btn iz-btn--primary" type="button" :disabled="busy" @click="$emit('handover')">
            {{ t("Hand over first…") }}
          </button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script>
import { liftLayer, dropLayer } from "../lib/liftLayer.mjs";
import { t } from "../lib/l10n.mjs";
import { previewSummary } from "../lib/memberHandover.mjs";

/**
 * Shown instead of the plain "Remove this member?" when the member still owns
 * projects or Deck boards. It warns and offers the handover; it does not block
 * the removal (decided with the client).
 */
export default {
  name: "MemberWorkGuard",
  props: {
    name: { type: String, required: true },
    preview: { type: Object, required: true },
    busy: { type: Boolean, default: false },
    error: { type: String, default: "" },
  },
  computed: {
    summary() {
      return previewSummary(this.preview);
    },
    /* The projects owned, then those whose board is owned, each once. */
    ownedNames() {
      const s = this.summary;
      return [...new Set([...s.ownedProjects, ...s.boardProjects])];
    },
    message() {
      const s = this.summary;
      const vars = { name: this.name };
      if (s.ownedProjects.length && s.boardCount) {
        return t("{name} owns projects and Deck boards in this organisation. If you remove {name} now, nobody owns them, and cards stay assigned to someone who can no longer open them.", vars);
      }
      if (s.boardCount) {
        return t("{name} owns Deck boards in this organisation. If you remove {name} now, nobody owns them, and cards stay assigned to someone who can no longer open them.", vars);
      }
      return t("{name} owns projects in this organisation. If you remove {name} now, nobody owns them, and cards stay assigned to someone who can no longer open them.", vars);
    },
  },
  mounted() {
    liftLayer(this.$refs.layer);
    if (this.$refs.primary) this.$refs.primary.focus();
    document.addEventListener("keydown", this.onKeydown);
  },
  beforeDestroy() {
    dropLayer(this.$refs.layer);
    document.removeEventListener("keydown", this.onKeydown);
  },
  methods: {
    t,
    onKeydown(e) {
      if (e.key === "Escape") this.cancel();
    },
    cancel() {
      if (this.busy) return;
      this.$emit("cancel");
    },
  },
};
</script>

<style scoped>
.mw-guard {
  width: min(480px, 100%);
}

/* NC core styles bare <h3>. */
.mw-guard__title {
  margin: 0;
  padding: 0;
  border: none;
  font-size: 16px;
  font-weight: 700;
}

.mw-guard__body {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.mw-guard__list {
  margin: 0;
  padding: 10px 12px;
  border-radius: var(--radius-sm);
  background: var(--bg-subtle);
  font-size: 13px;
  font-weight: 500;
}

.mw-guard__error {
  margin: 0;
  padding: 8px 10px;
  border-radius: var(--radius-sm);
  background: var(--color-badge-danger-bg);
  color: var(--color-badge-danger-text);
  font-size: 12px;
}
</style>
