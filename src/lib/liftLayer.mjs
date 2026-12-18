/**
 * Moves a modal layer out of the dashboard, into a holder on <body>, and
 * removes it again on close.
 *
 * Why: Nextcloud's #content is `position: fixed`, so it is a stacking
 * context of its own, and custom_layout's side menu (`.cl-sidebar`,
 * z-index 1500) is its sibling under <body>. A modal rendered anywhere in
 * the app therefore sits under the menu whatever its own z-index; on a
 * phone the menu covers the dialog's left side. Nextcloud's own dialogs
 * avoid this by mounting on <body>, which is what this does.
 *
 * The holder carries `iz-app`, which is only the theme's token set, so the
 * dialog keeps its colours; `adminpage-modal-host` lets Dashboard.vue's
 * cross-cutting rules (title font, button transitions) reach it too.
 *
 * Only the layer moves; the component's own root stays where Vue put it, so
 * Vue can still insert siblings and remove the component normally.
 */
export const HOST_CLASS = "adminpage-modal-host";

export function liftLayer(layer, doc = typeof document !== "undefined" ? document : null) {
  if (!layer || !doc || !doc.body) return;
  const holder = doc.createElement("div");
  holder.className = "iz-app " + HOST_CLASS;
  doc.body.appendChild(holder);
  holder.appendChild(layer);
}

export function dropLayer(layer) {
  if (!layer || !layer.parentNode) return;
  const holder = layer.parentNode;
  holder.removeChild(layer);
  const isHost = typeof holder.className === "string" && holder.className.split(" ").includes(HOST_CLASS);
  if (isHost && holder.parentNode) holder.parentNode.removeChild(holder);
}
