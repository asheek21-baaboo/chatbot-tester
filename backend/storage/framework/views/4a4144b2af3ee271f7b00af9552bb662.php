<?php $__env->startSection('content'); ?>
    <h1><?php echo e($connection->exists ? 'Edit connection' : 'Add connection'); ?></h1>
    <form class="card stack" method="post" action="<?php echo e($connection->exists ? route('connections.update', $connection) : route('connections.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php if($connection->exists): ?> <?php echo method_field('put'); ?> <?php endif; ?>
        <label>Name <input name="name" value="<?php echo e(old('name', $connection->name)); ?>" required></label>
        <label>Chatbot URL <input name="chatbot_url" type="url" value="<?php echo e(old('chatbot_url', $connection->chatbot_url)); ?>" required></label>
        <label>Project slug <input name="project_slug" value="<?php echo e(old('project_slug', $connection->project_slug)); ?>" required></label>
        <label>Order data API URL <input name="data_api_url" type="url" value="<?php echo e(old('data_api_url', $connection->data_api_url)); ?>" required></label>
        <label>Shared secret
            <input name="secret" type="password" autocomplete="new-password" <?php if(! $connection->exists): echo 'required'; endif; ?> placeholder="<?php echo e($connection->exists ? 'Leave empty to keep the saved secret' : 'CHATBOT_PROJECT_SECRET of the host project'); ?>">
        </label>
        <button type="submit">Save</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\chatbot-tester\backend\resources\views/connections/form.blade.php ENDPATH**/ ?>