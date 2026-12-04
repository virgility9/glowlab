<?php // FILE: /views/admin/_nav.php ?>
<nav class="admin-nav" aria-label="Admin navigation">
    <a href="<?php echo url('admin'); ?>" class="<?php echo ($action ?? '') === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
    <a href="<?php echo url('admin/products'); ?>" class="<?php echo in_array($action ?? '', ['products', 'product_new', 'product_edit'], true) ? 'active' : ''; ?>">Products</a>
    <a href="<?php echo url('admin/orders'); ?>" class="<?php echo in_array($action ?? '', ['orders', 'order_detail'], true) ? 'active' : ''; ?>">Orders</a>
    <a href="<?php echo url('admin/customers'); ?>" class="<?php echo ($action ?? '') === 'customers' ? 'active' : ''; ?>">Customers</a>
    <a href="<?php echo url('admin/categories'); ?>" class="<?php echo ($action ?? '') === 'categories' ? 'active' : ''; ?>">Categories</a>
    <a href="<?php echo url('admin/brands'); ?>" class="<?php echo ($action ?? '') === 'brands' ? 'active' : ''; ?>">Brands</a>
    <a href="<?php echo url('admin/codes'); ?>" class="<?php echo ($action ?? '') === 'codes' ? 'active' : ''; ?>">Discount Codes</a>
    <a href="<?php echo url('admin/reviews'); ?>" class="<?php echo ($action ?? '') === 'reviews' ? 'active' : ''; ?>">Reviews<?php if (!empty($pendingReviews)): ?> <span class="badge badge-danger"><?php echo (int)$pendingReviews; ?></span><?php endif; ?></a>
    <a href="<?php echo url('admin/messages'); ?>" class="<?php echo ($action ?? '') === 'messages' ? 'active' : ''; ?>">Messages</a>
    <a href="<?php echo url('admin/subscribers'); ?>" class="<?php echo ($action ?? '') === 'subscribers' ? 'active' : ''; ?>">Subscribers</a>
    <a href="<?php echo url('admin/logout'); ?>">Log out</a>
</nav>
