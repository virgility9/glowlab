<?php // FILE: /views/shop.php
// Catalogue page: filters sidebar, sorting, product grid, pagination.
// Variables from ShopController: $products, $totalProducts, $totalPages,
// $currentPage, $paginationBase, $categories, $brands, $shades,
// $categorySlug, $brandId, $minPrice, $maxPrice, $shade, $searchQuery, $sort,
// $activeCategoryName.
?>
<div class="container page-head">
    <h1><?php echo e($pageTitle); ?></h1>
    <p class="page-head-sub"><?php echo e($totalProducts); ?> product<?php echo $totalProducts === 1 ? '' : 's'; ?> found</p>
</div>

<div class="container shop-layout">
    <aside class="shop-sidebar">
        <form method="get" action="<?php echo e(url('shop')); ?>" class="filters-form">
            <div class="filter-group">
                <h3>Search</h3>
                <input type="search" name="q" value="<?php echo e($searchQuery); ?>" placeholder="Search products…" maxlength="100">
            </div>

            <div class="filter-group">
                <h3>Category</h3>
                <ul class="filter-list">
                    <li><a href="<?php echo e(url('shop')); ?>" class="<?php echo $categorySlug === '' ? 'active' : ''; ?>">All Categories</a></li>
                    <?php foreach ($categories as $category): ?>
                        <li>
                            <a href="<?php echo e(url('shop?category=' . urlencode($category['slug']))); ?>" class="<?php echo $categorySlug === $category['slug'] ? 'active' : ''; ?>">
                                <?php echo e($category['name']); ?> (<?php echo e((int)$category['product_count']); ?>)
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($categorySlug !== ''): ?>
                    <input type="hidden" name="category" value="<?php echo e($categorySlug); ?>">
                <?php endif; ?>
            </div>

            <div class="filter-group">
                <h3>Brand</h3>
                <select name="brand">
                    <option value="">All brands</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo e((int)$brand['id']); ?>" <?php echo $brandId === (int)$brand['id'] ? 'selected' : ''; ?>>
                            <?php echo e($brand['name']); ?> (<?php echo e((int)$brand['product_count']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <h3>Price</h3>
                <div class="price-inputs">
                    <label>Min
                        <input type="number" name="min_price" min="0" step="1" value="<?php echo e($minPrice); ?>" placeholder="0">
                    </label>
                    <label>Max
                        <input type="number" name="max_price" min="0" step="1" value="<?php echo e($maxPrice); ?>" placeholder="5000">
                    </label>
                </div>
            </div>

            <div class="filter-group">
                <h3>Shade</h3>
                <select name="shade">
                    <option value="">All shades</option>
                    <?php foreach ($shades as $shadeRow): ?>
                        <option value="<?php echo e($shadeRow['name']); ?>" <?php echo $shade === $shadeRow['name'] ? 'selected' : ''; ?>>
                            <?php echo e($shadeRow['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <h3>Sort by</h3>
                <select name="sort">
                    <option value="featured" <?php echo $sort === 'featured' ? 'selected' : ''; ?>>Featured</option>
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                    <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name A–Z</option>
                    <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Top Rated</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
            <a href="<?php echo e(url('shop')); ?>" class="btn btn-outline btn-block">Clear All</a>
        </form>
    </aside>

    <div class="shop-main">
        <?php if (!empty($products)): ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <?php require __DIR__ . '/partials/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h2>No products found</h2>
                <p>Try a different search, or clear your filters to see everything.</p>
                <a class="btn btn-primary" href="<?php echo e(url('shop')); ?>">Clear Filters</a>
            </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Product pages">
                <?php if ($currentPage > 1): ?>
                    <a class="page-link" href="<?php echo e(url($paginationBase . ($currentPage - 1))); ?>">← Prev</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $currentPage): ?>
                        <span class="page-link current" aria-current="page"><?php echo e($p); ?></span>
                    <?php else: ?>
                        <a class="page-link" href="<?php echo e(url($paginationBase . $p)); ?>"><?php echo e($p); ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($currentPage < $totalPages): ?>
                    <a class="page-link" href="<?php echo e(url($paginationBase . ($currentPage + 1))); ?>">Next →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
