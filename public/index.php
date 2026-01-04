<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Support\Env;
use App\Core\TaskLedger;

Env::load();

$storagePath = Env::get('STORAGE_PATH', 'storage/tasks.json');
$ledger = new TaskLedger(__DIR__ . '/../' . $storagePath);

$action = $_GET['action'] ?? 'view';

if ($action === 'api') {
    header('Content-Type: application/json');
    $tasks = $ledger->loadAll();
    echo json_encode(array_map(fn($task) => $task->toArray(), $tasks));
    exit;
}

$tasks = $ledger->loadAll();
$stats = [
    'total' => count($tasks),
    'pending' => count(array_filter($tasks, fn($t) => $t->status === 'pending')),
    'running' => count(array_filter($tasks, fn($t) => $t->status === 'running')),
    'completed' => count(array_filter($tasks, fn($t) => $t->status === 'completed')),
    'failed' => count(array_filter($tasks, fn($t) => $t->status === 'failed')),
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Dashboard - PHP Agents Tasks</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8" x-data="taskDashboard()">
        <header class="mb-8">
            <h1 class="text-4xl font-bold text-gray-800 mb-2">Task Execution Dashboard</h1>
            <p class="text-gray-600">Monitor and manage your agentic task execution system</p>
        </header>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm text-gray-600 mb-1">Total Tasks</div>
                <div class="text-3xl font-bold text-gray-800"><?= $stats['total'] ?></div>
            </div>
            <div class="bg-yellow-50 rounded-lg shadow p-6">
                <div class="text-sm text-yellow-700 mb-1">⏳ Pending</div>
                <div class="text-3xl font-bold text-yellow-600"><?= $stats['pending'] ?></div>
            </div>
            <div class="bg-blue-50 rounded-lg shadow p-6">
                <div class="text-sm text-blue-700 mb-1">▶️ Running</div>
                <div class="text-3xl font-bold text-blue-600"><?= $stats['running'] ?></div>
            </div>
            <div class="bg-green-50 rounded-lg shadow p-6">
                <div class="text-sm text-green-700 mb-1">✅ Completed</div>
                <div class="text-3xl font-bold text-green-600"><?= $stats['completed'] ?></div>
            </div>
            <div class="bg-red-50 rounded-lg shadow p-6">
                <div class="text-sm text-red-700 mb-1">❌ Failed</div>
                <div class="text-3xl font-bold text-red-600"><?= $stats['failed'] ?></div>
            </div>
        </div>

        <!-- Task List -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h2 class="text-xl font-semibold text-gray-800">Task List</h2>
                <button @click="refreshTasks()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    🔄 Refresh
                </button>
            </div>

            <div class="divide-y divide-gray-200">
                <?php if (empty($tasks)): ?>
                    <div class="px-6 py-12 text-center text-gray-500">
                        No tasks found. Use the CLI to create tasks:<br>
                        <code class="mt-2 inline-block bg-gray-100 px-3 py-1 rounded">
                            php bin/task-runner plan "Your instruction here"
                        </code>
                    </div>
                <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                        <div class="px-6 py-4 hover:bg-gray-50 transition cursor-pointer" 
                             @click="selectedTask = <?= htmlspecialchars(json_encode($task->toArray())) ?>">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <span class="text-2xl">
                                            <?php
                                            echo match($task->status) {
                                                'pending' => '⏳',
                                                'running' => '▶️',
                                                'completed' => '✅',
                                                'failed' => '❌',
                                                'diagnostic_required' => '🔍',
                                                default => '❓'
                                            };
                                            ?>
                                        </span>
                                        <div>
                                            <div class="font-mono text-sm text-gray-500"><?= substr($task->id, 0, 8) ?>...</div>
                                            <div class="font-semibold text-gray-800">Type: <?= htmlspecialchars($task->type) ?></div>
                                        </div>
                                    </div>

                                    <div class="ml-11 space-y-1">
                                        <div class="text-sm">
                                            <span class="font-medium">Status:</span>
                                            <span class="px-2 py-1 rounded text-xs font-semibold
                                                <?php
                                                echo match($task->status) {
                                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                                    'running' => 'bg-blue-100 text-blue-800',
                                                    'completed' => 'bg-green-100 text-green-800',
                                                    'failed' => 'bg-red-100 text-red-800',
                                                    'diagnostic_required' => 'bg-purple-100 text-purple-800',
                                                    default => 'bg-gray-100 text-gray-800'
                                                };
                                                ?>">
                                                <?= htmlspecialchars($task->status) ?>
                                            </span>
                                        </div>

                                        <?php if ($task->parentId): ?>
                                            <div class="text-sm text-gray-600">
                                                <span class="font-medium">Parent:</span> <?= substr($task->parentId, 0, 8) ?>...
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($task->status === 'completed' && $task->result): ?>
                                            <div class="text-sm text-green-700">
                                                <span class="font-medium">Result:</span>
                                                <pre class="mt-1 text-xs bg-green-50 p-2 rounded overflow-x-auto"><?= htmlspecialchars(json_encode($task->result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($task->status === 'failed' && $task->error): ?>
                                            <div class="text-sm text-red-700">
                                                <span class="font-medium">Error:</span> <?= htmlspecialchars($task->error['message']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="text-right text-xs text-gray-500">
                                    <div>Priority: <?= $task->priority ?></div>
                                    <div>Retries: <?= $task->retryCount ?></div>
                                    <div class="mt-1"><?= date('Y-m-d H:i', strtotime($task->updatedAt)) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Task Detail Modal -->
        <div x-show="selectedTask" 
             x-cloak
             @click.away="selectedTask = null"
             class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-lg shadow-xl max-w-3xl w-full max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center sticky top-0 bg-white">
                    <h3 class="text-xl font-semibold">Task Details</h3>
                    <button @click="selectedTask = null" class="text-gray-500 hover:text-gray-700">✕</button>
                </div>
                <div class="px-6 py-4">
                    <pre class="text-sm bg-gray-50 p-4 rounded overflow-x-auto" x-text="JSON.stringify(selectedTask, null, 2)"></pre>
                </div>
            </div>
        </div>
    </div>

    <script>
        function taskDashboard() {
            return {
                selectedTask: null,
                refreshTasks() {
                    window.location.reload();
                }
            }
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</body>
</html>
