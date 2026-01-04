<?php

namespace App\Agent;

use App\Core\Task;
use App\Core\TaskLedger;
use App\Support\Env;
use PhpAgent\Agent;
use PhpAgent\Tool\Parameter;

class Planner
{
    private Agent $agent;
    private TaskLedger $ledger;

    public function __construct(TaskLedger $ledger)
    {
        $this->ledger = $ledger;
        
        $llmConfig = [
            'provider' => Env::get('PROVIDER', 'openai'),
            'api_key' => Env::get('OPENAI_API_KEY'),
            'model' => Env::get('OPENAI_MODEL', 'gpt-4o'),
        ];

        if ($baseUrl = Env::get('OPENAI_BASE_URL')) {
            $llmConfig['base_url'] = $baseUrl;
        }

        $this->agent = Agent::create([
            'llm' => $llmConfig,
            'max_iterations' => (int) Env::get('MAX_ITERATIONS', 10)
        ]);

        $this->registerTools();
    }

    private function registerTools(): void
    {
        $this->agent->registerTool(
            name: 'list_files',
            description: 'List all files in a directory',
            parameters: [
                Parameter::string('directory', 'Directory path to scan', required: true)
            ],
            handler: function($args) {
                $dir = $args['directory'];
                if (!is_dir($dir)) {
                    return "Directory not found: {$dir}";
                }
                
                $files = [];
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS)
                );
                
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $files[] = $file->getPathname();
                    }
                }
                
                return json_encode($files, JSON_UNESCAPED_UNICODE);
            }
        );

        $this->agent->registerTool(
            name: 'create_task',
            description: 'Create a new task and save it to the task ledger',
            parameters: [
                Parameter::string('type', 'Task type (e.g., translate, summary)', required: true),
                Parameter::string('payload', 'Task payload data as JSON string', required: true),
                Parameter::integer('priority', 'Task priority (1-10)', required: false)
            ],
            handler: function($args) {
                $payload = is_string($args['payload']) 
                    ? json_decode($args['payload'], true) 
                    : $args['payload'];
                
                $task = new Task(
                    id: bin2hex(random_bytes(16)),
                    type: $args['type'],
                    priority: $args['priority'] ?? 1,
                    payload: $payload
                );
                
                $this->ledger->save($task);
                
                return "Task created: {$task->id}";
            }
        );
    }

    public function plan(string $instruction): string
    {
        $systemPrompt = <<<PROMPT
You are a task planning agent. Your job is to break down user instructions into concrete, executable tasks.

When given an instruction:
1. Analyze what needs to be done
2. Use the 'list_files' tool if you need to scan directories
3. Use the 'create_task' tool to create individual tasks
4. Each task should be atomic and executable

For translation tasks, create tasks with:
- type: "translate"
- payload: {"source_path": "...", "target_lang": "English"}

Return a summary of the tasks you created.
PROMPT;

        $response = $this->agent->chat($systemPrompt . "\n\nUser instruction: " . $instruction);
        
        return $response->content;
    }
}
