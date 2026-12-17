const dialog = document.querySelector("dialog");
dialog.querySelector("button").onclick = () => dialog.close();
dialog.onclick = (event) => {
  if (event.target === dialog) dialog.close();
};
const sort = document.querySelector("[name=sort]");
if (sort) sort.onchange = () => sort.form.requestSubmit();

const hero = document.querySelector(".hero");
if (hero) {
  const slides = [...hero.querySelectorAll(".slide")];
  const dots = [...hero.querySelectorAll("#dots button")];
  let index = 0;
  function show(next) {
    index = (next + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      slide.inert = i !== index;
      slide.classList.toggle("active", i === index);
      dots[i].setAttribute("aria-current", String(i === index));
    });
  }
  dots.forEach((dot, i) => (dot.onclick = () => show(i)));
  hero.querySelector("#prev").onclick = () => show(index - 1);
  hero.querySelector("#next").onclick = () => show(index + 1);
  let start;
  hero.ontouchstart = (e) => (start = e.touches[0].clientX);
  hero.ontouchend = (e) => {
    const dx = start - e.changedTouches[0].clientX;
    if (Math.abs(dx) > 60) show(index + Math.sign(dx));
  };
}

const panels = [...dialog.querySelectorAll("[data-panel]")];
const smallScreen = matchMedia("(max-width:760px)");
function switchCategory(key) {
  dialog.classList.toggle("nested", Boolean(key));
  for (const button of panels) {
    const open = button.dataset.panel === key;
    button.setAttribute("aria-expanded", String(open));
    document.getElementById(button.getAttribute("aria-controls")).hidden =
      !open;
  }
}
dialog.querySelectorAll(".back").forEach(
  (button) =>
    (button.onclick = () => {
      const parent = dialog.querySelector("[aria-expanded=true]");
      switchCategory(null);
      parent.focus();
    }),
);
for (const button of panels) {
  button.onclick = () => {
    switchCategory(button.dataset.panel);
    if (smallScreen.matches)
      dialog.querySelector("section:not([hidden]) .back").focus();
  };
  button.onpointerenter = (e) => {
    if (e.pointerType === "mouse" && !smallScreen.matches)
      switchCategory(button.dataset.panel);
  };
}
for (const trigger of document.querySelectorAll("#menu,#all")) {
  trigger.onclick = () => {
    switchCategory(smallScreen.matches ? null : "protein");
    dialog.showModal();
  };
}
const finder = document.querySelector("#findType");
if (finder)
  finder.oninput = () => {
    const normal = (s) =>
      s
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]|[^a-z0-9]/g, "");
    const choices = [...document.querySelectorAll(".directoryGrid a")];
    for (const item of choices)
      item.hidden = !normal(item.textContent).includes(normal(finder.value));
    document.querySelector("#none").hidden = choices.some(
      (item) => !item.hidden,
    );
  };

// Only animate elements as they enter the viewport. No hidden state is required.
const calm = matchMedia("(prefers-reduced-motion: reduce)");
const out = "cubic-bezier(.18,.94,.32,1)";
const running = new Set();
function motion(node, frames, options = {}) {
  if (!node?.animate || calm.matches) return;
  const effect = node.animate(frames, {
    duration: 480,
    easing: out,
    fill: "backwards",
    ...options,
  });
  running.add(effect);
  effect.onfinish = effect.oncancel = () => running.delete(effect);
}
calm.addEventListener("change", () => {
  if (calm.matches) for (const effect of running) effect.cancel();
});
function reveal(entries, observer) {
  const groups = new Map();
  for (const entry of entries) {
    if (!entry.isIntersecting) continue;
    const node = entry.target;
    observer.unobserve(node);
    if (node.contains(document.activeElement)) continue;
    const parent = node.parentElement;
    const i = groups.get(parent) || 0;
    groups.set(parent, i + 1);
    const isTitle = node.matches("h2");
    motion(
      node,
      isTitle
        ? [
            {
              opacity: 0.12,
              clipPath: "inset(0 100% 0 0)",
              transform: "translateX(-8px)",
            },
            { opacity: 1, clipPath: "inset(0 0 0 0)", transform: "none" },
          ]
        : [
            { opacity: 0, transform: "translateY(24px) scale(.978)" },
            { opacity: 1, transform: "none" },
          ],
      { delay: Math.min(i, 5) * 54, duration: isTitle ? 580 : 515 },
    );
  }
}
if ("IntersectionObserver" in window) {
  const observer = new IntersectionObserver(reveal, {
    rootMargin: "0px 0px -14px 0px",
  });
  document
    .querySelectorAll(
      ".npRail a,.moments a,.training h2,.heading h2,.categories a,.grid article,.directoryGrid a,.fields label,.line,.typeStrip a",
    )
    .forEach((el) => observer.observe(el));
}
document.addEventListener("focusin", (event) => {
  const card = event.target.closest(
    "article,.categories a,.fields label,.directoryGrid a,.typeStrip a",
  );
  if (card)
    for (const effect of running)
      if (effect.effect?.target === card) effect.finish();
});

// Keep position, keyboard focus and the chosen quantity when changing variants.
let pending;
async function switchProduct(link, back = false) {
  pending?.abort();
  const controller = (pending = new AbortController());
  const panel = document.querySelector("main .split");
  if (!panel) {
    location.assign(link);
    return;
  }
  panel.setAttribute("aria-busy", "true");
  try {
    const response = await fetch(link, { signal: controller.signal });
    if (!response.ok || response.redirected) throw Error();
    const doc = new DOMParser().parseFromString(
      await response.text(),
      "text/html",
    );
    const next = doc.querySelector("main .split");
    const pic = next?.querySelector(".large img");
    if (!pic || !next.querySelector(".detail")) throw Error();
    const preload = new Image();
    preload.src = pic.src;
    await preload.decode().catch(() => {});
    if (controller.signal.aborted) return;
    const qty = panel.querySelector("[name=qty]");
    const nextQty = next.querySelector("[name=qty]");
    if (qty && nextQty) nextQty.value = qty.value;
    const section = document.activeElement
      .closest(".options")
      ?.getAttribute("aria-label");
    panel.replaceWith(next);
    document.querySelector("main [role=alert]")?.remove();
    document.title = doc.title;
    if (!back) history.pushState({ variant: true }, "", link);
    next
      .querySelector(".detail h1")
      .getAnimations?.()
      .forEach((a) => a.cancel());
    const chosen = [...next.querySelectorAll(".options")].find(
      (el) => el.getAttribute("aria-label") === section,
    );
    chosen?.querySelector(".chosen")?.focus({ preventScroll: true });
    motion(
      next.querySelector(".detail h2"),
      [
        { opacity: 0.4, translate: "0 6px" },
        { opacity: 1, translate: "0 0" },
      ],
      { duration: 280 },
    );
    motion(
      chosen?.querySelector(".chosen"),
      [{ scale: 0.93 }, { scale: 1.04 }, { scale: 1 }],
      { duration: 320 },
    );
    const message = document.querySelector("#variantStatus");
    if (message)
      message.textContent =
        doc.title + " " + next.querySelector(".detail h2").textContent;
  } catch (e) {
    if (!controller.signal.aborted) location.assign(link);
  } finally {
    if (pending === controller) {
      panel.removeAttribute("aria-busy");
      pending = null;
    }
  }
}
if (
  document.body.dataset.page === "product" &&
  window.fetch &&
  window.AbortController
) {
  const status = document.createElement("span");
  status.id = "variantStatus";
  status.className = "sr";
  status.setAttribute("role", "status");
  document.body.append(status);
  document.addEventListener("click", (event) => {
    const a = event.target.closest(".options a");
    if (
      !a ||
      event.defaultPrevented ||
      event.button !== 0 ||
      event.ctrlKey ||
      event.metaKey ||
      event.shiftKey ||
      event.altKey
    )
      return;
    event.preventDefault();
    if (!a.classList.contains("chosen")) switchProduct(a.href);
    else {
      pending?.abort();
    }
  });
  document.addEventListener("submit", (event) => {
    if (pending && event.target.closest(".split")) event.preventDefault();
  });
  window.addEventListener("popstate", () => switchProduct(location.href, true));
}
