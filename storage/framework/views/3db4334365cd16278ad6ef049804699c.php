<?php $__env->startSection('header'); ?>
    <?php echo $__env->make('admin.partials.header-' . $lang, array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('footer'); ?>
    <?php if (! (request()->is('admin/slides'))): ?>
        <?php echo $__env->make('admin.partials.footer-' . $lang, array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('shared.layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\wijha\resources\views/admin/layouts/app.blade.php ENDPATH**/ ?>