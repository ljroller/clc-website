/* Phone menu: the "Menu" button shows and hides the main menu. */
(function () {
	var button = document.querySelector('.menu-toggle');
	var nav = document.getElementById('site-nav');
	if (!button || !nav) { return; }
	button.addEventListener('click', function () {
		var open = button.getAttribute('aria-expanded') === 'true';
		button.setAttribute('aria-expanded', open ? 'false' : 'true');
		nav.classList.toggle('is-open', !open);
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && nav.classList.contains('is-open')) {
			nav.classList.remove('is-open');
			button.setAttribute('aria-expanded', 'false');
			button.focus();
		}
	});
})();
