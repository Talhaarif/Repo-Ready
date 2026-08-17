(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var toggle = event.target.closest('.spp-finding-toggle');
		if (toggle) {
			var article = toggle.closest('.spp-finding');
			var details = article.querySelector('.spp-finding-details');
			var open = toggle.getAttribute('aria-expanded') === 'true';
			toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
			details.hidden = open;
			article.classList.toggle('is-open', !open);
		}

		var menuToggle = event.target.closest('.spp-menu-toggle');
		if (menuToggle) {
			var menu = menuToggle.parentNode.querySelector('.spp-menu');
			menu.classList.toggle('is-open');
		}

		var copy = event.target.closest('.spp-copy');
		if (copy) {
			var target = document.getElementById(copy.getAttribute('data-copy-target'));
			if (target && navigator.clipboard) {
				navigator.clipboard.writeText(target.innerText).then(function () {
					var original = copy.textContent;
					copy.textContent = 'Copied';
					setTimeout(function () { copy.textContent = original; }, 1200);
				});
			}
		}
	});

	document.addEventListener('click', function (event) {
		if (!event.target.closest('.spp-export-menu')) {
			document.querySelectorAll('.spp-menu.is-open').forEach(function (menu) { menu.classList.remove('is-open'); });
		}
	});

	var zipInput = document.getElementById('spp-plugin-zip');
	if (zipInput) {
		zipInput.addEventListener('change', function () {
			var label = document.getElementById('spp-zip-name');
			if (label && zipInput.files && zipInput.files[0]) {
				label.textContent = zipInput.files[0].name;
			}
		});
	}

	document.querySelectorAll('.spp-scan-form').forEach(function (form) {
		form.addEventListener('submit', function () {
			var button = form.querySelector('button[type="submit"]');
			if (button) {
				button.disabled = true;
				button.classList.add('is-loading');
				button.insertAdjacentHTML('afterbegin', '<span class="spp-spinner" aria-hidden="true"></span>');
			}
		});
	});
})();
