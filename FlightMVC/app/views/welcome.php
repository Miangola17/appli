<section class="welcome-card" aria-labelledby="welcome-title">
	<p class="eyebrow">Espace bibliothèque</p>
	<h1 id="welcome-title">Bienvenue dans votre bibliothèque</h1>
	<p><?= htmlspecialchars((string) ($message ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
</section>