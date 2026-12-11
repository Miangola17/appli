<?php
/**
 * Pagination + resume + choix du nombre de lignes. Toutes les infos sont dans l'URL.
 *
 * @var \app\core\ListQuery $list
 */
$page = $list->page();
$pages = $list->totalPages();
$window = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], fn ($p) => $p >= 1 && $p <= $pages));
sort($window);
?>
<div class="pager">
    <p class="pager__summary"><?= e($list->summary()) ?></p>
    <?php if ($pages > 1): ?>
        <nav aria-label="<?= e(tr('Pagination')) ?>">
            <ul class="pager__list">
                <li><?php if ($page > 1): ?><a class="pager__link" href="<?= e($list->url(['page' => $page - 1])) ?>" rel="prev">‹ <?= tr('Précédent') ?></a><?php else: ?><span class="pager__link is-disabled">‹ <?= tr('Précédent') ?></span><?php endif; ?></li>
                <?php $prev = 0; foreach ($window as $p): ?>
                    <?php if ($p - $prev > 1): ?><li><span class="pager__gap">…</span></li><?php endif; ?>
                    <li>
                        <?php if ($p === $page): ?>
                            <span class="pager__link is-current" aria-current="page"><?= $p ?></span>
                        <?php else: ?>
                            <a class="pager__link" href="<?= e($list->url(['page' => $p])) ?>" aria-label="Page <?= $p ?>"><?= $p ?></a>
                        <?php endif; ?>
                    </li>
                <?php $prev = $p; endforeach; ?>
                <li><?php if ($page < $pages): ?><a class="pager__link" href="<?= e($list->url(['page' => $page + 1])) ?>" rel="next"><?= tr('Suivant') ?> ›</a><?php else: ?><span class="pager__link is-disabled"><?= tr('Suivant') ?> ›</span><?php endif; ?></li>
            </ul>
        </nav>
    <?php endif; ?>
    <form method="get" class="pager__per-page" data-autosubmit-form>
        <?php foreach ($_GET as $k => $v): if (in_array($k, ['par_page', 'page'], true) || !is_string($v)) continue; ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
        <?php endforeach; ?>
        <label for="par_page">Lignes par page</label>
        <select id="par_page" name="par_page" data-autosubmit>
            <?php foreach (\app\core\ListQuery::PER_PAGE_CHOICES as $n): ?>
                <option value="<?= $n ?>"<?= $n === $list->perPage() ? ' selected' : '' ?>><?= $n ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn--small" type="submit"><?= tr('OK') ?></button></noscript>
    </form>
</div>
