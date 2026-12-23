<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Chatbot tester'); ?></title>
    <link rel="stylesheet" href="<?php echo e(asset('assets/app.css')); ?>">
</head>
<body>
    <header>
        <strong>Chatbot tester</strong>
        <nav>
            <a href="<?php echo e(route('run')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['on' => request()->routeIs('run', 'chats.*')]); ?>">Run</a>
            <a href="<?php echo e(route('scenarios.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['on' => request()->routeIs('scenarios.*')]); ?>">Scenarios</a>
            <a href="<?php echo e(route('connections.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['on' => request()->routeIs('connections.*')]); ?>">Connections</a>
        </nav>
    </header>
    <main>
        <?php if(session('status')): ?>
            <p class="banner ok"><?php echo e(session('status')); ?></p>
        <?php endif; ?>
        <?php $__currentLoopData = session('test', []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <p class="<?php echo \Illuminate\Support\Arr::toCssClasses(['banner', 'ok' => $line['ok'], 'bad' => ! $line['ok']]); ?>"><?php echo e($line['text']); ?></p>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php if($errors->any()): ?>
            <p class="banner bad"><?php echo e($errors->first()); ?></p>
        <?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
    <?php echo $__env->yieldContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\laragon\www\chatbot-tester\backend\resources\views/layouts/app.blade.php ENDPATH**/ ?>