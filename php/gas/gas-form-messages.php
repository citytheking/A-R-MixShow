<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<script>
(function() {
	function isAdminSignedIn() {
		return typeof loggedInUser !== 'undefined' && !!loggedInUser && typeof itpaa !== 'undefined' && Number(itpaa) >= 4;
	}

	function showPageFromAction(actionValue) {
		if (!actionValue) return;
		if (!isAdminSignedIn()) return;

		var pageMap = {
			'#dashboard': '#dashboard-page',
			'#episodes': '#episodes-management-page',
			'#mixtapes': '#mixtapes-management-page',
			'#interviews': '#interviews-management-page',
			'#playlist': '#playlist-management-page',
			'#youtube': '#youtube-management-page',
			'#live': '#live-management-page',
			'#submissions': '#submissions-management-page',
			'#mailing': '#mailing-management-page',
			'#users': '#users-management-page',
			'#radio': '#player-page',
			'#catalog': '#catalog-management-page'
		};

		var targetPage = pageMap[actionValue];
		if (!targetPage || !$(targetPage).length) return;

		$('.page').css('display', 'none');
		$(targetPage).css('display', 'flex');

		if (typeof selectedPage !== 'undefined') {
			selectedPage = actionValue;
		}
		if (typeof setUpNav === 'function') {
			setUpNav();
		}
	}

	function showMessageAtTarget(targetSelector, messageValue) {
		if (!targetSelector || !messageValue) return;
		var $target = $(targetSelector);
		if (!$target.length) return;

		$target.html(messageValue);

		var $modal = $target.closest('.modal');
		if ($modal.length) {
			$modal.css('display', 'flex');
		}
	}

	function clearHandledParams(params) {
		var hadParams = false;
		['a', 'i', 'm'].forEach(function(key) {
			if (params.has(key)) {
				params.delete(key);
				hadParams = true;
			}
		});
		if (!hadParams) return;

		var newQuery = params.toString();
		var newUrl = window.location.pathname + (newQuery ? ('?' + newQuery) : '');
		window.history.replaceState({}, document.title, newUrl);
	}

	$(document).ready(function() {
		var params = new URLSearchParams(window.location.search);
		var a = params.get('a');
		var i = params.get('i');
		var m = params.get('m');

		showPageFromAction(a);
		showMessageAtTarget(i, m);
		clearHandledParams(params);
	});
})();
</script>
