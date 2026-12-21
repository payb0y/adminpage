// What a project picked from the filtered project strip should open with.
// The strip's "Has Overdue" / "Has Open Tasks" filters and the task list's
// own Deadline / Status filters share their values (DeckService dueBucket and
// task status), so the problem the user clicked stays selected.

const DUE = ["overdue", "today", "nextSevenDays", "nodue"];
const STATUS = ["open", "done"];

export function taskBrowserFilters({ due = "", status = "" } = {}) {
  return {
    due: DUE.includes(due) ? due : "",
    status: STATUS.includes(status) ? status : "",
  };
}
