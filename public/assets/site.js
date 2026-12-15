const menu = document.querySelector(".menu-toggle");
const nav = document.querySelector("#main-nav");
const triggers = [...document.querySelectorAll(".nav-trigger")];

function toggleDropdown(trigger, open) {
  trigger.setAttribute("aria-expanded", String(open));
  document.getElementById(trigger.getAttribute("aria-controls")).hidden = !open;
}

function closeDropdowns(except) {
  triggers
    .filter((trigger) => trigger !== except)
    .forEach((trigger) => toggleDropdown(trigger, false));
}

menu?.addEventListener("click", () => {
  const open = nav.classList.toggle("expanded");
  menu.setAttribute("aria-expanded", String(open));
  if (!open) closeDropdowns();
});
triggers.forEach((trigger) =>
  trigger.addEventListener("click", () => {
    const open = trigger.getAttribute("aria-expanded") === "false";
    closeDropdowns(trigger);
    toggleDropdown(trigger, open);
  }),
);
document.addEventListener("click", (event) => {
  if (!event.target.closest(".nav-group")) closeDropdowns();
  if (
    nav?.classList.contains("expanded") &&
    !event.target.closest(".site-header")
  ) {
    nav.classList.remove("expanded");
    menu.setAttribute("aria-expanded", "false");
  }
});
document.addEventListener("keydown", (event) => {
  if (event.key !== "Escape") return;
  const expanded = triggers.find(
    (trigger) => trigger.getAttribute("aria-expanded") === "true",
  );
  if (expanded) {
    closeDropdowns();
    expanded.focus();
  } else if (nav?.classList.contains("expanded")) {
    nav.classList.remove("expanded");
    menu.setAttribute("aria-expanded", "false");
    menu.focus();
  }
});

const cookieDialog = document.querySelector("#cookie-settings");
const analyticsId = document.body.dataset.ga;
const preferenceKey = "noventis_analytics";
const readPreference = () => {
  try {
    return localStorage.getItem(preferenceKey);
  } catch {
    return null;
  }
};
let tracking = false;
let analyticsLoaded = false;
let leadRecorded = false;

function track(event, parameters = {}) {
  if (tracking) window.gtag("event", event, parameters);
}

function enableAnalytics() {
  if (tracking || !/^G-[A-Z0-9]+$/.test(analyticsId ?? "")) return;
  tracking = true;
  window["ga-disable-" + analyticsId] = false;
  window.dataLayer = window.dataLayer || [];
  window.gtag = function () {
    window.dataLayer.push(arguments);
  };
  window.gtag("consent", "update", {
    analytics_storage: "granted",
    ad_storage: "denied",
    ad_user_data: "denied",
    ad_personalization: "denied",
  });
  if (!analyticsLoaded) {
    analyticsLoaded = true;
    window.gtag("js", new Date());
    window.gtag("config", analyticsId, {
      allow_google_signals: false,
      allow_ad_personalization_signals: false,
    });
    const script = document.createElement("script");
    script.src =
      "https://www.googletagmanager.com/gtag/js?id=" +
      encodeURIComponent(analyticsId);
    script.async = true;
    document.head.append(script);
  }
  const submittedInquiry = document.querySelector("[data-inquiry-sent]");
  if (!leadRecorded && submittedInquiry) {
    track("generate_lead");
    if (submittedInquiry.dataset.inquirySent === "quote") track("quote_request");
    leadRecorded = true;
  }
}

function disableAnalytics() {
  if (analyticsId) window["ga-disable-" + analyticsId] = true;
  tracking = false;
  window.gtag?.("consent", "update", { analytics_storage: "denied" });
  const hostParts = location.hostname.split(".");
  const possibleDomains = hostParts.map((_, index) =>
    hostParts.slice(index).join("."),
  );
  document.cookie
    .split(";")
    .map((cookie) => cookie.split("=")[0].trim())
    .filter((name) => /^_ga(?:_|$)/.test(name))
    .forEach((name) => {
      document.cookie = name + "=; Max-Age=0; path=/";
      possibleDomains.forEach((domain) => {
        document.cookie = name + "=; Max-Age=0; path=/; domain=" + domain;
      });
    });
}

if (readPreference() === "yes") enableAnalytics();
if (analyticsId && readPreference() === null) cookieDialog?.showModal();

document.querySelectorAll("[data-cookie-open]").forEach((button) => {
  button.addEventListener("click", () => cookieDialog.showModal());
});
document.querySelectorAll("[data-cookie]").forEach((button) => {
  button.addEventListener("click", () => {
    const preference = button.dataset.cookie;
    try {
      localStorage.setItem(preferenceKey, preference);
    } catch {
      /* blocked storage */
    }
    if (preference === "yes") enableAnalytics();
    else disableAnalytics();
    cookieDialog.close();
  });
});
window.addEventListener("storage", (event) => {
  if (event.key === preferenceKey && event.newValue !== "yes")
    disableAnalytics();
});
document.querySelectorAll("[data-contact]").forEach((anchor) =>
  anchor.addEventListener("click", () => {
    track("contact_click", { method: anchor.dataset.contact });
  }),
);
