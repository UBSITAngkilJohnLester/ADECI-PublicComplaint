</div><!-- .page-wrap -->
	</div><!-- .main -->
</div><!-- .layout -->

<script>
	// phone menu: open / close the sidebar
	(function () {
		var side = document.getElementById('side');
		var backdrop = document.getElementById('backdrop');
		function openMenu() { side.classList.add('open'); backdrop.classList.add('show'); }
		function closeMenu() { side.classList.remove('open'); backdrop.classList.remove('show'); }
		document.getElementById('menuBtn').addEventListener('click', openMenu);
		document.getElementById('sideClose').addEventListener('click', closeMenu);
		backdrop.addEventListener('click', closeMenu);
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenu(); } });
	})();
</script>