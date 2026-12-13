/* Post pictures: hide one that fails to load (many old devotions show
   pictures from other websites, some of which are gone), so readers see no
   broken-image icon or empty frame. */
(function () {
	var body = document.querySelector('.entry-content');
	if (!body) { return; }
	function holder(img) {
		var el = img;
		var up = img.parentElement;
		while (up && up !== body) {
			var tag = up.tagName;
			if (tag === 'A' && up.children.length === 1 && !up.textContent.trim()) {
				el = up;
			} else if (tag === 'FIGURE' || (tag === 'DIV' && up.classList.contains('wp-caption'))) {
				el = up;
				break;
			} else {
				break;
			}
			up = up.parentElement;
		}
		return el;
	}
	function hide(img) {
		holder(img).hidden = true;
	}
	Array.prototype.forEach.call(body.querySelectorAll('img'), function (img) {
		if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) {
			hide(img);
		} else {
			img.addEventListener('error', function () { hide(img); }, { once: true });
		}
	});
})();
