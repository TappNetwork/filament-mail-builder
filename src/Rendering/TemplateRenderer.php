<?php

namespace Tapp\FilamentMailBuilder\Rendering;

use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;

class TemplateRenderer
{
    public function __construct(
        protected VariableInterpolator $interpolator = new VariableInterpolator,
        protected ?ThemeRepository $themes = null,
    ) {
        $this->themes ??= app(ThemeRepository::class);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $themeOverride
     * @return array{subject: string, preview_text: string, html: string, text: string}
     */
    public function render(EmailTemplate $template, array $data = [], ?array $themeOverride = null): array
    {
        $defaults = $template->variableDefaults();
        $theme = $themeOverride ?? $this->themes->resolved();

        $subject = $this->interpolator->interpolate(
            (string) $template->subject,
            $data,
            $defaults,
            escape: false,
        );

        $previewText = $this->interpolator->interpolate(
            (string) ($template->preview_text ?? ''),
            $data,
            $defaults,
            escape: false,
        );

        $blocks = is_array($template->blocks) ? $template->blocks : [];
        $hasFooterBlock = $this->blocksContainFooter($blocks);

        $brandPrefix = $this->brandLogoHtml($theme);
        $blocksHtml = $this->renderBlocks($blocks, $data, $defaults, $theme);
        $brandFooter = $hasFooterBlock ? '' : $this->brandFooterHtml($theme, $data, $defaults);
        $html = $this->wrapHtml($brandPrefix.$blocksHtml.$brandFooter, $previewText, $theme);
        $text = $this->renderText($template, $data, $defaults, $previewText, $theme, $hasFooterBlock);

        return [
            'subject' => $subject,
            'preview_text' => $previewText,
            'html' => $html,
            'text' => $text,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    protected function blocksContainFooter(array $blocks): bool
    {
        foreach ($blocks as $block) {
            if (! is_array($block) || empty($block['type'])) {
                continue;
            }

            if ((string) $block['type'] === 'footer') {
                return true;
            }

            if ((string) $block['type'] === 'columns') {
                $payload = is_array($block['data'] ?? null) ? $block['data'] : [];
                $nested = [
                    ...(is_array($payload['left'] ?? null) ? $payload['left'] : []),
                    ...(is_array($payload['right'] ?? null) ? $payload['right'] : []),
                ];

                if ($this->blocksContainFooter($nested)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Email clients cannot load relative / app-local paths. Absolute http(s)
     * URLs pass through; anything else is resolved against APP_URL.
     */
    protected function absoluteAssetUrl(string $src): string
    {
        $src = trim($src);

        if ($src === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $src) === 1) {
            return $src;
        }

        $base = rtrim((string) config('app.url'), '/');

        return $base.'/'.ltrim($src, '/');
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    protected function brandLogoHtml(array $theme): string
    {
        $src = $this->absoluteAssetUrl((string) ($theme['logo_url'] ?? ''));

        if ($src === '') {
            return '';
        }

        $alt = e((string) ($theme['logo_alt'] ?? 'Logo'));
        $width = max(1, (int) ($theme['logo_width'] ?? 160));
        $img = '<img src="'.e($src).'" alt="'.$alt.'" width="'.$width.'" style="display:block;border:0;outline:none;text-decoration:none;max-width:100%;height:auto;" />';

        return $this->row('<div style="text-align:left;">'.$img.'</div>', $theme, padding: '24px 24px 8px');
    }

    /**
     * @param  array<string, mixed>  $theme
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     */
    protected function brandFooterHtml(array $theme, array $data, array $defaults): string
    {
        $footer = trim((string) ($theme['footer_html'] ?? ''));

        if ($footer === '') {
            return '';
        }

        $html = $this->interpolator->interpolate($footer, $data, $defaults);

        return $this->row(
            "<div style=\"font-family:{$theme['font_family']};font-size:12px;line-height:1.5;color:{$theme['muted_color']};text-align:center;\">{$html}</div>",
            $theme,
            padding: '16px 24px 24px'
        );
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    public function renderBlocks(array $blocks, array $data, array $defaults, array $theme): string
    {
        $parts = [];

        foreach ($blocks as $block) {
            if (! is_array($block) || empty($block['type'])) {
                continue;
            }

            $parts[] = $this->renderBlock($block, $data, $defaults, $theme);
        }

        return implode("\n", array_filter($parts));
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    protected function renderBlock(array $block, array $data, array $defaults, array $theme): string
    {
        $type = (string) $block['type'];
        $payload = is_array($block['data'] ?? null) ? $block['data'] : [];

        return match ($type) {
            'heading' => $this->heading($payload, $data, $defaults, $theme),
            'text' => $this->text($payload, $data, $defaults, $theme),
            'button' => $this->button($payload, $data, $defaults, $theme),
            'image' => $this->image($payload, $data, $defaults, $theme),
            'divider' => $this->divider($payload, $theme),
            'spacer' => $this->spacer($payload),
            'columns' => $this->columns($payload, $data, $defaults, $theme),
            'footer' => $this->footer($payload, $data, $defaults, $theme),
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    protected function heading(array $payload, array $data, array $defaults, array $theme): string
    {
        $level = max(1, min(3, (int) ($payload['level'] ?? 1)));
        $align = $this->align($payload['align'] ?? 'left');
        $text = $this->interpolator->interpolate((string) ($payload['text'] ?? ''), $data, $defaults);
        $size = [1 => 28, 2 => 22, 3 => 18][$level];
        $tag = "h{$level}";

        return $this->row(
            "<{$tag} style=\"margin:0;font-family:{$theme['font_family']};font-size:{$size}px;line-height:1.3;color:{$theme['text_color']};font-weight:bold;text-align:{$align};\">{$text}</{$tag}>",
            $theme,
            padding: '24px 24px 8px'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    protected function text(array $payload, array $data, array $defaults, array $theme): string
    {
        $align = $this->align($payload['align'] ?? 'left');
        $html = $this->interpolator->interpolate((string) ($payload['html'] ?? ''), $data, $defaults);

        return $this->row(
            "<div style=\"font-family:{$theme['font_family']};font-size:{$theme['font_size']}px;line-height:1.6;color:{$theme['text_color']};text-align:{$align};\">{$html}</div>",
            $theme,
            padding: '8px 24px'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    protected function button(array $payload, array $data, array $defaults, array $theme): string
    {
        $align = $this->align($payload['align'] ?? 'left');
        $label = $this->interpolator->interpolate((string) ($payload['label'] ?? 'Continue'), $data, $defaults);
        $url = $this->interpolator->interpolate((string) ($payload['url'] ?? '#'), $data, $defaults, escape: false);
        $url = e($url);

        $button = <<<HTML
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 0 0;">
  <tr>
    <td align="{$align}" bgcolor="{$theme['button_background']}" style="border-radius:4px;background-color:{$theme['button_background']};">
      <a href="{$url}" style="display:inline-block;padding:12px 20px;font-family:{$theme['font_family']};font-size:16px;line-height:1;color:{$theme['button_text']};text-decoration:none;border-radius:4px;font-weight:bold;">{$label}</a>
    </td>
  </tr>
</table>
HTML;

        return $this->row("<div style=\"text-align:{$align};\">{$button}</div>", $theme, padding: '16px 24px');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    protected function image(array $payload, array $data, array $defaults, array $theme): string
    {
        $align = $this->align($payload['align'] ?? 'center');
        $src = $this->interpolator->interpolate((string) ($payload['src'] ?? ''), $data, $defaults, escape: false);
        $alt = $this->interpolator->interpolate((string) ($payload['alt'] ?? ''), $data, $defaults);
        $width = (int) ($payload['width'] ?? ($theme['content_width'] ?? 600));
        $width = max(1, min($width, (int) ($theme['content_width'] ?? 600)));
        $img = '<img src="'.e($src).'" alt="'.$alt.'" width="'.$width.'" style="display:block;border:0;outline:none;text-decoration:none;max-width:100%;height:auto;" />';

        if (! empty($payload['url'])) {
            $url = $this->interpolator->interpolate((string) $payload['url'], $data, $defaults, escape: false);
            $img = '<a href="'.e($url).'" style="text-decoration:none;">'.$img.'</a>';
        }

        return $this->row("<div style=\"text-align:{$align};\">{$img}</div>", $theme, padding: '8px 24px');
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    protected function divider(array $payload, array $theme): string
    {
        $color = (string) ($payload['color'] ?? $theme['muted_color'] ?? '#d4d4d8');

        return $this->row(
            '<hr style="border:0;border-top:1px solid '.e($color).';margin:0;" />',
            $theme,
            padding: '8px 24px'
        );
    }

    protected function spacer(array $payload): string
    {
        $height = max(1, (int) ($payload['height'] ?? 24));

        return '<tr><td style="font-size:0;line-height:0;height:'.$height.'px;">&nbsp;</td></tr>';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    protected function columns(array $payload, array $data, array $defaults, array $theme): string
    {
        $left = $this->renderBlocks(is_array($payload['left'] ?? null) ? $payload['left'] : [], $data, $defaults, $theme);
        $right = $this->renderBlocks(is_array($payload['right'] ?? null) ? $payload['right'] : [], $data, $defaults, $theme);

        $inner = <<<HTML
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td valign="top" width="50%" style="width:50%;padding:0 8px 0 0;">{$left}</td>
    <td valign="top" width="50%" style="width:50%;padding:0 0 0 8px;">{$right}</td>
  </tr>
</table>
HTML;

        return $this->row($inner, $theme, padding: '8px 16px');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    protected function footer(array $payload, array $data, array $defaults, array $theme): string
    {
        $align = $this->align($payload['align'] ?? 'center');
        $html = $this->interpolator->interpolate((string) ($payload['html'] ?? ''), $data, $defaults);

        return $this->row(
            "<div style=\"font-family:{$theme['font_family']};font-size:12px;line-height:1.5;color:{$theme['muted_color']};text-align:{$align};\">{$html}</div>",
            $theme,
            padding: '24px'
        );
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    protected function row(string $content, array $theme, string $padding = '16px 24px'): string
    {
        return '<tr><td style="padding:'.$padding.';background-color:'.($theme['body_color'] ?? '#ffffff').';">'.$content.'</td></tr>';
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    protected function wrapHtml(string $blocksHtml, string $previewText, array $theme): string
    {
        $width = (int) ($theme['content_width'] ?? 600);
        $preheader = e($previewText);

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Email</title>
</head>
<body style="margin:0;padding:0;background-color:{$theme['background_color']};">
<span style="display:none !important;visibility:hidden;opacity:0;color:transparent;height:0;width:0;overflow:hidden;mso-hide:all;">{$preheader}</span>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{$theme['background_color']};margin:0;padding:24px 0;">
  <tr>
    <td align="center">
      <table role="presentation" width="{$width}" cellpadding="0" cellspacing="0" border="0" style="width:{$width}px;max-width:100%;background-color:{$theme['body_color']};">
        {$blocksHtml}
      </table>
    </td>
  </tr>
</table>
</body>
</html>
HTML;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $theme
     */
    protected function renderText(EmailTemplate $template, array $data, array $defaults, string $previewText, array $theme = [], bool $hasFooterBlock = false): string
    {
        $lines = [];

        if ($previewText !== '') {
            $lines[] = $previewText;
            $lines[] = '';
        }

        $logoUrl = $this->absoluteAssetUrl((string) ($theme['logo_url'] ?? ''));

        if ($logoUrl !== '') {
            $lines[] = '['.((string) ($theme['logo_alt'] ?? 'Logo')).'] '.$logoUrl;
            $lines[] = '';
        }

        $this->appendTextBlocks($template->blocks ?? [], $data, $defaults, $lines);

        if (! $hasFooterBlock && filled($theme['footer_html'] ?? null)) {
            $lines[] = trim(html_entity_decode(strip_tags($this->interpolator->interpolate(
                (string) $theme['footer_html'],
                $data,
                $defaults,
                escape: false,
            )), ENT_QUOTES | ENT_HTML5));
        }

        return trim(implode("\n", $lines));
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @param  list<string>  $lines
     */
    protected function appendTextBlocks(array $blocks, array $data, array $defaults, array &$lines): void
    {
        foreach ($blocks as $block) {
            if (! is_array($block) || empty($block['type'])) {
                continue;
            }

            $payload = is_array($block['data'] ?? null) ? $block['data'] : [];

            match ((string) $block['type']) {
                'heading' => $lines[] = $this->interpolator->interpolate((string) ($payload['text'] ?? ''), $data, $defaults, escape: false),
                'text', 'footer' => $lines[] = trim(html_entity_decode(strip_tags($this->interpolator->interpolate((string) ($payload['html'] ?? ''), $data, $defaults, escape: false)), ENT_QUOTES | ENT_HTML5)),
                'button' => $lines[] = $this->interpolator->interpolate((string) ($payload['label'] ?? ''), $data, $defaults, escape: false).': '.$this->interpolator->interpolate((string) ($payload['url'] ?? ''), $data, $defaults, escape: false),
                'image' => $lines[] = '['.$this->interpolator->interpolate((string) ($payload['alt'] ?? 'image'), $data, $defaults, escape: false).'] '.$this->interpolator->interpolate((string) ($payload['src'] ?? ''), $data, $defaults, escape: false),
                'divider' => $lines[] = str_repeat('-', 24),
                'spacer' => $lines[] = '',
                'columns' => $this->appendTextBlocks([
                    ...((array) ($payload['left'] ?? [])),
                    ...((array) ($payload['right'] ?? [])),
                ], $data, $defaults, $lines),
                default => null,
            };

            $lines[] = '';
        }
    }

    protected function align(mixed $value): string
    {
        $align = strtolower((string) $value);

        return in_array($align, ['left', 'center', 'right'], true) ? $align : 'left';
    }
}
