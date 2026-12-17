<?php
$filters = [];
foreach (['q', 'category', 'gender', 'size', 'color', 'max'] as $field) {
    $filters[$field] = query($field);
}
if ($filters['max'] !== '' && (!is_numeric($filters['max']) || (float)$filters['max'] < 0)) {
    $filters['max'] = '';
}
$categories = ['' => 'All products', 'Casual' => 'Casual', 'Formal' => 'Formal', 'Accessories' => 'Accessories'];
$activeFilters = array_filter($filters, static fn(string $value): bool => $value !== '');
$sortOptions = ['' => 'Featured', 'price-asc' => 'Price: low to high', 'price-desc' => 'Price: high to low', 'name' => 'Name: A–Z'];
$sortOrders = ['price-asc' => 'p.price ASC, p.id', 'price-desc' => 'p.price DESC, p.id', 'name' => 'p.name ASC, p.id'];
$sort = query('sort');
$sortParams = isset($sortOrders[$sort]) ? ['sort' => $sort] : [];

$sql = 'SELECT p.* FROM products p WHERE p.active = 1';
$args = [];
foreach (preg_split('/\s+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
    $pattern = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);
    $sql .= " AND (p.name LIKE ? ESCAPE '!' OR CONCAT(' ', p.description) LIKE ? ESCAPE '!')";
    array_push($args, '%' . $pattern . '%', '% ' . $pattern . '%');
}
foreach (['category', 'gender'] as $column) {
    if ($filters[$column] !== '') {
        $sql .= " AND p.$column = ?";
        $args[] = $filters[$column];
    }
}
if ($filters['max'] !== '') {
    $sql .= ' AND p.price <= ?';
    $args[] = $filters['max'];
}
if ($filters['size'] !== '' || $filters['color'] !== '') {
    $sql .= ' AND EXISTS (SELECT 1 FROM product_colors c JOIN variants v ON v.color_id = c.id
        WHERE c.product_id = p.id AND v.stock > 0';
    if ($filters['size'] !== '') {
        $sql .= ' AND v.size = ?';
        $args[] = $filters['size'];
    }
    if ($filters['color'] !== '') {
        $sql .= ' AND c.name = ?';
        $args[] = $filters['color'];
    }
    $sql .= ')';
}
$products = all($sql . ' ORDER BY ' . ($sortOrders[$sort] ?? 'p.id'), $args);
$options = [
    'gender' => ['Gender', 'All genders', ['Men', 'Women', 'Unisex']],
    'size' => ['Size', 'All sizes', ['XS', 'S', 'M', 'L', 'XL', 'One size']],
    'color' => ['Colour', 'All colours', array_column(all('SELECT DISTINCT c.name FROM product_colors c JOIN products p ON p.id = c.product_id WHERE p.active = 1 ORDER BY c.name'), 'name')],
];
$count = count($products);
$refinementCount = count(array_intersect_key($activeFilters, $options + ['max' => true]));
?>
<header class="shop-heading">
    <div class="shop-heading-copy">
        <h1>The collection</h1>
        <p>Casualwear, tailoring and accessories.</p>
    </div>
    <img class="shop-heading-photo" src="assets/images/catalogue/5-red.webp" alt="" width="934" height="1400" fetchpriority="high">
</header>
<form class="shop-filters" method="get" action="index.php" aria-label="Shop search and filters">
    <?=h('page', 'shop')?>
    <fieldset class="shop-categories">
        <legend class="sr-only">Category</legend>
        <?php foreach ($categories as $value => $label): ?>
            <label>
                <input class="sr-only" type="radio" name="category" value="<?=e($value)?>" <?=$value === $filters['category'] ? 'checked' : ''?>>
                <span><?=e($label)?></span>
            </label>
        <?php endforeach; ?>
    </fieldset>
    <div class="shop-toolbar">
        <div class="shop-search-row" role="search" aria-label="Search the catalogue">
            <label for="shop-search" class="sr-only">Search products</label>
            <span class="shop-search-field">
                <input id="shop-search" type="search" name="q" value="<?=e($filters['q'])?>" placeholder="Search products" autocomplete="off">
            </span>
            <button class="button" type="submit">Apply<span class="sr-only"> filters</span></button>
        </div>
        <label class="shop-sort">Sort by
            <select name="sort">
                <?php foreach ($sortOptions as $value => $label): ?>
                    <option value="<?=e($value)?>" <?=$value === $sort ? 'selected' : ''?>><?=e($label)?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <details class="shop-filter-panel" open>
        <summary>Filters <span id="shop-filter-count" <?=$refinementCount ? '' : 'hidden'?>><?=$refinementCount?></span></summary>
        <div class="shop-filter-fields">
            <?php foreach ($options as $field => [$label, $placeholder, $values]): ?>
                <label><?=e($label)?>
                    <select name="<?=e($field)?>">
                        <option value=""><?=e($placeholder)?></option>
                        <?php select_options($values, $filters[$field]); ?>
                    </select>
                </label>
            <?php endforeach; ?>
            <label>Max price (LKR)
                <input type="number" min="0" step="0.01" name="max" value="<?=e($filters['max'])?>" placeholder="Any price">
            </label>
        </div>
    </details>
    <section class="shop-listing" aria-label="Shop results">
        <div class="shop-results-bar">
            <span id="shop-count" class="shop-count" role="status"><?=$count?> <?=$count === 1 ? 'product' : 'products'?> found</span>
            <p id="shop-error" class="error-text" role="status" hidden>Live results couldn’t load. Select Apply to try again.</p>
        </div>
        <div id="shop-results">
            <?php if ($activeFilters): ?>
                <div class="shop-active-filters" aria-label="Active filters">
                    <?php foreach ($activeFilters as $field => $value):
                        $label = $options[$field][0] ?? (['q' => 'Search', 'category' => 'Category', 'max' => 'Max price'][$field]);
                        $display = $field === 'max' ? money($value) : $value;
                        ?>
                        <a data-remove-filter="<?=e($field)?>" href="<?=e(url('shop', array_diff_key($activeFilters, [$field => true]) + $sortParams))?>" aria-label="<?=e('Remove ' . $label . ' filter: ' . $display)?>">
                            <?=e($label . ': ' . $display)?> <span aria-hidden="true">×</span>
                        </a>
                    <?php endforeach; ?>
                    <a class="text-link shop-reset" data-remove-filter="all" href="<?=e(url('shop', $sortParams))?>">Clear filters</a>
                </div>
            <?php endif; ?>
            <?php if (!$products): ?>
                <div class="shop-empty"><h2>No products found</h2><p>Try another search or remove a filter to see more products.</p></div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $product) card($product, $filters['color'], true); ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</form>
