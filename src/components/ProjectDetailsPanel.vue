<template>
  <div class="proj-details">
    <!-- ── #4: Project Selector → Tabbed pill strip ── -->
    <div class="proj-details__tabs">
      <div class="proj-details__tabs-toolbar">
        <input
          v-model="tabSearch"
          type="text"
          class="iz-input proj-details__tabs-search-input"
          :placeholder="t('Search projects…')"
        />
        <select
          v-model="tabStatusFilter"
          class="iz-select proj-details__tabs-status-select"
        >
          <option value="">{{ t("All Statuses") }}</option>
          <option
            v-for="opt in projectStatusOptions"
            :key="'ps-' + opt.value"
            :value="opt.value"
          >{{ opt.label }}</option>
        </select>
        <select
          v-model="tabTaskDueFilter"
          class="iz-select proj-details__tabs-status-select"
        >
          <option value="">{{ t("All Task Due") }}</option>
          <option value="overdue">{{ t("Has Overdue") }}</option>
          <option value="today">{{ t("Has Due Today") }}</option>
          <option value="nextSevenDays">{{ t("Has Upcoming") }}</option>
          <option value="nodue">{{ t("Has No Due Date") }}</option>
        </select>
        <select
          v-model="tabTaskStatusFilter"
          class="iz-select proj-details__tabs-status-select"
        >
          <option value="">{{ t("All Task Status") }}</option>
          <option value="open">{{ t("Has Open Tasks") }}</option>
          <option value="done">{{ t("Has Done Tasks") }}</option>
        </select>
        <button
          v-if="
            tabSearch ||
            tabStatusFilter ||
            tabTaskDueFilter ||
            tabTaskStatusFilter
          "
          class="proj-details__tabs-clear"
          @click="clearProjectFilters"
        >
          {{ t("✕ Clear") }}
        </button>
      </div>
      <div class="proj-details__tabs-strip">
        <button
          v-for="p in visibleProjects"
          :key="p.id"
          class="proj-details__tab"
          :class="{ 'proj-details__tab--active': selectedProjectId === p.id }"
          @click="selectedProjectId = p.id"
        >
          <span
            class="proj-details__tab-dot"
            :class="
              'proj-details__tab-dot--' + projectStatusSlug(p.status)
            "
          ></span>
          <span class="proj-details__tab-name">{{ p.name }}</span>
          <span v-if="p.number" class="proj-details__tab-num">{{
            p.number
          }}</span>
        </button>
        <span v-if="projects.length === 0" class="proj-details__tabs-empty">
          {{ t("No projects") }}
        </span>
      </div>
    </div>

    <!-- Empty state -->
    <div v-if="!selectedProject" class="iz-empty proj-details__empty">
      <svg
        xmlns="http://www.w3.org/2000/svg"
        width="40"
        height="40"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.5"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="proj-details__empty-icon"
      >
        <path
          d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"
        />
      </svg>
      <p class="proj-details__empty-text">
        {{ t("Select a project above to view detailed analytics") }}
      </p>
    </div>

    <!-- Detail content -->
    <template v-if="selectedProject">
      <!-- ── #5: Row 1 — Split Info: Project Overview + Client Contact ── -->
      <div class="proj-details__row proj-details__row--two">
        <!-- Project Overview -->
        <div class="proj-details__card">
          <div class="proj-details__card-header">
            <h4 class="proj-details__card-title">{{ t("Project Overview") }}</h4>
            <span
              class="proj-details__badge"
              :class="
                'proj-details__badge--' + projectStatusSlug(selectedProject.status)
              "
              >{{ projectStatusLabel(selectedProject.status) }}</span
            >
          </div>
          <div class="proj-details__info-grid">
            <div class="proj-details__info-item">
              <span class="proj-details__info-label">{{ t("Project Name") }}</span>
              <span class="proj-details__info-value">{{
                selectedProject.name
              }}</span>
            </div>
            <div class="proj-details__info-item" v-if="selectedProject.number">
              <span class="proj-details__info-label">{{ t("Project Number") }}</span>
              <span class="proj-details__info-value">{{
                selectedProject.number
              }}</span>
            </div>
            <div
              class="proj-details__info-item"
              v-if="selectedProject.description"
            >
              <span class="proj-details__info-label">{{ t("Description") }}</span>
              <span class="proj-details__info-value">{{
                selectedProject.description
              }}</span>
            </div>
            <div
              class="proj-details__info-item"
              v-if="
                selectedProject.location && selectedProject.location !== ','
              "
            >
              <span class="proj-details__info-label">{{ t("Project Location") }}</span>
              <span class="proj-details__info-value">{{
                selectedProject.location
              }}</span>
            </div>
            <div class="proj-details__info-item">
              <span class="proj-details__info-label">{{ t("Created") }}</span>
              <span class="proj-details__info-value">{{
                formatDate(selectedProject.createdAt)
              }}</span>
            </div>
            <div class="proj-details__info-item">
              <span class="proj-details__info-label">{{ t("Last Updated") }}</span>
              <span class="proj-details__info-value">{{
                formatDate(selectedProject.updatedAt)
              }}</span>
            </div>
          </div>
          <!-- Compact Completion bar inside overview card -->
          <div class="proj-details__progress">
            <div class="proj-details__progress-header">
              <span class="proj-details__progress-label">{{ t("Task Completion") }}</span>
              <span class="proj-details__progress-pct"
                >{{ selectedProject.completionPct }}%</span
              >
            </div>
            <div class="proj-details__progress-bar">
              <div
                class="proj-details__progress-fill"
                :style="{ width: selectedProject.completionPct + '%' }"
                :class="{
                  'proj-details__progress-fill--low':
                    selectedProject.completionPct < 25,
                  'proj-details__progress-fill--mid':
                    selectedProject.completionPct >= 25 &&
                    selectedProject.completionPct < 75,
                  'proj-details__progress-fill--high':
                    selectedProject.completionPct >= 75,
                }"
              ></div>
            </div>
            <span class="proj-details__progress-detail">
              {{
                t("{done} of {total} tasks completed", {
                  done: selectedProject.doneTasks,
                  total: selectedProject.totalTasks,
                })
              }}
            </span>
          </div>
        </div>

        <!-- Client Contact + Resources -->
        <div class="proj-details__card">
          <h4 class="proj-details__card-title">{{ t("Client & Resources") }}</h4>
          <div class="proj-details__info-grid" v-if="hasClientInfo">
            <div
              class="proj-details__info-item"
              v-if="selectedProject.clientName"
            >
              <span class="proj-details__info-label">{{ t("Client") }}</span>
              <span class="proj-details__info-value">{{
                selectedProject.clientName
              }}</span>
            </div>
            <div
              class="proj-details__info-item"
              v-if="selectedProject.clientEmail"
            >
              <span class="proj-details__info-label">{{ t("Email") }}</span>
              <a
                :href="'mailto:' + selectedProject.clientEmail"
                class="proj-details__info-link"
                >{{ selectedProject.clientEmail }}</a
              >
            </div>
            <div
              class="proj-details__info-item"
              v-if="selectedProject.clientPhone"
            >
              <span class="proj-details__info-label">{{ t("Phone") }}</span>
              <a
                :href="'tel:' + selectedProject.clientPhone"
                class="proj-details__info-link"
                >{{ selectedProject.clientPhone }}</a
              >
            </div>
            <div
              class="proj-details__info-item"
              v-if="selectedProject.clientAddress"
            >
              <span class="proj-details__info-label">{{ t("Client Address") }}</span>
              <span class="proj-details__info-value proj-details__info-value--multiline">{{
                selectedProject.clientAddress
              }}</span>
            </div>
          </div>
          <div v-else class="proj-details__no-client">
            {{ t("No client information") }}
          </div>
          <!-- Resource summary -->
          <h4 class="proj-details__card-title proj-details__card-title--sub">
            {{ t("Resources") }}
          </h4>
          <div class="proj-details__resources">
            <div class="proj-details__resource-item">
              <span class="proj-details__resource-value">{{
                selectedProject.resources.files
              }}</span>
              <span class="proj-details__resource-label">{{ n("file", "files", Number(selectedProject.resources.files) || 0) }}</span>
            </div>
            <div class="proj-details__resource-item">
              <span class="proj-details__resource-value">{{
                selectedProject.resources.whiteboards
              }}</span>
              <span class="proj-details__resource-label">{{ n("whiteboard", "whiteboards", Number(selectedProject.resources.whiteboards) || 0) }}</span>
            </div>
            <div class="proj-details__resource-item">
              <span class="proj-details__resource-value">{{
                selectedProject.resources.notes
              }}</span>
              <span class="proj-details__resource-label">{{ n("note", "notes", Number(selectedProject.resources.notes) || 0) }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Row 1b — Project Location Map ── -->
      <div class="proj-details__row">
        <div class="proj-details__card proj-details__card--full">
          <div class="proj-details__card-header">
            <h4 class="proj-details__card-title">{{ t("Project Location") }}</h4>
          </div>
          <ProjectMap
            v-if="geocodeStatus[selectedProject.id] === 'loaded' && geocodeByProject[selectedProject.id]"
            :lat="Number(geocodeByProject[selectedProject.id].lat)"
            :lng="Number(geocodeByProject[selectedProject.id].lng)"
            :display-name="geocodeByProject[selectedProject.id].displayName || null"
          />
          <div v-else-if="geocodeStatus[selectedProject.id] === 'loading'" class="proj-details__map-state">{{ t("Loading map…") }}</div>
          <div v-else-if="geocodeStatus[selectedProject.id] === 'no_address'" class="proj-details__map-state">{{ t("No address available for this project.") }}</div>
          <div v-else-if="geocodeStatus[selectedProject.id] === 'not_found'" class="proj-details__map-state">{{ t("Couldn't locate this address on the map.") }}</div>
          <div v-else-if="geocodeStatus[selectedProject.id] === 'unavailable'" class="proj-details__map-state proj-details__map-state--error">
            {{ geocodeError[selectedProject.id] || t("Map unavailable.") }}
          </div>
          <div v-else class="proj-details__map-state">{{ t("Loading map…") }}</div>
        </div>
      </div>

      <!-- ── #2 & #3: Row 2 — Donut (no table) + Due Dates + Team Workload ── -->
      <div
        class="proj-details__row"
        :class="showTeamWorkload ? 'proj-details__row--three' : 'proj-details__row--two'"
      >
        <!-- Task Distribution by Stack (donut only, no table) -->
        <div class="proj-details__card">
          <h4 class="proj-details__card-title">{{ t("Task Distribution") }}</h4>
          <div
            v-if="stackChartData.data.length > 0"
            class="proj-details__chart-wrap"
          >
            <DonutChart :chart-data="stackChartData" />
          </div>
          <div v-else class="proj-details__no-data">{{ t("No tasks found") }}</div>
        </div>

        <!-- Due Date Breakdown (standalone) -->
        <div class="proj-details__card">
          <h4 class="proj-details__card-title">{{ t("Due Dates") }}</h4>
          <div class="proj-details__due-grid">
            <button
              type="button"
              class="proj-details__due-item proj-details__due-item--action"
              :class="{
                'proj-details__due-item--danger': true,
                'proj-details__due-item--pulse':
                  selectedProject.dueStats.overdue > 0,
              }"
              :disabled="!selectedProject.dueStats.overdue"
              @click="showDueTasks('overdue')"
            >
              <span class="proj-details__due-value">{{
                selectedProject.dueStats.overdue
              }}</span>
              <span class="proj-details__due-label">{{ t("Overdue") }}</span>
            </button>
            <button
              type="button"
              class="proj-details__due-item proj-details__due-item--action proj-details__due-item--warning"
              :disabled="!selectedProject.dueStats.today"
              @click="showDueTasks('today')"
            >
              <span class="proj-details__due-value">{{
                selectedProject.dueStats.today
              }}</span>
              <span class="proj-details__due-label">{{ t("Due Today") }}</span>
            </button>
            <div class="proj-details__due-item proj-details__due-item--info">
              <span class="proj-details__due-value">{{
                selectedProject.dueStats.upcoming
              }}</span>
              <span class="proj-details__due-label">{{ t("Upcoming") }}</span>
            </div>
            <button
              type="button"
              class="proj-details__due-item proj-details__due-item--action proj-details__due-item--muted"
              :disabled="!selectedProject.dueStats.no_due"
              @click="showDueTasks('nodue')"
            >
              <span class="proj-details__due-value">{{
                selectedProject.dueStats.no_due
              }}</span>
              <span class="proj-details__due-label">{{ t("No Due Date") }}</span>
            </button>
          </div>
        </div>

        <!-- #2: Team Workload (separated assignees with progress bars) -->
        <div v-if="showTeamWorkload" class="proj-details__card">
          <h4 class="proj-details__card-title">{{ t("Team Workload") }}</h4>
          <div
            v-if="selectedProject.assignees.length > 0"
            class="proj-details__team-list"
          >
            <div
              v-for="(a, i) in selectedProject.assignees"
              :key="i"
              class="proj-details__team-member"
            >
              <div class="proj-details__team-row">
                <div class="proj-details__team-info">
                  <span class="iz-identity__avatar iz-identity__avatar--sm proj-details__team-avatar">{{
                    a.userId.charAt(0).toUpperCase()
                  }}</span>
                  <span class="proj-details__team-name">{{ a.userId }}</span>
                </div>
                <span class="proj-details__team-stats">
                  <span class="proj-details__team-count"
                    >{{ a.doneTasks || 0 }}/{{ a.tasks }}</span
                  >
                  <span class="proj-details__team-pct"
                    >{{ assigneePct(a) }}%</span
                  >
                </span>
              </div>
              <div class="proj-details__team-bar">
                <div
                  class="proj-details__team-bar-fill"
                  :style="{ width: assigneePct(a) + '%' }"
                ></div>
              </div>
            </div>
          </div>
          <div v-else class="proj-details__no-data">{{ t("No team assignments") }}</div>
        </div>
      </div>

      <!-- ── Row 2b — Per-project Timeline KPI ── -->
      <div
        class="proj-details__row proj-details__row--three proj-details__row--kpi"
      >
        <div class="proj-details__kpi-stat">
          <span class="proj-details__kpi-stat-value"
            >{{ selectedProject.completionPct }}%</span
          >
          <span class="proj-details__kpi-stat-label">{{ t("Completion Rate") }}</span>
          <div class="proj-details__kpi-bar">
            <div
              class="proj-details__kpi-bar-fill"
              :style="{ width: selectedProject.completionPct + '%' }"
              :class="{
                'proj-details__kpi-bar-fill--low':
                  selectedProject.completionPct < 25,
                'proj-details__kpi-bar-fill--mid':
                  selectedProject.completionPct >= 25 &&
                  selectedProject.completionPct < 75,
                'proj-details__kpi-bar-fill--high':
                  selectedProject.completionPct >= 75,
              }"
            ></div>
          </div>
          <span class="proj-details__kpi-stat-sub">{{
            t("{done}/{total} tasks", {
              done: selectedProject.doneTasks,
              total: selectedProject.totalTasks,
            })
          }}</span>
        </div>
        <div class="proj-details__kpi-stat">
          <span class="proj-details__kpi-stat-value">{{
            coordinationPending
          }}</span>
          <span class="proj-details__kpi-stat-label">{{ t("Coordination Pending") }}</span>
          <span class="proj-details__kpi-stat-sub"
            >{{ t("Weeks since Request Date") }}</span
          >
        </div>
        <div class="proj-details__kpi-stat">
          <span class="proj-details__kpi-stat-value">{{
            requiredPrepTime
          }}</span>
          <span class="proj-details__kpi-stat-label">{{ t("Required Prep Time") }}</span>
          <span class="proj-details__kpi-stat-sub"
            >{{ t("Planned preparation period") }}</span
          >
        </div>
      </div>

      <!-- ── Row 2c — Upcoming Meetings (this project's team) ──
           Gated on showAssignees, the panel's existing "not the public share
           view" signal: the card keeps its empty state when the team has no
           meetings, and is absent entirely from a public link. -->
      <div v-if="showAssignees" class="proj-details__row">
        <div class="proj-details__card proj-details__card--full">
          <div class="proj-details__card-header">
            <h4 class="proj-details__card-title">
              {{ t("Upcoming Meetings") }}
              <span class="proj-details__count">{{ projectMeetings.length }}</span>
              <span
                v-if="!linkedMeetings.length"
                class="proj-details__card-hint"
              >{{ t("the team's meetings — none are linked to this project") }}</span>
            </h4>
          </div>
          <div
            v-if="projectMembersLoading[selectedProject.id]"
            class="proj-details__members-state"
          >{{ t("Loading…") }}</div>
          <UpcomingEventsPanel v-else :embedded="true" :events="projectMeetings" />
        </div>
      </div>

      <!-- ── Row 2d — Team Members (list + add + inline DRASCI edit) ── -->
      <div class="proj-details__row">
        <div class="proj-details__card proj-details__card--full">
          <div class="proj-details__card-header">
            <h4 class="proj-details__card-title">
              {{ t("Team Members") }}
              <span class="proj-details__count">{{
                projectMemberCount(selectedProject.id)
              }}</span>
            </h4>
            <button
              type="button"
              class="proj-details__add-toggle"
              @click="toggleProjectAddPanel(selectedProject.id)"
            >
              <span aria-hidden="true">{{
                isAddPanelOpen(selectedProject.id) ? "×" : "+"
              }}</span>
              {{ isAddPanelOpen(selectedProject.id) ? t("Close") : t("Add") }}
            </button>
          </div>

          <!-- Add panel -->
          <div
            v-if="isAddPanelOpen(selectedProject.id)"
            class="proj-details__add-form"
          >
            <input
              type="search"
              class="iz-input proj-details__add-form-input"
              :value="getAddPanelState(selectedProject.id).search"
              @input="
                getAddPanelState(selectedProject.id).search = $event.target.value
              "
              :placeholder="t('Search org members…')"
            />
            <div
              v-if="getAddPanelState(selectedProject.id).error"
              class="proj-details__add-form-error"
            >
              {{ getAddPanelState(selectedProject.id).error }}
            </div>
            <ul
              v-if="availableMembersForProject(selectedProject).length"
              class="proj-details__add-form-results"
            >
              <li
                v-for="u in availableMembersForProject(selectedProject)"
                :key="'avail-' + selectedProject.id + '-' + (u.userId || u.id)"
                class="proj-details__add-form-result"
              >
                <div class="proj-details__add-form-result-info">
                  <span class="proj-details__add-form-result-name">{{
                    u.displayName || u.userId || u.id
                  }}</span>
                  <span class="proj-details__add-form-result-meta">
                    <template v-if="u.email">{{ u.email }} · </template>{{ t("uid: {userId}", { userId: u.userId || u.id }) }}
                  </span>
                </div>
                <select
                  :value="rowRoleFor(selectedProject.id, u.userId || u.id)"
                  class="iz-select proj-details__add-form-role"
                  :aria-label="
                    t('DRASCI role for {name}', { name: u.displayName || u.userId || u.id })
                  "
                  @change="
                    setRowRole(
                      selectedProject.id,
                      u.userId || u.id,
                      $event.target.value
                    )
                  "
                >
                  <option value="">{{ t("DRASCI role…") }}</option>
                  <option
                    v-for="opt in drasciOptions()"
                    :key="'r-' + opt.value"
                    :value="opt.value"
                  >
                    {{ opt.label }}
                  </option>
                </select>
                <button
                  type="button"
                  class="proj-details__add-form-add-btn"
                  :disabled="
                    getAddPanelState(selectedProject.id).addingUid !== null ||
                    !rowRoleFor(selectedProject.id, u.userId || u.id)
                  "
                  :title="
                    rowRoleFor(selectedProject.id, u.userId || u.id)
                      ? ''
                      : t('Choose a DRASCI role first')
                  "
                  :aria-label="t('Add {name}', { name: u.displayName || u.userId || u.id })"
                  @click="addProjectMember(selectedProject.id, u.userId || u.id)"
                >
                  <span
                    v-if="
                      getAddPanelState(selectedProject.id).addingUid ===
                      (u.userId || u.id)
                    "
                    class="proj-details__spinner"
                    aria-hidden="true"
                  ></span>
                  <span v-else aria-hidden="true">+</span>
                </button>
              </li>
            </ul>
            <div v-else class="proj-details__add-form-state">
              <template
                v-if="getAddPanelState(selectedProject.id).search.trim()"
              >{{ t("No matches.") }}</template>
              <template v-else
                >{{ t("All organization members are already on this project.") }}</template
              >
            </div>
          </div>

          <!-- Loading / error / empty -->
          <div
            v-if="projectMembersLoading[selectedProject.id]"
            class="proj-details__members-state"
          >{{ t("Loading…") }}</div>
          <div
            v-else-if="projectMembersError[selectedProject.id]"
            class="proj-details__members-state proj-details__members-state--error"
          >{{ projectMembersError[selectedProject.id] }}</div>

          <!-- Member list -->
          <ul
            v-else-if="hasMembers(selectedProject.id)"
            class="proj-details__members"
          >
            <li
              v-for="m in projectMembersById[selectedProject.id]"
              :key="'pm-' + selectedProject.id + '-' + m.userId"
              class="proj-details__member"
            >
              <span class="iz-identity__avatar iz-identity__avatar--sm iz-identity__avatar--soft proj-details__member-avatar">{{
                (m.displayName || m.userId).charAt(0).toUpperCase()
              }}</span>
              <div class="proj-details__member-info">
                <span class="proj-details__member-name">{{
                  m.displayName || m.userId
                }}</span>
                <a
                  v-if="m.email"
                  :href="'mailto:' + m.email"
                  class="proj-details__member-email"
                >{{ m.email }}</a>
                <span
                  v-else
                  class="proj-details__member-email proj-details__member-email--muted"
                >{{ t("No email") }}</span>
              </div>
              <template
                v-if="
                  editRoleState[selectedProject.id] &&
                  editRoleState[selectedProject.id].editingUid === m.userId
                "
              >
                <select
                  class="iz-select proj-details__member-drasci-select"
                  :value="m.drasciRole || ''"
                  :disabled="editRoleState[selectedProject.id].saving"
                  @change="
                    saveMemberRole(
                      selectedProject.id,
                      m.userId,
                      $event.target.value
                    )
                  "
                >
                  <option value="" disabled>{{ t("Pick role…") }}</option>
                  <option
                    v-for="opt in drasciOptions()"
                    :key="'er-' + opt.value"
                    :value="opt.value"
                  >
                    {{ opt.label }}
                  </option>
                </select>
                <button
                  type="button"
                  class="proj-details__member-drasci-cancel"
                  @click="cancelEditRole(selectedProject.id)"
                  :aria-label="t('Cancel')"
                >×</button>
                <span
                  v-if="editRoleState[selectedProject.id].error"
                  class="proj-details__member-error"
                >{{ editRoleState[selectedProject.id].error }}</span>
              </template>
              <span
                v-else
                class="proj-details__member-drasci"
                :class="
                  'proj-details__member-drasci--' + (m.drasciRole || 'unassigned')
                "
                role="button"
                tabindex="0"
                :title="t('Click to change DRASCI role')"
                @click="beginEditRole(selectedProject.id, m.userId)"
                @keydown.enter.prevent="beginEditRole(selectedProject.id, m.userId)"
              >{{ drasciLabelFromRole(m.drasciRole, m.drasciRoleLabel) }}</span>
              <span
                class="proj-details__member-role"
                :class="
                  m.isOwner
                    ? 'proj-details__member-role--owner'
                    : 'proj-details__member-role--member'
                "
              >
                <span v-if="m.isOwner" aria-hidden="true">★</span>
                {{ m.isOwner ? t("Owner") : tc("Member", "project member") }}
              </span>
            </li>
          </ul>
          <div v-else class="proj-details__members-state">
            {{ t("No team members assigned to this project.") }}
          </div>
        </div>
      </div>

      <!-- ── #1: Row 3 — Project Timeline ──
           projectcreatoraio's plan for this project: the Overview's timeline
           figures over the Planning tab's Gantt (ProjectTimeline.vue, shared
           with superadminpage and employee_dashboard). -->
      <div class="proj-details__row">
        <div class="proj-details__card proj-details__card--full">
          <h4 class="proj-details__card-title">{{ t("Project Timeline") }}</h4>
          <ProjectTimeline :src="timelineSrc" :items-src="timelineItemsSrc" :planning-url="planningUrl" />
        </div>
      </div>

      <!-- ── #6: Row 4 — Task Browser with summary strip + sorting ── -->
      <div class="proj-details__row">
        <div class="proj-details__card proj-details__card--full">
          <h4 class="proj-details__card-title">{{ t("Task Browser") }}</h4>

          <!-- Urgency summary strip -->
          <div class="proj-details__tb-summary">
            <button
              class="proj-details__tb-summary-pill proj-details__tb-summary-pill--danger"
              :class="{
                'proj-details__tb-summary-pill--active':
                  tbFilterDue === 'overdue',
              }"
              @click="toggleDueFilter('overdue')"
            >
              <span
                class="proj-details__tb-summary-dot proj-details__tb-summary-dot--danger"
              ></span>
              {{ t("{count} Overdue", { count: dueCounts.overdue }) }}
            </button>
            <button
              class="proj-details__tb-summary-pill proj-details__tb-summary-pill--warning"
              :class="{
                'proj-details__tb-summary-pill--active':
                  tbFilterDue === 'today',
              }"
              @click="toggleDueFilter('today')"
            >
              <span
                class="proj-details__tb-summary-dot proj-details__tb-summary-dot--warning"
              ></span>
              {{ t("{count} Due Today", { count: dueCounts.today }) }}
            </button>
            <button
              class="proj-details__tb-summary-pill proj-details__tb-summary-pill--success"
              :class="{
                'proj-details__tb-summary-pill--active':
                  tbFilterStatus === 'done',
              }"
              @click="toggleStatusFilter('done')"
            >
              <span
                class="proj-details__tb-summary-dot proj-details__tb-summary-dot--success"
              ></span>
              {{ t("{count} Done", { count: statusCounts.done }) }}
            </button>
            <button
              class="proj-details__tb-summary-pill proj-details__tb-summary-pill--info"
              :class="{
                'proj-details__tb-summary-pill--active':
                  tbFilterStatus === 'open',
              }"
              @click="toggleStatusFilter('open')"
            >
              <span
                class="proj-details__tb-summary-dot proj-details__tb-summary-dot--info"
              ></span>
              {{ t("{count} Open", { count: statusCounts.open }) }}
            </button>
            <button
              v-if="signatureCount"
              class="proj-details__tb-summary-pill proj-details__tb-summary-pill--sign"
              :class="{
                'proj-details__tb-summary-pill--active':
                  tbFilterStatus === 'tosign',
              }"
              @click="toggleStatusFilter('tosign')"
            >
              <span
                class="proj-details__tb-summary-dot proj-details__tb-summary-dot--sign"
              ></span>
              {{ t("{count} To sign", { count: signatureCount }) }}
            </button>
          </div>

          <!-- Filters -->
          <div class="proj-details__tb-filters">
            <div class="proj-details__tb-filter">
              <label class="proj-details__tb-label">{{ t("Search") }}</label>
              <input
                v-model="tbFilterName"
                type="text"
                class="iz-input proj-details__tb-input"
                :placeholder="t('Task name…')"
              />
            </div>
            <div class="proj-details__tb-filter">
              <label class="proj-details__tb-label">{{ t("Status") }}</label>
              <select v-model="tbFilterStatus" class="iz-select proj-details__tb-select">
                <option value="">{{ t("All") }}</option>
                <option value="open">{{ t("Open") }}</option>
                <option value="done">{{ tc("Done", "project status") }}</option>
                <option value="archived">{{ t("Archived") }}</option>
              </select>
            </div>
            <div class="proj-details__tb-filter">
              <label class="proj-details__tb-label">{{ t("Stack") }}</label>
              <select v-model="tbFilterStack" class="iz-select proj-details__tb-select">
                <option value="">{{ t("All") }}</option>
                <option v-for="s in projectStacks" :key="s" :value="s">
                  {{ s }}
                </option>
              </select>
            </div>
            <div class="proj-details__tb-filter">
              <label class="proj-details__tb-label">{{ t("Label") }}</label>
              <select v-model="tbFilterLabel" class="iz-select proj-details__tb-select">
                <option value="">{{ t("All") }}</option>
                <option v-for="l in projectLabels" :key="l" :value="l">
                  {{ l }}
                </option>
              </select>
            </div>
            <div v-if="showAssignees" class="proj-details__tb-filter">
              <label class="proj-details__tb-label">{{ t("Assignee") }}</label>
              <select
                v-model="tbFilterAssignee"
                class="iz-select proj-details__tb-select"
              >
                <option value="">{{ t("All") }}</option>
                <option v-for="a in projectAssigneeNames" :key="a" :value="a">
                  {{ a }}
                </option>
              </select>
            </div>
            <div class="proj-details__tb-filter">
              <label class="proj-details__tb-label">{{ t("Due") }}</label>
              <select v-model="tbFilterDue" class="iz-select proj-details__tb-select">
                <option value="">{{ t("All") }}</option>
                <option value="overdue">{{ t("Overdue") }}</option>
                <option value="today">{{ t("Today") }}</option>
                <option value="tomorrow">{{ t("Tomorrow") }}</option>
                <option value="nextSevenDays">{{ t("Next 7 Days") }}</option>
                <option value="later">{{ t("Later") }}</option>
                <option value="nodue">{{ t("No Due Date") }}</option>
              </select>
            </div>
          </div>

          <!-- Date range filter (own row) -->
          <div class="proj-details__date-filter-row">
            <label class="proj-details__tb-label">{{ t("Opened") }}</label>
            <div
              class="proj-details__date-range"
              @click="showDateRangePicker = !showDateRangePicker"
            >
              <span class="proj-details__date-range-value">
                {{ tbFilterDateFrom || t("Start") }}
              </span>
              <span class="proj-details__date-range-arrow">→</span>
              <span class="proj-details__date-range-value">
                {{ tbFilterDateTo || t("End") }}
              </span>
              <button
                v-if="tbFilterDateFrom || tbFilterDateTo"
                class="proj-details__date-range-clear"
                :title="t('Clear dates')"
                @click.stop="
                  tbFilterDateFrom = '';
                  tbFilterDateTo = '';
                  showDateRangePicker = false;
                "
              >
                ✕
              </button>
            </div>
            <!-- Calendar dropdown (in-flow, expands naturally) -->
            <div
              v-if="showDateRangePicker"
              v-click-outside="closeDatePicker"
              class="proj-details__date-picker-dropdown"
            >
              <div class="proj-details__date-picker-months">
                <div class="proj-details__date-picker-month">
                  <div class="proj-details__date-picker-header">
                    <button
                      class="proj-details__date-picker-nav"
                      @click.stop="shiftCalendar(-1)"
                    >
                      ‹
                    </button>
                    <span class="proj-details__date-picker-title">{{
                      calendarMonthLabel(0)
                    }}</span>
                    <span></span>
                  </div>
                  <div class="proj-details__date-picker-grid">
                    <span
                      v-for="d in weekdayNames"
                      :key="d"
                      class="proj-details__date-picker-dow"
                      >{{ d }}</span
                    >
                    <span
                      v-for="(cell, ci) in calendarCells(0)"
                      :key="'L' + ci"
                      :class="dateCellClass(cell)"
                      @click.stop="cell.date && pickDate(cell.date)"
                      >{{ cell.day }}</span
                    >
                  </div>
                </div>
                <div class="proj-details__date-picker-month">
                  <div class="proj-details__date-picker-header">
                    <span></span>
                    <span class="proj-details__date-picker-title">{{
                      calendarMonthLabel(1)
                    }}</span>
                    <button
                      class="proj-details__date-picker-nav"
                      @click.stop="shiftCalendar(1)"
                    >
                      ›
                    </button>
                  </div>
                  <div class="proj-details__date-picker-grid">
                    <span
                      v-for="d in weekdayNames"
                      :key="d"
                      class="proj-details__date-picker-dow"
                      >{{ d }}</span
                    >
                    <span
                      v-for="(cell, ci) in calendarCells(1)"
                      :key="'R' + ci"
                      :class="dateCellClass(cell)"
                      @click.stop="cell.date && pickDate(cell.date)"
                      >{{ cell.day }}</span
                    >
                  </div>
                </div>
              </div>
              <div class="proj-details__date-picker-footer">
                <button
                  class="proj-details__date-picker-btn"
                  @click.stop="
                    tbFilterDateFrom = '';
                    tbFilterDateTo = '';
                    datePickStep = 'from';
                  "
                >
                  {{ t("Clear") }}
                </button>
                <button
                  class="proj-details__date-picker-btn proj-details__date-picker-btn--apply"
                  @click.stop="showDateRangePicker = false"
                >
                  {{ t("Apply") }}
                </button>
              </div>
            </div>
          </div>

          <!-- Count -->
          <div class="proj-details__tb-count">
            {{ t("{shown} of {total} rows", { shown: browserRows.length, total: browserTotal }) }}
          </div>

          <!-- Table with sortable headers -->
          <div class="proj-details__tb-table-wrap">
            <table class="proj-details__table proj-details__tb-table">
              <thead>
                <tr>
                  <th
                    class="proj-details__th-sort"
                    :class="{
                      'proj-details__th-sort--active': tbSortKey === 'title',
                    }"
                    @click="toggleSort('title')"
                  >
                    {{ t("Task") }}
                    <span class="proj-details__sort-arrow">{{
                      sortArrow("title")
                    }}</span>
                  </th>
                  <th>{{ t("Stack") }}</th>
                  <th
                    class="proj-details__th-sort"
                    :class="{
                      'proj-details__th-sort--active': tbSortKey === 'status',
                    }"
                    @click="toggleSort('status')"
                  >
                    {{ t("Status") }}
                    <span class="proj-details__sort-arrow">{{
                      sortArrow("status")
                    }}</span>
                  </th>
                  <th>{{ t("Labels") }}</th>
                  <th v-if="showAssignees">{{ t("Assignees") }}</th>
                  <th
                    class="proj-details__th-sort"
                    :class="{
                      'proj-details__th-sort--active': tbSortKey === 'due',
                    }"
                    @click="toggleSort('due')"
                  >
                    {{ t("Due Date") }}
                    <span class="proj-details__sort-arrow">{{
                      sortArrow("due")
                    }}</span>
                  </th>
                  <th
                    class="proj-details__th-sort"
                    :class="{
                      'proj-details__th-sort--active': tbSortKey === 'age',
                    }"
                    @click="toggleSort('age')"
                  >
                    {{ t("Opened") }}
                    <span class="proj-details__sort-arrow">{{
                      sortArrow("age")
                    }}</span>
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="browserRows.length === 0">
                  <td :colspan="showAssignees ? 7 : 6" class="proj-details__tb-empty">
                    {{ t("No tasks match the current filters") }}
                  </td>
                </tr>
                <tr
                  v-for="task in paginatedTasks"
                  :key="'tb-' + task.id"
                  :class="{
                    'proj-details__tb-row--sign': task.kind === 'signature',
                  }"
                >
                  <td class="proj-details__tb-cell-title">
                    <a
                      v-if="task.kind === 'signature'"
                      :href="task.signUrl"
                      class="proj-details__tb-sign-link"
                      :title="t('Sent for signature by {name}', { name: task.requestedBy })"
                    >
                      <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                      >
                        <path d="M12 19l7-7 3 3-7 7-3-3z" />
                        <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z" />
                        <path d="M2 2l7.586 7.586" />
                      </svg>
                      {{ task.title }}
                    </a>
                    <a
                      v-else-if="cardUrl(task)"
                      :href="cardUrl(task)"
                      target="_blank"
                      rel="noopener"
                      class="proj-details__tb-card-link"
                      :title="t('Open project Tasks ↗')"
                    >{{ task.title }}</a>
                    <template v-else>{{ task.title }}</template>
                  </td>
                  <td>
                    <span class="proj-details__tb-stack-badge">{{
                      task.stack
                    }}</span>
                  </td>
                  <td>
                    <span
                      class="proj-details__tb-status"
                      :class="'proj-details__tb-status--' + task.status"
                      >{{ taskStatusLabel(task) }}</span
                    >
                  </td>
                  <td>
                    <span
                      v-for="lbl in task.labels"
                      :key="lbl"
                      class="proj-details__tb-label-badge"
                      >{{ lbl }}</span
                    >
                    <span
                      v-if="task.labels.length === 0"
                      class="proj-details__tb-muted"
                      >&mdash;</span
                    >
                  </td>
                  <td v-if="showAssignees">
                    <span v-if="task.assignees.length">{{
                      task.assignees.join(", ")
                    }}</span>
                    <span v-else class="proj-details__tb-muted">&mdash;</span>
                  </td>
                  <td>
                    <span
                      v-if="task.due"
                      class="proj-details__tb-due"
                      :class="'proj-details__tb-due--' + task.dueBucket"
                      >{{ formatDate(task.due) }}</span
                    >
                    <span v-else class="proj-details__tb-muted">&mdash;</span>
                  </td>
                  <td>
                    <span
                      v-if="task.createdAt"
                      class="proj-details__tb-age"
                      :title="formatDate(task.createdAt)"
                    >
                      {{ taskAge(task.createdAt) }}
                    </span>
                    <span v-else class="proj-details__tb-muted">&mdash;</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div v-if="totalPages > 1" class="proj-details__tb-pagination">
            <button
              class="proj-details__tb-page-btn"
              :disabled="tbPage <= 1"
              @click="tbPage--"
            >
              {{ t("‹ Prev") }}
            </button>
            <span class="proj-details__tb-page-info"
              >{{ t("Page {page} of {total}", { page: tbPage, total: totalPages }) }}</span
            >
            <button
              class="proj-details__tb-page-btn"
              :disabled="tbPage >= totalPages"
              @click="tbPage++"
            >
              {{ t("Next ›") }}
            </button>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script>
import DonutChart from "./DonutChart.vue";
import ProjectTimeline from "./ProjectTimeline.vue";
import ProjectMap from "./ProjectMap.vue";
import UpcomingEventsPanel from "./UpcomingEventsPanel.vue";
import axios from "@nextcloud/axios";
import { generateUrl } from "@nextcloud/router";
import { projectTasksPath } from "../lib/appLinks.mjs";
import { taskBrowserFilters } from "../lib/drillDown.mjs";
import { t, n, tc, locale } from "../lib/l10n.mjs";
import {
  PROJECT_STATUS_FILTERS,
  projectStatusLabel,
  projectStatusSlug,
  toStatusCode,
} from "../lib/projectStatus.mjs";

// projectcreatoraio uses plain app routes but its controllers still require
// the OCS-APIRequest header (see ProjectApiController.php).
const PCAIO_HEADERS = {
  "OCS-APIRequest": "true",
  Accept: "application/json",
  "Content-Type": "application/json",
};

// Built on call, not at module load, so the labels follow the user's language.
function drasciOptionList() {
  return [
    { value: "driver", label: t("Driver") },
    { value: "responsible", label: t("Responsible") },
    { value: "accountable", label: t("Accountable") },
    { value: "supportive", label: t("Supportive") },
    { value: "consulted", label: t("Consulted") },
    { value: "informed", label: t("Informed") },
  ];
}

export default {
  name: "ProjectDetailsPanel",
  components: { DonutChart, ProjectTimeline, ProjectMap, UpcomingEventsPanel },
  directives: {
    "click-outside": {
      bind: function (el, binding) {
        el.__clickOutsideHandler = function (e) {
          if (!el.contains(e.target)) {
            binding.value(e);
          }
        };
        document.addEventListener("pointerdown", el.__clickOutsideHandler);
      },
      unbind: function (el) {
        document.removeEventListener("pointerdown", el.__clickOutsideHandler);
        delete el.__clickOutsideHandler;
      },
    },
  },
  props: {
    projects: {
      type: Array,
      default: function () {
        return [];
      },
    },
    showTeamWorkload: {
      type: Boolean,
      default: true,
    },
    showAssignees: {
      type: Boolean,
      default: true,
    },
    orgMembers: {
      type: Array,
      default: function () {
        return [];
      },
    },
    upcomingEvents: {
      type: Array,
      default: function () {
        return [];
      },
    },
    projectSignatures: {
      type: Object,
      default: function () {
        return {};
      },
    },
    /* The share link's token in the public view, which has no user to call
       projectcreatoraio with; the timeline then comes through adminpage's
       public proxy instead. Null when signed in. */
    publicToken: {
      type: String,
      default: null,
    },
  },
  data: function () {
    return {
      selectedProjectId: "",
      tabSearch: "",
      // A project status code as a string ("1" … "4"), "" for all.
      tabStatusFilter: "",
      tabTaskDueFilter: "",
      tabTaskStatusFilter: "",
      stackColors: [
        "#4A90D9",
        "#E67E5A",
        "#2E9E5A",
        "#8B5CF6",
        "#0EA5E9",
        "#F59E0B",
        "#EC4899",
        "#6B7280",
        "#10B981",
        "#EF4444",
      ],
      // Task browser
      tbFilterName: "",
      tbFilterStatus: "",
      tbFilterStack: "",
      tbFilterLabel: "",
      tbFilterAssignee: "",
      tbFilterDue: "",
      tbFilterDateFrom: "",
      tbFilterDateTo: "",
      showDateRangePicker: false,
      datePickStep: "from",
      calendarBase: new Date(),
      tbPage: 1,
      tbPageSize: 15,
      tbSortKey: "",
      tbSortDir: "asc",
      // Project team members (lazy per-project)
      projectMembersById: {},      // projectId → array of {userId, displayName, email, drasciRole, drasciRoleLabel, isOwner}
      projectMembersLoading: {},   // projectId → bool
      projectMembersError: {},     // projectId → string|null
      addPanelByProject: {},       // projectId → {open, search, rowRoles, addingUid, error}
      editRoleState: {},           // projectId → {editingUid, saving, error}
      // Project map (lazy per-project)
      geocodeByProject: {},        // projectId → { lat, lng, displayName, source, addrHash, fromCache }
      geocodeStatus: {},           // projectId → 'loading' | 'loaded' | 'no_address' | 'not_found' | 'unavailable'
      geocodeError: {},            // projectId → string|null
    };
  },
  mounted: function () {
    if (this.selectedProjectId) {
      this.ensureProjectMembersLoaded(this.selectedProjectId);
      this.fetchProjectGeocode(this.selectedProjectId);
    }
  },
  watch: {
    selectedProjectId: function (newId) {
      this.resetFilters();
      // Picked from a filtered strip ("Has Overdue" …): open the task list on
      // that same problem instead of on every task.
      var carried = taskBrowserFilters({
        due: this.tabTaskDueFilter,
        status: this.tabTaskStatusFilter,
      });
      if (newId && (carried.due || carried.status)) {
        this.tbFilterDue = carried.due;
        this.tbFilterStatus = carried.status;
        this.scrollToTaskBrowser();
      }
      if (newId) {
        this.ensureProjectMembersLoaded(newId);
        this.fetchProjectGeocode(newId);
      }
    },
    tbFilterName: function () {
      this.tbPage = 1;
    },
    tbFilterStatus: function () {
      this.tbPage = 1;
    },
    tbFilterStack: function () {
      this.tbPage = 1;
    },
    tbFilterLabel: function () {
      this.tbPage = 1;
    },
    tbFilterAssignee: function () {
      this.tbPage = 1;
    },
    tbFilterDue: function () {
      this.tbPage = 1;
    },
    tbFilterDateFrom: function () {
      this.tbPage = 1;
    },
    tbFilterDateTo: function () {
      this.tbPage = 1;
    },
  },
  computed: {
    // Tab strip
    visibleProjects: function () {
      var self = this;
      var list = this.projects;
      if (this.tabStatusFilter) {
        list = list.filter(function (p) {
          return String(p.status) === self.tabStatusFilter;
        });
      }
      if (this.tabTaskDueFilter) {
        var dueVal = this.tabTaskDueFilter;
        list = list.filter(function (p) {
          var tasks = p.tasks || [];
          for (var i = 0; i < tasks.length; i++) {
            if (tasks[i].dueBucket === dueVal) return true;
          }
          return false;
        });
      }
      if (this.tabTaskStatusFilter) {
        var statusVal = this.tabTaskStatusFilter;
        list = list.filter(function (p) {
          var tasks = p.tasks || [];
          for (var i = 0; i < tasks.length; i++) {
            if (tasks[i].status === statusVal) return true;
          }
          return false;
        });
      }
      if (this.tabSearch) {
        var q = this.tabSearch.toLowerCase();
        list = list.filter(function (p) {
          return (
            p.name.toLowerCase().indexOf(q) !== -1 ||
            (p.number && p.number.toLowerCase().indexOf(q) !== -1)
          );
        });
      }
      return list;
    },
    projectStatusOptions: function () {
      return PROJECT_STATUS_FILTERS.map(function (code) {
        return { value: String(code), label: projectStatusLabel(code) };
      });
    },
    /* Monday-first short weekday names in the user's locale (1 Jan 2024 was
       a Monday). */
    weekdayNames: function () {
      var fmt;
      try {
        fmt = new Intl.DateTimeFormat(locale(), { weekday: "short", timeZone: "UTC" });
      } catch (e) {
        fmt = new Intl.DateTimeFormat(undefined, { weekday: "short", timeZone: "UTC" });
      }
      var out = [];
      for (var i = 0; i < 7; i++) {
        out.push(fmt.format(new Date(Date.UTC(2024, 0, 1 + i))));
      }
      return out;
    },
    timelineSrc: function () {
      if (!this.selectedProject) return null;
      var id = this.selectedProject.id;
      return this.publicToken
        ? generateUrl("/apps/adminpage/api/public/{token}/projects/{id}/timeline", { token: this.publicToken, id: id })
        : generateUrl("/apps/projectcreatoraio/api/v1/projects/{id}/timeline/summary", { id: id });
    },
    // The Planning tab's second request. The public proxy's summary carries
    // the items itself.
    timelineItemsSrc: function () {
      if (!this.selectedProject || this.publicToken) return null;
      return generateUrl("/apps/projectcreatoraio/api/v1/projects/{id}/timeline", { id: this.selectedProject.id });
    },
    planningUrl: function () {
      if (!this.selectedProject || this.publicToken) return null;
      return generateUrl("/apps/projectcreatoraio/new/projects/{id}?tab=planning", { id: this.selectedProject.id });
    },
    selectedProject: function () {
      if (!this.selectedProjectId) return null;
      var id = Number(this.selectedProjectId);
      return (
        this.projects.find(function (p) {
          return p.id === id;
        }) || null
      );
    },
    /* Meetings explicitly linked to this project, via the calendar fork's
       oc_calendar_project_events table (CalendarService attaches projectId).
       Nothing deployed writes that table yet, so this is empty in practice —
       see projectMeetings for what happens then. */
    linkedMeetings: function () {
      if (!this.selectedProject) return [];
      var pid = this.selectedProject.id;
      var out = [];
      for (var i = 0; i < this.upcomingEvents.length; i++) {
        if (this.upcomingEvents[i].projectId === pid) {
          out.push(this.upcomingEvents[i]);
        }
      }
      return out;
    },
    /* Fallback while the link table is unwritten: a project's meetings are the
       meetings of the people on it, i.e. every upcoming event whose calendar
       owner is in this project's member list. Members are fetched lazily on
       selection, so this stays empty until projectMembersById fills in. */
    teamMeetings: function () {
      if (!this.selectedProject) return [];
      var members = this.projectMembersById[this.selectedProject.id] || [];
      var uids = {};
      for (var i = 0; i < members.length; i++) {
        uids[members[i].userId] = true;
      }
      var out = [];
      for (var j = 0; j < this.upcomingEvents.length; j++) {
        if (uids[this.upcomingEvents[j].member]) {
          out.push(this.upcomingEvents[j]);
        }
      }
      return out;
    },
    projectMeetings: function () {
      var linked = this.linkedMeetings;
      return linked.length ? linked : this.teamMeetings;
    },
    hasClientInfo: function () {
      if (!this.selectedProject) return false;
      var p = this.selectedProject;
      return !!(
        p.clientName ||
        p.clientEmail ||
        p.clientPhone ||
        (p.location && p.location !== ",")
      );
    },
    // Stack donut — build single chartData object
    stackChartData: function () {
      if (!this.selectedProject) return { labels: [], data: [], colors: [] };
      var self = this;
      var filtered = this.selectedProject.tasksByStack.filter(function (s) {
        return s.total > 0;
      });
      return {
        labels: filtered.map(function (s) {
          return s.stack;
        }),
        data: filtered.map(function (s) {
          return s.total;
        }),
        colors: filtered.map(function (_, i) {
          return self.stackColors[i % self.stackColors.length];
        }),
      };
    },
    // Task browser
    projectTasks: function () {
      if (!this.selectedProject) return [];
      return this.selectedProject.tasks || [];
    },
    /* Documents waiting on the viewer's signature in this project, shaped as
       Task Browser rows so they can share the table. Gated on showAssignees:
       a public share link must not reveal who still owes a signature. */
    projectSignatureRows: function () {
      if (!this.selectedProject || !this.showAssignees) return [];
      var list = this.projectSignatures[this.selectedProject.id] || [];
      return list.map(function (s) {
        return {
          id: "sig-" + s.signUuid,
          kind: "signature",
          title: s.fileName,
          stack: t("Signatures"),
          status: "tosign",
          labels: s.signatureFlow
            ? [t("Signature"), s.signatureFlow]
            : [t("Signature")],
          assignees: s.signerName ? [s.signerName] : [],
          due: null,
          dueBucket: "nodue",
          createdAt: s.requestedAt,
          requestedBy: s.requestedBy,
          // "signatures", not "libresign": this stack ships LibreSign
          // rebranded, so the app id differs from the oc_libresign_* tables.
          signUrl: generateUrl("/apps/signatures/p/sign/" + s.signUuid),
        };
      });
    },
    signatureCount: function () {
      return this.projectSignatureRows.length;
    },
    filteredSignatures: function () {
      var self = this;
      // A signature has no Deck stack, no status but "to sign" and no due
      // date, so a filter on any of those three excludes the whole set.
      if (this.tbFilterStatus && this.tbFilterStatus !== "tosign") return [];
      // The stack filter lists Deck stacks only, so any choice excludes them.
      if (this.tbFilterStack) return [];
      if (this.tbFilterDue && this.tbFilterDue !== "nodue") return [];
      return this.projectSignatureRows.filter(function (r) {
        if (
          self.tbFilterName &&
          r.title.toLowerCase().indexOf(self.tbFilterName.toLowerCase()) === -1
        )
          return false;
        if (self.tbFilterLabel && r.labels.indexOf(self.tbFilterLabel) === -1)
          return false;
        if (
          self.tbFilterAssignee &&
          r.assignees.indexOf(self.tbFilterAssignee) === -1
        )
          return false;
        if (self.tbFilterDateFrom || self.tbFilterDateTo) {
          if (!r.createdAt) return false;
          var d = String(r.createdAt).substring(0, 10);
          if (self.tbFilterDateFrom && d < self.tbFilterDateFrom) return false;
          if (self.tbFilterDateTo && d > self.tbFilterDateTo) return false;
        }
        return true;
      });
    },
    /* Signatures pinned above the cards whatever the sort: having no due date
       they would otherwise sink to the bottom under the default Due sort,
       which is the opposite of the point of showing them here. */
    browserRows: function () {
      return this.filteredSignatures.concat(this.sortedTasks);
    },
    browserTotal: function () {
      return this.projectTasks.length + this.signatureCount;
    },
    projectStacks: function () {
      if (!this.selectedProject) return [];
      return this.selectedProject.taskStacks || [];
    },
    projectLabels: function () {
      if (!this.selectedProject) return [];
      return this.selectedProject.taskLabels || [];
    },
    // Unique assignee names for the filter dropdown
    projectAssigneeNames: function () {
      var names = {};
      this.projectTasks.forEach(function (t) {
        (t.assignees || []).forEach(function (a) {
          names[a] = true;
        });
      });
      return Object.keys(names).sort();
    },
    // Per-project Timeline KPIs
    coordinationPending: function () {
      if (!this.selectedProject) return "—";
      var tl = this.selectedProject.timeline || [];
      var item = null;
      for (var i = 0; i < tl.length; i++) {
        if (tl[i].systemKey === "request_date") {
          item = tl[i];
          break;
        }
      }
      if (!item || !item.startDate) return "—";
      var start = new Date(item.startDate);
      if (isNaN(start.getTime())) return "—";
      var now = new Date();
      var days = Math.floor(
        (now.getTime() - start.getTime()) / (1000 * 60 * 60 * 24),
      );
      var weeks = Math.round(days / 7);
      return n("{count} wk", "{count} wks", weeks, { count: weeks });
    },
    requiredPrepTime: function () {
      if (!this.selectedProject) return "—";
      var tl = this.selectedProject.timeline || [];
      var item = null;
      for (var i = 0; i < tl.length; i++) {
        if (tl[i].systemKey === "required_preparation") {
          item = tl[i];
          break;
        }
      }
      if (!item || !item.startDate || !item.endDate) return "—";
      var s = new Date(item.startDate);
      var e = new Date(item.endDate);
      if (isNaN(s.getTime()) || isNaN(e.getTime())) return "—";
      var days = Math.floor(
        (e.getTime() - s.getTime()) / (1000 * 60 * 60 * 24),
      );
      var weeks = Math.round(days / 7);
      return n("{count} wk", "{count} wks", weeks, { count: weeks });
    },
    // Summary counts for the urgency strip
    dueCounts: function () {
      var counts = { overdue: 0, today: 0 };
      this.projectTasks.forEach(function (t) {
        if (t.dueBucket === "overdue") counts.overdue++;
        if (t.dueBucket === "today") counts.today++;
      });
      return counts;
    },
    statusCounts: function () {
      var counts = { open: 0, done: 0 };
      this.projectTasks.forEach(function (t) {
        if (t.status === "open") counts.open++;
        if (t.status === "done") counts.done++;
      });
      return counts;
    },
    filteredTasks: function () {
      var self = this;
      return this.projectTasks.filter(function (t) {
        if (
          self.tbFilterName &&
          t.title.toLowerCase().indexOf(self.tbFilterName.toLowerCase()) === -1
        )
          return false;
        if (self.tbFilterStatus && t.status !== self.tbFilterStatus)
          return false;
        if (self.tbFilterStack && t.stack !== self.tbFilterStack) return false;
        if (self.tbFilterLabel && t.labels.indexOf(self.tbFilterLabel) === -1)
          return false;
        if (
          self.tbFilterAssignee &&
          (t.assignees || []).indexOf(self.tbFilterAssignee) === -1
        )
          return false;
        if (self.tbFilterDue && t.dueBucket !== self.tbFilterDue) return false;
        if (self.tbFilterDateFrom || self.tbFilterDateTo) {
          if (!t.createdAt) return false;
          var taskDate = t.createdAt.substring(0, 10);
          if (self.tbFilterDateFrom && taskDate < self.tbFilterDateFrom)
            return false;
          if (self.tbFilterDateTo && taskDate > self.tbFilterDateTo)
            return false;
        }
        return true;
      });
    },
    sortedTasks: function () {
      if (!this.tbSortKey) return this.filteredTasks;
      var key = this.tbSortKey;
      var dir = this.tbSortDir === "asc" ? 1 : -1;
      var arr = this.filteredTasks.slice();
      arr.sort(function (a, b) {
        var va, vb;
        if (key === "title") {
          va = (a.title || "").toLowerCase();
          vb = (b.title || "").toLowerCase();
        } else if (key === "status") {
          var order = { open: 1, done: 2, archived: 3 };
          va = order[a.status] || 4;
          vb = order[b.status] || 4;
        } else if (key === "due") {
          va = a.due ? new Date(a.due).getTime() : 9999999999999;
          vb = b.due ? new Date(b.due).getTime() : 9999999999999;
        } else if (key === "age") {
          va = a.createdAt ? new Date(a.createdAt).getTime() : 9999999999999;
          vb = b.createdAt ? new Date(b.createdAt).getTime() : 9999999999999;
        }
        if (va < vb) return -1 * dir;
        if (va > vb) return 1 * dir;
        return 0;
      });
      return arr;
    },
    totalPages: function () {
      return Math.max(1, Math.ceil(this.browserRows.length / this.tbPageSize));
    },
    paginatedTasks: function () {
      var start = (this.tbPage - 1) * this.tbPageSize;
      return this.browserRows.slice(start, start + this.tbPageSize);
    },
  },
  methods: {
    /* The project's Deck board, in the Projects app's Tasks tab. Not on a
       public share link: its visitors have no Nextcloud account. */
    cardUrl: function (task) {
      if (this.publicToken || !this.selectedProject) return null;
      var path = projectTasksPath(this.selectedProject.id);
      return path ? generateUrl(path) : null;
    },
    resetFilters: function () {
      this.tbFilterName = "";
      this.tbFilterStatus = "";
      this.tbFilterStack = "";
      this.tbFilterLabel = "";
      this.tbFilterAssignee = "";
      this.tbFilterDue = "";
      this.tbFilterDateFrom = "";
      this.tbFilterDateTo = "";
      this.showDateRangePicker = false;
      this.datePickStep = "from";
      this.tbPage = 1;
      this.tbSortKey = "";
      this.tbSortDir = "asc";
    },
    /* ---- Date range picker helpers ---- */
    pad: function (num) {
      return num < 10 ? "0" + num : "" + num;
    },
    toDateStr: function (d) {
      return (
        d.getFullYear() +
        "-" +
        this.pad(d.getMonth() + 1) +
        "-" +
        this.pad(d.getDate())
      );
    },
    calendarMonthLabel: function (offset) {
      var d = new Date(
        this.calendarBase.getFullYear(),
        this.calendarBase.getMonth() + offset,
        1,
      );
      // Month and year in the user's locale ("November 2026", "november 2026").
      try {
        return new Intl.DateTimeFormat(locale(), { month: "long", year: "numeric" }).format(d);
      } catch (e) {
        return d.toLocaleDateString(undefined, { month: "long", year: "numeric" });
      }
    },
    shiftCalendar: function (dir) {
      var d = new Date(this.calendarBase);
      d.setMonth(d.getMonth() + dir);
      this.calendarBase = d;
    },
    calendarCells: function (offset) {
      var year = this.calendarBase.getFullYear();
      var month = this.calendarBase.getMonth() + offset;
      var first = new Date(year, month, 1);
      var dayOfWeek = first.getDay(); // 0=Sun
      var startPad = dayOfWeek === 0 ? 6 : dayOfWeek - 1; // Mon-based
      var daysInMonth = new Date(year, month + 1, 0).getDate();
      var cells = [];
      for (var i = 0; i < startPad; i++) {
        cells.push({ day: "", date: null });
      }
      for (var d = 1; d <= daysInMonth; d++) {
        cells.push({ day: d, date: this.toDateStr(new Date(year, month, d)) });
      }
      return cells;
    },
    pickDate: function (dateStr) {
      if (this.datePickStep === "from") {
        this.tbFilterDateFrom = dateStr;
        this.tbFilterDateTo = "";
        this.datePickStep = "to";
      } else {
        if (dateStr < this.tbFilterDateFrom) {
          this.tbFilterDateFrom = dateStr;
          this.tbFilterDateTo = "";
          this.datePickStep = "to";
        } else {
          this.tbFilterDateTo = dateStr;
          this.datePickStep = "from";
        }
      }
    },
    dateCellClass: function (cell) {
      var cls = ["proj-details__date-picker-cell"];
      if (!cell.date) {
        cls.push("proj-details__date-picker-cell--empty");
        return cls;
      }
      var from = this.tbFilterDateFrom;
      var to = this.tbFilterDateTo;
      if (cell.date === from) cls.push("proj-details__date-picker-cell--start");
      if (cell.date === to) cls.push("proj-details__date-picker-cell--end");
      if (from && to && cell.date > from && cell.date < to)
        cls.push("proj-details__date-picker-cell--in-range");
      if (cell.date === from && !to)
        cls.push("proj-details__date-picker-cell--solo");
      var today = this.toDateStr(new Date());
      if (cell.date === today)
        cls.push("proj-details__date-picker-cell--today");
      return cls;
    },
    closeDatePicker: function () {
      this.showDateRangePicker = false;
    },
    assigneePct: function (a) {
      if (!a.tasks || a.tasks === 0) return 0;
      return Math.round(((a.doneTasks || 0) / a.tasks) * 100);
    },
    toggleSort: function (key) {
      if (this.tbSortKey === key) {
        this.tbSortDir = this.tbSortDir === "asc" ? "desc" : "asc";
      } else {
        this.tbSortKey = key;
        this.tbSortDir = "asc";
      }
      this.tbPage = 1;
    },
    sortArrow: function (key) {
      if (this.tbSortKey !== key) return "↕";
      return this.tbSortDir === "asc" ? "↑" : "↓";
    },
    /* From the Deadlines tile: show exactly those tasks, wherever the list was. */
    showDueTasks: function (val) {
      this.tbFilterName = "";
      this.tbFilterStatus = "";
      this.tbFilterDue = val;
      this.tbPage = 1;
      this.scrollToTaskBrowser();
    },
    /* Brings the task list into view. A freshly picked project lays out its
       charts and map a moment after the list renders, which pushes the list
       down past a target computed once; so for a short while the scroll
       follows the list, and stops as soon as the user scrolls themselves. */
    scrollToTaskBrowser: function () {
      var self = this;
      this.$nextTick(function () {
        var find = function () {
          var el = self.$el && self.$el.querySelector(".proj-details__tb-table-wrap");
          return el ? el.closest(".proj-details__card") || el : null;
        };
        var target = find();
        if (!target) return;
        target.scrollIntoView({ behavior: "smooth", block: "start" });
        if (typeof ResizeObserver === "undefined") return;
        var stop = function () {
          observer.disconnect();
          clearTimeout(timer);
          ["wheel", "touchstart", "keydown"].forEach(function (type) {
            window.removeEventListener(type, stop, true);
          });
        };
        var observer = new ResizeObserver(function () {
          var again = find();
          if (again) again.scrollIntoView({ behavior: "auto", block: "start" });
        });
        observer.observe(self.$el);
        var timer = setTimeout(stop, 1500);
        ["wheel", "touchstart", "keydown"].forEach(function (type) {
          window.addEventListener(type, stop, true);
        });
      });
    },
    toggleDueFilter: function (val) {
      this.tbFilterDue = this.tbFilterDue === val ? "" : val;
    },
    toggleStatusFilter: function (val) {
      this.tbFilterStatus = this.tbFilterStatus === val ? "" : val;
    },
    clearProjectFilters: function () {
      this.tabSearch = "";
      this.tabStatusFilter = "";
      this.tabTaskDueFilter = "";
      this.tabTaskStatusFilter = "";
    },
    taskAge: function (createdAt) {
      if (!createdAt) return "—";
      var created = new Date(createdAt);
      if (isNaN(created.getTime())) return "—";
      var now = new Date();
      var diffMs = now.getTime() - created.getTime();
      var days = Math.floor(diffMs / (1000 * 60 * 60 * 24));
      if (days < 1) return t("Today");
      if (days < 7) return n("%n day", "%n days", days);
      var weeks = Math.floor(days / 7);
      if (weeks < 5) return n("%n week", "%n weeks", weeks);
      var months = Math.floor(days / 30);
      if (months < 12) return n("%n month", "%n months", months);
      var years = Math.floor(days / 365);
      return n("%n year", "%n years", years);
    },
    /* Called with a project status code (number or numeric string) from the
       Projects KPI card; null or "" shows every status. */
    applyProjectFilter: function (statusCode) {
      // Deselect current project so user sees filtered list
      this.selectedProjectId = "";
      // Clear all existing filters
      this.tabSearch = "";
      this.tabStatusFilter = "";
      this.tabTaskDueFilter = "";
      this.tabTaskStatusFilter = "";
      // Set the matching project status filter
      var code = toStatusCode(statusCode);
      this.tabStatusFilter = code === null ? "" : String(code);
      var self = this;
      this.$nextTick(function () {
        var el = self.$el;
        if (el) {
          el.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      });
    },
    applyTaskFilter: function (filterType, filterValue) {
      // Deselect current project so user sees filtered list
      this.selectedProjectId = "";
      // Clear existing project filters
      this.tabSearch = "";
      this.tabStatusFilter = "";
      this.tabTaskDueFilter = "";
      this.tabTaskStatusFilter = "";
      // Set the matching tab-level filter
      if (filterType === "due") {
        this.tabTaskDueFilter = filterValue;
      } else if (filterType === "status") {
        this.tabTaskStatusFilter = filterValue;
      }
      // Scroll to the project selector
      var self = this;
      this.$nextTick(function () {
        var el = self.$el;
        if (el) {
          el.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      });
    },
    selectProject: function (boardId, projectName) {
      // Find the project by name (progressDetails uses board_id, projectDetails uses custom id)
      var match = this.projects.find(function (p) {
        return p.name === projectName;
      });
      // Clear filters and select
      this.tabSearch = projectName || "";
      this.tabStatusFilter = "";
      this.tabTaskDueFilter = "";
      this.tabTaskStatusFilter = "";
      this.selectedProjectId = match ? match.id : "";
      var self = this;
      this.$nextTick(function () {
        self.$el.scrollIntoView({ behavior: "smooth", block: "start" });
      });
    },
    selectProjectAndFilterTask: function (projectId, taskTitle) {
      // Find the project name for the search field
      var match = this.projects.find(function (p) {
        return p.id === projectId || String(p.id) === String(projectId);
      });
      // Clear all tab-level filters
      this.tabSearch = match ? match.name : "";
      this.tabStatusFilter = "";
      this.tabTaskDueFilter = "";
      this.tabTaskStatusFilter = "";
      // Select the project
      this.selectedProjectId = projectId;
      // Set the task name filter in the task browser
      var self = this;
      this.$nextTick(function () {
        self.resetFilters();
        self.tbFilterName = taskTitle;
        self.$nextTick(function () {
          var tbEl = self.$el.querySelector(".proj-details__tb-table-wrap");
          if (tbEl) {
            tbEl.scrollIntoView({ behavior: "smooth", block: "start" });
          }
        });
      });
    },
    formatDate: function (d) {
      if (!d) return "—";
      var date = new Date(d);
      if (isNaN(date.getTime())) return d;
      return date.toLocaleDateString(locale(), {
        day: "2-digit",
        month: "short",
        year: "numeric",
      });
    },
    projectStatusLabel: projectStatusLabel,
    projectStatusSlug: projectStatusSlug,
    /* What the Status column shows for a task row: Deck's status code
       (open / done / archived) or a signature waiting to be signed. */
    taskStatusLabel: function (task) {
      switch (task.status) {
        case "open":
          return t("Open");
        case "done":
          return tc("Done", "project status");
        case "archived":
          return t("Archived");
        case "tosign":
          return t("to sign");
        default:
          return task.status;
      }
    },
    drasciOptions: function () {
      return drasciOptionList();
    },
    /* The role's label in the user's language; the server's (English)
       drasciRoleLabel only for a role this list does not know. */
    drasciLabelFromRole: function (role, serverLabel) {
      if (!role) return t("Unassigned");
      var options = drasciOptionList();
      for (var i = 0; i < options.length; i++) {
        if (options[i].value === role) return options[i].label;
      }
      return serverLabel || t("Unassigned");
    },
    hasMembers: function (projectId) {
      var list = this.projectMembersById[projectId];
      return !!list && list.length > 0;
    },
    projectMemberCount: function (projectId) {
      var list = this.projectMembersById[projectId];
      return list ? list.length : 0;
    },
    isAddPanelOpen: function (projectId) {
      var s = this.addPanelByProject[projectId];
      return !!(s && s.open);
    },
    getAddPanelState: function (projectId) {
      if (!this.addPanelByProject[projectId]) {
        this.$set(this.addPanelByProject, projectId, {
          open: false,
          search: "",
          rowRoles: {},
          addingUid: null,
          error: null,
        });
      }
      return this.addPanelByProject[projectId];
    },
    toggleProjectAddPanel: function (projectId) {
      var s = this.getAddPanelState(projectId);
      if (s.open) {
        this.closeProjectAddPanel(projectId);
      } else {
        s.open = true;
        s.search = "";
        s.rowRoles = {};
        s.error = null;
      }
    },
    closeProjectAddPanel: function (projectId) {
      var s = this.getAddPanelState(projectId);
      s.open = false;
      s.search = "";
      s.rowRoles = {};
      s.error = null;
    },
    setRowRole: function (projectId, uid, role) {
      var s = this.getAddPanelState(projectId);
      this.$set(s.rowRoles, uid, role);
    },
    rowRoleFor: function (projectId, uid) {
      var s = this.addPanelByProject[projectId];
      return (s && s.rowRoles && s.rowRoles[uid]) || "";
    },
    availableMembersForProject: function (project) {
      var existing = {};
      var existingList = this.projectMembersById[project.id] || [];
      for (var i = 0; i < existingList.length; i++) {
        var m = existingList[i];
        var uid = m.userId || m.id;
        if (uid) existing[uid] = true;
      }
      var state = this.addPanelByProject[project.id];
      var q = state ? (state.search || "").trim().toLowerCase() : "";
      var out = [];
      var src = this.orgMembers || [];
      for (var j = 0; j < src.length; j++) {
        var om = src[j];
        var omUid = om.userId || om.id;
        if (!omUid || existing[omUid]) continue;
        if (q) {
          var name = (om.displayName || "").toLowerCase();
          var omU = (omUid || "").toLowerCase();
          var email = (om.email || "").toLowerCase();
          if (
            name.indexOf(q) === -1 &&
            omU.indexOf(q) === -1 &&
            email.indexOf(q) === -1
          ) {
            continue;
          }
        }
        out.push(om);
      }
      out.sort(function (a, b) {
        var an = (a.displayName || a.userId || a.id || "").toLowerCase();
        var bn = (b.displayName || b.userId || b.id || "").toLowerCase();
        if (an < bn) return -1;
        if (an > bn) return 1;
        return 0;
      });
      return out;
    },
    ensureProjectMembersLoaded: function (projectId) {
      if (!projectId) return;
      if (this.projectMembersLoading[projectId]) return;
      if (this.projectMembersById[projectId]) return; // already loaded
      this.fetchProjectMembers(projectId);
    },
    fetchProjectMembers: async function (projectId) {
      if (!projectId) return;
      this.$set(this.projectMembersLoading, projectId, true);
      this.$set(this.projectMembersError, projectId, null);
      try {
        const res = await axios.get(
          generateUrl(
            "/apps/projectcreatoraio/api/v1/projects/" + projectId + "/members"
          ),
          { headers: PCAIO_HEADERS }
        );
        const list = (res.data && res.data.members) || [];
        const norm = [];
        for (var i = 0; i < list.length; i++) {
          var m = list[i];
          norm.push({
            userId: m.userId || m.id || "",
            displayName: m.displayName || m.userId || m.id || "",
            email: m.email || "",
            drasciRole: m.drasciRole || "",
            drasciRoleLabel: m.drasciRoleLabel || "",
            isOwner: !!m.isOwner,
          });
        }
        this.$set(this.projectMembersById, projectId, norm);
      } catch (e) {
        this.$set(
          this.projectMembersError,
          projectId,
          this.extractProjectMembersError(e, t("Couldn't load team members."))
        );
      } finally {
        this.$set(this.projectMembersLoading, projectId, false);
      }
    },
    addProjectMember: async function (projectId, uid) {
      var s = this.getAddPanelState(projectId);
      if (s.addingUid !== null) return;
      var role = (s.rowRoles && s.rowRoles[uid]) || "";
      if (!role) {
        s.error = t("Choose a DRASCI role before adding.");
        return;
      }
      s.addingUid = uid;
      s.error = null;
      try {
        await axios.post(
          generateUrl(
            "/apps/projectcreatoraio/api/v1/projects/" + projectId + "/members"
          ),
          { userId: uid, drasciRole: role },
          { headers: PCAIO_HEADERS }
        );
        this.closeProjectAddPanel(projectId);
        this.$delete(this.projectMembersById, projectId);
        await this.fetchProjectMembers(projectId);
      } catch (e) {
        s.error = this.extractProjectMembersError(
          e,
          t("Couldn't add team member.")
        );
      } finally {
        s.addingUid = null;
      }
    },
    beginEditRole: function (projectId, uid) {
      this.$set(this.editRoleState, projectId, {
        editingUid: uid,
        saving: false,
        error: null,
      });
    },
    cancelEditRole: function (projectId) {
      this.$set(this.editRoleState, projectId, {
        editingUid: null,
        saving: false,
        error: null,
      });
    },
    saveMemberRole: async function (projectId, uid, role) {
      var st = this.editRoleState[projectId] || {};
      if (!role || st.saving) return;
      this.$set(this.editRoleState, projectId, {
        editingUid: uid,
        saving: true,
        error: null,
      });
      try {
        await axios.put(
          generateUrl(
            "/apps/projectcreatoraio/api/v1/projects/" +
              projectId +
              "/members/" +
              encodeURIComponent(uid) +
              "/role"
          ),
          { drasciRole: role },
          { headers: PCAIO_HEADERS }
        );
        this.$set(this.editRoleState, projectId, {
          editingUid: null,
          saving: false,
          error: null,
        });
        this.$delete(this.projectMembersById, projectId);
        await this.fetchProjectMembers(projectId);
      } catch (e) {
        this.$set(this.editRoleState, projectId, {
          editingUid: uid,
          saving: false,
          error: this.extractProjectMembersError(
            e,
            t("Couldn't update role.")
          ),
        });
      }
    },
    extractProjectMembersError: function (err, fallback) {
      if (!err) return fallback;
      if (!err.response) return t("Couldn't reach the server. Try again.");
      var status = err.response.status;
      if (status === 403) return t("No access to this project.");
      if (status === 404) return t("Project no longer exists.");
      if (status === 400) return t("Invalid request.");
      if (status >= 500) return t("Server error. Try again.");
      var ocsMsg =
        err.response.data &&
        err.response.data.ocs &&
        err.response.data.ocs.meta &&
        err.response.data.ocs.meta.message;
      if (ocsMsg) return ocsMsg;
      return t("{message} (HTTP {status})", { message: fallback, status: status });
    },
    fetchProjectGeocode: async function (projectId) {
      if (!projectId) return;
      if (this.geocodeStatus[projectId] === 'loading') return;
      this.$set(this.geocodeStatus, projectId, 'loading');
      this.$set(this.geocodeError, projectId, null);
      try {
        const res = await axios.get(
          generateUrl(
            "/apps/adminpage/api/projects/" + projectId + "/geocode"
          )
        );
        const d = (res && res.data) || {};
        if (d.lat != null && d.lng != null) {
          this.$set(this.geocodeByProject, projectId, d);
          this.$set(this.geocodeStatus, projectId, 'loaded');
        } else {
          this.$set(this.geocodeStatus, projectId, 'not_found');
        }
      } catch (e) {
        const code = (e && e.response && e.response.status) || 0;
        const reason = (e && e.response && e.response.data && e.response.data.reason) || '';
        if (code === 404 && reason === 'no_address') {
          this.$set(this.geocodeStatus, projectId, 'no_address');
        } else if (code === 404 && reason === 'not_found') {
          this.$set(this.geocodeStatus, projectId, 'not_found');
        } else if (code === 503) {
          this.$set(this.geocodeStatus, projectId, 'unavailable');
          this.$set(this.geocodeError, projectId, t("Geocoding service unavailable."));
        } else {
          this.$set(this.geocodeStatus, projectId, 'unavailable');
          this.$set(this.geocodeError, projectId, t("Couldn't load map."));
        }
      }
    },
    setSelectedProject: function (projectId) {
      if (projectId == null) return;
      // Mirror the existing selectProject(name) flow used by "Details" buttons
      // elsewhere in the dashboard: clear tab filters that could hide the
      // newly-selected project from the tab strip, set the id, then scroll
      // THIS panel into view (not the perf panel wrapper, which leaves details
      // below the fold).
      var match = this.projects.find(function (p) {
        return p.id === projectId || String(p.id) === String(projectId);
      });
      this.tabSearch = match ? match.name : "";
      this.tabStatusFilter = "";
      this.tabTaskDueFilter = "";
      this.tabTaskStatusFilter = "";
      this.selectedProjectId = match ? match.id : String(projectId);
      var self = this;
      this.$nextTick(function () {
        if (self.$el && self.$el.scrollIntoView) {
          self.$el.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      });
    },
  },
};
</script>

<style scoped>
/* ── Tabs strip (#4) ── */
.proj-details__tabs {
  margin-bottom: 20px;
}

.proj-details__tabs-toolbar {
  display: flex;
  gap: 8px;
  margin-bottom: 8px;
  align-items: center;
  flex-wrap: wrap;
}

/* Chrome from .iz-input; only this field's fixed width is local. It was a full
   copy of the primitive until now — the class was added but the rule was never
   removed, and a scoped rule wins the tie, so the primitive never applied. */
.proj-details__tabs-search-input {
  width: 200px;
}


/* Chrome from .iz-select. width:auto because the primitive is width:100% —
   right for a stacked form, wrong for these sitting in a toolbar row. */
.proj-details__tabs-status-select {
  width: auto;
  cursor: pointer;
}

.proj-details__tabs-status-select:focus {
  border-color: var(--accent);
}

.proj-details__tabs-clear {
  padding: 5px 12px;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 8px;
  background: var(--bg-card);
  font-size: 12px;
  font-weight: 500;
  color: var(--color-text-muted, #9ca3af);
  cursor: pointer;
  transition: all 0.15s;
}

.proj-details__tabs-clear:hover {
  background: var(--color-badge-danger-bg);
  border-color: var(--color-danger);
  color: var(--color-danger);
}

.proj-details__tabs-strip {
  display: flex;
  gap: 6px;
  overflow-x: auto;
  padding-bottom: 4px;
  scrollbar-width: thin;
}

.proj-details__tabs-strip::-webkit-scrollbar {
  height: 4px;
}

.proj-details__tabs-strip::-webkit-scrollbar-thumb {
  background: var(--color-border-strong);
  border-radius: 2px;
}

.proj-details__tab {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 20px;
  background: var(--bg-card);
  font-size: 12px;
  font-weight: 500;
  color: var(--color-text-primary, #1a1a2e);
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
  transition: all 0.15s;
}

.proj-details__tab:hover {
  background: var(--bg-subtle);
  border-color: var(--accent);
}

.proj-details__tab--active {
  background: linear-gradient(135deg, var(--accent), var(--accent));
  color: #fff;
  border-color: var(--accent);
}

.proj-details__tab-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
}

.proj-details__tab--active .proj-details__tab-dot {
  box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.4);
}

.proj-details__tab-dot--active {
  background: var(--color-success);
}
.proj-details__tab-dot--waiting-on-customer {
  background: var(--chart-4);
}
.proj-details__tab-dot--on-hold {
  background: var(--color-danger);
}
.proj-details__tab-dot--done {
  background: var(--accent);
}

.proj-details__tab-name {
  max-width: 140px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.proj-details__tab-num {
  font-size: 10px;
  opacity: 0.7;
}

.proj-details__tabs-empty {
  font-size: 13px;
  color: var(--color-text-muted, #9ca3af);
  padding: 8px 0;
}

/* ── Empty State ── */
/* Box, border, padding and type come from .iz-empty; only layout is local. */
.proj-details__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 48px 24px;
}

.proj-details__empty-icon {
  margin-bottom: 12px;
  opacity: 0.4;
}
.proj-details__empty-text {
  font-size: 13px;
  margin: 0;
}

/* ── Layout ── */
.proj-details__row {
  margin-bottom: 16px;
}

.proj-details__row--two {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.proj-details__row--three {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 16px;
}

.proj-details__card {
  background: var(--bg-card, #fff);
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 10px;
  padding: 20px;
}

.proj-details__card--full {
  width: 100%;
}

.proj-details__card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.proj-details__card-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--color-text-primary, #1a1a2e);
  margin: 0 0 16px 0;
  padding: 0;
  border: none;
}

.proj-details__card-header .proj-details__card-title {
  margin-bottom: 0;
}

.proj-details__card-title--sub {
  font-size: 13px;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--color-border, #e5e7eb);
}

/* ── Badges ── */
.proj-details__badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.4;
}

.proj-details__badge--active {
  background: var(--color-badge-success-bg);
  color: var(--color-badge-success-text);
}
.proj-details__badge--waiting-on-customer {
  background: var(--color-badge-warning-bg);
  color: var(--color-badge-warning-text);
}
.proj-details__badge--on-hold {
  background: var(--color-badge-danger-bg);
  color: var(--color-badge-danger-text);
}
.proj-details__badge--done {
  background: var(--accent-bg);
  color: var(--accent-on-bg);
}

/* ── Info Grid ── */
.proj-details__info-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.proj-details__info-item {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.proj-details__info-label {
  font-size: 11px;
  color: var(--color-text-muted, #9ca3af);
  font-weight: 500;
}

.proj-details__info-value {
  font-size: 13px;
  color: var(--color-text-primary, #1a1a2e);
  word-break: break-word;
}

.proj-details__info-value--multiline {
  white-space: pre-line;
}

.proj-details__info-link {
  font-size: 13px;
  color: var(--accent);
  text-decoration: none;
  word-break: break-word;
}

.proj-details__info-link:hover {
  text-decoration: underline;
}

.proj-details__no-client {
  font-size: 13px;
  color: var(--color-text-muted, #9ca3af);
  padding: 12px 0;
}

/* ── Progress ── */
.proj-details__progress {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--color-border, #e5e7eb);
}

.proj-details__progress-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 6px;
}

.proj-details__progress-label {
  font-size: 12px;
  color: var(--color-text-secondary, #6b7280);
  font-weight: 500;
}

.proj-details__progress-pct {
  font-size: 18px;
  font-weight: 700;
  color: var(--color-text-primary, #1a1a2e);
}

.proj-details__progress-bar {
  height: 8px;
  background: var(--bg-subtle);
  border-radius: 4px;
  overflow: hidden;
}

.proj-details__progress-fill {
  height: 100%;
  border-radius: 4px;
  transition: width 0.5s ease;
}

.proj-details__progress-fill--low {
  background: var(--color-danger);
}
.proj-details__progress-fill--mid {
  background: var(--chart-4);
}
.proj-details__progress-fill--high {
  background: var(--color-success);
}

.proj-details__progress-detail {
  font-size: 11px;
  color: var(--color-text-muted, #9ca3af);
  margin-top: 4px;
  display: block;
}

/* ── Resources ── */
.proj-details__resources {
  display: flex;
  gap: 0;
}

.proj-details__resource-item {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 12px 8px;
  border-radius: 8px;
  background: var(--bg-subtle);
}

.proj-details__resource-item + .proj-details__resource-item {
  margin-left: 8px;
}

.proj-details__resource-value {
  font-size: 20px;
  font-weight: 700;
  color: var(--color-text-primary, #1a1a2e);
}

.proj-details__resource-label {
  font-size: 11px;
  color: var(--color-text-muted, #9ca3af);
  margin-top: 2px;
}

/* ── Chart ── */
.proj-details__chart-wrap {
  max-width: 200px;
  margin: 0 auto 8px;
}

.proj-details__no-data {
  text-align: center;
  font-size: 13px;
  color: var(--color-text-muted, #9ca3af);
  padding: 24px;
}

/* ── Due Grid ── */
.proj-details__due-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.proj-details__due-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 14px 10px;
  border-radius: 8px;
}

.proj-details__due-item--action {
  /* A bare <button> is painted by Nextcloud core; undo that. */
  margin: 0;
  width: 100%;
  min-height: 0;
  border: 2px solid transparent;
  font: inherit;
  color: inherit;
  cursor: pointer;
}
/* Core's button rules out-rank a single class, so the tile colours are
   restated for the button form. */
.proj-details__due-grid button.proj-details__due-item--action {
  border: 2px solid transparent;
  margin: 0;
}
.proj-details__due-grid button.proj-details__due-item--danger {
  background: var(--color-badge-danger-bg);
}
.proj-details__due-grid button.proj-details__due-item--warning {
  background: var(--color-badge-warning-bg);
}
.proj-details__due-grid button.proj-details__due-item--muted {
  background: var(--bg-subtle);
}
.proj-details__due-grid button.proj-details__due-item--pulse {
  border-color: var(--color-danger);
}
.proj-details__due-item--action:hover:not(:disabled) {
  border-color: var(--color-border-dark, currentColor);
}
.proj-details__due-item--action:focus-visible {
  outline: 2px solid var(--color-primary-element);
  outline-offset: 2px;
}
.proj-details__due-item--action:disabled {
  cursor: default;
  opacity: 1;
}
.proj-details__due-item--danger {
  background: var(--color-badge-danger-bg);
}
.proj-details__due-item--warning {
  background: var(--color-badge-warning-bg);
}
.proj-details__due-item--info {
  background: var(--accent-bg);
}
.proj-details__due-item--muted {
  background: var(--bg-subtle);
}

.proj-details__due-item--pulse {
  border: 2px solid var(--color-danger);
  animation: pulse-border 2s ease-in-out infinite;
}

@keyframes pulse-border {
  0%,
  100% {
    border-color: var(--color-danger);
  }
  50% {
    border-color: var(--color-badge-danger-bg);
  }
}

.proj-details__due-value {
  font-size: 22px;
  font-weight: 700;
  color: var(--color-text-primary, #1a1a2e);
}

.proj-details__due-label {
  font-size: 11px;
  color: var(--color-text-muted, #9ca3af);
  margin-top: 2px;
}

/* ── #2: Team Workload ── */
.proj-details__team-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.proj-details__team-member {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.proj-details__team-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.proj-details__team-info {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  flex: 1;
}

/* Chrome from .iz-identity__avatar--sm; the circle is local — these read as
   people in a row rather than as cards, and the rounded square does not. */
.proj-details__team-avatar {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  font-size: 11px;
}

.proj-details__team-name {
  font-size: 13px;
  color: var(--color-text-primary, #1a1a2e);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.proj-details__team-stats {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.proj-details__team-count {
  font-size: 11px;
  color: var(--color-text-muted, #9ca3af);
}

.proj-details__team-pct {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-primary, #1a1a2e);
}

.proj-details__team-bar {
  height: 4px;
  background: var(--bg-subtle);
  border-radius: 2px;
  overflow: hidden;
}

.proj-details__team-bar-fill {
  height: 100%;
  background: linear-gradient(90deg, var(--accent), var(--accent));
  border-radius: 2px;
  transition: width 0.4s ease;
}

/* ── Tables ── */
.proj-details__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.proj-details__table th {
  text-align: left;
  font-size: 11px;
  font-weight: 600;
  color: var(--color-text-muted, #9ca3af);
  text-transform: uppercase;
  letter-spacing: 0.3px;
  padding: 8px 10px;
  border-bottom: 1px solid var(--color-border, #e5e7eb);
}

.proj-details__table td {
  padding: 8px 10px;
  color: var(--color-text-primary, #1a1a2e);
  border-bottom: 1px solid var(--bg-subtle);
}

.proj-details__table tbody tr:last-child td {
  border-bottom: none;
}

/* ── #6 Summary strip ── */
.proj-details__tb-summary {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}

.proj-details__tb-summary-pill {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 5px 14px;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 20px;
  background: var(--bg-card);
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-primary, #1a1a2e);
  cursor: pointer;
  transition: all 0.15s;
}

.proj-details__tb-summary-pill:hover {
  background: var(--bg-subtle);
}

.proj-details__tb-summary-pill--active {
  border-color: var(--accent);
  background: var(--accent-bg);
}

.proj-details__tb-summary-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}

.proj-details__tb-summary-dot--danger {
  background: var(--color-danger);
}
.proj-details__tb-summary-dot--warning {
  background: var(--chart-4);
}
.proj-details__tb-summary-dot--success {
  background: var(--color-success);
}
.proj-details__tb-summary-dot--info {
  background: var(--accent);
}
.proj-details__tb-summary-dot--sign {
  background: var(--color-badge-warning-text);
}

/* The one pill that is tinted rather than neutral: a signature is the only
   row in this table that asks the viewer personally to do something. */
.proj-details__tb-summary-pill--sign {
  background: var(--color-badge-warning-bg);
  border-color: var(--color-badge-warning-text);
  color: var(--color-badge-warning-text);
}
.proj-details__tb-summary-pill--sign:hover {
  background: var(--color-badge-warning-bg);
  filter: brightness(0.97);
}

/* ── #6 Sortable headers ── */
.proj-details__th-sort {
  cursor: pointer;
  user-select: none;
  transition: color 0.15s;
}

.proj-details__th-sort:hover {
  color: var(--color-text-primary, #1a1a2e);
}

.proj-details__th-sort--active {
  color: var(--accent) !important;
}

.proj-details__sort-arrow {
  font-size: 10px;
  margin-left: 2px;
}

/* ── Task Browser ── */
.proj-details__tb-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 16px;
}

.proj-details__tb-filter {
  display: flex;
  flex-direction: column;
  gap: 4px;
  flex: 1;
  min-width: 120px;
  max-width: 200px;
}

.proj-details__tb-label {
  font-size: 11px;
  font-weight: 600;
  color: var(--color-text-muted, #9ca3af);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.proj-details__tb-input,
.proj-details__tb-select {
  padding: 7px 10px;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 8px;
  font-size: 13px;
  color: var(--color-text-primary, #1a1a2e);
  background: var(--bg-card);
  outline: none;
  transition: border-color 0.15s;
}

.proj-details__tb-input:focus,
.proj-details__tb-select:focus {
  border-color: var(--accent);
}

.proj-details__tb-input--date {
  min-width: 130px;
  font-size: 12px;
}

/* ── Date Range Picker ── */
.proj-details__date-filter-row {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 6px;
  margin-bottom: 16px;
}

.proj-details__date-range {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 6px;
  background: var(--color-main-background, #fff);
  cursor: pointer;
  font-size: 12px;
  min-width: 180px;
  transition: border-color 0.15s;
}

.proj-details__date-range:hover {
  border-color: var(--accent);
}

.proj-details__date-range-value {
  color: var(--color-text-primary, #1a1a2e);
  font-weight: 500;
  min-width: 70px;
  text-align: center;
}

.proj-details__date-range-value:empty,
.proj-details__date-range-value:not(:empty) {
  /* ensure placeholder text visible */
}

.proj-details__date-range-arrow {
  color: var(--color-text-muted, #9ca3af);
  font-size: 13px;
}

.proj-details__date-range-clear {
  margin-left: auto;
  background: none;
  border: none;
  color: var(--color-text-muted, #9ca3af);
  cursor: pointer;
  font-size: 13px;
  line-height: 1;
  padding: 0 2px;
}

.proj-details__date-range-clear:hover {
  color: var(--color-danger);
}

.proj-details__date-picker-dropdown {
  display: inline-flex;
  flex-direction: column;
  margin-bottom: 12px;
  background: var(--color-main-background, #fff);
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 10px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
  padding: 12px 14px 8px;
  min-width: 460px;
  width: fit-content;
}

.proj-details__date-picker-months {
  display: flex;
  gap: 16px;
}

.proj-details__date-picker-month {
  flex: 1;
  min-width: 200px;
}

.proj-details__date-picker-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.proj-details__date-picker-title {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text-primary, #1a1a2e);
}

.proj-details__date-picker-nav {
  background: none;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 4px;
  width: 24px;
  height: 24px;
  cursor: pointer;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--color-text-primary, #1a1a2e);
  transition: background 0.15s;
}

.proj-details__date-picker-nav:hover {
  background: var(--color-background-hover, #f3f4f6);
}

.proj-details__date-picker-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 1px 0;
  text-align: center;
}

.proj-details__date-picker-dow {
  font-size: 10px;
  font-weight: 600;
  color: var(--color-text-muted, #9ca3af);
  padding: 2px 0 4px;
  text-transform: uppercase;
}

.proj-details__date-picker-cell {
  font-size: 12px;
  padding: 5px 0;
  cursor: pointer;
  border-radius: 0;
  transition: background 0.1s;
  color: var(--color-text-primary, #1a1a2e);
}

.proj-details__date-picker-cell:hover {
  background: var(--color-background-hover, #f3f4f6);
}

.proj-details__date-picker-cell--empty {
  cursor: default;
}

.proj-details__date-picker-cell--today {
  font-weight: 700;
  text-decoration: underline;
}

.proj-details__date-picker-cell--start {
  background: var(--accent) !important;
  color: #fff !important;
  border-radius: 6px 0 0 6px;
}

.proj-details__date-picker-cell--end {
  background: var(--accent) !important;
  color: #fff !important;
  border-radius: 0 6px 6px 0;
}

.proj-details__date-picker-cell--solo {
  background: var(--accent) !important;
  color: #fff !important;
  border-radius: 6px;
}

.proj-details__date-picker-cell--in-range {
  background: color-mix(in oklab, var(--accent) 15%, transparent);
}

.proj-details__date-picker-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 10px;
  padding-top: 8px;
  border-top: 1px solid var(--color-border, #e5e7eb);
}

.proj-details__date-picker-btn {
  padding: 4px 14px;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 6px;
  background: var(--color-main-background, #fff);
  font-size: 12px;
  cursor: pointer;
  color: var(--color-text-primary, #1a1a2e);
}

.proj-details__date-picker-btn:hover {
  background: var(--color-background-hover, #f3f4f6);
}

.proj-details__date-picker-btn--apply {
  background: var(--accent);
  color: #fff;
  border-color: var(--accent);
}

.proj-details__date-picker-btn--apply:hover {
  background: var(--accent-hover);
}

.proj-details__tb-count {
  font-size: 12px;
  color: var(--color-text-muted, #9ca3af);
  margin-bottom: 8px;
}

.proj-details__tb-table-wrap {
  overflow-x: auto;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 8px;
}

.proj-details__tb-table th {
  background: var(--bg-subtle);
  white-space: nowrap;
}
.proj-details__tb-table tbody tr:hover {
  background: var(--bg-subtle);
}

/* Signature rows: a left edge and a tint so they read as a different kind of
   work without breaking the table's rhythm. */
.proj-details__tb-row--sign > td {
  background: var(--color-badge-warning-bg);
}
.proj-details__tb-row--sign > td:first-child {
  box-shadow: inset 3px 0 0 var(--color-badge-warning-text);
}
.proj-details__tb-card-link {
  color: var(--color-text-primary);
  text-decoration: none;
  border-bottom: 1px dotted var(--color-border-dark, currentColor);
}
.proj-details__tb-card-link:hover,
.proj-details__tb-card-link:focus-visible {
  color: var(--accent, var(--color-primary-element));
  border-bottom-color: currentColor;
}
.proj-details__tb-sign-link {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  color: var(--color-text-primary);
  text-decoration: none;
  border-bottom: 1px solid transparent;
}
.proj-details__tb-sign-link:hover {
  border-bottom-color: var(--color-badge-warning-text);
}
.proj-details__tb-sign-link svg {
  flex-shrink: 0;
  color: var(--color-badge-warning-text);
}
.proj-details__tb-cell-title {
  font-weight: 500;
  max-width: 260px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.proj-details__tb-stack-badge {
  display: inline-block;
  font-size: 11px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 4px;
  background: var(--accent-bg);
  color: var(--accent);
  white-space: nowrap;
}

.proj-details__tb-status {
  display: inline-block;
  font-size: 11px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 4px;
  text-transform: capitalize;
}

.proj-details__tb-status--open {
  background: var(--color-badge-success-bg);
  color: var(--color-badge-success-text);
}
.proj-details__tb-status--done {
  background: var(--accent-bg);
  color: var(--accent-on-bg);
}
.proj-details__tb-status--tosign {
  background: var(--color-badge-warning-bg);
  color: var(--color-badge-warning-text);
}
.proj-details__tb-status--archived {
  background: var(--bg-subtle);
  color: var(--color-text-secondary);
}

.proj-details__tb-label-badge {
  display: inline-block;
  font-size: 10px;
  font-weight: 600;
  padding: 2px 6px;
  border-radius: 4px;
  background: var(--chart-5-bg);
  color: var(--chart-5);
  margin-right: 4px;
  white-space: nowrap;
}

.proj-details__tb-muted {
  color: var(--color-text-muted, #9ca3af);
}
.proj-details__tb-due--overdue {
  color: var(--color-danger);
  font-weight: 600;
}
.proj-details__tb-due--today {
  color: var(--color-badge-warning-text);
  font-weight: 600;
}
.proj-details__tb-due--tomorrow {
  color: var(--chart-4);
}

.proj-details__tb-empty {
  text-align: center;
  padding: 24px 12px;
  color: var(--color-text-muted);
  font-style: italic;
}

.proj-details__tb-age {
  font-size: 11px;
  font-weight: 600;
  color: var(--color-text-secondary, #6b7280);
  white-space: nowrap;
}

.proj-details__tb-pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding-top: 14px;
}

.proj-details__tb-page-btn {
  padding: 5px 14px;
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 6px;
  background: var(--bg-card);
  font-size: 13px;
  color: var(--color-text-primary, #1a1a2e);
  cursor: pointer;
  transition: background 0.15s, border-color 0.15s;
}

.proj-details__tb-page-btn:hover:not(:disabled) {
  background: var(--bg-subtle);
  border-color: var(--accent);
}
.proj-details__tb-page-btn:disabled {
  opacity: 0.4;
  cursor: default;
}

.proj-details__tb-page-info {
  font-size: 12px;
  color: var(--color-text-muted, #9ca3af);
}

/* ── Per-project Timeline KPI ── */
.proj-details__row--kpi {
  gap: 16px;
}

.proj-details__kpi-stat {
  background: var(--bg-card, #fff);
  border: 1px solid var(--color-border, #e5e7eb);
  border-radius: 10px;
  padding: 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.proj-details__kpi-stat-value {
  font-size: 28px;
  font-weight: 700;
  color: var(--color-text-primary, #1a1a2e);
  line-height: 1.2;
}

.proj-details__kpi-stat-label {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-secondary, #6b7280);
  margin-top: 4px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.proj-details__kpi-stat-sub {
  font-size: 11px;
  color: var(--color-text-muted, #9ca3af);
  margin-top: 4px;
}

.proj-details__kpi-bar {
  width: 100%;
  max-width: 160px;
  height: 6px;
  background: var(--bg-subtle);
  border-radius: 3px;
  overflow: hidden;
  margin-top: 10px;
}

.proj-details__kpi-bar-fill {
  height: 100%;
  border-radius: 3px;
  transition: width 0.5s ease;
}

.proj-details__kpi-bar-fill--low {
  background: var(--color-danger);
}
.proj-details__kpi-bar-fill--mid {
  background: var(--chart-4);
}
.proj-details__kpi-bar-fill--high {
  background: var(--color-success);
}

/* ── Responsive ── */
@media (max-width: 1024px) {
  .proj-details__row--three {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 768px) {
  .proj-details__row--two,
  .proj-details__row--three {
    grid-template-columns: 1fr;
  }

  .proj-details__info-grid {
    grid-template-columns: 1fr;
  }
}

/* ───────── Team Members card ───────── */
.proj-details__card-hint {
  margin-left: 8px;
  font-size: 11px;
  font-weight: 400;
  color: var(--color-text-muted);
}
.proj-details__count {
  display: inline-block;
  margin-left: 6px;
  font-size: 11px;
  font-weight: 700;
  color: var(--color-text-secondary);
  background: var(--bg-inset);
  padding: 1px 8px;
  border-radius: 999px;
}
.proj-details__add-toggle {
  font-size: 12px;
  font-weight: 600;
  color: #fff;
  background: var(--accent);
  border: none;
  padding: 6px 12px;
  border-radius: 8px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-left: auto;
}
.proj-details__add-toggle:hover {
  background: var(--accent-hover);
}

.proj-details__add-form {
  background: var(--bg-subtle);
  border: 1px solid var(--color-border);
  border-radius: 10px;
  padding: 12px 14px;
  margin: 10px 0;
}
.proj-details__add-form-input {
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
.proj-details__add-form-input:focus {
  border-color: var(--accent);
}
.proj-details__add-form-error {
  font-size: 12px;
  color: var(--color-badge-danger-text);
  margin-top: 6px;
}
.proj-details__add-form-state {
  font-size: 12px;
  color: var(--color-text-secondary);
  padding: 8px 0;
}
.proj-details__add-form-results {
  list-style: none;
  margin: 8px 0 0 0;
  padding: 0;
  max-height: 240px;
  overflow-y: auto;
}
.proj-details__add-form-result {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 4px;
  border-bottom: 1px solid var(--bg-subtle);
}
.proj-details__add-form-result:last-child {
  border-bottom: none;
}
.proj-details__add-form-result-info {
  flex: 1;
  min-width: 0;
}
.proj-details__add-form-result-name {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text-primary);
}
.proj-details__add-form-result-meta {
  display: block;
  font-size: 11px;
  color: var(--color-text-muted);
}
.proj-details__add-form-role {
  font-size: 12px;
  color: var(--color-text-secondary);
  background: var(--bg-card);
  border: 1px solid var(--color-border);
  border-radius: 8px;
  padding: 4px 6px;
}
.proj-details__add-form-add-btn {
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
.proj-details__add-form-add-btn:hover:not(:disabled) {
  background: var(--accent-hover);
}
.proj-details__add-form-add-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.proj-details__spinner {
  display: inline-block;
  width: 12px;
  height: 12px;
  border: 2px solid var(--bg-card);
  border-top-color: transparent;
  border-radius: 50%;
  animation: proj-details-spin 0.7s linear infinite;
}
@keyframes proj-details-spin {
  to { transform: rotate(360deg); }
}

.proj-details__members {
  list-style: none;
  margin: 8px 0 0 0;
  padding: 0;
}
.proj-details__member {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 4px;
  border-bottom: 1px solid var(--bg-subtle);
}
.proj-details__member:last-child {
  border-bottom: none;
}
/* .iz-identity__avatar--soft supplies the tint pair; circle is local, same
   reasoning as the team avatar above. */
.proj-details__member-avatar {
  flex: 0 0 auto;
  border-radius: 50%;
  font-size: 12px;
}
.proj-details__member-info {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}
.proj-details__member-name {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.proj-details__member-email {
  font-size: 11px;
  color: var(--accent);
  text-decoration: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.proj-details__member-email:hover {
  text-decoration: underline;
}
.proj-details__member-email--muted {
  color: var(--color-text-muted);
  font-style: italic;
}

.proj-details__member-drasci {
  flex: 0 0 auto;
  font-size: 11px;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 12px;
  background: var(--bg-inset);
  color: var(--color-text-secondary);
  cursor: pointer;
  user-select: none;
  border: 1.5px solid transparent;
}
.proj-details__member-drasci:hover {
  border-color: var(--accent);
}
.proj-details__member-drasci--driver,
.proj-details__member-drasci--responsible {
  background: var(--accent-bg);
  color: var(--accent-strong);
}
.proj-details__member-drasci--accountable {
  background: var(--color-badge-warning-bg);
  color: var(--color-badge-warning-text);
}
.proj-details__member-drasci--supportive,
.proj-details__member-drasci--consulted,
.proj-details__member-drasci--informed {
  background: var(--color-badge-success-bg);
  color: var(--color-badge-success-text);
}
.proj-details__member-drasci--unassigned {
  background: var(--bg-inset);
  color: var(--color-text-muted);
  font-style: italic;
}

.proj-details__member-drasci-select {
  font-size: 12px;
  color: var(--color-text-secondary);
  background: var(--bg-card);
  border: 1px solid var(--accent);
  border-radius: 8px;
  padding: 3px 6px;
}
.proj-details__member-drasci-cancel {
  background: none;
  border: none;
  font-size: 18px;
  line-height: 1;
  color: var(--color-text-secondary);
  cursor: pointer;
  padding: 0 4px;
}
.proj-details__member-drasci-cancel:hover {
  color: var(--color-text-primary);
}
.proj-details__member-error {
  font-size: 11px;
  color: var(--color-badge-danger-text);
}

.proj-details__member-role {
  flex: 0 0 auto;
  font-size: 11px;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 12px;
}
.proj-details__member-role--owner {
  background: var(--color-badge-warning-bg);
  color: var(--color-badge-warning-text);
}
.proj-details__member-role--member {
  background: var(--bg-inset);
  color: var(--color-text-secondary);
}

.proj-details__members-state {
  text-align: center;
  font-size: 12px;
  color: var(--color-text-muted);
  padding: 12px 0;
}
.proj-details__members-state--error {
  color: var(--color-badge-danger-text);
}

/* ───────── Project Map states ───────── */
.proj-details__map-state {
  text-align: center;
  font-size: 12px;
  color: var(--color-text-muted);
  padding: 24px 0;
}
.proj-details__map-state--error {
  color: var(--color-badge-danger-text);
}
</style>
