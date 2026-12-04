/**
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

(() => {
  'use strict';

  const onBoot = () => {
    const bar = document.querySelector('.article-preview-bar');

    if (!bar) {
      return;
    }

    const urlField = bar.querySelector('.article-preview-bar__url');
    const copyButton = bar.querySelector('.article-preview-bar__copy');
    const status = bar.querySelector('.article-preview-bar__status');

    const copyFallback = () => {
      urlField.focus();
      urlField.select();

      return document.execCommand('copy');
    };

    copyButton.addEventListener('click', async () => {
      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(urlField.value);
        } else if (!copyFallback()) {
          throw new Error('Copy command failed');
        }

        status.textContent = Joomla.Text._('COM_CONTENT_PREVIEW_COPIED');
      } catch (error) {
        status.textContent = Joomla.Text._('COM_CONTENT_PREVIEW_COPY_FAILED');
      }
    });

    document.removeEventListener('DOMContentLoaded', onBoot);
  };

  document.addEventListener('DOMContentLoaded', onBoot);
})();
