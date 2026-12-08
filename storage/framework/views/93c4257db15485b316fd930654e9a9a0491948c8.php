<?php $__env->startSection('content'); ?>
<div class="container mt-5">
    <h2 class="mb-4">Dashboard Superadmin</h2>


    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary shadow">
                <div class="card-body">
                    <h5 class="card-title">Total User</h5>
                    <p class="card-text display-6"><?php echo e($totalUsers); ?></p>
                </div>
            </div>
        </div>
    </div>


    <h4>Jumlah User per Role</h4>
    <div class="row mb-4">
        <?php $__currentLoopData = $usersPerRole; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role => $jumlah): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-md-4">
            <div class="card bg-light border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-muted text-capitalize"><?php echo e($role); ?></h6>
                    <p class="card-text fw-bold fs-5"><?php echo e($jumlah); ?> pengguna</p>
                </div>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>


    <h4>Status Aktif / Nonaktif per Role</h4>
    <div class="row">
        <?php $__currentLoopData = $statusPerRole; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role => $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-capitalize"><?php echo e($role); ?></h6>
                    <p class="mb-1 text-success">Aktif: <?php echo e($status['aktif']); ?></p>
                    <p class="mb-0 text-danger">Nonaktif: <?php echo e($status['nonaktif']); ?></p>
                </div>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/dashboard/superadmin.blade.php ENDPATH**/ ?>