<?php
/**
 * Horizontal navigation. The current page passes $current_nav.
 */
$current = $current_nav ?? '';
$links = [
    'home' => ['Home', url('index.php')],
    'news' => ['News', url('news.php')],
    'events' => ['Events', url('events.php')],
    'about' => ['About', url('page.php?slug=about')],
    'contact' => ['Contact', url('page.php?slug=contact')],
];
?>
<nav class="main-nav" id="main-nav" aria-label="Primary">
    <button class="nav-toggle" id="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-links">
        Menu
    </button>
    <div class="nav-row" id="nav-links">
        <ul class="nav-links">
            <?php foreach ($links as $key => $link): ?>
                <li>
                    <a href="<?= e($link[1]) ?>"<?= $current === $key ? ' aria-current="page"' : '' ?>>
                        <?= e($link[0]) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <form class="nav-search" action="<?= e(url('news.php')) ?>" method="get">
            <label class="sr-only" for="q">Search news</label>
            <input id="q" type="search" name="q" maxlength="80" placeholder="Search news" value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit">Search</button>
        </form>
    </div>
</nav>
