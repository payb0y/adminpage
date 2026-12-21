import { test } from "node:test";
import assert from "node:assert/strict";
import * as links from "../src/lib/appLinks.mjs";
import { projectPath, projectTasksPath, scheduleIssuePath } from "../src/lib/appLinks.mjs";

test("nothing links into the Deck app itself", () => {
  assert.equal(links.deckCardPath, undefined);
  for (const fn of [projectTasksPath, (id) => scheduleIssuePath({ id: "card:" + id + ":514", projectId: id, cardId: 514 })]) {
    assert.doesNotMatch(String(fn(27)), /\/apps\/deck/);
  }
});

test("a task opens its project's Deck board, inside Projects", () => {
  assert.equal(projectTasksPath(27), "/apps/projectcreatoraio/27?tab=tasks");
  assert.equal(projectTasksPath("27"), "/apps/projectcreatoraio/27?tab=tasks");
});

test("without a project there is no Deck board to open", () => {
  assert.equal(projectTasksPath(null), null);
  assert.equal(projectTasksPath(0), null);
  assert.equal(projectTasksPath("abc"), null);
});

test("a project opens on the tab asked for", () => {
  assert.equal(projectPath(27, "planning"), "/apps/projectcreatoraio/27?tab=planning");
});

test("without a tab the project opens on its overview", () => {
  assert.equal(projectPath(27), "/apps/projectcreatoraio/27");
});

test("only the Projects app's own tabs are passed on", () => {
  for (const tab of ["overview", "tasks", "notes", "planning", "documents", "whiteboard", "members", "activity", "agenda"]) {
    assert.equal(projectPath(5, tab), "/apps/projectcreatoraio/5?tab=" + tab);
  }
  assert.equal(projectPath(5, "nonsense"), "/apps/projectcreatoraio/5");
});

test("without a project there is no project path", () => {
  assert.equal(projectPath(null, "planning"), null);
  assert.equal(projectPath("x", "planning"), null);
});

test("execution and handover problems open the project's Planning tab", () => {
  assert.equal(scheduleIssuePath({ id: "execution:27", projectId: 27 }), "/apps/projectcreatoraio/27?tab=planning");
  assert.equal(scheduleIssuePath({ id: "handover:27", projectId: 27 }), "/apps/projectcreatoraio/27?tab=planning");
});

test("a card problem opens the project's Deck board inside Projects", () => {
  assert.equal(scheduleIssuePath({ id: "card:27:514", projectId: 27, cardId: 514 }), "/apps/projectcreatoraio/27?tab=tasks");
});

test("other problems stay in the dashboard's own timeline", () => {
  assert.equal(scheduleIssuePath({ id: "project:27", projectId: 27 }), null);
  assert.equal(scheduleIssuePath({ id: "card:27:514", cardId: 514 }), null);
  assert.equal(scheduleIssuePath({ id: "execution:27" }), null);
  assert.equal(scheduleIssuePath(null), null);
});
