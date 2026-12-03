<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Basit yönlendirici. Desen içinde {ad} parametreleri desteklenir:
 *   $r->get('/{slug}', [ToolController::class, 'show']);
 * Ara katmanlar (middleware) callable dizisi olarak verilir.
 */
final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, handler:mixed, mw:array}> */
    private array $routes = [];
    private array $groupMw = [];
    private string $groupPrefix = '';

    public function get(string $pattern, mixed $handler, array $mw = []): void
    {
        $this->add('GET', $pattern, $handler, $mw);
    }

    public function post(string $pattern, mixed $handler, array $mw = []): void
    {
        $this->add('POST', $pattern, $handler, $mw);
    }

    /**
     * Yalnız verilen yöntemler (ör. ['GET', 'POST']: ekran GET ile açılır, POST ile kaydedilir). HEAD, GET rotasına düşer;
     * listede olmayan yöntem 405 + Allow başlığı alır.
     * @param string[] $methods
     */
    public function match(array $methods, string $pattern, mixed $handler, array $mw = []): void
    {
        foreach (array_unique(array_map('strtoupper', $methods)) as $m) {
            $this->add($m, $pattern, $handler, $mw);
        }
    }

    /** @deprecated Geriye uyumluluk: match(['GET', 'POST'], …) ile aynı. Yeni rotada yöntemi açıkça yazın. */
    public function any(string $pattern, mixed $handler, array $mw = []): void
    {
        $this->add('GET', $pattern, $handler, $mw);
        $this->add('POST', $pattern, $handler, $mw);
    }

    public function group(string $prefix, array $mw, callable $fn): void
    {
        $prevPrefix = $this->groupPrefix;
        $prevMw = $this->groupMw;
        $this->groupPrefix = $prevPrefix . rtrim($prefix, '/');
        $this->groupMw = array_merge($prevMw, $mw);
        $fn($this);
        $this->groupPrefix = $prevPrefix;
        $this->groupMw = $prevMw;
    }

    private function add(string $method, string $pattern, mixed $handler, array $mw): void
    {
        $full = $this->groupPrefix . ($pattern === '/' && $this->groupPrefix !== '' ? '' : $pattern);
        $full = $full === '' ? '/' : $full;
        // Sabit parçalar kaçışlanır (ör. admin_path içindeki "." joker olmasın), {ad} parametreye dönüşür.
        $parts = preg_split('#(\{[a-z_]+\})#i', $full, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$full];
        $regex = '#^' . implode('', array_map(
            static fn (string $p): string => preg_match('#^\{([a-z_]+)\}$#i', $p, $m) ? '(?P<' . $m[1] . '>[a-z0-9\-_.]+)' : preg_quote($p, '#'),
            $parts
        )) . '$#i';
        $this->routes[] = [
            'method'  => $method,
            'pattern' => $full,
            'regex'   => $regex,
            'handler' => $handler,
            'mw'      => array_merge($this->groupMw, $mw),
        ];
    }

    public function dispatch(Request $request): void
    {
        $path = $request->path();
        $method = $request->method() === 'HEAD' ? 'GET' : $request->method();
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach ($route['mw'] as $mw) {
                $mw($request);
            }
            $this->call($route['handler'], $request, $params);
            return;
        }

        if ($allowed) {
            http_response_code(405);
            $allowed = array_unique($allowed);
            header('Allow: ' . implode(', ', in_array('GET', $allowed, true) ? array_merge($allowed, ['HEAD']) : $allowed));
            echo 'İzin verilmeyen yöntem.';
            return;
        }
        App::notFound();
    }

    private function call(mixed $handler, Request $request, array $params): void
    {
        if (is_array($handler) && is_string($handler[0])) {
            $obj = new $handler[0]();
            $obj->{$handler[1]}($request, ...array_values($params));
            return;
        }
        $handler($request, ...array_values($params));
    }
}
