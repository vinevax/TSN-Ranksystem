/*
 * TSN Ranksystem application behaviour for Bootstrap 5.3.
 *
 * Created 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem)
 * as part of the Bootstrap 3.4.1 to 5.3.3 frontend migration. Replaces
 * Bootstrap-Switch, Bootstrap-Select, TouchSpin and the Bootstrap 3
 * data-api. Kept dependency-free apart from Bootstrap itself.
 *
 * This file is part of the VineVax fork of TSN-Ranksystem and is licensed
 * under the GNU General Public License, version 3. See LICENSE.
 */
(function () {
	'use strict';

	function initSwitches(root) {
		var scope = root || document;
		scope.querySelectorAll('input.switch-animate').forEach(function (input) {
			if (input.dataset.tsnSwitch === '1') {
				return;
			}
			input.dataset.tsnSwitch = '1';
			input.classList.add('form-check-input');

			var wrap = input.closest('.form-check.form-switch');
			if (!wrap) {
				wrap = document.createElement('div');
				wrap.className = 'form-check form-switch d-inline-block align-middle';
				input.parentNode.insertBefore(wrap, input);
				wrap.appendChild(input);
			}

			var text = input.getAttribute('data-label-text');
			if (text && !wrap.querySelector('.form-check-label')) {
				var label = document.createElement('label');
				label.className = 'form-check-label';
				label.textContent = text;
				wrap.appendChild(label);
			}
		});
	}

	function initPasswordToggles(root) {
		var scope = root || document;
		scope.querySelectorAll('input[data-toggle="password"]').forEach(function (input) {
			if (input.dataset.tsnPassword === '1') {
				return;
			}
			input.dataset.tsnPassword = '1';

			var group = input.closest('.input-group');
			if (!group) {
				group = document.createElement('div');
				group.className = 'input-group';
				input.parentNode.insertBefore(group, input);
				group.appendChild(input);
			}

			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'btn btn-outline-secondary';
			button.setAttribute('aria-label', 'Show password');
			button.innerHTML = '<i class="fas fa-eye"></i>';

			if (input.dataset.placement === 'before') {
				group.insertBefore(button, input);
			} else {
				group.appendChild(button);
			}

			button.addEventListener('click', function () {
				var show = input.type === 'password';
				input.type = show ? 'text' : 'password';
				button.innerHTML = show
					? '<i class="fas fa-eye-slash"></i>'
					: '<i class="fas fa-eye"></i>';
				button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
			});
		});
	}

	function initTooltips(root) {
		var scope = root || document;
		scope.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
			if (element.dataset.tsnTooltip === '1') {
				return;
			}
			element.dataset.tsnTooltip = '1';
			new bootstrap.Tooltip(element);
		});
	}

	function initAll(root) {
		initSwitches(root);
		initPasswordToggles(root);
		initTooltips(root);
	}

	document.addEventListener('DOMContentLoaded', function () {
		initAll(document);
	});

	// Exposed for UI code that inserts new rows dynamically.
	window.tsnInitSwitches = initSwitches;
	window.tsnInitPasswordToggles = initPasswordToggles;
	window.tsnInitTooltips = initTooltips;
	window.tsnInitAll = initAll;
})();
