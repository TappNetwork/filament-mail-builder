<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Templates\TemplateDefinition;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;

#[IsReadOnly]
#[Description('Start here. Returns the email HTML rules the linter enforces, a starter skeleton, the brand theme, the required footer, and every template key with the variables the app fills.')]
class GetGuideTool extends Tool
{
    public function handle(Request $request, TemplateRegistry $registry, ThemeRepository $themes): Response|ResponseFactory
    {
        $key = (string) $request->get('key');

        if ($key !== '' && ! $registry->has($key)) {
            return Response::error("Email template [{$key}] is not registered. Call get-guide-tool without a key to list keys.");
        }

        $definitions = $key !== '' ? [$registry->get($key)] : array_values($registry->all());
        $theme = $themes->resolved();
        $context = [
            'theme' => array_diff_key($theme, ['footer_html' => true]),
            'required_footer_html' => (string) ($theme['footer_html'] ?? ''),
            'templates' => array_map(fn (TemplateDefinition $definition): array => $this->describe($definition), $definitions),
        ];

        return Response::make([
            Response::text((string) file_get_contents(__DIR__.'/../../../resources/mcp/guide.md')),
            Response::text((string) json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
        ])->withStructuredContent($context);
    }

    /**
     * @return array<string, mixed>
     */
    protected function describe(TemplateDefinition $definition): array
    {
        $template = EmailTemplate::query()->with(['publishedVersion', 'latestVersion'])->where('key', $definition->key)->first();

        return [
            'key' => $definition->key,
            'name' => $definition->name,
            'description' => $definition->description,
            'variables' => $definition->variables,
            'published' => $template?->publishedVersion
                ? ['version' => $template->publishedVersion->number, 'content_hash' => $template->publishedVersion->content_hash]
                : null,
            'latest' => $template?->latestVersion
                ? ['version' => $template->latestVersion->number, 'content_hash' => $template->latestVersion->content_hash]
                : null,
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Optional template key to limit the template list to one key.'),
        ];
    }
}
