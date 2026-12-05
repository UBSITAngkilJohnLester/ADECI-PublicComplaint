</div><!-- /main -->
</div><!-- /layout -->

<script>
	
var side = document.getElementById('sidebar');
var backdrop = document.getElementById('backdrop');
var railToggle = document.getElementById('railToggle');
var openButton = document.getElementById('openMenu');

function openMenu() {
    side.classList.add('open');
    backdrop.classList.add('show');
    railToggle.setAttribute('aria-expanded', 'true');
}

function closeMenu() {
    side.classList.remove('open');
    backdrop.classList.remove('show');
    railToggle.setAttribute('aria-expanded', 'false');
}

// Mobile menu button (only if it exists)
if (openButton) {
    openButton.addEventListener('click', openMenu);
}

// Desktop sidebar toggle
railToggle.addEventListener('click', function () {
    if (side.classList.contains('open')) {
        closeMenu();
    } else {
        openMenu();
    }
});

backdrop.addEventListener('click', closeMenu);

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMenu();
});

</script>