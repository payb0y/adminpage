import { test } from "node:test";
import assert from "node:assert/strict";
import { taskBrowserFilters } from "../src/lib/drillDown.mjs";

test("a project picked under 'Has Overdue' opens its task list on Overdue", () => {
  assert.deepEqual(taskBrowserFilters({ due: "overdue", status: "" }), { due: "overdue", status: "" });
});

test("every due filter of the project strip carries over", () => {
  for (const due of ["overdue", "today", "nextSevenDays", "nodue"]) {
    assert.equal(taskBrowserFilters({ due }).due, due);
  }
});

test("the task-status filter carries over too", () => {
  assert.deepEqual(taskBrowserFilters({ due: "", status: "done" }), { due: "", status: "done" });
  assert.deepEqual(taskBrowserFilters({ status: "open" }), { due: "", status: "open" });
});

test("no strip filter leaves the task list unfiltered", () => {
  assert.deepEqual(taskBrowserFilters({}), { due: "", status: "" });
  assert.deepEqual(taskBrowserFilters(), { due: "", status: "" });
});

test("a value the task list has no option for is dropped", () => {
  assert.deepEqual(taskBrowserFilters({ due: "someday", status: "deleted" }), { due: "", status: "" });
});
