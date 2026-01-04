<?php

namespace App\Handler;

use App\Core\Task;
use App\Support\Env;
use PhpAgent\Agent;

class TranslationHandler implements TaskHandlerInterface
{
    public function handle(Task $task): mixed
    {
        $sourcePath = $task->payload['source_path'] ?? '';
        $targetLang = $task->payload['target_lang'] ?? 'English';

        if (!file_exists($sourcePath)) {
            throw new \Exception("Source file not found: {$sourcePath}");
        }

        $content = file_get_contents($sourcePath);

        $llmConfig = [
            'provider' => Env::get('PROVIDER', 'openai'),
            'api_key' => Env::get('OPENAI_API_KEY'),
            'model' => Env::get('OPENAI_MODEL', 'gpt-4o'),
        ];

        if ($baseUrl = Env::get('OPENAI_BASE_URL')) {
            $llmConfig['base_url'] = $baseUrl;
        }

        $agent = Agent::create([
            'llm' => $llmConfig,
            'max_iterations' => (int) Env::get('MAX_ITERATIONS', 5)
        ]);

        $prompt = "Translate the following content to {$targetLang}. Keep the format and only return the translated text.\n\nContent:\n{$content}";
        $response = $agent->chat($prompt);

        $outputPath = $sourcePath . '.translated';
        file_put_contents($outputPath, $response->content);

        return [
            'output_path' => $outputPath,
            'original_length' => strlen($content),
            'translated_length' => strlen($response->content)
        ];
    }
}
