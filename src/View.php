<?php

declare(strict_types=1);

namespace App {
    final class View
    {
        public function __construct(private readonly string $directory)
        {
        }

        /** @param array<string, mixed> $data */
        public function render(string $template, array $data): string
        {
            $data['content'] = $this->part($template, $data);

            return $this->part('layout', $data);
        }

        /** @param array<string, mixed> $data */
        private function part(string $template, array $data): string
        {
            $data['part'] = fn (string $name, array $more = []): string => $this->part("partials/$name", $more + $data);
            $run = static function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            };
            ob_start();
            try {
                $run("$this->directory/$template.php", $data);

                return (string) ob_get_contents();
            } finally {
                ob_end_clean();
            }
        }
    }
}

namespace {
    /** Makes any value safe to print inside HTML. Templates use this for everything. */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
