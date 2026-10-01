<?php

declare(strict_types=1);

$output = new Output();
$jsonFormatter = new JsonFormatter($output);

enum Env: string
{
    case DEV = 'dev';
    case PROD = 'prod';

    public function requireKey(): string
    {
        return match ($this) {
            self::DEV => 'require-dev',
            self::PROD => 'require',
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::DEV => 'develop',
            self::PROD => 'production',
        };
    }
}

enum OutputColor: int
{
    case Black = 0;
    case Red = 1;
    case Green = 2;
    case Yellow = 3;
    case Blue = 4;
    case Magenta = 5;
    case Cyan = 6;
    case White = 7;
    case Default = 9;

    public function foreground(): string
    {
        return '3' . $this->value;
    }

    public function background(): string
    {
        return '4' . $this->value;
    }
}

try {
    $opts = getopt("", ['env::', 'shopware:', 'admin', 'storefront']);

    if (!$opts) {
        throw new \InvalidArgumentException('No options set. Option "env" is required.');
    }

    $env = match ($opts['env']) {
        default => throw new \InvalidArgumentException('Env needs to be one of: dev, develop, development, prod, production'),
        'dev', 'develop', 'development' => Env::DEV,
        'prod', 'production' => Env::PROD,
    };

    // Get minimum Shopware version
    $shopware = $opts['shopware'] ?? null;

    // Should admin package be added to require
    $requireAdmin = array_key_exists('admin', $opts);

    // Should storefront package be added to require
    $requireStorefront = array_key_exists('storefront', $opts);

    $composerContent = $jsonFormatter->read(__DIR__ . '/composer.json');

    unset($composerContent[Env::PROD->requireKey()]['shopware/core']);
    unset($composerContent[Env::PROD->requireKey()]['shopware/administration']);
    unset($composerContent[Env::PROD->requireKey()]['shopware/storefront']);
    unset($composerContent[Env::DEV->requireKey()]['shopware/core']);
    unset($composerContent[Env::DEV->requireKey()]['shopware/administration']);
    unset($composerContent[Env::DEV->requireKey()]['shopware/storefront']);

    if (empty($composerContent[Env::PROD->requireKey()])) {
        unset($composerContent[Env::PROD->requireKey()]);
    }

    if (empty($composerContent[Env::DEV->requireKey()])) {
        unset($composerContent[Env::DEV->requireKey()]);
    }

    if ($shopware) {
        $composerContent[$env->requireKey()]['shopware/core'] = (string)$shopware;
    }

    if ($requireAdmin) {
        $composerContent[$env->requireKey()]['shopware/administration'] = "*";
    }

    if ($requireStorefront) {
        $composerContent[$env->requireKey()]['shopware/storefront'] = "*";
    }

    $jsonFormatter->write(
        __DIR__ . '/composer.json',
        $jsonFormatter->sort(
            $composerContent,
            [
                "name",
                "description",
                "version",
                "type",
                "license",
                "authors",
                "extra",
                "autoload",
                "autoload-dev",
                "require",
                "require-dev",
                "repositories",
                "scripts",
                "config",
            ]
        )
    );

    $output->success(
        sprintf(
            "%s %s",
            sprintf('Switched composer.json to %s', $env->name()),
            $shopware ? sprintf('requiring Shopware version %s', $shopware) : '',
        )
    );
}
catch (\Exception $e) {
    $output->error($e->getMessage());
}

class JsonFormatter
{
    /** @var Output */
    private $output;

    public function __construct(Output $output)
    {
        $this->output = $output;
    }

    public function read(string $path)
    {
        $json = file_get_contents($path);
        if (empty($json)) {
            throw new \Exception(sprintf('Something went wrong reading %s', $path));
        }

        $json = json_decode($this->fixEncoding($json), true);
        if (empty($json)) {
            throw new \Exception(sprintf('Something went wrong decoding %s', $path));
        }

        return $json;
    }

    public function write(string $path, array $json): bool
    {
        return (bool)file_put_contents($path, json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL);
    }

    public function fixEncoding(string $json): string
    {
        $currentEncoding = mb_detect_encoding($json, ['UTF-8', 'ISO-8859-1'], true);

        switch ($currentEncoding) {
            case 'UTF-8': // Already UTF-8, do nothing
                break;
            case 'ISO-8859-1':
                $this->output->warn('Detected ISO-8859-1 encoding. Attempting to switch to UTF-8');

                $json = mb_convert_encoding($json, 'UTF-8', 'ISO-8859-1');
                break;
            default: // Unknown encoding, warn user they should convert manually.
                throw new \Exception('Unable to detect current json file encoding. Please convert to UTF-8 manually.');
        }

        return $json;
    }

    public function sort(array $json, array $keyOrder): array
    {
        $sortedArray = [];

        foreach ($keyOrder as $key) {
            if (isset($json[$key])) {
                $sortedArray[$key] = $json[$key];
                unset($json[$key]);
            }
        }

        if (!empty($json)) {
            $sortedArray += $json;
        }

        return $sortedArray;
    }
}

class Output
{
    /**
     * @param string|string[] $text
     */
    public function info(string|array $text): void
    {
        $this->writeLn($this->createBlock($text), OutputColor::Black, OutputColor::Cyan);
        $this->writeLn();
    }

    /**
     * @param string|string[] $text
     */
    public function success(string|array $text): void
    {
        $this->writeLn($this->createBlock($text), OutputColor::Black, OutputColor::Green);
        $this->writeLn();
    }

    /**
     * @param string|string[] $text
     */
    public function warn(string|array $text): void
    {
        $this->writeLn($this->createBlock($text), OutputColor::Black, OutputColor::Yellow);
        $this->writeLn();
    }

    /**
     * @param string|string[] $text
     */
    public function error(string|array $text): void
    {
        $this->writeLn($this->createBlock($text), OutputColor::White, OutputColor::Red);
        $this->writeLn();
    }

    /**
     * @param string|string[] $messages
     */
    public function writeLn(
        string|array $messages = "",
        OutputColor  $foregroundColor = OutputColor::Default,
        OutputColor  $backgroundColor = OutputColor::Default
    ): void
    {
        if (!is_array($messages)) {
            $messages = [$messages];
        }

        foreach ($messages as $message) {
            echo sprintf("\033[%s;%sm%s\033[0m%s", $foregroundColor->foreground(), $backgroundColor->background(), $message, PHP_EOL);
        }
    }

    /**
     * @param string|string[] $messages
     * @return string[]
     */
    public function createBlock(string|array $messages = "", int $indentLength = 2): array
    {
        $lines = [];
        $lineLength = 80;

        $lineIndentation = str_repeat(' ', $indentLength);

        if (!is_iterable($messages)) {
            $messages = [$messages];
        }

        foreach ($messages as $message) {
            $messageLineLength = $lineLength - ($indentLength * 2);
            $messageLines = explode(\PHP_EOL, wordwrap($message, $messageLineLength, \PHP_EOL, true));

            foreach ($messageLines as $messageLine) {
                $lines[] = $messageLine;
            }
        }

        array_unshift($lines, '');
        $lines[] = '';

        foreach ($lines as &$line) {
            $line = $lineIndentation . $line;
            $line .= str_repeat(' ', max($lineLength - strlen($line), 0));
        }

        return $lines;
    }
}
