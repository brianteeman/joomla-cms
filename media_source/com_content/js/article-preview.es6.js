/**
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

(() => {
  'use strict';

  const onBoot = () => {
    // The preview is opened in Joomla's administrator modal. Put the share controls
    // in that modal's header rather than adding anything to the frontend article.
    if (window.parent === window) {
      return;
    }

    let parentDocument;

    try {
      if (window.parent.location.origin !== window.location.origin) {
        return;
      }

      parentDocument = window.parent.document;
    } catch (error) {
      return;
    }

    const header = parentDocument.querySelector('.joomla-modal .modal-header');

    if (!header || header.querySelector('.article-preview-share')) {
      return;
    }

    const strings = {
      label: "COM_CONTENT_PREVIEW_LABEL",
      url: "COM_CONTENT_PREVIEW_URL_LABEL",
      copy: "COM_CONTENT_PREVIEW_COPY",
      copied: "COM_CONTENT_PREVIEW_COPIED",
      failed: "COM_CONTENT_PREVIEW_COPY_FAILED",
    };

    const style = parentDocument.createElement('style');
    style.textContent = `
      .article-preview-share {
        align-items: center;
        display: flex;
        flex: 1 1 auto;
        gap: .5rem;
        margin-inline: 1rem;
        min-width: 0;
      }
      .article-preview-share__label {
        flex: 0 0 auto;
        font-weight: 600;
        white-space: nowrap;
      }
      .article-preview-share__url {
        flex: 1 1 auto;
        min-width: 0;
        width: 100%;
      }
      .article-preview-share__status {
        flex: 0 0 auto;
        font-size: .8rem;
        white-space: nowrap;
      }
      @media (max-width: 700px) {
        .article-preview-share {
          flex-wrap: wrap;
          margin-inline: .5rem;
        }
        .article-preview-share__url {
          flex-basis: 100%;
          order: 3;
        }
        .article-preview-share__status {
          flex-basis: 100%;
          order: 4;
        }
      }
    `;
    parentDocument.head.appendChild(style);

    const container = parentDocument.createElement('div');
    container.className = 'article-preview-share';

    const label = parentDocument.createElement('span');
    label.className = 'article-preview-share__label';
    label.textContent = Joomla.Text._(strings.label);

    const urlField = parentDocument.createElement('input');
    urlField.className = 'form-control form-control-sm article-preview-share__url';
    urlField.type = 'text';
    urlField.readOnly = true;
    urlField.value = window.location.href;
    urlField.setAttribute('aria-label', Joomla.Text._(strings.url));

    const copyButton = parentDocument.createElement('button');
    copyButton.className = 'btn btn-primary btn-sm';
    copyButton.type = 'button';
    copyButton.textContent = Joomla.Text._(strings.copy);

    const status = parentDocument.createElement('span');
    status.className = 'article-preview-share__status';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');

    urlField.addEventListener('click', () => urlField.select());

    copyButton.addEventListener('click', async () => {
      const parentWindow = parentDocument.defaultView;
      let copied = false;

      try {
        if (parentWindow.navigator.clipboard && parentWindow.isSecureContext) {
          try {
            await parentWindow.navigator.clipboard.writeText(urlField.value);
            copied = true;
          } catch (error) {
            // Clipboard access can be denied. Try the document copy fallback.
          }
        }

        if (!copied) {
          const temporaryField = parentDocument.createElement('textarea');
          temporaryField.value = urlField.value;
          temporaryField.setAttribute('readonly', '');
          temporaryField.style.position = 'fixed';
          temporaryField.style.insetInlineStart = '-9999px';
          parentDocument.body.appendChild(temporaryField);

          try {
            parentWindow.focus();
            temporaryField.focus();
            temporaryField.select();
            temporaryField.setSelectionRange(0, temporaryField.value.length);
            copied = parentDocument.execCommand('copy');
          } finally {
            temporaryField.remove();
          }
        }

        if (!copied) {
          throw new Error('Copy command failed');
        }

        status.textContent = Joomla.Text._(strings.copied);
      } catch (error) {
        status.textContent = Joomla.Text._(strings.failed);
      }
    });

    container.append(label, urlField, copyButton, status);

    const closeButton = header.querySelector('[data-bs-dismiss="modal"]');

    if (closeButton) {
      header.insertBefore(container, closeButton);
    } else {
      header.appendChild(container);
    }
  };

  document.addEventListener('DOMContentLoaded', onBoot);
})();
