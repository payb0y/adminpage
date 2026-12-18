import { test } from "node:test";
import assert from "node:assert/strict";
import { liftLayer, dropLayer, HOST_CLASS } from "../src/lib/liftLayer.mjs";

// Minimal DOM stand-in: enough for createElement/appendChild/removeChild.
function node(className = "") {
  return {
    className, parentNode: null, children: [],
    appendChild(c) { if (c.parentNode) c.parentNode.removeChild(c); c.parentNode = this; this.children.push(c); return c; },
    removeChild(c) { this.children = this.children.filter((x) => x !== c); c.parentNode = null; return c; },
  };
}
const fakeDoc = () => ({ body: node(), createElement: () => node() });

test("liftLayer moves the layer into an iz-app holder on <body>; dropLayer removes both", () => {
  const doc = fakeDoc();
  const root = node(); const layer = root.appendChild(node("iz-modal-backdrop"));
  liftLayer(layer, doc);
  const holder = layer.parentNode;
  assert.equal(holder.parentNode, doc.body);
  assert.deepEqual(holder.className.split(" ").sort(), [HOST_CLASS, "iz-app"].sort());
  assert.equal(root.children.length, 0, "the component root stays behind, empty");
  dropLayer(layer);
  assert.equal(layer.parentNode, null);
  assert.equal(doc.body.children.length, 0, "the holder goes too");
});

test("dropLayer leaves a parent that is not a holder in place", () => {
  const parent = node("something-else"); const outer = node(); outer.appendChild(parent);
  const layer = parent.appendChild(node());
  dropLayer(layer);
  assert.equal(parent.parentNode, outer);
  assert.doesNotThrow(() => { liftLayer(null, fakeDoc()); liftLayer(node(), null); dropLayer(null); dropLayer(node()); });
});
