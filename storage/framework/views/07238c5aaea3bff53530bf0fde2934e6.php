<?php echo $opening; ?>

<?php if($message): ?>
    <p role="status"><?php echo e($message); ?></p>
<?php endif; ?>
<form class="box form-grid" method="post"><?php echo $bookingLifecycleService->formToken(); ?>

    <label><?php echo $bookingLifecycleService->text('travel.name'); ?>

        <input name="name" value="<?php echo e($user["name"]); ?>" required>
    </label>
    <label><?php echo $bookingLifecycleService->text('travel.email'); ?>

        <input type="email" name="email" value="<?php echo e($user["email"]); ?>" required>
    </label>
    <label><?php echo $bookingLifecycleService->text('travel.display_currency_base_settlement_in_sar'); ?>

        <select name="currency">
            <?php $__currentLoopData = $currencies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($option->code); ?>" <?php if($currency === $option->code): echo 'selected'; endif; ?>><?php echo e($option->label); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select>
</label>
<label><?php echo $bookingLifecycleService->text('travel.current_password'); ?>

    <span class="login-password-field">
        <input id="profile-current-password" type="password" name="current_password" required autocomplete="current-password">
        <button class="login-password-toggle" type="button" data-password-toggle="profile-current-password"
            aria-label="<?php echo e($bookingLifecycleService->serviceText('إظهار كلمة المرور', 'Show password')); ?>"
            aria-pressed="false" title="<?php echo e($bookingLifecycleService->serviceText('إظهار كلمة المرور', 'Show password')); ?>">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/>
            </svg>
        </button>
    </span>
</label>
<label><?php echo $bookingLifecycleService->text('travel.new_password_optional'); ?>

    <span class="login-password-field">
        <input id="profile-new-password" type="password" name="new_password" minlength="12" autocomplete="new-password">
        <button class="login-password-toggle" type="button" data-password-toggle="profile-new-password"
            aria-label="<?php echo e($bookingLifecycleService->serviceText('إظهار كلمة المرور', 'Show password')); ?>"
            aria-pressed="false" title="<?php echo e($bookingLifecycleService->serviceText('إظهار كلمة المرور', 'Show password')); ?>">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/>
            </svg>
        </button>
    </span>
</label>
<label><?php echo $bookingLifecycleService->text('travel.confirm_new_password'); ?>

    <span class="login-password-field">
        <input id="profile-confirm-password" type="password" name="confirm" autocomplete="new-password">
        <button class="login-password-toggle" type="button" data-password-toggle="profile-confirm-password"
            aria-label="<?php echo e($bookingLifecycleService->serviceText('إظهار كلمة المرور', 'Show password')); ?>"
            aria-pressed="false" title="<?php echo e($bookingLifecycleService->serviceText('إظهار كلمة المرور', 'Show password')); ?>">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/>
            </svg>
        </button>
    </span>
</label>
<button class="btn"><?php echo $bookingLifecycleService->text('travel.save'); ?>

</button>
</form>
<script>
(() => {
    const english = document.documentElement.lang.toLowerCase().startsWith('en');
    const labels = english
        ? { show: 'Show password', hide: 'Hide password' }
        : { show: 'إظهار كلمة المرور', hide: 'إخفاء كلمة المرور' };
    const eye = '<path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/>';
    const eyeOff = '<path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15.7 15.7 0 0 1-3.1 3.5M6.2 6.2C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1.1 0 2.1-.2 3-.5M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>';
    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        const field = document.getElementById(button.dataset.passwordToggle);
        if (!field) return;
        button.addEventListener('click', () => {
            const visible = field.type === 'password';
            field.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', visible ? labels.hide : labels.show);
            button.title = visible ? labels.hide : labels.show;
            button.querySelector('svg').innerHTML = visible ? eyeOff : eye;
            field.focus({ preventScroll: true });
        });
    });
})();
</script>
<?php echo $__env->make('site.account-ui.account-shell-close.script', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php /**PATH C:\xampp\htdocs\wijha\resources\views/site/account/profile-settings.blade.php ENDPATH**/ ?>