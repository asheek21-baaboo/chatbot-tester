<?php $__env->startSection('content'); ?>
    <?php if($connections->isEmpty()): ?>
        <section class="card">
            <h2>Start with a connection</h2>
            <p>Add the project whose orders and chatbot you want to test.</p>
            <a class="button" href="<?php echo e(route('connections.create')); ?>">Add connection</a>
        </section>
    <?php else: ?>
        <form class="card row" method="get" action="<?php echo e(route('run')); ?>">
            <label>Project
                <select name="connection">
                    <?php $__currentLoopData = $connections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($option->id); ?>" <?php if($option->is($connection)): echo 'selected'; endif; ?>><?php echo e($option->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </label>
            <label class="grow">Customer email
                <input type="email" name="email" value="<?php echo e($email); ?>" required placeholder="customer@example.com">
            </label>
            <button type="submit">Load orders</button>
        </form>

        <?php if($result !== null): ?>
            <?php if($result['error']): ?>
                <p class="banner bad"><?php echo e($result['error']); ?></p>
            <?php endif; ?>
            <p class="banner warn">Chats are real: they can create tickets and returns, and cancel orders in the connected system. Use a test customer.</p>

            <form method="post" action="<?php echo e(route('chats.store')); ?>">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="connection_id" value="<?php echo e($connection->id); ?>">
                <input type="hidden" name="email" value="<?php echo e($email); ?>">

                <section class="card">
                    <h2>Order</h2>
                    <?php $__empty_1 = true; $__currentLoopData = $result['orders']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <label class="pick">
                            <input type="radio" name="order_number" value="<?php echo e($order['order_number']); ?>" <?php if($loop->first): echo 'checked'; endif; ?>>
                            <span><strong><?php echo e($order['order_number']); ?></strong> <?php echo e($order['status']); ?> <small><?php echo e($order['order_date']); ?></small></span>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p>No orders for this email. Scenarios without an order number still work.</p>
                    <?php endif; ?>
                </section>

                <section class="card">
                    <h2>Scenarios</h2>
                    <table>
                        <?php $__empty_1 = true; $__currentLoopData = $scenarios; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $scenario): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><strong><?php echo e($scenario->name); ?></strong><br><small><?php echo e($scenario->message); ?></small></td>
                                <td class="end"><button type="submit" name="scenario_id" value="<?php echo e($scenario->id); ?>">Chat</button></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td>No scenarios yet. <a href="<?php echo e(route('scenarios.create')); ?>">Add one</a>.</td></tr>
                        <?php endif; ?>
                    </table>
                </section>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <?php if($chats->isNotEmpty()): ?>
        <section class="card">
            <h2>Recent chats</h2>
            <table>
                <?php $__currentLoopData = $chats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $chat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><a href="<?php echo e(route('chats.show', $chat)); ?>"><?php echo e($chat->scenario_name); ?></a><br><small><?php echo e($chat->email); ?> · <?php echo e($chat->order_number ?? 'no order'); ?> · <?php echo e($chat->connection->name); ?></small></td>
                        <td class="end"><small><?php echo e($chat->created_at->diffForHumans()); ?></small></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </table>
        </section>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\chatbot-tester\backend\resources\views/run.blade.php ENDPATH**/ ?>