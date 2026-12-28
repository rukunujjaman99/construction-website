<nav class="subnav"><div class="container"><?php foreach ($d['items'] ?? [] as $i): ?><a href="<?= e(url($i['url'])) ?>"><?= e($i['label']) ?></a><?php endforeach ?></div></nav>
