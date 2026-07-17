// Content script for Gmail — detects approval links
import type { PlasmoCSConfig } from "plasmo";

/**
 * Plasmo content script configuration.
 * Automatically runs on all pages matching mail.google.com when the document is idle.
 */
export const config: PlasmoCSConfig = {
  matches: ["*://mail.google.com/*"],
  run_at: "document_idle",
};

/**
 * MutationObserver to detect newly added elements in the Gmail DOM.
 * Gmail heavily uses dynamic loading, so this observer checks for the
 * injection of emails or threads into the view.
 *
 * Specifically, it looks for anchor tags (`<a>`) that contain `/approve/`
 * in their `href` attribute, identifying them as Approvely links.
 */
const observer = new MutationObserver((mutations) => {
  for (const mutation of mutations) {
    for (const node of mutation.addedNodes) {
      if (node.nodeType === Node.ELEMENT_NODE) {
        // Extract approval data logic: Find links containing /approve/
        const links = (node as Element).querySelectorAll('a[href*="/approve/"]');
        links.forEach((link) => {
          // Add Approvely badge next to approval links if not already present
          if (!link.parentElement?.querySelector('.approvely-badge')) {
            const badge = document.createElement('span');
            badge.className = 'approvely-badge';
            badge.textContent = ' ✅ Approvely';
            badge.style.cssText = 'color:#4f46e5;font-size:11px;font-weight:600;margin-left:4px;cursor:pointer;';
            badge.onclick = () => window.open((link as HTMLAnchorElement).href, '_blank');
            link.parentElement?.appendChild(badge);
          }
        });
      }
    }
  }
});

// Start observing the body for child additions
observer.observe(document.body, { childList: true, subtree: true });
