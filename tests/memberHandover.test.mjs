import { test } from "node:test";
import assert from "node:assert/strict";
import {
  jobState,
  realJobs,
  runningBySource,
  jobCounts,
  jobSteps,
  previewSummary,
  parseUtc,
  unwrapOcs,
  ocsPayload,
  refusalMessage,
} from "../src/lib/memberHandover.mjs";

test("jobState folds queued into running and names the end states", () => {
  assert.equal(jobState({ status: "queued" }), "running");
  assert.equal(jobState({ status: "running" }), "running");
  assert.equal(jobState({ status: "completed" }), "done");
  assert.equal(jobState({ status: "failed" }), "failed");
  assert.equal(jobState({ status: "cancelled" }), "other");
  assert.equal(jobState(null), "other");
});

test("realJobs leaves out dry runs", () => {
  const jobs = [{ jobId: 1, dryRun: true }, { jobId: 2, dryRun: false }];
  assert.deepEqual(realJobs(jobs).map((j) => j.jobId), [2]);
  assert.deepEqual(realJobs(undefined), []);
});

test("runningBySource keeps the newest unfinished real job per member", () => {
  const jobs = [
    { jobId: 5, sourceUserId: "anna", status: "running", dryRun: false },
    { jobId: 7, sourceUserId: "anna", status: "queued", dryRun: false },
    { jobId: 8, sourceUserId: "bram", status: "completed", dryRun: false },
    { jobId: 9, sourceUserId: "cor", status: "queued", dryRun: true },
  ];
  const running = runningBySource(jobs);
  assert.deepEqual(Object.keys(running), ["anna"]);
  assert.equal(running.anna.jobId, 7);
});

test("jobCounts reads projectcreatoraio's result and is null before it", () => {
  assert.equal(jobCounts({ result: null }), null);
  assert.equal(jobCounts({ result: { projectCreator: { status: "skipped" } } }), null);
  assert.deepEqual(
    jobCounts({
      result: {
        projectCreator: {
          projectsOwnedTransferred: 3,
          deckBoardsTransferred: 2,
          projectMembershipsAdded: 5,
          projectMembershipsRemoved: 0,
          privateFoldersProvisioned: 5,
        },
      },
    }),
    { projects: 3, boards: 2, membershipsAdded: 5, membershipsRemoved: 0, folders: 5 },
  );
});

test("jobSteps shows the work and finish steps, never the always-skipped deck step", () => {
  const queued = jobSteps({ status: "queued", steps: [] });
  assert.deepEqual(queued.map((s) => [s.row, s.state]), [["work", "waiting"], ["finish", "waiting"]]);

  const failed = jobSteps({
    status: "failed",
    steps: [{ stepKey: "projectcreator", status: "failed", errorMessage: "Board 41 not found" }],
  });
  assert.equal(failed[0].state, "failed");
  assert.equal(failed[0].errorMessage, "Board 41 not found");
  assert.equal(failed[1].state, "waiting");

  const done = jobSteps({
    status: "completed",
    steps: [
      { stepKey: "projectcreator", status: "completed" },
      { stepKey: "deck", status: "skipped" },
      { stepKey: "finalize", status: "completed" },
    ],
  });
  assert.deepEqual(done.map((s) => s.state), ["done", "done"]);
  assert.equal(done.length, 2);
});

test("previewSummary counts what moves and what stays", () => {
  const s = previewSummary({
    projects: [
      { id: 1, name: "Kade 12", owned: true, targetIsMember: false },
      { id: 2, name: "De Linde", owned: false, targetIsMember: true },
      { id: 3, name: "Parkzicht", owned: true, targetIsMember: false },
    ],
    boards: [
      { boardId: 10, projectName: "Kade 12", cards: 9 },
      { boardId: 11, projectName: "Parkzicht", cards: 5 },
    ],
    cardsStaying: [{ projectId: 2, projectName: "De Linde", cards: 3 }],
  });
  assert.equal(s.projectCount, 3);
  assert.deepEqual(s.ownedProjects, ["Kade 12", "Parkzicht"]);
  assert.equal(s.boardCount, 2);
  assert.equal(s.joins, 2);
  assert.equal(s.cardsMoving, 14);
  assert.equal(s.cardsStaying, 3);
  assert.deepEqual(s.stayingProjects, ["De Linde"]);
  assert.equal(s.nothingToHandOver, false);
  assert.equal(previewSummary({ projects: [], boards: [] }).nothingToHandOver, true);
});

test("previewSummary counts every project as joined before a target is chosen", () => {
  const s = previewSummary({ projects: [{ name: "A", owned: false, targetIsMember: null }] });
  assert.equal(s.joins, 1);
});

test("parseUtc reads the organization app's zone-less UTC times", () => {
  assert.equal(parseUtc("2026-12-18 13:04:00").toISOString(), "2026-12-18T13:04:00.000Z");
  assert.equal(parseUtc(""), null);
  assert.equal(parseUtc("nonsense"), null);
});

test("unwrapOcs takes the OCS envelope off, and leaves plain JSON alone", () => {
  assert.deepEqual(unwrapOcs({ data: { ocs: { meta: {}, data: { jobId: 3 } } } }), { jobId: 3 });
  assert.deepEqual(unwrapOcs({ data: { jobs: [] } }), { jobs: [] });
});

test("ocsPayload throws on the organization app's HTML refusal page, with its message", () => {
  const html = "<html><body><div class=\"error-container\"><h1>Access Denied</h1>\n<p>\n  Your organization&#039;s subscription has expired. Please contact your administrator to renew.\n</p></div></body></html>";
  assert.throws(() => ocsPayload({ data: html }), (e) => e.refused === true
    && e.message === "Your organization's subscription has expired. Please contact your administrator to renew.");
  assert.deepEqual(ocsPayload({ data: { ocs: { meta: {}, data: { jobId: 9 } } } }), { jobId: 9 });
  assert.equal(refusalMessage("<html>no paragraph</html>"), "");
});
