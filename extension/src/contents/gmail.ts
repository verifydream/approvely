// Content script for Gmail — detects approval links
import type { PlasmoCSConfig } from "plasmo";

export const config: PlasmoCSConfig = {
  matches: ["*://mail.google.com/*"],
  run_at: "document_idle",
};

// Monitor for approval links in email body
const observer = new MutationObserver((mutations) => {
  for (const mutation of mutations) {
    for (const node of mutation.addedNodes) {
      if (node.nodeType === Node.ELEMENT_NODE) {
        const links = (node as Element).querySelectorAll('a[href*="/approve/"]');
        links.forEach((link) => {
          // Add Approvely badge next to approval links
          if (!link.parentElement?.querySelector('.approvely-badge')) {
            const badge = document.createElement('span');
            badge.className = 'approvely-badge';
            badge.textContent = ' ✅ Approvely';
            badge.style.cssText = 'color:#4f46e5;font-size:11px;font-weight:600;margin-left:4px;cursor:pointer;';
            badge.onclick = () => window.open(link.href, '_blank');
            link.parentElement?.appendChild(badge);
          }
        });
      }
    }
  }
});

observer.observe(document.body, { childList: true, subtree: true });
