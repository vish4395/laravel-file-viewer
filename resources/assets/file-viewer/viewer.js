/*!
 * Laravel File Viewer: shared viewer shell behaviour.
 * Exposes one global, window.FileViewerUI. No dependencies.
 * Built from build/file-viewer/src/viewer.ts: edit the source, then run `npm run build` there.
 */
(function() {
  "use strict";
  const MESSAGE_TYPE = "laravel-file-viewer";
  const doc = document;
  const root = document.documentElement;
  const THEME_KEY = "laravel-file-viewer:theme";
  const THEMES = ["system", "light", "dark"];
  const THEME_ICONS = { system: "fa-circle-half-stroke", light: "fa-sun", dark: "fa-moon" };
  const I18N = window.FileViewerI18n || {};
  function t(text) {
    return Object.prototype.hasOwnProperty.call(I18N, text) ? I18N[text] : text;
  }
  function plural(count, forms) {
    var _a, _b;
    const map = {};
    forms.split("|").forEach((part) => {
      const m = /^\s*(zero|one|two|few|many|other)\s*:\s*([\s\S]*)$/.exec(part);
      if (m) map[m[1]] = m[2].trim();
    });
    let category = "other";
    try {
      category = new Intl.PluralRules(root.lang || "en").select(count);
    } catch (e) {
    }
    return (_b = (_a = map[category]) != null ? _a : map.other) != null ? _b : forms;
  }
  const THEME_LABELS = { system: t("Theme: system"), light: t("Theme: light"), dark: t("Theme: dark") };
  function storeTheme(value) {
    try {
      window.localStorage.setItem(THEME_KEY, value);
    } catch (e) {
    }
  }
  function isDark() {
    const theme = root.getAttribute("data-fv-theme");
    if (theme === "dark") return true;
    if (theme === "light") return false;
    return !!(window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches);
  }
  function setTheme(value, persist) {
    const theme = THEMES.indexOf(value) === -1 ? "system" : value;
    root.setAttribute("data-fv-theme", theme);
    if (persist) storeTheme(theme);
    document.querySelectorAll('[data-fv-action="theme"]').forEach((btn) => {
      const icon = btn.querySelector("i");
      if (icon) icon.className = "fa-solid " + THEME_ICONS[theme];
      btn.setAttribute("aria-label", THEME_LABELS[theme]);
      btn.setAttribute("data-tip", THEME_LABELS[theme]);
    });
    document.dispatchEvent(new CustomEvent("fv:theme", { detail: { theme, dark: isDark() } }));
  }
  function cycleTheme() {
    const current = root.getAttribute("data-fv-theme") || "system";
    setTheme(THEMES[(THEMES.indexOf(current) + 1) % THEMES.length], true);
  }
  let toastEl = null;
  let toastTimer;
  function toast(message) {
    if (!toastEl) {
      toastEl = document.createElement("div");
      toastEl.className = "fv-toast";
      toastEl.setAttribute("role", "status");
      toastEl.setAttribute("aria-live", "polite");
      document.body.appendChild(toastEl);
    }
    const node = toastEl;
    node.textContent = message;
    node.classList.add("is-visible");
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
      node.classList.remove("is-visible");
    }, 2200);
  }
  function copy(text) {
    const done = () => {
      toast(t("Link copied"));
    };
    const fail = () => {
      toast(t("Could not copy the link"));
    };
    const fallback = () => {
      const ta = document.createElement("textarea");
      ta.value = text;
      ta.setAttribute("readonly", "");
      ta.style.position = "fixed";
      ta.style.opacity = "0";
      document.body.appendChild(ta);
      ta.select();
      try {
        if (document.execCommand("copy")) done();
        else fail();
      } catch (e) {
        fail();
      }
      document.body.removeChild(ta);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, fallback);
    } else {
      fallback();
    }
  }
  function fullscreenElement() {
    return doc.fullscreenElement || doc.webkitFullscreenElement || null;
  }
  function toggleFullscreen(target) {
    var _a;
    const el2 = target || root;
    if (fullscreenElement()) {
      (_a = doc.exitFullscreen || doc.webkitExitFullscreen) == null ? void 0 : _a.call(doc);
      return;
    }
    const request = el2.requestFullscreen || el2.webkitRequestFullscreen;
    if (request) {
      const result = request.call(el2);
      if (result && result.catch) result.catch(() => {
        toast(t("Fullscreen is not available here"));
      });
    }
  }
  function syncFullscreenButtons() {
    const on = !!fullscreenElement();
    document.querySelectorAll('[data-fv-action="fullscreen"]').forEach((btn) => {
      const icon = btn.querySelector("i");
      if (icon) icon.className = "fa-solid " + (on ? "fa-compress" : "fa-expand");
      const label = on ? t("Exit fullscreen (F)") : t("Fullscreen (F)");
      btn.setAttribute("aria-label", label);
      btn.setAttribute("data-tip", label);
    });
  }
  function followFullscreen() {
    const mark = document.querySelector("[data-fv-watermark]");
    if (!mark) return;
    const fs = fullscreenElement();
    const host = fs && fs.tagName !== "IFRAME" && fs.tagName !== "VIDEO" ? fs : document.body;
    if (mark.parentNode !== host) host.appendChild(mark);
  }
  document.addEventListener("fullscreenchange", followFullscreen);
  document.addEventListener("webkitfullscreenchange", followFullscreen);
  function fullscreenSupported() {
    return !!(root.requestFullscreen || root.webkitRequestFullscreen) && (doc.fullscreenEnabled !== false && doc.webkitFullscreenEnabled !== false);
  }
  function isTyping(event) {
    const target = event.target;
    return !!target && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));
  }
  function keys(map) {
    document.addEventListener("keydown", (event) => {
      if (event.defaultPrevented || isTyping(event) || event.metaKey || event.ctrlKey || event.altKey) return;
      const handler = map[event.key];
      if (handler) {
        event.preventDefault();
        handler(event);
      }
    });
  }
  function el(tag, attrs, children) {
    const node = document.createElement(tag);
    Object.keys(attrs || {}).forEach((key) => {
      const value = attrs[key];
      if (key === "text") node.textContent = value;
      else if (key === "className") node.className = value;
      else node.setAttribute(key, value);
    });
    (children || []).forEach((child) => {
      if (child) node.appendChild(child);
    });
    return node;
  }
  function emit(name, detail = {}) {
    document.dispatchEvent(new CustomEvent("viewer:" + name, { detail }));
    if (window.parent && window.parent !== window) {
      try {
        window.parent.postMessage({ type: MESSAGE_TYPE, event: name, detail }, window.location.origin);
      } catch (e) {
      }
    }
  }
  window.addEventListener("message", (event) => {
    if (event.source !== window.parent || event.origin !== window.location.origin) return;
    const data = event.data;
    if (!data || data.type !== MESSAGE_TYPE || !data.command) return;
    if (data.command === "theme") setTheme(String(data.value), false);
    document.dispatchEvent(new CustomEvent("viewer:command", { detail: { command: data.command, value: data.value } }));
  });
  function state(container, kind, options = {}) {
    let box = container.querySelector(":scope > .fv-state");
    if (!kind) {
      if (box && !box.hidden && box.classList.contains("fv-state--loading")) emit("loaded");
      if (box) box.hidden = true;
      return null;
    }
    if (kind === "loading") emit("loading");
    if (kind === "error") emit("error", { message: options.title || t("Preview failed") });
    if (!box) {
      box = el("div", { className: "fv-state" });
      container.appendChild(box);
    }
    box.hidden = false;
    box.className = "fv-state fv-state--" + kind;
    box.setAttribute("role", kind === "error" ? "alert" : "status");
    box.setAttribute("aria-live", "polite");
    box.textContent = "";
    if (kind === "loading") {
      box.appendChild(el("div", { className: "fv-spinner", "aria-hidden": "true" }));
      box.appendChild(el("p", { className: "fv-state-text", text: options.title || t("Loading…") }));
      if (options.progress) {
        box.appendChild(el("div", { className: "fv-progress", "aria-hidden": "true" }, [el("span")]));
      }
      return box;
    }
    box.appendChild(el("div", { className: "fv-state-icon", "aria-hidden": "true" }, [
      el("i", { className: "fa-solid " + (options.icon || (kind === "error" ? "fa-triangle-exclamation" : "fa-circle-info")) })
    ]));
    box.appendChild(el("p", { className: "fv-state-title", text: options.title || (kind === "error" ? t("Preview failed") : "") }));
    if (options.text) box.appendChild(el("p", { className: "fv-state-text", text: options.text }));
    const actions = el("div", { className: "fv-state-actions" });
    if (options.retry) {
      const retry = el("button", { type: "button", className: "fv-btn fv-btn--outline" }, [
        el("i", { className: "fa-solid fa-rotate-right", "aria-hidden": "true" }),
        el("span", { text: t("Try again") })
      ]);
      retry.addEventListener("click", options.retry);
      actions.appendChild(retry);
    }
    if (options.download) {
      actions.appendChild(el("a", { className: "fv-btn fv-btn--primary", href: options.download, download: "" }, [
        el("i", { className: "fa-solid fa-download", "aria-hidden": "true" }),
        el("span", { text: t("Download file") })
      ]));
    }
    if (actions.childNodes.length) box.appendChild(actions);
    return box;
  }
  function progress(container, ratio) {
    const bar = container.querySelector(":scope > .fv-state .fv-progress > span");
    if (bar) bar.style.width = Math.max(0, Math.min(1, ratio)) * 100 + "%";
  }
  function meta(key, text) {
    const line = document.querySelector("[data-fv-meta]");
    if (!line) return;
    let item = line.querySelector('[data-fv-meta-key="' + key + '"]');
    if (!item) {
      item = el("span", { "data-fv-meta-key": key });
      line.appendChild(item);
    }
    item.textContent = text;
  }
  function scrollWithin(container, target, block, smooth) {
    if (!container || !target) return;
    const c = container.getBoundingClientRect();
    const r = target.getBoundingClientRect();
    const top = r.top - c.top + container.scrollTop;
    let next = container.scrollTop;
    if (block === "center") next = top - (container.clientHeight - r.height) / 2;
    else if (block === "start") next = top - 12;
    else if (r.top < c.top) next = top - 8;
    else if (r.bottom > c.bottom) next = top + r.height - container.clientHeight + 8;
    container.scrollTo({ top: Math.max(0, next), behavior: smooth ? "smooth" : "auto" });
  }
  function init() {
    setTheme(root.getAttribute("data-fv-theme") || "system", false);
    const title = document.querySelector(".fv-title");
    emit("ready", { name: title ? title.textContent : document.title });
    document.addEventListener("click", (event) => {
      var _a, _b;
      const btn = (_b = (_a = event.target) == null ? void 0 : _a.closest) == null ? void 0 : _b.call(_a, "[data-fv-action]");
      if (!btn) return;
      const action = btn.getAttribute("data-fv-action");
      if (action === "theme") cycleTheme();
      if (action === "fullscreen") toggleFullscreen();
      if (action === "copy") copy(btn.getAttribute("data-fv-url") || "");
    });
    if (!fullscreenSupported()) {
      document.querySelectorAll('[data-fv-action="fullscreen"]').forEach((btn) => {
        btn.hidden = true;
      });
    }
    document.addEventListener("fullscreenchange", syncFullscreenButtons);
    document.addEventListener("webkitfullscreenchange", syncFullscreenButtons);
    syncFullscreenButtons();
    if (window.matchMedia) {
      const mq = window.matchMedia("(prefers-color-scheme: dark)");
      const onChange = () => {
        if (root.getAttribute("data-fv-theme") === "system") setTheme("system", false);
      };
      if (mq.addEventListener) mq.addEventListener("change", onChange);
      else if (mq.addListener) mq.addListener(onChange);
    }
    keys({
      f: () => {
        if (fullscreenSupported()) toggleFullscreen();
      },
      F: () => {
        if (fullscreenSupported()) toggleFullscreen();
      }
    });
  }
  window.FileViewerUI = {
    plural,
    state,
    progress,
    toast,
    copy,
    keys,
    meta,
    el,
    isDark,
    setTheme,
    toggleFullscreen,
    isFullscreen: () => !!fullscreenElement(),
    fullscreenSupported,
    scrollWithin,
    emit,
    t
  };
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();
