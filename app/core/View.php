<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Saf PHP şablon motoru. Görünümler app/views altında; araç görünümleri
 * "tool:earsiv/panel" biçimiyle app/tools/earsiv/views/panel.php'den yüklenir.
 *
 * Görünüm içinde:
 *   $this->layout('layouts/main', ['title' => '...']);
 *   $this->start('head') ... $this->end();
 *   $this->section('content');
 */
final class View
{
    private ?string $layout = null;
    private array $layoutData = [];
    private array $sections = [];
    private array $stack = [];
    private array $shared = [];

    public function __construct(array $shared = [])
    {
        $this->shared = $shared;
    }

    public static function render(string $view, array $data = []): string
    {
        $v = new self($data);
        return $v->renderView($view, $data);
    }

    public static function display(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        Response::securityHeaders();
        // Çerezsiz ziyaretçi kaydı: yalnız HTML sayfa yanıtları; kapanışta kuyruk dosyasına tek satır (App\Core\Ziyaretci\Kayit)
        Ziyaretci\Kayit::htmlYanit();
        echo self::render($view, $data);
    }

    public function renderView(string $view, array $data): string
    {
        $content = $this->capture(self::resolve($view), array_merge($this->shared, $data));
        if ($this->layout !== null) {
            // İç içe düzenlerde her seviyenin çıktısı bir üst düzenin "content" bölümü olur.
            if (trim($content) !== '' || !isset($this->sections['content'])) {
                $this->sections['content'] = $content;
            }
            $layout = $this->layout;
            $this->layout = null;
            return $this->renderView($layout, array_merge($data, $this->layoutData));
        }
        return $content;
    }

    public function layout(string $name, array $data = []): void
    {
        $this->layout = $name;
        $this->layoutData = $data;
    }

    public function start(string $name): void
    {
        $this->stack[] = $name;
        ob_start();
    }

    public function end(): void
    {
        $name = array_pop($this->stack);
        $this->sections[$name] = ($this->sections[$name] ?? '') . (string) ob_get_clean();
    }

    public function section(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    public function has(string $name): bool
    {
        return isset($this->sections[$name]) && $this->sections[$name] !== '';
    }

    /** Alt görünüm ekler (partials). */
    public function insert(string $view, array $data = []): string
    {
        return $this->capture(self::resolve($view), array_merge($this->shared, $data));
    }

    private function capture(string $__file, array $__data): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            include $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public static function resolve(string $view): string
    {
        if (str_starts_with($view, 'tool:')) {
            [$tool, $name] = explode('/', substr($view, 5), 2);
            $file = APP_PATH . '/tools/' . basename($tool) . '/views/' . $name . '.php';
        } else {
            $file = APP_PATH . '/views/' . $view . '.php';
        }
        if (!is_file($file) || str_contains($view, '..')) {
            throw new \RuntimeException('Görünüm bulunamadı: ' . $view);
        }
        return $file;
    }
}
