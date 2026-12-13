"use strict";

// 1. Mobile navigation
const menuToggle = document.getElementById("menu-toggle");
const navbar = document.getElementById("navbar");

function setMenu(open) {
    navbar.classList.toggle("show", open);
    menuToggle.textContent = open ? "\u2715" : "\u2630";
    menuToggle.setAttribute("aria-expanded", String(open));
}

if (menuToggle && navbar) {
    menuToggle.addEventListener("click", () => setMenu(!navbar.classList.contains("show")));
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && navbar.classList.contains("show")) {
            setMenu(false);
            menuToggle.focus();
        }
    });
    navbar.querySelectorAll("a").forEach((a) => a.addEventListener("click", () => setMenu(false)));
}

// 2. Active link on scroll (IntersectionObserver, no scroll listener)
const navLinks = document.querySelectorAll(".navbar a");
if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            navLinks.forEach((link) => {
                const active = link.getAttribute("href") === "#" + entry.target.id;
                link.classList.toggle("active", active);
                if (active) link.setAttribute("aria-current", "true");
                else link.removeAttribute("aria-current");
            });
        });
    }, { rootMargin: "-45% 0px -50% 0px" });
    document.querySelectorAll("section[id]").forEach((s) => observer.observe(s));
}

// 3. Contact form (posts to contact.php; works without JS too)
const form = document.getElementById("contact-form");
const statusEl = document.getElementById("form-status");
const submitBtn = document.getElementById("submit-btn");

function showStatus(type, text) {
    statusEl.className = "form-status is-" + type;
    statusEl.textContent = text;
}

if (form && statusEl && submitBtn) {
    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        submitBtn.disabled = true;
        submitBtn.textContent = "Sending...";
        showStatus("pending", "Please wait...");
        try {
            const response = await fetch(form.action, {
                method: "POST",
                headers: { Accept: "application/json" },
                body: new FormData(form),
            });
            const result = await response.json();
            if (response.ok && result.ok) {
                showStatus("success", result.message);
                form.reset();
            } else {
                showStatus("error", result.message || "Could not send your message. Please try again.");
            }
        } catch (error) {
            showStatus("error", "Network error. Please check your connection and try again.");
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = "Send Message";
        }
    });
}
