// Addresses in the Projects app (projectcreatoraio), for links that take a
// dashboard warning to the place where it can be fixed. Cards are opened on
// the project's own Deck board, the Projects app's Tasks tab, never in the
// Deck app itself. Vendored: identical in adminpage, superadminpage and
// employee_dashboard. Callers pass the result through generateUrl().

function positiveId(value) {
  const n = Number(value);
  return Number.isInteger(n) && n > 0 ? n : null;
}

// The tabs projectcreatoraio reads from ?tab= (src/new/navigation.js).
const PROJECT_TABS = ["overview", "tasks", "notes", "planning", "documents", "whiteboard", "members", "activity", "agenda"];

// Opens one project in the Projects app, on a tab when given. null without a project.
export function projectPath(projectId, tab) {
  const id = positiveId(projectId);
  if (!id) return null;
  return "/apps/projectcreatoraio/" + id + (PROJECT_TABS.includes(tab) ? "?tab=" + tab : "");
}

// The project's Deck board, inside the Projects app. Its embedded board takes
// no card, so a card link lands on the board the card is on.
export function projectTasksPath(projectId) {
  return projectPath(projectId, "tasks");
}

// Where a schedule issue from projectcreatoraio's capacity endpoint is fixed.
// Ids: "execution:{project}", "handover:{project}", "card:{project}:{card}",
// "project:{project}". null: open the dashboard's own timeline, as before.
export function scheduleIssuePath(issue) {
  if (!issue) return null;
  const kind = String(issue.id || "").split(":")[0];
  if (kind === "execution" || kind === "handover") {
    return projectPath(issue.projectId, "planning");
  }
  if (kind === "card") {
    return projectTasksPath(issue.projectId);
  }
  return null;
}
