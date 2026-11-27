(function () {
  "use strict";
  var configured = window.QUICK_LOG_CONFIG && window.QUICK_LOG_CONFIG.apiBaseUrl;
  var base = typeof configured === "string" ? configured.replace(/\/$/, "") : "";
  var valid = false;
  try { valid = new URL(base).protocol === "https:"; } catch (_) {}
  window.QuickLogConnection = {
    ready: valid,
    fetch: function (url, options) {
      if (!valid) return Promise.reject(new Error("Independent database connection is not configured."));
      if (typeof url !== "string" || url.indexOf("quicklog-api:/independent/") !== 0) {
        return Promise.reject(new Error("Unexpected database destination blocked."));
      }
      var next = Object.assign({}, options || {});
      var headers = new Headers(next.headers || {});
      headers.delete("Authorization");
      next.headers = headers;
      next.credentials = "include";
      return window.fetch(base + "/" + url.slice("quicklog-api:/independent/".length), next);
    }
  };
  if (!valid) {
    document.addEventListener("DOMContentLoaded", function () {
      var panel = document.createElement("section");
      panel.setAttribute("role", "status");
      panel.style.cssText = "position:fixed;inset:0;z-index:2147483647;background:#f7f5fa;display:grid;place-items:center;padding:24px;font:16px/1.6 system-ui;color:#241e33";
      var box = document.createElement("div");
      box.style.cssText = "max-width:560px;background:white;border:1px solid #e1e1ec;border-radius:20px;padding:36px;box-shadow:0 12px 40px #241e3310";
      var title = document.createElement("h1");
      title.textContent = "Zoud Quick Log";
      title.style.color = "#6b3fa6";
      var status = document.createElement("strong");
      status.textContent = "Independent copy — setup in progress";
      var body = document.createElement("p");
      body.textContent = "The website files are ready. Its secure database connection still needs to be configured. Logging and submissions are unavailable until setup is complete.";
      var note = document.createElement("p");
      note.textContent = "This copy is not connected to the original Quick Log.";
      box.append(title, status, body, note);
      panel.append(box);
      document.body.append(panel);
    });
  }
})();
