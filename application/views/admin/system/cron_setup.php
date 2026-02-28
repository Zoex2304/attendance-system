<!-- application/views/admin/system/cron_setup.php -->
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Cron Job Setup</h1>
    
    <?php $this->load->view('partials/flash_messages'); ?>
    
    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Automatic Session Manager Configuration</h6>
                </div>
                <div class="card-body">
                    <p>
                        Set up a cron job to automatically manage your attendance sessions. This will:
                    </p>
                    <ul>
                        <li>Create sessions automatically based on teacher schedules</li>
                        <li>Activate and deactivate sessions at the appropriate times</li>
                        <li>Keep everything in sync without manual intervention</li>
                    </ul>
                    
                    <div class="alert alert-info">
                        <strong>Note:</strong> Your cron job should run every 1 minute for best results.
                    </div>
                    
                    <h5 class="mt-4">Web-Based Method (Recommended)</h5>
                    <p>Use one of these commands in your crontab:</p>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            Using curl (Recommended)
                        </div>
                        <div class="card-body">
                            <pre class="mb-0"><code><?php echo $crontab_line; ?></code></pre>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            Using wget
                        </div>
                        <div class="card-body">
                            <pre class="mb-0"><code><?php echo "*/1 * * * * {$wget_command} > /dev/null 2>&1"; ?></code></pre>
                        </div>
                    </div>
                    
                    <h5 class="mt-4">CLI-Based Method (Alternative)</h5>
                    <p>If you have command-line access to your server, you can use this method:</p>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            Using PHP CLI
                        </div>
                        <div class="card-body">
                            <pre class="mb-0"><code><?php echo $cli_crontab; ?></code></pre>
                        </div>
                    </div>
                    
                    <h5 class="mt-4">Test Execution</h5>
                    <p>You can test the cron job by clicking the button below:</p>
                    
                    <a href="<?php echo site_url('admin/system/cron_setup?test=1'); ?>" class="btn btn-primary">
                        <i class="fas fa-play"></i> Test Cron Job Now
                    </a>
                    
                    <?php if (isset($test_result)): ?>
                        <div class="mt-3">
                            <div class="card">
                                <div class="card-header bg-<?php echo $test_result['success'] ? 'success' : 'danger'; ?> text-white">
                                    Test Result: <?php echo $test_result['success'] ? 'Success' : 'Failed'; ?>
                                </div>
                                <div class="card-body">
                                    <?php if ($test_result['success']): ?>
                                        <pre><?php echo $test_result['output']; ?></pre>
                                    <?php else: ?>
                                        <div class="alert alert-danger mb-0">
                                            <?php echo $test_result['error']; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>