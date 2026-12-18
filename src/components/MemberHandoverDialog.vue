<template>
  <div>
    <div ref="layer" class="iz-modal-backdrop" @click.self="close">
      <div
        class="iz-modal mh-dialog"
        role="dialog"
        aria-modal="true"
        :aria-labelledby="'mh-title-' + _uid"
      >
        <header class="iz-modal__header mh-dialog__header">
          <div class="mh-dialog__heading">
            <h3 :id="'mh-title-' + _uid" class="mh-dialog__title">{{ title }}</h3>
            <p v-if="step === 'choose'" class="mh-dialog__subtitle">
              {{ t("Someone else takes over {source}'s projects, boards and roles.", { source: sourceName }) }}
            </p>
          </div>
          <button
            class="iz-close iz-close--sm"
            type="button"
            :aria-label="t('Close')"
            :disabled="busy"
            @click="close"
          >&times;</button>
        </header>

        <ol class="mh-dialog__stepper" :aria-label="t('Steps')">
          <li
            v-for="(s, i) in stepperSteps"
            :key="s.key"
            class="mh-dialog__stepper-item"
            :class="{ 'mh-dialog__stepper-item--current': s.key === step, 'mh-dialog__stepper-item--past': i < stepIndex }"
            :aria-current="s.key === step ? 'step' : null"
          >{{ i + 1 }} · {{ s.label }}</li>
        </ol>

        <!-- ── 1 · Choose ─────────────────────────────────────────────── -->
        <div v-if="step === 'choose'" class="iz-modal__body mh-dialog__body">
          <div class="mh-dialog__field">
            <label class="iz-label" :for="'mh-target-' + _uid">{{ t("Hand over to") }}</label>
            <select
              :id="'mh-target-' + _uid"
              ref="targetSelect"
              v-model="targetUid"
              class="iz-select"
            >
              <option value="" disabled>{{ t("Choose a member…") }}</option>
              <option v-for="m in candidates" :key="m.userId" :value="m.userId">
                {{ memberLabel(m) }}
              </option>
            </select>
            <p class="mh-dialog__hint">
              {{ t("Members of this organisation only. External collaborators can't take over work.") }}
            </p>
          </div>

          <div v-if="previewLoading && !preview" class="iz-state mh-dialog__state">
            <span class="iz-spinner" aria-hidden="true"></span>
            {{ t("Looking up {source}'s work…", { source: sourceName }) }}
          </div>
          <p v-else-if="previewError" class="iz-error mh-dialog__error" role="alert">{{ previewError }}</p>

          <template v-else-if="preview">
            <p v-if="summary.nothingToHandOver" class="iz-state mh-dialog__state">
              {{ t("{source} owns no projects or boards and is on no projects, so there is nothing to hand over.", { source: sourceName }) }}
            </p>

            <section v-else class="mh-dialog__gets" :aria-busy="previewLoading ? 'true' : 'false'">
              <h4 class="iz-label">{{ targetUid ? t("What {target} gets", { target: targetName }) : t("What is handed over") }}</h4>
              <ul class="mh-dialog__gets-list">
                <li v-if="summary.ownedProjects.length" class="mh-dialog__gets-item">
                  <span class="mh-dialog__gets-count">{{ summary.ownedProjects.length }}</span>
                  <div>
                    <div class="mh-dialog__gets-title">{{ t("Projects {source} owns become {target}'s", { source: sourceName, target: targetOrNew }) }}</div>
                    <div class="mh-dialog__gets-detail">{{ summary.ownedProjects.join(" · ") }}</div>
                  </div>
                </li>
                <li v-if="summary.boardCount" class="mh-dialog__gets-item">
                  <span class="mh-dialog__gets-count">{{ summary.boardCount }}</span>
                  <div>
                    <div class="mh-dialog__gets-title">{{ t("Deck boards {source} owns become {target}'s", { source: sourceName, target: targetOrNew }) }}</div>
                    <div class="mh-dialog__gets-detail">{{ t("The boards of {projects}", { projects: summary.boardProjects.join(" · ") }) }}</div>
                  </div>
                </li>
                <li v-if="summary.projectCount" class="mh-dialog__gets-item">
                  <span class="mh-dialog__gets-count">{{ summary.joins || summary.projectCount }}</span>
                  <div>
                    <div class="mh-dialog__gets-title">
                      <template v-if="summary.joins">{{ n("{target} joins %n project {source} is on", "{target} joins %n projects {source} is on", summary.joins, { source: sourceName, target: targetOrNew }) }}</template>
                      <template v-else>{{ n("{target} is already on the project {source} is on", "{target} is already on all %n projects {source} is on", summary.projectCount, { source: sourceName, target: targetOrNew }) }}</template>
                    </div>
                    <div class="mh-dialog__gets-detail">
                      {{ t("With {source}'s project roles, the project chat and a private folder. On projects {target} is already on, {target} keeps their roles and gains {source}'s.", { source: sourceName, target: targetOrNew }) }}
                    </div>
                  </div>
                </li>
              </ul>
            </section>

            <fieldset v-if="!summary.nothingToHandOver" class="mh-dialog__options">
              <legend class="iz-label">{{ t("Options") }}</legend>
              <label v-if="summary.boardCount" class="mh-dialog__option">
                <input v-model="remapDeckContent" type="checkbox" />
                <span>
                  <span class="mh-dialog__option-title">{{ t("Move {source}'s cards on those boards to {target}", { source: sourceName, target: targetOrNew }) }}</span>
                  <span class="mh-dialog__option-detail">{{ n("%n card {source} made or is assigned to on those boards.", "%n cards {source} made or is assigned to on those boards.", summary.cardsMoving, { source: sourceName }) }}</span>
                </span>
              </label>
              <label class="mh-dialog__option">
                <input v-model="removeSourceFromGroups" type="checkbox" />
                <span>
                  <span class="mh-dialog__option-title">{{ t("Take {source} off these projects afterwards", { source: sourceName }) }}</span>
                  <span class="mh-dialog__option-detail">{{ t("Choose this when {source} is leaving. Left off, {source} keeps working alongside {target}. {source} stays a member of the organisation either way.", { source: sourceName, target: targetOrNew }) }}</span>
                </span>
              </label>
            </fieldset>

            <div v-if="summary.cardsStaying" class="mh-dialog__notice mh-dialog__notice--warning">
              {{ n("Not moved: %n open card assigned to {source} on boards {source} doesn't own ({projects}). Reassign it in Deck.", "Not moved: %n open cards assigned to {source} on boards {source} doesn't own ({projects}). Reassign them in Deck.", summary.cardsStaying, { source: sourceName, projects: summary.stayingProjects.join(" · ") }) }}
            </div>
          </template>
        </div>

        <!-- ── 2 · Confirm ────────────────────────────────────────────── -->
        <form v-else-if="step === 'confirm'" class="iz-modal__body mh-dialog__body" @submit.prevent="start">
          <div class="mh-dialog__pair">
            <div class="iz-identity">
              <span class="iz-identity__avatar">{{ initial(sourceName) }}</span>
              <div class="iz-identity__body">
                <span class="iz-identity__name">{{ sourceName }}</span>
                <span class="iz-identity__meta">{{ t("Hands over") }}</span>
              </div>
            </div>
            <span class="mh-dialog__arrow" aria-hidden="true">→</span>
            <div class="iz-identity">
              <span class="iz-identity__avatar">{{ initial(targetName) }}</span>
              <div class="iz-identity__body">
                <span class="iz-identity__name">{{ targetName }}</span>
                <span class="iz-identity__meta">{{ t("Takes over") }}</span>
              </div>
            </div>
          </div>

          <ul class="mh-dialog__summary">
            <li v-for="(line, i) in confirmLines" :key="i">{{ line }}</li>
          </ul>

          <div class="mh-dialog__notice mh-dialog__notice--warning">
            {{ t("There is no undo. To reverse it, hand over from {target} back to {source}; projects {target} already owned would move too.", { source: sourceName, target: targetName }) }}
          </div>

          <div class="mh-dialog__field">
            <label class="iz-label" :for="'mh-password-' + _uid">{{ t("Your password") }}</label>
            <input
              :id="'mh-password-' + _uid"
              ref="passwordInput"
              v-model="password"
              type="password"
              class="iz-input"
              autocomplete="current-password"
              :disabled="busy"
            />
            <p class="mh-dialog__hint">{{ t("Confirm it is you before changing other people's access.") }}</p>
          </div>
          <p v-if="submitError" class="iz-error mh-dialog__error" role="alert">{{ submitError }}</p>
          <button type="submit" hidden></button>
        </form>

        <!-- ── 3 · Done ───────────────────────────────────────────────── -->
        <div v-else class="iz-modal__body mh-dialog__body">
          <p v-if="state === 'running'" class="mh-dialog__intro">
            {{ t("It runs in the background and usually takes a minute. You can close this window: the Handovers list under Organization Members keeps track.") }}
          </p>

          <ol class="iz-steps">
            <li v-for="s in steps" :key="s.row" class="iz-steps__step">
              <span class="iz-pill" :class="stepPillClass(s.state)">
                <span v-if="s.state === 'running'" class="iz-spinner iz-spinner--sm" aria-hidden="true"></span>
                <span v-else class="iz-dot" aria-hidden="true"></span>
                {{ stepStateLabel(s.state) }}
              </span>
              <span class="iz-steps__name">{{ s.row === "work" ? t("Projects, roles and boards") : t("Finished") }}</span>
              <span v-if="s.finishedAt" class="iz-steps__time">{{ formatTime(s.finishedAt) }}</span>
              <p
                v-if="stepNote(s)"
                class="iz-steps__note"
                :class="{ 'iz-steps__note--error': s.state === 'failed' }"
              >{{ stepNote(s) }}</p>
            </li>
          </ol>

          <div v-if="state === 'failed' && retryNeedsPassword" class="mh-dialog__field">
            <label class="iz-label" :for="'mh-retry-password-' + _uid">{{ t("Your password") }}</label>
            <input
              :id="'mh-retry-password-' + _uid"
              ref="retryPasswordInput"
              v-model="password"
              type="password"
              class="iz-input"
              autocomplete="current-password"
              :disabled="busy"
              @keydown.enter.prevent="retry"
            />
          </div>
          <p v-if="submitError" class="iz-error mh-dialog__error" role="alert">{{ submitError }}</p>
          <p v-if="pollError" class="iz-error mh-dialog__error" role="alert">{{ pollError }}</p>
        </div>

        <footer class="iz-modal__footer">
          <template v-if="step === 'choose'">
            <button class="iz-btn" type="button" @click="close">{{ t("Cancel") }}</button>
            <button
              class="iz-btn iz-btn--primary"
              type="button"
              :disabled="!canReview"
              @click="review"
            >{{ t("Review handover") }}</button>
          </template>
          <template v-else-if="step === 'confirm'">
            <button class="iz-btn" type="button" :disabled="busy" @click="back">{{ t("Back") }}</button>
            <button
              class="iz-btn iz-btn--primary"
              type="button"
              :disabled="busy || !password"
              @click="start"
            >
              <span v-if="busy" class="iz-spinner iz-spinner--sm" aria-hidden="true"></span>
              {{ t("Hand over to {target}", { target: targetName }) }}
            </button>
          </template>
          <template v-else>
            <button
              v-if="state === 'failed'"
              class="iz-btn iz-btn--primary"
              type="button"
              :disabled="busy || (retryNeedsPassword && !password)"
              @click="retry"
            >
              <span v-if="busy" class="iz-spinner iz-spinner--sm" aria-hidden="true"></span>
              {{ t("Retry") }}
            </button>
            <button class="iz-btn" type="button" :disabled="busy" @click="close">{{ t("Close") }}</button>
          </template>
        </footer>
      </div>
    </div>
  </div>
</template>

<script>
import { liftLayer, dropLayer } from "../lib/liftLayer.mjs";
import { refusalText } from "../services/organizationApi";
import axios from "@nextcloud/axios";
import { generateOcsUrl, generateUrl } from "@nextcloud/router";
import { t, n, locale } from "../lib/l10n.mjs";
import {
  jobState,
  jobCounts,
  jobSteps,
  previewSummary,
  parseUtc,
  ocsPayload,
} from "../lib/memberHandover.mjs";

const OCS_HEADERS = {
  "OCS-APIRequest": "true",
  Accept: "application/json",
  "Content-Type": "application/json",
};

const POLL_MS = 3000;

function newIdempotencyKey() {
  if (typeof crypto !== "undefined" && crypto.randomUUID) return crypto.randomUUID();
  const buf = new Uint8Array(16);
  crypto.getRandomValues(buf);
  return Array.from(buf, (b) => b.toString(16).padStart(2, "0")).join("");
}

/**
 * Hand one member's work over to another, from Organization Members.
 *
 * Three steps, as the design agreed with the client: choose who takes over
 * (with a preview of what moves and what stays), confirm with the admin's
 * password, then follow the background job. Opened with `job` it starts at the
 * third step, which is how the Handovers list shows a run and retries one.
 *
 * Emits `close`, and `changed` whenever a job starts or ends, so the panel
 * refreshes its Handovers list (and, once work has moved, its members).
 */
export default {
  name: "MemberHandoverDialog",
  props: {
    orgId: { type: Number, required: true },
    // { userId, displayName } of the member whose work is handed over.
    source: { type: Object, required: true },
    // The organisation's members, to choose the target from and to name people.
    members: { type: Array, default: () => [] },
    // An existing job to show (from the Handovers list).
    job: { type: Object, default: null },
  },
  data() {
    return {
      step: this.job ? "done" : "choose",
      targetUid: this.job ? this.job.targetUserId : "",
      preview: null,
      previewLoading: false,
      previewError: null,
      remapDeckContent: true,
      removeSourceFromGroups: false,
      password: "",
      busy: false,
      submitError: null,
      currentJob: this.job,
      pollError: null,
      retryNeedsPassword: false,
    };
  },
  computed: {
    stepperSteps() {
      return [
        { key: "choose", label: t("Choose") },
        { key: "confirm", label: t("Confirm") },
        { key: "done", label: t("Done") },
      ];
    },
    stepIndex() {
      return this.stepperSteps.findIndex((s) => s.key === this.step);
    },
    sourceName() {
      return this.nameOf(this.source.userId, this.source.displayName);
    },
    targetName() {
      return this.targetUid ? this.nameOf(this.targetUid) : "";
    },
    // Sentences need someone in the target's place before one is chosen.
    targetOrNew() {
      return this.targetName || t("the new person");
    },
    candidates() {
      const sourceUid = this.source.userId;
      return (this.members || []).filter((m) => m.userId && m.userId !== sourceUid);
    },
    summary() {
      return previewSummary(this.preview);
    },
    canReview() {
      return !!this.targetUid && !!this.preview && !this.previewLoading && !this.summary.nothingToHandOver;
    },
    confirmLines() {
      const s = this.summary;
      const vars = { source: this.sourceName, target: this.targetName };
      const lines = [];
      if (s.ownedProjects.length) {
        lines.push(n("%n project changes owner to {target}", "%n projects change owner to {target}", s.ownedProjects.length, vars));
      }
      if (s.boardCount) {
        lines.push(n("%n Deck board changes owner to {target}", "%n Deck boards change owner to {target}", s.boardCount, vars));
      }
      if (s.joins) {
        lines.push(n("{target} joins %n project with {source}'s roles", "{target} joins %n projects with {source}'s roles", s.joins, vars));
      }
      if (s.boardCount) {
        lines.push(this.remapDeckContent
          ? n("%n card on those boards moves to {target}", "%n cards on those boards move to {target}", s.cardsMoving, vars)
          : t("Cards on those boards stay with {source}", vars));
      }
      lines.push(this.removeSourceFromGroups
        ? t("{source} is taken off these projects", vars)
        : t("{source} stays on the projects", vars));
      return lines;
    },
    state() {
      return jobState(this.currentJob);
    },
    steps() {
      return jobSteps(this.currentJob);
    },
    title() {
      const vars = { source: this.sourceName, target: this.targetName };
      if (this.step !== "done") return t("Hand over {source}'s work", vars);
      if (this.state === "done") return t("{target} has taken over {source}'s work", vars);
      if (this.state === "failed") return t("The handover of {source}'s work stopped", vars);
      return t("Handing over {source}'s work to {target}", vars);
    },
  },
  watch: {
    targetUid(uid, old) {
      if (this.step === "choose" && uid !== old) this.loadPreview();
    },
  },
  mounted() {
    liftLayer(this.$refs.layer);
    document.addEventListener("keydown", this.onKeydown);
    if (this.step === "choose") {
      this.loadPreview();
      this.$nextTick(() => this.$refs.targetSelect && this.$refs.targetSelect.focus());
    } else {
      this.refreshJob();
    }
  },
  beforeDestroy() {
    dropLayer(this.$refs.layer);
    document.removeEventListener("keydown", this.onKeydown);
    this.stopPolling();
  },
  methods: {
    t,
    n,
    nameOf(uid, fallback) {
      const m = (this.members || []).find((x) => x.userId === uid);
      return (m && (m.displayName || m.userId)) || fallback || uid;
    },
    memberLabel(m) {
      const name = m.displayName || m.userId;
      return m.title ? name + " · " + m.title : name;
    },
    initial(name) {
      return (name || "?").charAt(0).toUpperCase();
    },
    onKeydown(e) {
      if (e.key === "Escape") this.close();
    },
    close() {
      if (this.busy) return;
      this.$emit("close");
    },
    serverMessage(e, fallback) {
      if (e && e.refused) return refusalText(e.message);
      const msg = e && e.response && e.response.data && e.response.data.ocs
        && e.response.data.ocs.meta && e.response.data.ocs.meta.message;
      if (msg) return msg;
      if (e && e.response && e.response.data && e.response.data.message) return e.response.data.message;
      if (e && !e.response && e.message && !e.request) return e.message;
      if (!e || !e.response) return t("Couldn't reach the server. Try again.");
      return t("{message} (HTTP {status})", { message: fallback, status: e.response.status });
    },

    // ── Choose ──────────────────────────────────────────────────────────
    async loadPreview() {
      const token = (this._previewToken = (this._previewToken || 0) + 1);
      this.previewLoading = true;
      this.previewError = null;
      try {
        const res = await axios.get(
          generateUrl("/apps/adminpage/api/members/{uid}/handover-preview", { uid: this.source.userId }),
          { params: this.targetUid ? { target: this.targetUid } : {} },
        );
        if (token !== this._previewToken) return;
        this.preview = res.data;
      } catch (e) {
        if (token !== this._previewToken) return;
        this.previewError = this.serverMessage(e, t("Couldn't look up what would be handed over."));
      } finally {
        if (token === this._previewToken) this.previewLoading = false;
      }
    },
    review() {
      if (!this.canReview) return;
      this.step = "confirm";
      this.submitError = null;
      this.$nextTick(() => this.$refs.passwordInput && this.$refs.passwordInput.focus());
    },
    back() {
      if (this.busy) return;
      this.step = "choose";
      this.password = "";
      this.submitError = null;
    },

    // ── Confirm ─────────────────────────────────────────────────────────
    /** Nextcloud's own password check; the handover endpoint then accepts the session for 30 minutes. */
    async confirmPassword() {
      try {
        await axios.post(generateUrl("/login/confirm"), { password: this.password });
        return true;
      } catch (e) {
        if (e && e.response && e.response.status === 403) {
          this.submitError = t("Wrong password. Try again.");
          this.password = "";
          return false;
        }
        throw e;
      }
    },
    async start() {
      if (this.busy || !this.password || !this.targetUid) return;
      this.busy = true;
      this.submitError = null;
      try {
        if (!(await this.confirmPassword())) return;
        const res = await axios.post(
          generateOcsUrl("/apps/organization/organizations/{orgId}/handover", { orgId: this.orgId }),
          {
            sourceUserId: this.source.userId,
            targetUserId: this.targetUid,
            dryRun: false,
            removeSourceFromGroups: this.removeSourceFromGroups,
            remapDeckContent: this.remapDeckContent,
          },
          { params: { format: "json" }, headers: { ...OCS_HEADERS, "Idempotency-Key": newIdempotencyKey() } },
        );
        const job = ocsPayload(res);
        if (!job || !job.jobId) throw new Error(t("The server did not start a handover."));
        this.password = "";
        this.currentJob = job;
        this.step = "done";
        this.$emit("changed");
        this.startPolling();
      } catch (e) {
        this.submitError = this.serverMessage(e, t("Couldn't start the handover. Try again."));
      } finally {
        this.busy = false;
      }
    },

    // ── Done ────────────────────────────────────────────────────────────
    async refreshJob() {
      const jobId = this.currentJob && this.currentJob.jobId;
      if (!jobId) return;
      const before = this.state;
      try {
        const res = await axios.get(
          generateOcsUrl("/apps/organization/organizations/{orgId}/handover/jobs/{jobId}", { orgId: this.orgId, jobId }),
          { params: { format: "json" }, headers: OCS_HEADERS },
        );
        this.currentJob = ocsPayload(res);
        this.pollError = null;
      } catch (e) {
        this.pollError = this.serverMessage(e, t("Couldn't load the handover's progress."));
      }
      if (this.state === "running") this.startPolling();
      else this.stopPolling();
      if (before === "running" && this.state !== "running") this.$emit("changed");
    },
    startPolling() {
      if (this._pollTimer) return;
      this._pollTimer = setInterval(() => {
        if (document.visibilityState === "visible") this.refreshJob();
      }, POLL_MS);
    },
    stopPolling() {
      if (this._pollTimer) {
        clearInterval(this._pollTimer);
        this._pollTimer = null;
      }
    },
    async retry() {
      if (this.busy || this.state !== "failed") return;
      this.busy = true;
      this.submitError = null;
      try {
        if (this.retryNeedsPassword && !(await this.confirmPassword())) return;
        const res = await axios.post(
          generateOcsUrl("/apps/organization/organizations/{orgId}/handover/jobs/{jobId}/retry", { orgId: this.orgId, jobId: this.currentJob.jobId }),
          null,
          { params: { failedStepsOnly: true, format: "json" }, headers: { ...OCS_HEADERS, "Idempotency-Key": newIdempotencyKey() } },
        );
        this.password = "";
        this.retryNeedsPassword = false;
        this.currentJob = { ...this.currentJob, ...ocsPayload(res) };
        this.$emit("changed");
        this.startPolling();
      } catch (e) {
        // Retry needs a password confirmed in the last 30 minutes.
        if (e && e.response && e.response.status === 403 && !this.retryNeedsPassword) {
          this.retryNeedsPassword = true;
          this.submitError = t("Confirm your password to retry.");
          this.$nextTick(() => this.$refs.retryPasswordInput && this.$refs.retryPasswordInput.focus());
        } else {
          this.submitError = this.serverMessage(e, t("Couldn't retry the handover. Try again."));
        }
      } finally {
        this.busy = false;
      }
    },
    stepPillClass(state) {
      return {
        done: "iz-pill--success",
        failed: "iz-pill--danger",
        running: "iz-pill--accent",
      }[state] || "iz-pill--muted";
    },
    stepStateLabel(state) {
      return {
        done: t("Done"),
        failed: t("Failed"),
        running: t("Running"),
      }[state] || t("Waiting");
    },
    stepNote(s) {
      const vars = { source: this.sourceName, target: this.targetName };
      if (s.state === "failed") {
        return (s.errorMessage ? s.errorMessage + " " : "") + t("Nothing after this step ran.");
      }
      if (s.row === "finish") {
        return s.state === "done" ? t("The organisation's admins got a notification.") : "";
      }
      if (s.state === "waiting") return t("Waiting for the background job…");
      if (s.state === "running") return t("Working…");
      const c = jobCounts(this.currentJob);
      if (!c) return "";
      const parts = [];
      if (c.projects) parts.push(n("%n project now owned by {target}", "%n projects now owned by {target}", c.projects, vars));
      if (c.boards) parts.push(n("%n Deck board now owned by {target}", "%n Deck boards now owned by {target}", c.boards, vars));
      if (c.membershipsAdded) parts.push(n("{target} added to %n project", "{target} added to %n projects", c.membershipsAdded, vars));
      if (c.membershipsRemoved) parts.push(n("{source} taken off %n project", "{source} taken off %n projects", c.membershipsRemoved, vars));
      if (c.folders) parts.push(n("%n private folder made", "%n private folders made", c.folders, vars));
      return parts.length ? parts.join(" · ") : t("Nothing needed to change.");
    },
    formatTime(value) {
      const d = parseUtc(value);
      if (!d) return "";
      return d.toLocaleTimeString(locale(), { hour: "2-digit", minute: "2-digit" });
    },
  },
};
</script>

<style scoped>
.mh-dialog {
  width: min(600px, 100%);
}

.mh-dialog__header {
  align-items: flex-start;
}

.mh-dialog__heading {
  min-width: 0;
}

/* NC core styles bare <h3>/<h4>. */
.mh-dialog__title {
  margin: 0;
  padding: 0;
  border: none;
  font-size: 16px;
  font-weight: 700;
}

.mh-dialog__subtitle {
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--color-text-secondary);
}

.mh-dialog__stepper {
  display: flex;
  gap: 8px;
  margin: 0;
  padding: 10px var(--iz-pad-card, 20px);
  list-style: none;
  border-bottom: 1px solid var(--color-border-strong);
  background: var(--bg-subtle);
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-muted);
}

.mh-dialog__stepper-item--past {
  color: var(--color-text-secondary);
}

.mh-dialog__stepper-item--current {
  color: var(--accent);
}

.mh-dialog__stepper-item + .mh-dialog__stepper-item::before {
  content: "›";
  margin-right: 8px;
  color: var(--color-text-muted);
}

.mh-dialog__body {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.mh-dialog__field {
  display: flex;
  flex-direction: column;
}

.mh-dialog__hint {
  margin: 6px 0 0;
  font-size: 12px;
  color: var(--color-text-secondary);
}

.mh-dialog__state {
  display: flex;
  align-items: center;
  gap: 8px;
}

.mh-dialog__error {
  margin: 0;
}

.mh-dialog__gets h4 {
  margin: 0 0 8px;
  padding: 0;
  border: none;
}

.mh-dialog__gets-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 0;
  padding: 14px 16px;
  list-style: none;
  border-radius: var(--radius-el);
  background: var(--bg-subtle);
}

.mh-dialog__gets-item {
  display: flex;
  gap: 12px;
  align-items: flex-start;
}

.mh-dialog__gets-count {
  flex: none;
  min-width: 28px;
  height: 28px;
  padding: 0 6px;
  border-radius: var(--radius-sm);
  background: var(--accent-bg);
  color: var(--accent-on-bg);
  font-weight: 700;
  font-size: 13px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-variant-numeric: tabular-nums;
}

.mh-dialog__gets-title {
  font-size: 13px;
  font-weight: 600;
}

.mh-dialog__gets-detail {
  margin-top: 2px;
  font-size: 12px;
  color: var(--color-text-secondary);
}

.mh-dialog__options {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 0;
  padding: 0;
  border: 0;
}

.mh-dialog__options legend {
  padding: 0;
}

.mh-dialog__option {
  display: flex;
  gap: 10px;
  align-items: flex-start;
  font-size: 13px;
  cursor: pointer;
}

.mh-dialog__option input {
  flex: none;
  margin: 2px 0 0;
}

.mh-dialog__option-title {
  font-weight: 500;
}

.mh-dialog__option-detail {
  display: block;
  margin-top: 2px;
  font-size: 12px;
  color: var(--color-text-secondary);
}

.mh-dialog__notice {
  padding: 10px 14px;
  border-radius: var(--radius-el);
  font-size: 12px;
}

.mh-dialog__notice--warning {
  background: var(--color-badge-warning-bg);
  color: var(--color-badge-warning-text);
}

.mh-dialog__pair {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}

.mh-dialog__arrow {
  color: var(--color-text-muted);
  font-size: 18px;
}

.mh-dialog__summary {
  margin: 0;
  padding-left: 20px;
  font-size: 13px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.mh-dialog__intro {
  margin: 0;
  font-size: 13px;
  color: var(--color-text-secondary);
}

.mh-dialog .iz-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
</style>
