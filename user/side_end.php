</div><!-- /main -->
</div><!-- /layout -->

<script>
	var side = document.getElementById('sidebar');
	var backdrop = document.getElementById('backdrop');
	function openMenu() { side.classList.add('open'); backdrop.classList.add('show'); }
	function closeMenu() { side.classList.remove('open'); backdrop.classList.remove('show'); }
	document.getElementById('openMenu').addEventListener('click', openMenu);
	document.getElementById('closeMenu').addEventListener('click', closeMenu);
	backdrop.addEventListener('click', closeMenu);
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
</script>