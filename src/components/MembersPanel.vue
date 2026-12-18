<template>
  <component
    :is="embedded ? 'div' : 'section'"
    :class="['members-panel', { 'members-panel--embedded': embedded }]"
  >
    <div
      v-if="!embedded"
      class="members-panel__header"
      @click="collapsed = !collapsed"
    >
      <h3 class="members-panel__title">
        <svg
          xmlns="http://www.w3.org/2000/svg"
          width="18"
          height="18"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
          <circle cx="9" cy="7" r="4" />
          <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
          <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        {{ t("Organization Members") }}
        <span class="members-panel__count">{{ members.length }}</span>
      </h3>
      <svg
        xmlns="http://www.w3.org/2000/svg"
        width="18"
        height="18"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="members-panel__chevron"
        :class="{ 'members-panel__chevron--rotated': collapsed }"
      >
        <polyline points="18 15 12 9 6 15" />
      </svg>
    </div>

    <div v-show="embedded || !collapsed" class="members-panel__body">
      <div v-if="toast" class="members-panel__toast">
        <span aria-hidden="true">✓</span>
        <span>{{ toast.message }}</span>
      </div>

      <!-- Filters -->
      <div class="members-panel__filters">
        <input
          v-model="search"
          class="iz-input members-panel__search"
          type="text"
          :placeholder="t('Search members…')"
        />
        <div class="members-panel__role-badges">
          <span
            class="members-panel__role-badge"
            :class="{ 'members-panel__role-badge--active': roleFilter === '' }"
            @click="
              roleFilter = '';
              currentPage = 1;
            "
            >{{ t("All") }}</span
          >
          <span
            class="members-panel__role-badge members-panel__role-badge--admin-color"
            :class="{
              'members-panel__role-badge--active': roleFilter === 'admin',
            }"
            @click="
              roleFilter = 'admin';
              currentPage = 1;
            "
            >{{ t("Admin") }}</span
          >
          <span
            class="members-panel__role-badge members-panel__role-badge--member-color"
            :class="{
              'members-panel__role-badge--active': roleFilter === 'member',
            }"
            @click="
              roleFilter = 'member';
              currentPage = 1;
            "
            >{{ t("Member") }}</span
          >
        </div>
        <button
          v-if="canAdd"
          type="button"
          class="members-panel__add-toggle"
          @click="openAddMode"
        >{{ t("+ Add member") }}</button>
      </div>

      <div v-if="addMode" class="members-panel__add-form">
        <div class="members-panel__add-form-header">
          <span class="members-panel__add-form-title">{{ t("Add member") }}</span>
          <button
            type="button"
            class="members-panel__add-form-close"
            @click="closeAddMode"
            :aria-label="t('Close add form')"
          >×</button>
        </div>

        <!-- Credentials reveal card (shown after auto-generated password create) -->
        <div v-if="createdUser" class="members-panel__reveal">
          <div class="members-panel__reveal-heading">
            <span class="members-panel__reveal-check" aria-hidden="true">✓</span>
            {{ t("User created and added") }}
          </div>
          <div class="members-panel__reveal-row">
            <span class="members-panel__reveal-label">{{ t("UID") }}</span>
            <span class="members-panel__reveal-value">{{ createdUser.uid }}</span>
            <button
              type="button"
              class="members-panel__reveal-btn"
              @click="copyToClipboard(createdUser.uid, 'uid')"
            >{{ copyFlags.uid ? t("Copied!") : t("Copy") }}</button>
          </div>
          <div class="members-panel__reveal-row">
            <span class="members-panel__reveal-label">{{ t("Password") }}</span>
            <span class="members-panel__reveal-value">
              <template v-if="revealCreatedPassword">{{ createdUser.password }}</template>
              <template v-else>{{ "•".repeat(createdUser.password.length) }}</template>
            </span>
            <button
              type="button"
              class="members-panel__reveal-btn"
              @click="revealCreatedPassword = !revealCreatedPassword"
            >{{ revealCreatedPassword ? t("Hide") : t("Show") }}</button>
            <button
              type="button"
              class="members-panel__reveal-btn"
              @click="copyToClipboard(createdUser.password, 'password')"
            >{{ copyFlags.password ? t("Copied!") : t("Copy") }}</button>
          </div>
          <div class="members-panel__reveal-row members-panel__reveal-row--full">
            <button
              type="button"
              class="members-panel__reveal-btn members-panel__reveal-btn--wide"
              @click="copyToClipboard(createdUser.uid + ' / ' + createdUser.password, 'both')"
            >{{ copyFlags.both ? t("Copied!") : t("Copy both") }}</button>
          </div>
          <p class="members-panel__reveal-warning">
            {{ t("Share these credentials with the user now — the password won't be visible again.") }}
          </p>
          <div class="members-panel__reveal-actions">
            <button
              type="button"
              class="members-panel__btn members-panel__btn--primary"
              @click="confirmCreatedUser"
            >{{ t("Done") }}</button>
          </div>
        </div>

        <!-- Tabbed add UI (hidden while reveal card is showing) -->
        <template v-else>
          <div class="members-panel__add-tabs" role="tablist">
            <button
              type="button"
              role="tab"
              class="members-panel__add-tab"
              :class="{ 'members-panel__add-tab--active': addTab === 'existing' }"
              :aria-selected="addTab === 'existing'"
              @click="addTab = 'existing'"
            >{{ t("Existing user") }}</button>
            <button
              type="button"
              role="tab"
              class="members-panel__add-tab"
              :class="{ 'members-panel__add-tab--active': addTab === 'new' }"
              :aria-selected="addTab === 'new'"
              @click="addTab = 'new'"
            >{{ t("New user") }}</button>
          </div>

          <!-- Existing user tab -->
          <div v-if="addTab === 'existing'">
            <input
              type="search"
              class="iz-input members-panel__add-form-input"
              :value="addSearchTerm"
              @input="onAddSearchInput($event)"
              :placeholder="t('Search by name, email, or UID (min 2 characters)…')"
            />
            <div v-if="addError" class="members-panel__add-form-error">
              {{ addError }}
            </div>
            <div v-if="addSearchLoading" class="members-panel__add-form-state">
              {{ t("Searching…") }}
            </div>
            <div
              v-else-if="addSearchTerm.trim().length >= 2 && addSearchResults.length === 0"
              class="members-panel__add-form-state"
            >
              {{ t("No users match.") }}
            </div>
            <ul
              v-else-if="addSearchResults.length > 0"
              class="members-panel__add-form-results"
            >
              <li
                v-for="u in addSearchResults"
                :key="'avail-' + u.uid"
                class="members-panel__add-form-result"
              >
                <div class="members-panel__add-form-result-info">
                  <span class="members-panel__add-form-result-name">{{ u.displayName || u.uid }}</span>
                  <span class="members-panel__add-form-result-meta">
                    <template v-if="u.email">{{ u.email }} · </template>{{ t("uid: {userId}", { userId: u.uid }) }}
                  </span>
                </div>
                <button
                  type="button"
                  class="members-panel__add-form-add-btn"
                  :disabled="addingUid !== null"
                  :aria-label="t('Add {name}', { name: u.displayName || u.uid })"
                  @click="addMember(u.uid)"
                >
                  <span
                    v-if="addingUid === u.uid"
                    class="members-panel__spinner"
                    aria-hidden="true"
                  ></span>
                  <span v-else aria-hidden="true">+</span>
                </button>
              </li>
            </ul>
          </div>

          <!-- New user tab -->
          <div v-else-if="addTab === 'new'">
            <div class="members-panel__field">
              <label class="members-panel__field-label" for="newuser-uid">
                {{ t("UID") }} <span class="members-panel__field-required">*</span>
              </label>
              <input
                id="newuser-uid"
                type="text"
                class="iz-input members-panel__add-form-input"
                v-model="newUser.uid"
                autocomplete="off"
                spellcheck="false"
                :disabled="newUserSubmitting"
                @blur="markBlurred('uid')"
              />
              <div
                v-if="newUserBlurred.uid && newUserFieldErrors.uid"
                class="members-panel__field-error"
              >{{ newUserFieldErrors.uid }}</div>
            </div>

            <div class="members-panel__field">
              <label class="members-panel__field-label" for="newuser-display">
                {{ t("Display name") }} <span class="members-panel__field-required">*</span>
              </label>
              <input
                id="newuser-display"
                type="text"
                class="iz-input members-panel__add-form-input"
                v-model="newUser.displayName"
                :disabled="newUserSubmitting"
                @blur="markBlurred('displayName')"
              />
              <div
                v-if="newUserBlurred.displayName && newUserFieldErrors.displayName"
                class="members-panel__field-error"
              >{{ newUserFieldErrors.displayName }}</div>
            </div>

            <div class="members-panel__field">
              <label class="members-panel__field-label" for="newuser-email">{{ t("Email") }}</label>
              <input
                id="newuser-email"
                type="email"
                class="iz-input members-panel__add-form-input"
                v-model="newUser.email"
                autocomplete="off"
                :disabled="newUserSubmitting"
                @blur="markBlurred('email')"
              />
              <div
                v-if="newUserBlurred.email && newUserFieldErrors.email"
                class="members-panel__field-error"
              >{{ newUserFieldErrors.email }}</div>
            </div>

            <div class="members-panel__field">
              <label class="members-panel__field-label" for="newuser-password">
                {{ t("Password") }} <span class="members-panel__field-required">*</span>
              </label>
              <div class="members-panel__password-row">
                <input
                  id="newuser-password"
                  :type="newUserShowPassword ? 'text' : 'password'"
                  class="iz-input members-panel__add-form-input members-panel__password-input"
                  v-model="newUser.password"
                  :readonly="newUser.autoGenerate"
                  :disabled="newUserSubmitting"
                  autocomplete="new-password"
                  @blur="markBlurred('password')"
                />
                <button
                  type="button"
                  class="members-panel__icon-btn"
                  :aria-label="newUserShowPassword ? t('Hide password') : t('Show password')"
                  :title="newUserShowPassword ? t('Hide password') : t('Show password')"
                  :disabled="newUserSubmitting"
                  @click="newUserShowPassword = !newUserShowPassword"
                >
                  <svg
                    v-if="newUserShowPassword"
                    xmlns="http://www.w3.org/2000/svg"
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                  >
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" />
                    <line x1="1" y1="1" x2="23" y2="23" />
                  </svg>
                  <svg
                    v-else
                    xmlns="http://www.w3.org/2000/svg"
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                  >
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                    <circle cx="12" cy="12" r="3" />
                  </svg>
                </button>
                <button
                  v-if="newUser.autoGenerate"
                  type="button"
                  class="members-panel__icon-btn"
                  :aria-label="t('Regenerate password')"
                  :title="t('Regenerate password')"
                  :disabled="newUserSubmitting"
                  @click="newUser.password = generatePassword()"
                >
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                  >
                    <polyline points="23 4 23 10 17 10" />
                    <polyline points="1 20 1 14 7 14" />
                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10" />
                    <path d="M20.49 15a9 9 0 0 1-14.85 3.36L1 14" />
                  </svg>
                </button>
              </div>
              <label class="members-panel__autogen">
                <input
                  type="checkbox"
                  v-model="newUser.autoGenerate"
                  :disabled="newUserSubmitting"
                  @change="onAutoGenerateChange"
                />
                {{ t("Auto-generate") }}
              </label>
              <div
                v-if="newUserBlurred.password && newUserFieldErrors.password"
                class="members-panel__field-error"
              >{{ newUserFieldErrors.password }}</div>
            </div>

            <div
              v-if="newUserError"
              class="members-panel__add-form-error"
            >{{ newUserError }}</div>

            <div class="members-panel__form-actions">
              <button
                type="button"
                class="members-panel__btn members-panel__btn--ghost"
                :disabled="newUserSubmitting"
                @click="closeAddMode"
              >{{ t("Cancel") }}</button>
              <button
                type="button"
                class="members-panel__btn members-panel__btn--primary"
                :disabled="newUserSubmitting || !newUserFormValid"
                @click="submitNewUser"
              >
                <span
                  v-if="newUserSubmitting"
                  class="members-panel__spinner members-panel__spinner--inline"
                  aria-hidden="true"
                ></span>
                {{ t("Create & add member") }}
              </button>
            </div>
          </div>
        </template>
      </div>

      <div v-if="filteredMembers.length === 0" class="iz-empty members-panel__empty">
        {{ t("No members match your filters.") }}
      </div>

      <div
        v-for="member in paginatedMembers"
        :key="'mem-' + member.userId"
        class="members-panel__card"
      >
        <!-- Summary Row (always visible, clickable) -->
        <div class="members-panel__row" @click="toggle(member.userId)">
          <span class="iz-identity__avatar">{{
            (member.displayName || member.userId).charAt(0).toUpperCase()
          }}</span>
          <div class="members-panel__info">
            <span class="members-panel__name">{{
              member.displayName || member.userId
            }}</span>
            <span
              class="members-panel__sub"
              v-if="member.title || member.email"
            >
              {{ member.title ? member.title : member.email }}
            </span>
          </div>
          <div class="members-panel__right">
            <!-- Task mini-stats -->
            <span
              v-if="member.assignedTasks > 0"
              class="members-panel__stat-pill"
            >
              {{ member.doneTasks }}/{{ member.assignedTasks }}
              <span class="members-panel__stat-label">{{ t("tasks") }}</span>
            </span>
            <span
              v-if="member.overdueTasks > 0"
              class="members-panel__stat-pill members-panel__stat-pill--danger"
            >
              {{ member.overdueTasks }}
              <span class="members-panel__stat-label">{{ t("overdue") }}</span>
            </span>
            <span
              class="members-panel__role"
              :class="'members-panel__role--' + member.role"
            >
              {{ roleLabel(member.role) }}
            </span>
            <span
              v-if="runningHandovers[member.userId]"
              class="iz-pill iz-pill--accent members-panel__ho-running"
            >
              <span class="iz-spinner iz-spinner--sm" aria-hidden="true"></span>
              {{ t("Handover running…") }}
            </span>
            <button
              v-else-if="canHandOver(member)"
              type="button"
              class="iz-btn iz-btn--sm members-panel__ho-btn"
              :title="t('Hand over {name}\'s work to another member', { name: member.displayName || member.userId })"
              @click.stop="openHandover(member)"
            >{{ t("Hand over") }}</button>
            <button
              v-if="canAdd && !isOwner(member)"
              type="button"
              class="members-panel__remove-btn"
              :title="t('Remove member')"
              :disabled="removeCheckingUid === member.userId"
              @click.stop="requestRemove(member.userId)"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg"
                width="14"
                height="14"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <polyline points="3 6 5 6 21 6" />
                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                <path d="M10 11v6" />
                <path d="M14 11v6" />
                <path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2" />
              </svg>
            </button>
            <svg
              xmlns="http://www.w3.org/2000/svg"
              width="14"
              height="14"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="members-panel__expand-icon"
              :class="{
                'members-panel__expand-icon--open': expanded[member.userId],
              }"
            >
              <polyline points="6 9 12 15 18 9" />
            </svg>
          </div>
        </div>

        <!-- Expanded Detail -->
        <div v-if="expanded[member.userId]" class="members-panel__detail">
          <div class="members-panel__detail-grid">
            <div class="members-panel__detail-item" v-if="member.userId">
              <span class="members-panel__detail-label">{{ t("Username") }}</span>
              <span class="members-panel__detail-value">{{
                member.userId
              }}</span>
            </div>
            <div class="members-panel__detail-item" v-if="member.email">
              <span class="members-panel__detail-label">{{ t("Email") }}</span>
              <span class="members-panel__detail-value">{{
                member.email
              }}</span>
            </div>
            <div class="members-panel__detail-item" v-if="member.phone">
              <span class="members-panel__detail-label">{{ t("Phone") }}</span>
              <span class="members-panel__detail-value">{{
                member.phone
              }}</span>
            </div>
            <div class="members-panel__detail-item" v-if="member.organisation">
              <span class="members-panel__detail-label">{{ t("Organisation") }}</span>
              <span class="members-panel__detail-value">{{
                member.organisation
              }}</span>
            </div>
            <div class="members-panel__detail-item" v-if="member.title">
              <span class="members-panel__detail-label">{{ t("Title / Role") }}</span>
              <span class="members-panel__detail-value">{{
                member.title
              }}</span>
            </div>
            <div class="members-panel__detail-item">
              <span class="members-panel__detail-label">{{ t("Org Role") }}</span>
              <span
                class="members-panel__detail-value"
                >{{ roleLabel(member.role) }}</span
              >
            </div>
            <div class="members-panel__detail-item" v-if="member.joinedAt">
              <span class="members-panel__detail-label">{{ t("Joined") }}</span>
              <span class="members-panel__detail-value">{{
                formatDate(member.joinedAt)
              }}</span>
            </div>
            <div class="members-panel__detail-item" v-if="member.lastActive">
              <span class="members-panel__detail-label">{{ t("Last Active") }}</span>
              <span class="members-panel__detail-value">{{
                formatDate(member.lastActive)
              }}</span>
            </div>
          </div>

          <!-- Task Stats Bar -->
          <div v-if="member.assignedTasks > 0" class="members-panel__tasks">
            <div class="members-panel__tasks-header">
              <span class="members-panel__tasks-title">{{ t("Task Performance") }}</span>
              <span class="members-panel__tasks-pct"
                >{{ t("{percent}% complete", { percent: taskPct(member) }) }}</span
              >
            </div>
            <div class="members-panel__tasks-bar">
              <div
                class="members-panel__tasks-fill"
                :style="{ width: taskPct(member) + '%' }"
                :class="taskFillClass(member)"
              ></div>
            </div>
            <div class="members-panel__tasks-legend">
              <span class="members-panel__tasks-stat">
                <span
                  class="members-panel__dot members-panel__dot--done"
                ></span>
                {{ t("{count} done", { count: member.doneTasks }) }}
              </span>
              <span class="members-panel__tasks-stat">
                <span
                  class="members-panel__dot members-panel__dot--open"
                ></span>
                {{
                  t("{count} in progress", {
                    count: member.assignedTasks - member.doneTasks - member.overdueTasks,
                  })
                }}
              </span>
              <span
                v-if="member.overdueTasks > 0"
                class="members-panel__tasks-stat"
              >
                <span
                  class="members-panel__dot members-panel__dot--overdue"
                ></span>
                {{ t("{count} overdue", { count: member.overdueTasks }) }}
              </span>
            </div>
          </div>
          <div v-else class="members-panel__tasks-empty">
            {{ t("No task assignments yet") }}
          </div>

          <!-- What a handover of this member would move -->
          <div
            v-if="canHandOver(member) && workByUid[member.userId]"
            class="members-panel__work"
          >
            <div class="members-panel__work-text">
              <span class="iz-label members-panel__work-label">{{ t("Work to hand over") }}</span>
              <span v-if="workByUid[member.userId].loading" class="members-panel__work-line">{{ t("Loading…") }}</span>
              <span v-else-if="workByUid[member.userId].error" class="members-panel__work-line">{{ workByUid[member.userId].error }}</span>
              <span v-else class="members-panel__work-line">{{ workLine(workByUid[member.userId].preview) }}</span>
            </div>
            <button
              v-if="!runningHandovers[member.userId]"
              type="button"
              class="iz-btn iz-btn--sm"
              @click.stop="openHandover(member)"
            >{{ t("Hand over work…") }}</button>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="members-panel__pagination">
        <button
          class="members-panel__page-btn"
          :disabled="currentPage <= 1"
          @click="currentPage--"
        >
          ‹
        </button>
        <span class="members-panel__page-info">
          {{ currentPage }} / {{ totalPages }}
        </span>
        <button
          class="members-panel__page-btn"
          :disabled="currentPage >= totalPages"
          @click="currentPage++"
        >
          ›
        </button>
      </div>
      <div
        v-if="filteredMembers.length > 0"
        class="members-panel__showing-hint"
      >
        {{
          n("Showing {shown} of %n member", "Showing {shown} of %n members", filteredMembers.length, { shown: paginatedMembers.length })
        }}
      </div>

      <!-- Handovers: what was handed over, and what is still running -->
      <section
        v-if="canAdd && (handoverJobs.length || jobsError)"
        class="members-panel__handovers"
        :aria-labelledby="'ho-title-' + _uid"
      >
        <div class="members-panel__handovers-head">
          <h4 :id="'ho-title-' + _uid" class="members-panel__handovers-title">{{ t("Handovers") }}</h4>
          <span class="members-panel__handovers-sub">{{ t("The last 20, newest first") }}</span>
        </div>
        <p v-if="jobsError" class="iz-error">{{ jobsError }}</p>
        <div v-if="handoverJobs.length" class="iz-table-wrap">
          <table class="iz-table members-panel__ho-table">
            <thead>
              <tr>
                <th scope="col">{{ startedLabel }}</th>
                <th scope="col">{{ t("From → to") }}</th>
                <th scope="col">{{ t("By") }}</th>
                <th scope="col">{{ t("Status") }}</th>
                <th scope="col">{{ t("What moved") }}</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="job in handoverJobs"
                :key="'ho-' + job.jobId"
                class="members-panel__ho-row"
                tabindex="0"
                @click="openJob(job)"
                @keydown.enter.prevent="openJob(job)"
              >
                <td class="members-panel__ho-when">{{ formatDateTime(job.createdAt) }}</td>
                <td>{{ nameOf(job.sourceUserId) }} → {{ nameOf(job.targetUserId) }}</td>
                <td class="members-panel__ho-by" :data-label="t('By')">{{ nameOf(job.requestedByUserId) }}</td>
                <td>
                  <span class="iz-pill" :class="jobPillClass(job)">
                    <span v-if="jobStateOf(job) === 'running'" class="iz-spinner iz-spinner--sm" aria-hidden="true"></span>
                    <span v-else class="iz-dot" aria-hidden="true"></span>
                    {{ jobStateLabel(job) }}
                  </span>
                </td>
                <td class="members-panel__ho-what">
                  {{ jobWhat(job) }}
                  <button
                    v-if="jobStateOf(job) === 'failed'"
                    type="button"
                    class="iz-btn iz-btn--sm members-panel__ho-retry"
                    @click.stop="openJob(job)"
                  >{{ t("Retry…") }}</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <MemberHandoverDialog
      v-if="handover"
      :org-id="orgId"
      :source="handover.source"
      :members="members"
      :job="handover.job"
      @close="closeHandover"
      @changed="loadJobs"
    />

    <MemberWorkGuard
      v-if="guard"
      :name="guard.name"
      :preview="guard.preview"
      :busy="removingUid !== null"
      :error="removeError || ''"
      @cancel="cancelGuard"
      @remove="guardRemove"
      @handover="guardHandover"
    />

    <ConfirmDialog
      v-if="confirmRemoveUid"
      :title="t('Remove this member?')"
      :message="removeMessage"
      :confirm-label="t('Remove member')"
      :busy-label="t('Removing…')"
      danger
      :busy="removingUid !== null"
      :error="removeError || ''"
      @confirm="confirmRemove(confirmRemoveUid)"
      @cancel="cancelRemove"
    />
  </component>
</template>

<script>
import axios from "@nextcloud/axios";
import { generateOcsUrl, generateUrl } from "@nextcloud/router";
import { t, n, tc, locale } from "../lib/l10n.mjs";
import {
  jobState,
  jobCounts,
  realJobs,
  runningBySource,
  previewSummary,
  parseUtc,
  ocsPayload,
} from "../lib/memberHandover.mjs";

const OCS_HEADERS = {
  "OCS-APIRequest": "true",
  Accept: "application/json",
};

import ConfirmDialog from "./ConfirmDialog.vue";
import { refusalText } from "../services/organizationApi";
import MemberHandoverDialog from "./MemberHandoverDialog.vue";
import MemberWorkGuard from "./MemberWorkGuard.vue";

const JOBS_POLL_MS = 5000;

export default {
  name: "MembersPanel",
  components: { ConfirmDialog, MemberHandoverDialog, MemberWorkGuard },
  props: {
    embedded: {
      type: Boolean,
      default: false,
    },
    members: {
      type: Array,
      default: function () {
        return [];
      },
    },
    orgId: {
      type: Number,
      default: null,
    },
    adminUid: {
      type: String,
      default: null,
    },
    currentUid: {
      type: String,
      default: null,
    },
    ownerUid: {
      type: String,
      default: null,
    },
  },
  data: function () {
    return {
      collapsed: true,
      expanded: {},
      search: "",
      roleFilter: "",
      currentPage: 1,
      pageSize: 5,
      addMode: false,
      addTab: "existing",
      addSearchTerm: "",
      addSearchResults: [],
      addSearchLoading: false,
      addError: null,
      addingUid: null,
      confirmRemoveUid: null,
      removingUid: null,
      removeError: null,
      newUser: {
        uid: "",
        displayName: "",
        email: "",
        password: "",
        autoGenerate: true,
      },
      newUserFieldErrors: {},
      newUserBlurred: {},
      newUserSubmitting: false,
      newUserError: null,
      newUserShowPassword: false,
      createdUser: null,
      revealCreatedPassword: false,
      copyFlags: {},
      toast: null,
      // Member handover
      jobs: [],
      jobsError: null,
      handover: null, // { source: { userId, displayName }, job }
      workByUid: {}, // uid -> { loading, error, preview }
      guard: null, // { uid, name, preview }
      removeCheckingUid: null,
    };
  },
  created: function () {
    this._addSearchDebounce = null;
    this._addSearchToken = 0;
    this._toastTimer = null;
    this._copyTimers = {};
    this._jobsTimer = null;
  },
  mounted: function () {
    this._onVisible = () => {
      if (document.visibilityState === "visible") this.loadJobs();
    };
    document.addEventListener("visibilitychange", this._onVisible);
    this.loadJobs();
  },
  beforeDestroy: function () {
    document.removeEventListener("visibilitychange", this._onVisible);
    this.stopJobsPolling();
    if (this._addSearchDebounce) clearTimeout(this._addSearchDebounce);
    if (this._toastTimer) clearTimeout(this._toastTimer);
    Object.keys(this._copyTimers || {}).forEach((k) => {
      clearTimeout(this._copyTimers[k]);
    });
  },
  computed: {
    // "Started" alone is a subscription's start date elsewhere in the app.
    startedLabel: function () {
      return tc("Started", "handover");
    },
    handoverJobs: function () {
      return realJobs(this.jobs);
    },
    runningHandovers: function () {
      return runningBySource(this.jobs);
    },
    removeMessage: function () {
      var uid = this.confirmRemoveUid;
      var m = (this.members || []).find(function (x) { return x.userId === uid; });
      var name = (m && (m.displayName || m.userId)) || uid;
      return t(
        "{name} loses access to this organization's projects immediately. Their In Zicht account is not deleted.",
        { name: name },
      );
    },
    filteredMembers: function () {
      var q = (this.search || "").toLowerCase();
      var role = this.roleFilter;
      var result = [];
      for (var i = 0; i < this.members.length; i++) {
        var m = this.members[i];
        if (role && m.role !== role) {
          continue;
        }
        if (q) {
          var name = (m.displayName || "").toLowerCase();
          var uid = (m.userId || "").toLowerCase();
          var email = (m.email || "").toLowerCase();
          if (
            name.indexOf(q) === -1 &&
            uid.indexOf(q) === -1 &&
            email.indexOf(q) === -1
          ) {
            continue;
          }
        }
        result.push(m);
      }
      return result;
    },
    totalPages: function () {
      return Math.max(
        1,
        Math.ceil(this.filteredMembers.length / this.pageSize),
      );
    },
    paginatedMembers: function () {
      var start = (this.currentPage - 1) * this.pageSize;
      return this.filteredMembers.slice(start, start + this.pageSize);
    },
    canAdd: function () {
      return (
        !!this.currentUid &&
        !!this.adminUid &&
        this.currentUid === this.adminUid
      );
    },
    newUserFormValid: function () {
      var nu = this.newUser;
      var uid = (nu.uid || "").trim();
      var display = (nu.displayName || "").trim();
      var email = (nu.email || "").trim();
      if (!uid || !/^[A-Za-z0-9._@-]+$/.test(uid)) return false;
      if (!display) return false;
      if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return false;
      if (!nu.autoGenerate) {
        if (!nu.password || nu.password.length < 10) return false;
      }
      return true;
    },
  },
  watch: {
    orgId: function () {
      this.loadJobs();
    },
    search: function () {
      this.currentPage = 1;
    },
    filteredMembers: function () {
      if (this.currentPage > this.totalPages) {
        this.currentPage = this.totalPages;
      }
    },
    addTab: function (val) {
      if (val === "new" && this.newUser.autoGenerate && !this.newUser.password) {
        this.newUser.password = this.generatePassword();
      }
    },
  },
  methods: {
    /* The organisation role as the user reads it; the code stays the filter key. */
    roleLabel: function (role) {
      if (role === "admin") return t("Admin");
      if (role === "member") return t("Member");
      return role;
    },
    /* HTTP status for the error line, or a word when there was no response. */
    errorCode: function (e) {
      return (e && e.response && e.response.status) || t("network");
    },
    toggle: function (uid) {
      this.$set(this.expanded, uid, !this.expanded[uid]);
      if (this.expanded[uid] && !this.workByUid[uid]) {
        var member = (this.members || []).find(function (m) { return m.userId === uid; });
        if (member && this.canHandOver(member)) this.loadWork(uid);
      }
    },
    formatDate: function (dateStr) {
      if (!dateStr) return "—";
      var d = new Date(dateStr);
      if (isNaN(d.getTime())) return dateStr;
      return d.toLocaleDateString(locale(), {
        day: "2-digit",
        month: "short",
        year: "numeric",
      });
    },
    taskPct: function (m) {
      if (!m.assignedTasks || m.assignedTasks === 0) return 0;
      return Math.round((m.doneTasks / m.assignedTasks) * 100);
    },
    taskFillClass: function (m) {
      var pct = this.taskPct(m);
      if (pct >= 75) return "members-panel__tasks-fill--high";
      if (pct >= 40) return "members-panel__tasks-fill--mid";
      return "members-panel__tasks-fill--low";
    },
    isOwner: function (member) {
      return !!this.ownerUid && member && member.userId === this.ownerUid;
    },
    openAddMode: function () {
      this.addMode = true;
      this.addSearchTerm = "";
      this.addSearchResults = [];
      this.addError = null;
      this.addingUid = null;
      this.$nextTick(() => {
        const el = this.$el.querySelector(".members-panel__add-form-input");
        if (el && el.focus) el.focus();
      });
    },
    closeAddMode: function () {
      this.addMode = false;
      if (this._addSearchDebounce) clearTimeout(this._addSearchDebounce);
      this.addSearchTerm = "";
      this.addSearchResults = [];
      this.addSearchLoading = false;
      this.addError = null;
      this.addingUid = null;
      this.addTab = "existing";
      this.createdUser = null;
      this.revealCreatedPassword = false;
      this.resetNewUserForm();
    },
    onAddSearchInput: function (ev) {
      this.addSearchTerm = ev.target.value;
      if (this._addSearchDebounce) clearTimeout(this._addSearchDebounce);
      if (this.addSearchTerm.trim().length < 2) {
        this.addSearchResults = [];
        this.addSearchLoading = false;
        return;
      }
      this._addSearchDebounce = setTimeout(() => this.runAddSearch(), 300);
    },
    runAddSearch: async function () {
      const term = this.addSearchTerm.trim();
      if (term.length < 2) return;
      const token = ++this._addSearchToken;
      this.addSearchLoading = true;
      this.addError = null;
      try {
        const res = await axios.get(
          generateOcsUrl(
            "/apps/organization/organizations/" + this.orgId + "/available-users"
          ),
          {
            params: { search: term, format: "json" },
            headers: OCS_HEADERS,
          }
        );
        if (token !== this._addSearchToken) return;
        const data = ocsPayload(res);
        this.addSearchResults = data.users || [];
      } catch (e) {
        if (token !== this._addSearchToken) return;
        this.addError = e && e.refused
          ? refusalText(e.message)
          : t("Search failed ({code})", { code: this.errorCode(e) });
        this.addSearchResults = [];
      } finally {
        if (token === this._addSearchToken) {
          this.addSearchLoading = false;
        }
      }
    },
    addMember: async function (uid) {
      if (this.addingUid !== null) return;
      this.addingUid = uid;
      this.addError = null;
      try {
        // A refusal arrives as an HTML page with status 200: ocsPayload
        // throws on it, so it isn't reported as "Added".
        ocsPayload(await axios.post(
          generateOcsUrl(
            "/apps/organization/organizations/" + this.orgId + "/members"
          ),
          null,
          {
            params: { userId: uid, format: "json" },
            headers: OCS_HEADERS,
          }
        ));
        var msg = t("Added {uid}", { uid: uid });
        this.closeAddMode();
        this.showToast(msg);
        this.$emit("reload");
      } catch (e) {
        this.addError = e && e.refused
          ? refusalText(e.message)
          : t("Failed to add ({code})", { code: this.errorCode(e) });
      } finally {
        this.addingUid = null;
      }
    },
    /*
     * Someone who still owns projects or boards gets the guard first: it
     * warns and offers the handover, and still lets the admin remove them.
     * If the check itself fails, the plain confirmation is the fallback.
     */
    requestRemove: async function (uid) {
      this.removeError = null;
      if (this.removeCheckingUid !== null) return;
      this.removeCheckingUid = uid;
      var preview = null;
      try {
        preview = await this.fetchPreview(uid);
      } catch (e) {
        preview = null;
      } finally {
        this.removeCheckingUid = null;
      }
      if (preview && preview.ownsWork) {
        this.guard = { uid: uid, name: this.nameOf(uid), preview: preview };
      } else {
        this.confirmRemoveUid = uid;
      }
    },
    cancelGuard: function () {
      if (this.removingUid !== null) return;
      this.guard = null;
      this.removeError = null;
    },
    guardRemove: async function () {
      var uid = this.guard && this.guard.uid;
      if (uid && (await this.removeMember(uid))) this.guard = null;
    },
    guardHandover: function () {
      var uid = this.guard && this.guard.uid;
      this.guard = null;
      this.removeError = null;
      var member = (this.members || []).find(function (m) { return m.userId === uid; });
      if (member) this.openHandover(member);
    },
    cancelRemove: function () {
      this.confirmRemoveUid = null;
      this.removeError = null;
    },
    confirmRemove: async function (uid) {
      if (await this.removeMember(uid)) this.confirmRemoveUid = null;
    },
    removeMember: async function (uid) {
      if (this.removingUid !== null) return false;
      this.removingUid = uid;
      this.removeError = null;
      try {
        ocsPayload(await axios.delete(
          generateOcsUrl(
            "/apps/organization/organizations/" + this.orgId + "/members/" + encodeURIComponent(uid)
          ),
          {
            params: { format: "json" },
            headers: OCS_HEADERS,
          }
        ));
        this.showToast(t("Removed {uid}", { uid: uid }));
        this.$delete(this.workByUid, uid);
        this.$emit("reload");
        return true;
      } catch (e) {
        this.removeError = e && e.refused
          ? refusalText(e.message)
          : t("Failed to remove ({code})", { code: this.errorCode(e) });
        return false;
      } finally {
        this.removingUid = null;
      }
    },
    generatePassword: function () {
      var alphabet =
        "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*-_=+";
      var len = 20;
      var out = "";
      var arr = new Uint32Array(len);
      window.crypto.getRandomValues(arr);
      for (var i = 0; i < len; i++) {
        out += alphabet.charAt(arr[i] % alphabet.length);
      }
      return out;
    },
    onAutoGenerateChange: function () {
      if (this.newUser.autoGenerate) {
        this.newUser.password = this.generatePassword();
      }
    },
    markBlurred: function (field) {
      this.$set(this.newUserBlurred, field, true);
      this.validateNewUser();
    },
    validateNewUser: function () {
      var errs = {};
      var nu = this.newUser;
      var uid = nu.uid.trim();
      if (!uid) {
        errs.uid = t("Required");
      } else if (!/^[A-Za-z0-9._@-]+$/.test(uid)) {
        errs.uid = t("Use letters, digits, or . _ @ - (no spaces).");
      }
      if (!nu.displayName.trim()) {
        errs.displayName = t("Required");
      }
      var email = nu.email.trim();
      if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errs.email = t("Invalid email address.");
      }
      if (!nu.autoGenerate) {
        if (!nu.password) {
          errs.password = t("Required");
        } else if (nu.password.length < 10) {
          errs.password = t("At least 10 characters.");
        }
      }
      this.newUserFieldErrors = errs;
      return Object.keys(errs).length === 0;
    },
    submitNewUser: async function () {
      this.newUserBlurred = {
        uid: true,
        displayName: true,
        email: true,
        password: true,
      };
      if (!this.validateNewUser()) return;
      if (this.newUserSubmitting) return;

      var nu = this.newUser;
      var params = {
        userId: nu.uid.trim(),
        password: nu.password,
        format: "json",
      };
      if (nu.displayName.trim()) params.displayName = nu.displayName.trim();
      if (nu.email.trim()) params.email = nu.email.trim();

      this.newUserSubmitting = true;
      this.newUserError = null;
      try {
        ocsPayload(await axios.post(
          generateOcsUrl(
            "/apps/organization/organizations/" + this.orgId + "/users"
          ),
          null,
          { params: params, headers: OCS_HEADERS }
        ));
        if (nu.autoGenerate) {
          this.createdUser = { uid: params.userId, password: nu.password };
          this.revealCreatedPassword = false;
          this.$emit("reload");
        } else {
          var msg = t("User {uid} created and added", { uid: params.userId });
          this.closeAddMode();
          this.showToast(msg);
          this.$emit("reload");
        }
      } catch (e) {
        this.newUserError = this.extractServerError(
          e,
          t("Couldn't create user. Please try again.")
        );
      } finally {
        this.newUserSubmitting = false;
      }
    },
    extractServerError: function (err, fallback) {
      if (!err) return fallback;
      if (err.refused) return refusalText(err.message);
      if (!err.response) return t("Couldn't reach the server. Try again.");
      var ocsMsg =
        err.response.data &&
        err.response.data.ocs &&
        err.response.data.ocs.meta &&
        err.response.data.ocs.meta.message;
      if (ocsMsg) return ocsMsg;
      return t("{message} (HTTP {status})", { message: fallback, status: err.response.status });
    },
    confirmCreatedUser: function () {
      var uid = this.createdUser ? this.createdUser.uid : null;
      this.closeAddMode();
      if (uid) this.showToast(t("User {uid} created and added", { uid: uid }));
    },
    resetNewUserForm: function () {
      this.newUser = {
        uid: "",
        displayName: "",
        email: "",
        password: "",
        autoGenerate: true,
      };
      this.newUserFieldErrors = {};
      this.newUserBlurred = {};
      this.newUserError = null;
      this.newUserShowPassword = false;
      this.copyFlags = {};
    },
    copyToClipboard: function (text, key) {
      var setFlag = (val) => {
        this.$set(this.copyFlags, key, val);
      };
      var schedule = () => {
        if (this._copyTimers[key]) clearTimeout(this._copyTimers[key]);
        this._copyTimers[key] = setTimeout(() => {
          setFlag(false);
        }, 1500);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard
          .writeText(text)
          .then(() => {
            setFlag(true);
            schedule();
          })
          .catch(() => {
            setFlag(false);
          });
      } else {
        setFlag(false);
      }
    },
    // ── Member handover ─────────────────────────────────────────────────
    nameOf: function (uid) {
      var m = (this.members || []).find(function (x) { return x.userId === uid; });
      return (m && (m.displayName || m.userId)) || uid || "—";
    },
    /* The owner manages the organisation; anyone else with someone to hand to can be handed over. */
    canHandOver: function (member) {
      return this.canAdd && !!member && !this.isOwner(member)
        && member.userId !== this.currentUid && (this.members || []).length > 1;
    },
    openHandover: function (member) {
      this.handover = {
        source: { userId: member.userId, displayName: member.displayName || member.userId },
        job: null,
      };
    },
    openJob: function (job) {
      this.handover = {
        source: { userId: job.sourceUserId, displayName: this.nameOf(job.sourceUserId) },
        job: job,
      };
    },
    closeHandover: function () {
      this.handover = null;
      this.loadJobs();
    },
    fetchPreview: async function (uid) {
      var res = await axios.get(
        generateUrl("/apps/adminpage/api/members/{uid}/handover-preview", { uid: uid })
      );
      return res.data;
    },
    loadWork: async function (uid) {
      this.$set(this.workByUid, uid, { loading: true, error: null, preview: null });
      try {
        var preview = await this.fetchPreview(uid);
        this.$set(this.workByUid, uid, { loading: false, error: null, preview: preview });
      } catch (e) {
        this.$set(this.workByUid, uid, {
          loading: false,
          error: t("Couldn't look up what would be handed over."),
          preview: null,
        });
      }
    },
    workLine: function (preview) {
      var s = previewSummary(preview);
      if (s.nothingToHandOver) return t("No projects or boards to hand over.");
      var parts = [];
      if (s.ownedProjects.length) parts.push(n("Owns %n project", "Owns %n projects", s.ownedProjects.length));
      if (s.boardCount) parts.push(n("owns %n Deck board", "owns %n Deck boards", s.boardCount));
      if (s.projectCount) parts.push(n("on %n project", "on %n projects", s.projectCount));
      if (s.cardsMoving) parts.push(n("%n card on boards they own", "%n cards on boards they own", s.cardsMoving));
      return parts.join(" · ");
    },
    /*
     * The organisation's handover jobs. Polled while one runs; when one
     * finishes, projects, boards and memberships have moved, so the
     * dashboard's data and the cached previews are out of date.
     */
    loadJobs: async function () {
      if (!this.canAdd || !this.orgId) return;
      var wasRunning = Object.keys(this.runningHandovers).length > 0;
      try {
        var res = await axios.get(
          generateOcsUrl("/apps/organization/organizations/{orgId}/handover/jobs", { orgId: this.orgId }),
          { params: { limit: 20, offset: 0, format: "json" }, headers: OCS_HEADERS }
        );
        var data = ocsPayload(res);
        this.jobs = Array.isArray(data) ? data : (data.jobs || []);
        this.jobsError = null;
      } catch (e) {
        this.jobsError = e && e.refused
          ? refusalText(e.message)
          : t("Couldn't load handovers ({code})", { code: this.errorCode(e) });
      }
      var running = Object.keys(this.runningHandovers).length > 0;
      if (wasRunning && !running) {
        this.workByUid = {};
        this.$emit("reload");
      }
      if (running) this.startJobsPolling();
      else this.stopJobsPolling();
    },
    startJobsPolling: function () {
      if (this._jobsTimer) return;
      this._jobsTimer = setInterval(() => {
        if (document.visibilityState === "visible") this.loadJobs();
      }, JOBS_POLL_MS);
    },
    stopJobsPolling: function () {
      if (this._jobsTimer) {
        clearInterval(this._jobsTimer);
        this._jobsTimer = null;
      }
    },
    jobStateOf: function (job) {
      return jobState(job);
    },
    jobPillClass: function (job) {
      return {
        running: "iz-pill--accent",
        done: "iz-pill--success",
        failed: "iz-pill--danger",
      }[jobState(job)] || "iz-pill--muted";
    },
    jobStateLabel: function (job) {
      return {
        running: t("Running"),
        done: t("Done"),
        failed: t("Failed"),
      }[jobState(job)] || job.status;
    },
    jobWhat: function (job) {
      var state = jobState(job);
      if (state === "running") return t("In progress");
      if (state === "failed") return job.errorMessage || t("A step failed.");
      var c = jobCounts(job);
      if (!c) return "—";
      var parts = [];
      if (c.projects) parts.push(n("%n project moved", "%n projects moved", c.projects));
      if (c.boards) parts.push(n("%n board moved", "%n boards moved", c.boards));
      if (c.membershipsAdded) parts.push(n("%n membership added", "%n memberships added", c.membershipsAdded));
      return parts.length ? parts.join(", ") : t("Nothing needed to change.");
    },
    formatDateTime: function (value) {
      var d = parseUtc(value);
      if (!d) return value || "—";
      return d.toLocaleString(locale(), {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    },
    showToast: function (message) {
      if (this._toastTimer) clearTimeout(this._toastTimer);
      this.toast = { message: message };
      this._toastTimer = setTimeout(() => {
        this.toast = null;
      }, 3000);
    },
  },
};
</script>

<style scoped>
.members-panel {
  background: var(--bg-card, #fff);
  border-radius: var(--radius-card, 12px);
  box-shadow: var(--shadow-card, 0 1px 3px rgba(0, 0, 0, 0.08));
  margin-bottom: var(--spacing-xl, 32px);
  overflow: hidden;
  /* Sized by the panel, not the screen: the theme's side menu decides how
     much room the dashboard gets. See the @container rules at the end. */
  container: members-panel / inline-size;
}

.members-panel--embedded {
  background: none;
  border-radius: 0;
  box-shadow: none;
  margin-bottom: 0;
  overflow: visible;
}

.members-panel__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: var(--spacing-md, 16px) var(--spacing-lg, 24px);
  cursor: pointer;
  user-select: none;
  transition: background 0.15s;
}

.members-panel__header:hover {
  background: var(--bg-subtle);
}

.members-panel__title {
  font-size: 15px;
  font-weight: 700;
  color: var(--color-text-primary, #1a1a2e);
  margin: 0;
  padding: 0;
  border: none;
  display: flex;
  align-items: center;
  gap: 8px;
}

.members-panel__title svg {
  color: var(--accent);
}

.members-panel__count {
  font-size: 11px;
  font-weight: 600;
  background: var(--accent-bg);
  color: var(--accent-strong);
  padding: 2px 8px;
  border-radius: 8px;
}

.members-panel__chevron {
  color: var(--color-text-muted, #9ca3af);
  transition: transform 0.3s;
}

.members-panel__chevron--rotated {
  transform: rotate(180deg);
}

.members-panel__body {
  padding: 0 var(--spacing-lg, 24px) var(--spacing-lg, 24px);
}

/* ── Filters ── */
.members-panel__filters {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}



.members-panel__search::placeholder {
  color: var(--color-text-muted);
}

.members-panel__role-badges {
  display: flex;
  gap: 5px;
}

.members-panel__role-badge {
  font-size: 11px;
  font-weight: 500;
  padding: 3px 10px;
  border-radius: 12px;
  cursor: pointer;
  background: var(--bg-inset);
  color: var(--color-text-secondary);
  transition: all 0.15s ease;
  user-select: none;
  border: 1.5px solid transparent;
}

.members-panel__role-badge:hover {
  background: var(--color-border);
}

.members-panel__role-badge--active {
  font-weight: 600;
  border-color: currentColor;
}

.members-panel__role-badge--admin-color {
  color: var(--accent-strong);
}
.members-panel__role-badge--admin-color.members-panel__role-badge--active {
  background: var(--accent-bg);
}

.members-panel__role-badge--member-color {
  color: var(--color-text-secondary);
}
.members-panel__role-badge--member-color.members-panel__role-badge--active {
  background: var(--color-border);
}

/* ── Pagination ── */
.members-panel__pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin-top: 12px;
}

.members-panel__page-btn {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  background: var(--bg-card);
  font-size: 16px;
  font-weight: 600;
  color: var(--accent);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s;
}

.members-panel__page-btn:hover:not(:disabled) {
  background: var(--accent-bg);
  border-color: var(--accent);
}

.members-panel__page-btn:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.members-panel__page-info {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-secondary, #6b7280);
}

.members-panel__showing-hint {
  text-align: center;
  font-size: 11px;
  color: var(--color-text-muted, #9ca3af);
  margin-top: 6px;
}

/* .iz-empty supplies the box. */
.members-panel__empty {
  margin: 8px 0;
}

/* ─── Member Card ─── */
.members-panel__card {
  border: 1px solid var(--bg-subtle);
  border-radius: 10px;
  margin-bottom: 8px;
  overflow: hidden;
  transition: border-color 0.15s;
}

.members-panel__card:last-child {
  margin-bottom: 0;
}

.members-panel__card:hover {
  border-color: var(--color-border);
}

/* ─── Summary Row ─── */
.members-panel__row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  cursor: pointer;
  transition: background 0.15s;
}

.members-panel__row:hover {
  background: var(--bg-subtle);
}



.members-panel__info {
  display: flex;
  flex-direction: column;
  gap: 2px;
  flex: 1;
  min-width: 0;
}

.members-panel__name {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text-primary, #1a1a2e);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.members-panel__sub {
  font-size: 11px;
  color: var(--color-text-muted, #9ca3af);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.members-panel__right {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-shrink: 0;
}

.members-panel__stat-pill {
  font-size: 11px;
  font-weight: 600;
  background: var(--accent-bg);
  color: var(--accent-strong);
  padding: 2px 8px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  gap: 3px;
}

.members-panel__stat-pill--danger {
  background: var(--color-badge-danger-bg);
  color: var(--color-badge-danger-text);
}

.members-panel__stat-label {
  font-weight: 400;
  opacity: 0.8;
}

.members-panel__role {
  font-size: 10px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 8px;
  text-transform: capitalize;
  flex-shrink: 0;
}

.members-panel__role--admin {
  background: var(--accent-bg);
  color: var(--accent-strong);
}
.members-panel__role--owner {
  background: var(--chart-5-bg);
  color: var(--chart-5);
}
.members-panel__role--member {
  background: var(--bg-inset);
  color: var(--color-text-secondary);
}

.members-panel__expand-icon {
  color: var(--color-text-muted, #9ca3af);
  transition: transform 0.2s;
  flex-shrink: 0;
}

.members-panel__expand-icon--open {
  transform: rotate(180deg);
}

/* ─── Expanded Detail ─── */
.members-panel__detail {
  padding: 0 14px 14px;
  background: var(--bg-subtle);
  border-top: 1px solid var(--bg-subtle);
}

.members-panel__detail-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0 var(--spacing-lg, 24px);
  padding-top: 12px;
}

.members-panel__detail-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 6px 0;
  border-bottom: 1px solid var(--bg-subtle);
}

.members-panel__detail-item:last-child {
  border-bottom: none;
}

.members-panel__detail-label {
  font-size: 11px;
  color: var(--color-text-secondary, #6b7280);
  font-weight: 500;
}

.members-panel__detail-value {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-primary, #1a1a2e);
  text-align: right;
  word-break: break-word;
}

/* ─── Task Performance ─── */
.members-panel__tasks {
  margin-top: 12px;
  padding: 12px;
  background: var(--bg-card);
  border-radius: 8px;
  border: 1px solid var(--bg-subtle);
}

.members-panel__tasks-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.members-panel__tasks-title {
  font-size: 11px;
  font-weight: 600;
  color: var(--color-text-secondary, #6b7280);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.members-panel__tasks-pct {
  font-size: 12px;
  font-weight: 700;
  color: var(--color-text-primary, #1a1a2e);
}

.members-panel__tasks-bar {
  height: 6px;
  background: var(--color-border);
  border-radius: 3px;
  overflow: hidden;
  margin-bottom: 8px;
}

.members-panel__tasks-fill {
  height: 100%;
  border-radius: 3px;
  transition: width 0.4s ease;
}

.members-panel__tasks-fill--high {
  background: var(--color-success);
}
.members-panel__tasks-fill--mid {
  background: var(--chart-4);
}
.members-panel__tasks-fill--low {
  background: var(--color-danger);
}

.members-panel__tasks-legend {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
}

.members-panel__tasks-stat {
  font-size: 11px;
  color: var(--color-text-secondary, #6b7280);
  display: flex;
  align-items: center;
  gap: 4px;
}

.members-panel__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
}

.members-panel__dot--done {
  background: var(--color-success);
}
.members-panel__dot--open {
  background: var(--accent);
}
.members-panel__dot--overdue {
  background: var(--color-danger);
}

.members-panel__tasks-empty {
  margin-top: 12px;
  font-size: 12px;
  color: var(--color-text-muted, #9ca3af);
  font-style: italic;
  padding: 8px 0;
}

/* ─── Member handover ─── */
.members-panel__ho-running {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.members-panel__work {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 12px;
  padding: 10px 14px;
  border-radius: var(--radius-el);
  background: var(--bg-subtle);
}

.members-panel__work-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.members-panel__work-label {
  margin-bottom: 2px;
}

.members-panel__work-line {
  font-size: 13px;
  color: var(--color-text-primary);
}

.members-panel__handovers {
  margin-top: 20px;
}

.members-panel__handovers-head {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-bottom: 8px;
}

/* NC core styles bare <h4>. */
.members-panel__handovers-title {
  margin: 0;
  padding: 0;
  border: none;
  font-size: 14px;
  font-weight: 700;
}

.members-panel__handovers-sub {
  font-size: 12px;
  color: var(--color-text-muted);
}

/* NC core sets `table { white-space: nowrap }` and the theme keeps headers on
   one line; without this the names, "What moved" and the longer Dutch headers
   can't wrap and the table scrolls sideways even on a desktop. */
.members-panel__ho-table th,
.members-panel__ho-table td {
  white-space: normal;
  overflow-wrap: break-word;
}

.members-panel__ho-row {
  cursor: pointer;
}

.members-panel__ho-row:hover,
.members-panel__ho-row:focus-visible {
  background: var(--bg-subtle);
}

.members-panel__ho-table .members-panel__ho-when {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.members-panel__ho-table .iz-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}

.members-panel__ho-what {
  color: var(--color-text-secondary);
}

.members-panel__ho-retry {
  margin-left: 8px;
}

@media (max-width: 700px) {
  .members-panel__detail-grid {
    grid-template-columns: 1fr;
  }
  .members-panel__right {
    flex-wrap: wrap;
  }
}

/* A narrow panel (a phone, or a tablet with the side menu open): the row's
   pills and buttons go under the name, the work box stacks, and each
   handover becomes a small card instead of a table row. */
@container members-panel (max-width: 560px) {
  .members-panel__row {
    flex-wrap: wrap;
  }
  .members-panel__right {
    flex: 1 1 100%;
    flex-wrap: wrap;
    flex-shrink: 1;
  }
  .members-panel__detail-grid {
    grid-template-columns: 1fr;
  }
  .members-panel__work {
    flex-direction: column;
    align-items: flex-start;
  }
  .members-panel__ho-table thead {
    display: none;
  }
  .members-panel__ho-table,
  .members-panel__ho-table tbody,
  .members-panel__ho-table tr,
  .members-panel__ho-table td {
    display: block;
  }
  .members-panel__ho-table tr {
    padding: 10px 12px;
    border-bottom: 1px solid var(--color-border, var(--bg-subtle));
  }
  .members-panel__ho-table tbody tr:last-child {
    border-bottom: none;
  }
  .members-panel__ho-table td {
    padding: 2px 0;
    border-bottom: none;
  }
  .members-panel__ho-table .members-panel__ho-when {
    font-size: 12px;
    color: var(--color-text-muted);
    white-space: normal;
  }
  .members-panel__ho-by::before {
    content: attr(data-label) ": ";
    color: var(--color-text-muted);
  }
}

/* ───────── Toast ───────── */
.members-panel__toast {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: var(--color-success);
  color: var(--iz-accent-text, #fff);
  font-size: 12px;
  font-weight: 600;
  padding: 6px 12px;
  border-radius: 8px;
  margin-bottom: 8px;
}

/* ───────── Add toggle button ───────── */
.members-panel__add-toggle {
  font-size: 12px;
  font-weight: 600;
  color: #fff;
  background: var(--accent);
  border: none;
  padding: 6px 12px;
  border-radius: 8px;
  cursor: pointer;
  margin-left: auto;
}
.members-panel__add-toggle:hover {
  background: var(--accent-hover);
}

/* ───────── Add form container ───────── */
.members-panel__add-form {
  background: var(--bg-subtle);
  border: 1px solid var(--color-border);
  border-radius: 10px;
  padding: 14px 16px;
  margin: 8px 0 16px;
}
.members-panel__add-form-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}
.members-panel__add-form-title {
  font-size: 13px;
  font-weight: 700;
  color: var(--color-text-primary);
}
.members-panel__add-form-close {
  background: none;
  border: none;
  font-size: 20px;
  line-height: 1;
  color: var(--color-text-secondary);
  cursor: pointer;
}
.members-panel__add-form-close:hover {
  color: var(--color-text-primary);
}

/* ───────── Add tabs ───────── */
.members-panel__add-tabs {
  display: flex;
  gap: 4px;
  margin-bottom: 10px;
  border-bottom: 1px solid var(--color-border);
}
.members-panel__add-tab {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-secondary);
  background: none;
  border: none;
  border-bottom: 2px solid transparent;
  padding: 6px 10px;
  cursor: pointer;
}
.members-panel__add-tab:hover {
  color: var(--color-text-primary);
}
.members-panel__add-tab--active {
  color: var(--accent-strong);
  border-bottom-color: var(--accent-strong);
}

/* ───────── Add form inputs / results ───────── */
.members-panel__add-form-input {
  width: 100%;
  font-size: 13px;
  color: var(--color-text-primary);
  background: var(--bg-card);
  border: 1px solid var(--color-border);
  border-radius: 8px;
  padding: 6px 10px;
  outline: none;
  box-sizing: border-box;
}
.members-panel__add-form-input:focus {
  border-color: var(--accent);
}
.members-panel__add-form-error {
  font-size: 12px;
  color: var(--color-badge-danger-text);
  margin-top: 6px;
}
.members-panel__add-form-state {
  font-size: 12px;
  color: var(--color-text-secondary);
  padding: 8px 0;
}
.members-panel__add-form-results {
  list-style: none;
  margin: 8px 0 0 0;
  padding: 0;
  max-height: 220px;
  overflow-y: auto;
}
.members-panel__add-form-result {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 4px;
  border-bottom: 1px solid var(--bg-subtle);
}
.members-panel__add-form-result:last-child {
  border-bottom: none;
}
.members-panel__add-form-result-info {
  flex: 1;
  min-width: 0;
}
.members-panel__add-form-result-name {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text-primary);
}
.members-panel__add-form-result-meta {
  display: block;
  font-size: 11px;
  color: var(--color-text-muted);
}
.members-panel__add-form-add-btn {
  flex: 0 0 auto;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  border: none;
  background: var(--accent);
  color: #fff;
  font-size: 16px;
  font-weight: 700;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.members-panel__add-form-add-btn:hover:not(:disabled) {
  background: var(--accent-hover);
}
.members-panel__add-form-add-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* ───────── Spinner ───────── */
.members-panel__spinner {
  display: inline-block;
  width: 12px;
  height: 12px;
  border: 2px solid var(--bg-card);
  border-top-color: transparent;
  border-radius: 50%;
  animation: members-panel-spin 0.7s linear infinite;
}
.members-panel__spinner--inline {
  margin-right: 6px;
  border-color: currentColor;
  border-top-color: transparent;
}
@keyframes members-panel-spin {
  to {
    transform: rotate(360deg);
  }
}

/* ───────── New user form fields ───────── */
.members-panel__field {
  margin-bottom: 10px;
}
.members-panel__field-label {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: var(--color-text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin-bottom: 4px;
}
.members-panel__field-required {
  color: var(--color-badge-danger-text);
}
.members-panel__field-error {
  font-size: 11px;
  color: var(--color-badge-danger-text);
  margin-top: 4px;
}

/* ───────── Password row ───────── */
.members-panel__password-row {
  display: flex;
  align-items: center;
  gap: 6px;
}
.members-panel__password-input {
  flex: 1;
}
.members-panel__icon-btn {
  flex: 0 0 auto;
  width: 32px;
  height: 32px;
  border: 1px solid var(--color-border);
  background: var(--bg-card);
  border-radius: 8px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  color: var(--accent);
}
.members-panel__icon-btn svg {
  width: 18px;
  height: 18px;
  display: block;
  flex-shrink: 0;
}
.members-panel__icon-btn:hover:not(:disabled) {
  background: var(--accent-bg);
}
.members-panel__icon-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.members-panel__autogen {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  color: var(--color-text-secondary);
  margin-top: 6px;
  cursor: pointer;
}

/* ───────── Action buttons ───────── */
.members-panel__form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 12px;
}
.members-panel__btn {
  display: inline-flex;
  align-items: center;
  font-size: 12px;
  font-weight: 600;
  padding: 6px 14px;
  border-radius: 8px;
  border: 1px solid transparent;
  cursor: pointer;
}
.members-panel__btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.members-panel__btn--primary {
  background: var(--accent);
  color: #fff;
}
.members-panel__btn--primary:hover:not(:disabled) {
  background: var(--accent-hover);
}
.members-panel__btn--ghost {
  background: var(--bg-card);
  color: var(--color-text-secondary);
  border-color: var(--color-border);
}
.members-panel__btn--ghost:hover:not(:disabled) {
  background: var(--bg-inset);
}

/* ───────── Reveal card ───────── */
.members-panel__reveal {
  background: var(--color-badge-success-bg);
  border: 1px solid var(--color-badge-success-bg);
  border-radius: 10px;
  padding: 14px 16px;
}
.members-panel__reveal-heading {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  font-weight: 700;
  color: var(--color-badge-success-text);
  margin-bottom: 10px;
}
.members-panel__reveal-check {
  font-size: 16px;
}
.members-panel__reveal-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 0;
}
.members-panel__reveal-row--full {
  justify-content: flex-end;
}
.members-panel__reveal-label {
  flex: 0 0 80px;
  font-size: 11px;
  font-weight: 600;
  color: var(--color-text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.members-panel__reveal-value {
  flex: 1;
  font-family: "SF Mono", Monaco, "Cascadia Code", Consolas, monospace;
  font-size: 12px;
  color: var(--color-text-primary);
  word-break: break-all;
}
.members-panel__reveal-btn {
  font-size: 11px;
  font-weight: 600;
  background: var(--bg-card);
  color: var(--color-badge-success-text);
  border: 1px solid var(--color-badge-success-bg);
  border-radius: 6px;
  padding: 3px 8px;
  cursor: pointer;
}
.members-panel__reveal-btn:hover {
  background: var(--color-badge-success-bg);
}
.members-panel__reveal-btn--wide {
  padding: 4px 12px;
}
.members-panel__reveal-warning {
  font-size: 11px;
  color: var(--color-badge-warning-text);
  margin: 8px 0 0;
}
.members-panel__reveal-actions {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}

/* ───────── Remove member ───────── */
.members-panel__remove-btn {
  flex: 0 0 auto;
  width: 28px;
  height: 28px;
  border-radius: 6px;
  border: 1px solid var(--color-badge-danger-bg);
  background: var(--bg-card);
  color: var(--color-badge-danger-text);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  transition: all 0.15s;
}
.members-panel__remove-btn svg {
  width: 16px;
  height: 16px;
  display: block;
  flex-shrink: 0;
}
.members-panel__remove-btn:hover:not(:disabled) {
  background: var(--color-badge-danger-bg);
  border-color: var(--color-badge-danger-text);
}
.members-panel__remove-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}










.members-panel__search {
  width: auto;
  flex: 1;
}
</style>
