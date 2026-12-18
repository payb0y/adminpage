/**
 * Member handover in Organization Members: the parts that are only data.
 *
 * The handover is the organization app's account handover (the one
 * superadminpage's Handover panel starts); its jobs run in the background and
 * report a status, ordered steps and, once done, projectcreatoraio's counts
 * under result.projectCreator. The preview is adminpage's own read-only query,
 * GET /apps/adminpage/api/members/{uid}/handover-preview.
 *
 * Kept free of Vue and of the network so node --test can cover it.
 */

/** A job's status in the four states the UI shows. */
export function jobState(job) {
  const status = String((job && job.status) || "").toLowerCase();
  if (status === "queued" || status === "running") return "running";
  if (status === "completed") return "done";
  if (status === "failed") return "failed";
  return "other";
}

/**
 * Real handovers only. Every dry run is stored as a job too (superadminpage's
 * Preview), and a preview moved nothing, so it has no place in a history of
 * what was handed over.
 */
export function realJobs(jobs) {
  return (Array.isArray(jobs) ? jobs : []).filter((job) => job && !job.dryRun);
}

/** sourceUserId → the newest unfinished handover of that member's work. */
export function runningBySource(jobs) {
  const out = {};
  for (const job of realJobs(jobs)) {
    if (jobState(job) !== "running") continue;
    const uid = job.sourceUserId;
    if (uid && (!out[uid] || job.jobId > out[uid].jobId)) out[uid] = job;
  }
  return out;
}

/**
 * What a finished handover moved, from projectcreatoraio's result, or null
 * while there is nothing to report.
 */
export function jobCounts(job) {
  const pc = job && job.result && job.result.projectCreator;
  if (!pc || typeof pc !== "object" || pc.status === "skipped") return null;
  const num = (v) => (typeof v === "number" && isFinite(v) ? v : 0);
  return {
    projects: num(pc.projectsOwnedTransferred),
    boards: num(pc.deckBoardsTransferred),
    membershipsAdded: num(pc.projectMembershipsAdded),
    membershipsRemoved: num(pc.projectMembershipsRemoved),
    folders: num(pc.privateFoldersProvisioned),
  };
}

/** The steps a person reads. */
const STEP_ROWS = [
  { key: "projectcreator", row: "work" },
  { key: "finalize", row: "finish" },
];

/**
 * The two steps worth showing, each with its state. The organization app also
 * runs a "deck" step, which is always skipped (projectcreatoraio already moved
 * the boards), so it is left out rather than shown as a puzzling "Skipped".
 * A step with no row yet has not started.
 */
export function jobSteps(job) {
  const steps = (job && Array.isArray(job.steps)) ? job.steps : [];
  const finished = jobState(job) === "done";
  return STEP_ROWS.map(({ key, row }) => {
    const step = steps.find((s) => s && s.stepKey === key) || null;
    const status = String((step && step.status) || "").toLowerCase();
    let state = "waiting";
    if (status === "completed" || status === "skipped") state = "done";
    else if (status === "failed") state = "failed";
    else if (status === "running") state = "running";
    else if (finished) state = "done";
    return {
      row,
      state,
      errorMessage: (step && step.errorMessage) || null,
      finishedAt: (step && step.finishedAt) || null,
    };
  });
}

/**
 * Totals for the preview's sentences. `joins` counts the projects the target
 * is not in yet, once a target is chosen; before that, every project.
 */
export function previewSummary(preview) {
  const p = preview || {};
  const projects = Array.isArray(p.projects) ? p.projects : [];
  const boards = Array.isArray(p.boards) ? p.boards : [];
  const staying = Array.isArray(p.cardsStaying) ? p.cardsStaying : [];
  const owned = projects.filter((x) => x.owned);
  return {
    projectCount: projects.length,
    ownedProjects: owned.map((x) => x.name),
    boardCount: boards.length,
    boardProjects: boards.map((b) => b.projectName || b.title),
    joins: projects.filter((x) => x.targetIsMember !== true).length,
    cardsMoving: boards.reduce((sum, b) => sum + (b.cards || 0), 0),
    cardsStaying: staying.reduce((sum, s) => sum + (s.cards || 0), 0),
    stayingProjects: staying.map((s) => s.projectName),
    nothingToHandOver: projects.length === 0 && boards.length === 0,
  };
}

/**
 * The organization app stores times as "YYYY-MM-DD HH:MM:SS" in UTC with no
 * zone mark; read as local time they would be an hour or two off.
 */
export function parseUtc(value) {
  if (!value) return null;
  const text = String(value).trim();
  const iso = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/.test(text)
    ? text.replace(" ", "T") + "Z"
    : text;
  const date = new Date(iso);
  return isNaN(date.getTime()) ? null : date;
}

/**
 * The organization app answers a refusal it raises as "forbidden" (expired
 * subscription, not a member…) with an HTML "Access Denied" page and status
 * 200, not an error. Read as data it would look like success, so the payload
 * is checked: HTML throws, with the page's own message.
 */
export function ocsPayload(res) {
  const d = res && res.data;
  if (typeof d === "string") {
    const err = new Error(refusalMessage(d));
    err.refused = true;
    throw err;
  }
  return unwrapOcs(res);
}

/** The message of the organization app's "Access Denied" page, or "". */
export function refusalMessage(html) {
  const m = /<p>\s*([\s\S]*?)\s*<\/p>/i.exec(String(html || ""));
  if (!m) return "";
  return m[1]
    .replace(/<[^>]*>/g, "")
    .replace(/&#0?39;/g, "'")
    .replace(/&quot;/g, '"')
    .replace(/&lt;/g, "<")
    .replace(/&gt;/g, ">")
    .replace(/&amp;/g, "&")
    .replace(/\s+/g, " ")
    .trim();
}

/** OCS wraps a payload in { ocs: { meta, data } }; plain JSON does not. */
export function unwrapOcs(res) {
  const d = res && res.data;
  if (d && d.ocs && "data" in d.ocs) return d.ocs.data;
  return d || {};
}
