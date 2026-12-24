(function () {
  'use strict';

  function labelHasRequiredControl(label) {
    if (label.control && label.control.required) return true;
    return Boolean(label.querySelector('input[required], select[required], textarea[required]'));
  }

  function labelAlreadyHasAsterisk(label) {
    if (label.querySelector('.req-star, .required-asterisk')) return true;
    return label.textContent.includes('*');
  }

  function addRequiredAsterisk(label) {
    if (!labelHasRequiredControl(label) || labelAlreadyHasAsterisk(label)) return;

    const labelText = Array.from(label.childNodes).find(function (node) {
      return node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '';
    });
    if (!labelText) return;

    const asterisk = document.createElement('span');
    asterisk.className = 'req-star required-asterisk';
    asterisk.setAttribute('aria-hidden', 'true');
    asterisk.textContent = ' *';

    const labelContent = document.createElement('span');
    labelContent.className = 'req-label';
    labelContent.appendChild(document.createTextNode(labelText.textContent));
    labelContent.appendChild(asterisk);
    label.replaceChild(labelContent, labelText);
  }

  function updateRequiredAsterisks(root) {
    if (root instanceof HTMLLabelElement) {
      if (labelHasRequiredControl(root)) {
        addRequiredAsterisk(root);
      } else {
        root.querySelector('.required-asterisk')?.remove();
      }
    }
    if (root.querySelectorAll) {
      root.querySelectorAll('label').forEach(updateRequiredAsterisks);
    }
  }

  updateRequiredAsterisks(document);

  const observer = new MutationObserver(function (changes) {
    changes.forEach(function (change) {
      if (change.type === 'attributes') {
        const label = change.target.closest('label');
        if (label) updateRequiredAsterisks(label);
        return;
      }
      change.addedNodes.forEach(function (node) {
        if (node.nodeType === Node.ELEMENT_NODE) updateRequiredAsterisks(node);
      });
    });
  });

  observer.observe(document.body, {
    attributes: true,
    attributeFilter: ['required'],
    childList: true,
    subtree: true,
  });
})();
