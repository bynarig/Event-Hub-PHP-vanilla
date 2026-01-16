<header class="header">
	<nav class="navbar">
		<div class="container">
			<div class="navbar-brand">
				<a href="<?php echo url('index.php'); ?>" class="logo">EventHub</a>
				<button type="button" class="navbar-toggle" id="navbar-toggle" aria-label="Toggle navigation" aria-expanded="false">
					<span class="hamburger-line"></span>
					<span class="hamburger-line"></span>
					<span class="hamburger-line"></span>
				</button>
			</div>

			<div class="navbar-collapse" id="navbar-collapse">
				<ul class="navbar-menu">
					<li><a href="<?php echo url('pages/events.php'); ?>" class="nav-link">Katalog událostí</a></li>

					<?php if (isLoggedIn()): ?>
						<?php $currentUser = getCurrentUser(); ?>
						<li><a href="<?php echo url('pages/profile.php'); ?>" class="nav-link">Můj profil</a></li>
						<li><a href="<?php echo url('pages/event-form.php'); ?>" class="nav-link">Vytvořit událost</a></li>
						<?php if (isAdmin()): ?>
							<li><a href="<?php echo url('pages/admin-users.php'); ?>" class="nav-link">Správa uživatelů</a></li>
							<li><a href="<?php echo url('pages/admin-categories.php'); ?>" class="nav-link">Správa kategorií</a></li>
						<?php endif; ?>
					<?php endif; ?>
				</ul>

				<div class="navbar-auth">
					<?php if (isLoggedIn()): ?>
						<?php $currentUser = getCurrentUser(); ?>
						<div class="user-info">
							<span class="username">👤 <?php echo e($currentUser['username']); ?></span>
						</div>
						<a href="<?php echo url('pages/logout.php'); ?>" class="btn btn-secondary">Odhlásit se</a>
					<?php else: ?>
						<a href="<?php echo url('pages/login.php'); ?>" class="btn btn-primary">Přihlásit se</a>
						<a href="<?php echo url('pages/register.php'); ?>" class="btn btn-secondary">Registrace</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</nav>
</header>

