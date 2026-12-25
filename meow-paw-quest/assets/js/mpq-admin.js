/* Meow Paw Quest — Admin JS helper (strictly scoped) */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var mpqForms = document.querySelectorAll('.mpq-admin-wrap form');
		mpqForms.forEach(function (mpqForm) {
			mpqForm.addEventListener('submit', function () {
				var mpqBtn = mpqForm.querySelector('button[type="submit"]');
				if (mpqBtn) {
					mpqBtn.disabled = true;
					mpqBtn.textContent = 'Đang lưu...';
				}
			});
		});
	});
})();
