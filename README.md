# PHP Agents Tasks

A task planning and execution system built on [yonh/php-agents](https://github.com/yonh/php-agents), featuring intelligent task decomposition, self-healing execution, and real-time monitoring.

## Architecture

This system implements a **decoupled task planning and execution architecture**:

- **Planner Agent**: Breaks down natural language instructions into structured tasks
- **Executor**: Processes tasks using pluggable handlers
- **Orchestrator**: Manages task lifecycle with error handling and self-healing
- **Diagnostic Agent**: Analyzes failures and suggests remediation strategies
- **Task Ledger**: Persistent JSON-based task storage

## Features

- 🤖 **AI-Powered Planning**: Convert natural language to executable tasks
- 🔄 **Self-Healing**: Automatic retry and task splitting on failures
- 📊 **Real-time Dashboard**: Web UI for monitoring task execution
- 🔧 **Pluggable Handlers**: Easy to extend with custom task types
- 💾 **Persistent Storage**: JSON-based task state management
- 🌐 **Multi-Provider LLM**: OpenAI-compatible API support

## Installation

```bash
composer install
cp .env.example .env
# Edit .env with your API credentials
```

## Configuration

Edit `.env`:

```env
PROVIDER=openai
OPENAI_API_KEY=your_api_key_here
OPENAI_MODEL=gpt-4o
OPENAI_BASE_URL=https://api.openai.com/v1
MAX_ITERATIONS=10
STORAGE_PATH=storage/tasks.json
```

## Usage

### CLI Commands

#### 1. Plan Tasks
Convert natural language instructions into executable tasks:

```bash
php bin/task-runner plan "Translate all files in ./data to English"
```

#### 2. Execute Tasks
Run pending tasks with the orchestrator:

```bash
php bin/task-runner run
# Or limit execution:
php bin/task-runner run 5
```

#### 3. List Tasks
View all tasks and their status:

```bash
php bin/task-runner list
```

#### 4. Clear Tasks
Remove all tasks from storage:

```bash
php bin/task-runner clear
```

### Web Dashboard

Start the built-in PHP server:

```bash
php -S localhost:8000 -t public
```

Visit `http://localhost:8000` to view the task dashboard.

## Example Workflow

```bash
# 1. Create sample files to translate
mkdir -p data
echo "你好世界" > data/sample1.txt
echo "这是一个测试" > data/sample2.txt

# 2. Plan translation tasks
php bin/task-runner plan "Translate all files in ./data directory to English"

# 3. View planned tasks
php bin/task-runner list

# 4. Execute tasks
php bin/task-runner run

# 5. Check results
ls data/*.translated
```

## Extending the System

### Add a Custom Task Handler

```php
<?php
namespace App\Handler;

use App\Core\Task;

class SummaryHandler implements TaskHandlerInterface
{
    public function handle(Task $task): mixed
    {
        $content = file_get_contents($task->payload['file_path']);
        
        // Use LLM to summarize
        $agent = Agent::create([/* config */]);
        $response = $agent->chat("Summarize: " . $content);
        
        return ['summary' => $response->content];
    }
}
```

Register in `Executor`:

```php
$executor->registerHandler('summary', new SummaryHandler());
```

## Task States

- `pending`: Ready to execute
- `running`: Currently executing
- `completed`: Successfully finished
- `failed`: Execution failed
- `diagnostic_required`: Needs manual review

## Self-Healing Mechanism

When a task fails:

1. **Diagnostic Agent** analyzes the error
2. **Orchestrator** decides on action:
   - **Retry**: For transient errors (network timeout)
   - **Split**: For complex tasks that need decomposition
   - **Manual Review**: For unrecoverable errors

## Project Structure

```
php-agents-tasks/
├── bin/
│   └── task-runner         # CLI entry point
├── src/
│   ├── Core/
│   │   ├── Task.php        # Task entity
│   │   ├── TaskLedger.php  # Storage layer
│   │   ├── Executor.php    # Execution engine
│   │   └── Orchestrator.php # Scheduler
│   ├── Agent/
│   │   ├── Planner.php     # Planning agent
│   │   └── DiagnosticAgent.php # Failure analyzer
│   ├── Handler/
│   │   ├── TaskHandlerInterface.php
│   │   └── TranslationHandler.php
│   └── Support/
│       └── Env.php         # Environment loader
├── public/
│   └── index.php           # Web dashboard
└── storage/
    └── tasks.json          # Task persistence
```

## License

MIT

## Credits

Built with [yonh/php-agents](https://github.com/yonh/php-agents)
