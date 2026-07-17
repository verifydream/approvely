# Approvely Chrome Extension

This is the official Chrome extension for the Approvely platform. It enhances productivity by interacting with business approval requests directly from your browser.

## Features

- **Gmail Content Script:** Automatically detects Approvely links inside Gmail messages and appends a clear ✅ Approvely badge next to them for better visibility.

## Architecture

This extension is built with **Plasmo**, a framework for building browser extensions, and targets **Manifest V3**.

### Manifest Permissions Explained

The `manifest.json` requires the following permissions:
- `activeTab`: Necessary for interacting with the current open tab when using the popup.
- `storage`: Required for storing local user settings, such as their backend URL preference or lightweight authentication states.
- `host_permissions` (`https://approvely.app/*`): Allows the extension to securely communicate with the Approvely backend APIs without encountering CORS issues.

### Content Script Behavior

The content script located at `src/contents/gmail.ts` is configured to run at `document_idle` on `*://mail.google.com/*`.
It utilizes a `MutationObserver` to continuously watch for DOM additions in the Gmail UI. When an `<a>` element containing `/approve/` in its `href` is rendered, the script injects a span element alongside it.

## Development

1. Install dependencies:
   `npm install`

2. Run the development server:
   `npm run dev`
   This will automatically open your browser and load the extension in developer mode, supporting Hot Module Replacement (HMR).

## Packaging & Publishing

To package the extension for the Chrome Web Store:

1. Build the production version:
   `npm run build`
2. The bundled assets will be placed in the `build/chrome-mv3-prod/` directory.
3. Zip this directory:
   `cd build`
   `zip -r chrome-mv3-prod.zip chrome-mv3-prod`
4. Upload `chrome-mv3-prod.zip` to the Chrome Developer Dashboard.
